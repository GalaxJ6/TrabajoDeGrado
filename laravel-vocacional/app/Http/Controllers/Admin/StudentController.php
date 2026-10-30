<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\VocationalRecommendationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');

        return view('admin.students.index', [
            'students' => User::query()
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where(function ($query) use ($search): void {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('id', 'like', "%{$search}%");
                    });
                })
                ->withCount('assessments')
                ->orderBy('name')
                ->paginate(25)
                ->withQueryString(),
            'search' => $search,
        ]);
    }

    public function show(User $student, VocationalRecommendationService $recommendations): View
    {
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
