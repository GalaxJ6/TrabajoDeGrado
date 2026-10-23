<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\VocationalRecommendationService;
use Illuminate\Contracts\View\View;

class StudentController extends Controller
{
    public function index(): View
    {
        return view('admin.students.index', [
            'students' => User::query()
                ->where('is_admin', false)
                ->withCount('assessments')
                ->orderBy('name')
                ->paginate(25),
        ]);
    }

    public function show(User $student, VocationalRecommendationService $recommendations): View
    {
        abort_if($student->is_admin, 404);

        $questionLabels = collect($recommendations->questionGroups())
            ->flatMap(static fn (array $group): array => $group['questions'])
            ->mapWithKeys(static fn (array $question): array => [$question['id'] => $question['text']]);
        $assessments = $student->assessments()->latest('completed_at')->paginate(10);
        $profileLabels = $assessments->getCollection()
            ->pluck('result_code')
            ->unique()
            ->mapWithKeys(fn (string $code): array => [$code => $recommendations->profileLabel($code)]);
        $careerRecommendations = $assessments->getCollection()
            ->mapWithKeys(fn ($assessment): array => [
                $assessment->id => $recommendations->recommendations($assessment->riasec_scores),
            ]);

        return view('admin.students.show', [
            'student' => $student,
            'assessments' => $assessments,
            'careerRecommendations' => $careerRecommendations,
            'careerChoices' => $recommendations->careerChoices(),
            'profileLabels' => $profileLabels,
            'questionLabels' => $questionLabels,
        ]);
    }
}
