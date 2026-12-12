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
            ->select(['id', 'user_id', 'career_interest', 'result_code', 'riasec_prediction'])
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
        $phaseFourAssessments = $assessments->whereIn('user_id', $this->simulatedStudentIds());
        $genderAnalysis = $phaseFourAssessments
            ->groupBy(fn (VocationalAssessment $assessment): string => $assessment->user->gender)
            ->map(function ($group, string $gender): array {
                $participants = $group->count();
                $stemParticipants = $group->filter(
                    fn (VocationalAssessment $assessment): bool => ($assessment->riasec_prediction['label'] ?? null) === 'STEM'
                )->count();

                return [
                    'gender' => $gender,
                    'participants' => $participants,
                    'stem_participants' => $stemParticipants,
                    'stem_percentage' => $participants === 0 ? 0 : round(($stemParticipants / $participants) * 100, 1),
                    'average_stem_probability' => round((float) $group->avg(
                        fn (VocationalAssessment $assessment): float => (float) ($assessment->riasec_prediction['stem_probability'] ?? 0)
                    ), 3),
                ];
            })
            ->sortByDesc('stem_percentage');
        $genderStemGap = $genderAnalysis->count() >= 2
            ? round(abs(
                (($genderAnalysis->first()['stem_participants'] / $genderAnalysis->first()['participants']) * 100)
                - (($genderAnalysis->last()['stem_participants'] / $genderAnalysis->last()['participants']) * 100)
            ), 1)
            : null;
        $genderAffinityCharts = collect(['STEM' => 'stem', 'NO STEM' => 'non_stem'])
            ->map(function (string $key, string $label) use ($phaseFourAssessments): array {
                $group = $phaseFourAssessments->filter(
                    fn (VocationalAssessment $assessment): bool => ($assessment->riasec_prediction['label'] ?? null) === $label
                );
                $total = $group->count();
                $women = $group->filter(
                    fn (VocationalAssessment $assessment): bool => $assessment->user->gender === 'mujer'
                )->count();
                $men = $group->filter(
                    fn (VocationalAssessment $assessment): bool => $assessment->user->gender === 'hombre'
                )->count();

                return [
                    'label' => $label,
                    'total' => $total,
                    'women' => $women,
                    'men' => $men,
                    'women_percentage' => $total === 0 ? 0 : round(($women / $total) * 100, 1),
                    'men_percentage' => $total === 0 ? 0 : round(($men / $total) * 100, 1),
                ];
            });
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
            'genderAnalysis' => $genderAnalysis,
            'genderStemGap' => $genderStemGap,
            'genderAffinityCharts' => $genderAffinityCharts,
            'careerCounts' => $assessments->countBy('career_interest')->sortDesc(),
            'profileCounts' => $profileCounts,
            'benchmark' => $benchmark->summary(),
            'modelMetrics' => is_array($modelMetrics) ? $modelMetrics : null,
            'riasecMetrics' => is_array($riasecMetrics) ? $riasecMetrics : null,
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function simulatedStudentIds(): array
    {
        return [
            '1019456827', '1023457198', '1038674215', '1042981653', '1057163924',
            '1064328571', '1078942516', '1085730249', '1092386741', '1104857326',
            '1116728493', '1123985417', '1137459268', '1142865739', '1156392847',
            '1168247531', '1174936825', '1182574913', '1198643725', '1205397184',
            '1217483962', '1226831574', '1231958476', '1247693821', '1254381976',
            '1268915743', '1273569248', '1286743195', '1292437685', '1305874921',
            '1317694283', '1324958176',
        ];
    }
}
