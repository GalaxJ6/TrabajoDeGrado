<?php

namespace App\Http\Controllers;

use App\Models\VocationalAssessment;
use App\Services\AcademicBenchmark;
use App\Services\VocationalRecommendationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            'recommendations' => $assessment ? $recommendations->recommendations($assessment->riasec_scores) : [],
            'benchmark' => $benchmark->summary(),
        ]);
    }

    public function create(VocationalRecommendationService $recommendations): View
    {
        return view('assessments.create', [
            'questionGroups' => $recommendations->questionGroups(),
            'careerChoices' => $recommendations->careerChoices(),
        ]);
    }

    public function store(Request $request, VocationalRecommendationService $recommendations): RedirectResponse
    {
        $keys = implode(',', range(1, 24));
        $validated = $request->validate([
            'answers' => ['required', 'array:'.$keys, 'size:24'],
            'answers.*' => ['required', 'integer', 'between:1,5'],
            'academic' => ['nullable', 'array:mathematics,natural_sciences'],
            'academic.mathematics' => ['nullable', 'integer', 'between:0,100'],
            'academic.natural_sciences' => ['nullable', 'integer', 'between:0,100'],
            'career_interest' => ['required', 'string', 'in:'.implode(',', array_keys($recommendations->careerChoices()))],
        ], [
            'answers.required' => 'Responde las 24 afirmaciones para calcular tu perfil.',
            'answers.size' => 'Responde las 24 afirmaciones para calcular tu perfil.',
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

        $assessment = $request->user()->assessments()->create([
            'answers' => $validated['answers'],
            'riasec_scores' => $scores,
            'academic_scores' => $academicScores === [] ? null : $academicScores,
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
            'recommendations' => $recommendations->recommendations($assessment->riasec_scores),
            'careerInterest' => $recommendations->careerChoices()[$assessment->career_interest] ?? 'Sin especificar',
            'dimensionLabels' => collect($recommendations->questionGroups())
                ->mapWithKeys(static fn (array $group, string $code): array => [$code => $group['label']])
                ->all(),
            'benchmark' => $benchmark->summary(),
        ]);
    }
}
