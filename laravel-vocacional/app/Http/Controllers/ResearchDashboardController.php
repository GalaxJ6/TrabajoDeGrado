<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\VocationalAssessment;
use App\Services\AcademicBenchmark;
use App\Services\VocationalRecommendationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ResearchDashboardController extends Controller
{
    public function index(
        Request $request,
        VocationalRecommendationService $recommendations,
        AcademicBenchmark $benchmark,
    ): View {
        $careerChoices = $recommendations->careerChoices();
        $filters = $request->validate([
            'gender' => ['nullable', 'in:mujer,hombre,prefiero_no_decir'],
            'career' => ['nullable', Rule::in(array_keys($careerChoices))],
        ]);
        $latestAssessments = VocationalAssessment::query()
            ->selectRaw('MAX(id)')
            ->groupBy('user_id');

        $query = VocationalAssessment::query()
            ->select(['id', 'user_id', 'career_interest', 'result_code'])
            ->with('user:id,gender')
            ->whereIn('id', $latestAssessments)
            ->whereNotNull('career_interest')
            ->when($filters['gender'] ?? null, function ($query, string $gender): void {
                $query->whereHas('user', fn ($userQuery) => $userQuery->where('gender', $gender));
            })
            ->when($filters['career'] ?? null, fn ($query, string $career) => $query->where('career_interest', $career));

        $assessments = $query->get();
        $participantCount = $assessments->count();
        $profileCounts = $assessments->countBy('result_code')
            ->mapWithKeys(fn (int $count, string $code): array => [$recommendations->profileLabel($code) => $count])
            ->sortDesc();
        $modelMetrics = null;
        $riasecMetrics = null;

        if (Storage::disk('local')->exists('ml/model_metrics.json')) {
            $modelMetrics = json_decode(Storage::disk('local')->get('ml/model_metrics.json'), true);
        }
        if (Storage::disk('local')->exists('ml/riasec_classifier_metrics.json')) {
            $riasecMetrics = json_decode(Storage::disk('local')->get('ml/riasec_classifier_metrics.json'), true);
        }

        return view('research.index', [
            'registeredCount' => User::count(),
            'participantCount' => $participantCount,
            'filters' => $filters,
            'careerChoices' => $careerChoices,
            'careerLabels' => $recommendations->careerLabels(),
            'genderCounts' => $assessments->countBy(fn (VocationalAssessment $assessment): string => $assessment->user->gender)->sortDesc(),
            'careerCounts' => $assessments->countBy('career_interest')->sortDesc(),
            'profileCounts' => $profileCounts,
            'benchmark' => $benchmark->summary(),
            'modelMetrics' => is_array($modelMetrics) ? $modelMetrics : null,
            'riasecMetrics' => is_array($riasecMetrics) ? $riasecMetrics : null,
        ]);
    }
}
