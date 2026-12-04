<?php

namespace App\Http\Controllers;

use App\Models\VocationalAssessment;
use App\Services\AcademicBenchmark;
use App\Services\AcademicScorePredictionService;
use App\Services\VocationalRecommendationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VocationalAssessmentController extends Controller
{
    public function dashboard(
        Request $request,
        VocationalRecommendationService $recommendations,
        AcademicBenchmark $benchmark,
    ): View {
        $assessment = $request->user()->assessments()->latest('completed_at')->first();

        return view('dashboard', [
            'assessment' => $assessment,
            'profileLabel' => $assessment ? $recommendations->profileLabel($assessment->result_code) : null,
            'recommendations' => $assessment
                ? $recommendations->recommendations(
                    $assessment->riasec_scores,
                    $assessment->answers ?? [],
                    array_merge($assessment->academic_predictions ?? [], $assessment->academic_scores ?? []),
                )
                : [],
            'benchmark' => $benchmark->summary(),
        ]);
    }

    public function create(VocationalRecommendationService $recommendations): View
    {
        return view('assessments.create', [
            'questionGroups' => $recommendations->questionGroups(),
            'stemInterestGroups' => $recommendations->stemInterestGroups(),
            'careerChoices' => $recommendations->careerChoices(),
            'departments' => config('colombia.departments'),
            'municipalitiesByDepartment' => config('colombia.municipalities'),
        ]);
    }

    public function store(
        Request $request,
        VocationalRecommendationService $recommendations,
        AcademicScorePredictionService $academicPredictions,
    ): RedirectResponse {
        $questionIds = $recommendations->questionIds();
        $questionCount = count($questionIds);
        $keys = implode(',', $questionIds);
        $departments = config('colombia.departments');
        $municipalitiesByDepartment = config('colombia.municipalities');
        $academicContext = $request->input('academic_context');

        if (is_array($academicContext)) {
            foreach (['cole_depto_ubicacion', 'cole_mcpio_ubicacion', 'estu_depto_reside', 'estu_nacionalidad'] as $field) {
                if (is_string($academicContext[$field] ?? null)) {
                    $academicContext[$field] = Str::upper(Str::ascii(trim($academicContext[$field])));
                }
            }

            $request->merge(['academic_context' => $academicContext]);
        }

        $schoolDepartment = $request->input('academic_context.cole_depto_ubicacion');
        $schoolMunicipalities = is_string($schoolDepartment)
            ? array_keys($municipalitiesByDepartment[$schoolDepartment] ?? [])
            : [];
        $validated = $request->validate([
            'answers' => ['required', 'array:'.$keys, 'size:'.$questionCount],
            'answers.*' => ['required', 'integer', 'between:1,5'],
            'academic_context' => ['required', 'array:periodo,cole_area_ubicacion,cole_bilingue,cole_depto_ubicacion,cole_genero,cole_mcpio_ubicacion,cole_sede_principal,estu_depto_reside,estu_nacionalidad'],
            'academic_context.periodo' => ['required', 'integer', 'between:20000,20999'],
            'academic_context.cole_area_ubicacion' => ['required', 'string', 'in:RURAL,URBANA'],
            'academic_context.cole_bilingue' => ['required', 'string', 'in:N,S'],
            'academic_context.cole_depto_ubicacion' => ['required', 'string', Rule::in(array_keys($departments))],
            'academic_context.cole_genero' => ['required', 'string', 'in:FEMENINO,MASCULINO,MIXTO'],
            'academic_context.cole_mcpio_ubicacion' => ['required', 'string', Rule::in($schoolMunicipalities)],
            'academic_context.cole_sede_principal' => ['required', 'string', 'in:N,S'],
            'academic_context.estu_depto_reside' => ['required', 'string', Rule::in(array_keys($departments))],
            'academic_context.estu_nacionalidad' => ['required', 'string', Rule::in(['COLOMBIA'])],
            'academic' => ['nullable', 'array:mathematics,natural_sciences'],
            'academic.mathematics' => ['nullable', 'integer', 'between:0,100'],
            'academic.natural_sciences' => ['nullable', 'integer', 'between:0,100'],
            'career_interest' => ['required', 'string', 'in:'.implode(',', array_keys($recommendations->careerChoices()))],
        ], [
            'answers.required' => "Responde las {$questionCount} afirmaciones para calcular tu perfil.",
            'answers.size' => "Responde las {$questionCount} afirmaciones para calcular tu perfil.",
            'answers.*.between' => 'Elige un valor entre 1 y 5.',
            'academic.*.between' => 'Escribe un puntaje entre 0 y 100.',
            'career_interest.required' => 'Selecciona una carrera para explorar.',
        ]);

        $scores = $recommendations->score($validated['answers']);
        $profile = $recommendations->profile($scores);
        $academicScores = collect($validated['academic'] ?? [])
            ->filter(static fn (mixed $score): bool => $score !== null)
            ->map(static fn (int|string $score): int => (int) $score)
            ->all();
        $academicContext = $validated['academic_context'];

        foreach (array_keys($academicContext) as $field) {
            if (is_string($academicContext[$field])) {
                $academicContext[$field] = Str::upper(Str::ascii(trim($academicContext[$field])));
            }
        }

        $predictions = $academicPredictions->predict($academicContext, $validated['answers']);

        $assessment = $request->user()->assessments()->create([
            'answers' => $validated['answers'],
            'riasec_scores' => $scores,
            'academic_scores' => $academicScores === [] ? null : $academicScores,
            'academic_context' => $academicContext,
            'academic_predictions' => $predictions['scores'],
            'riasec_prediction' => $predictions['riasec_prediction'],
            'questionnaire_version' => VocationalRecommendationService::QUESTIONNAIRE_VERSION,
            'result_code' => $profile['code'],
            'career_interest' => $validated['career_interest'],
            'completed_at' => now(),
        ]);

        return redirect()->route('assessments.show', $assessment)
            ->with('status', 'Tu perfil vocacional quedó guardado.');
    }

    public function show(
        Request $request,
        VocationalAssessment $assessment,
        VocationalRecommendationService $recommendations,
        AcademicBenchmark $benchmark,
    ): View {
        $assessment = $request->user()->assessments()->findOrFail($assessment->id);

        return view('assessments.show', [
            'assessment' => $assessment,
            'profileLabel' => $recommendations->profileLabel($assessment->result_code),
            'recommendations' => $recommendations->recommendations(
                $assessment->riasec_scores,
                $assessment->answers ?? [],
                array_merge($assessment->academic_predictions ?? [], $assessment->academic_scores ?? []),
            ),
            'stemInterestScores' => $recommendations->stemInterestScores($assessment->answers ?? []),
            'stemInterestGroups' => $recommendations->stemInterestGroups(),
            'hasStemInterestAnswers' => $recommendations->hasStemInterestAnswers($assessment->answers ?? []),
            'careerInterest' => $recommendations->careerInterestLabel($assessment->career_interest),
            'dimensionLabels' => collect($recommendations->questionGroups())
                ->mapWithKeys(static fn (array $group, string $code): array => [$code => $group['label']])
                ->all(),
            'benchmark' => $benchmark->summary(),
        ]);
    }
}
