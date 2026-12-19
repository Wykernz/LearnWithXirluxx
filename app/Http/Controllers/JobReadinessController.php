<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\InterviewQuestion;
use App\Models\JobReadinessAssessment;
use App\Models\ProjectSubmission;
use App\Services\Projects\JobReadinessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JobReadinessController extends Controller
{
    public function __construct(
        private readonly JobReadinessService $jobReadiness,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $latestAssessment = JobReadinessAssessment::query()
            ->where('user_id', $user->id)
            ->latest('assessed_at')
            ->first();

        $savedGithubChecklist = $latestAssessment?->github_checklist ?? [];
        $evaluation = $this->jobReadiness->evaluate($user, $savedGithubChecklist);

        $portfolioSubmissions = ProjectSubmission::query()
            ->where('user_id', $user->id)
            ->with('project.learningPath')
            ->latest('submitted_at')
            ->get();

        $selectedCategory = (string) $request->query('category', 'all');
        $allowedCategories = ['all', 'technical', 'coding', 'framework', 'database', 'behavioral'];
        if (! in_array($selectedCategory, $allowedCategories, true)) {
            $selectedCategory = 'all';
        }

        $interviewQuestions = InterviewQuestion::query()
            ->where('is_published', true)
            ->when($selectedCategory !== 'all', fn ($q) => $q->where('category', $selectedCategory))
            ->with('domain')
            ->orderBy('sort_order')
            ->get();

        return view('projects.job-readiness', [
            'user' => $user,
            'evaluation' => $evaluation,
            'latestAssessment' => $latestAssessment,
            'portfolioSubmissions' => $portfolioSubmissions,
            'githubItems' => JobReadinessService::githubChecklistItems(),
            'savedGithubChecklist' => $savedGithubChecklist,
            'interviewQuestions' => $interviewQuestions,
            'selectedCategory' => $selectedCategory,
        ]);
    }

    public function assess(Request $request): RedirectResponse
    {
        $allowedKeys = array_keys(JobReadinessService::githubChecklistItems());
        $submittedChecklist = [];

        foreach ($allowedKeys as $key) {
            $submittedChecklist[$key] = $request->boolean("github.{$key}");
        }

        $assessment = $this->jobReadiness->recordAssessment($request->user(), $submittedChecklist);

        $msg = $assessment->is_job_ready
            ? "Assessment recorded: {$assessment->overall_score}% — Job-Ready criteria met!"
            : "Assessment recorded: {$assessment->overall_score}%. Review your remaining skill gaps below.";

        return redirect()
            ->route('job-readiness.index')
            ->with('status', $msg);
    }
}
