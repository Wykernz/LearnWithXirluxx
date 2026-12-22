<?php

declare(strict_types=1);

namespace App\Services\Projects;

use App\Enums\LessonProgressStatus;
use App\Models\ExerciseAttempt;
use App\Models\JobReadinessAssessment;
use App\Models\JobReadinessDomain;
use App\Models\ProjectSubmission;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Models\UserLessonProgress;
use App\Models\UserMilestoneProgress;

class JobReadinessService
{
    /**
     * Canonical GitHub hygiene checklist items taught to junior developers.
     *
     * @return array<string, string>
     */
    public static function githubChecklistItems(): array
    {
        return [
            'clean_commits' => 'Write clear, atomic Git commits with descriptive messages (no "fix stuff" dumps)',
            'feature_branches' => 'Develop features on dedicated branches and merge via Pull Requests',
            'readme_docs' => 'Include a professional README with setup steps, architecture overview, and screenshots',
            'env_safety' => 'Never commit .env secrets or vendor/node_modules (maintain a clean .gitignore and .env.example)',
            'automated_tests' => 'Run automated tests before pushing and document how reviewers can run them',
            'live_demo' => 'Pin top 3 portfolio projects on GitHub with live links or walkthroughs',
        ];
    }

    /**
     * Compute an honest, evidence-based Job-Readiness evaluation across all 12 domains.
     * Learners are NEVER marked job-ready from reading lessons alone.
     *
     * @param  array<string, bool>  $githubChecklist
     * @return array{
     *     domain_scores: list<array{slug: string, name: string, score: int, status: string, gap: ?string}>,
     *     overall_score: int,
     *     is_job_ready: bool,
     *     skill_gaps: list<string>,
     *     evidence: array<string, int>
     * }
     */
    public function evaluate(User $user, array $githubChecklist = []): array
    {
        $lessonsCompleted = UserLessonProgress::query()
            ->where('user_id', $user->id)
            ->where('status', LessonProgressStatus::Completed->value)
            ->count();

        $exercisesPassed = ExerciseAttempt::query()
            ->where('user_id', $user->id)
            ->where('is_correct', true)
            ->distinct('exercise_id')
            ->count('exercise_id');

        $quizzesPassed = QuizAttempt::query()
            ->where('user_id', $user->id)
            ->where('passed', true)
            ->distinct('quiz_id')
            ->count('quiz_id');

        $submissions = ProjectSubmission::query()
            ->where('user_id', $user->id)
            ->with('project')
            ->get();

        $submittedProjectsCount = $submissions->count();
        $approvedProjectsCount = $submissions->where('status', 'approved')->count();
        $projectsWithTests = $submissions->where('tests_included', true)->count();
        $projectsWithReadme = $submissions->where('readme_verified', true)->count();
        $projectsWithLiveUrl = $submissions->filter(fn (ProjectSubmission $s): bool => filled($s->live_url))->count();
        $intermediateOrAdvancedProjects = $submissions
            ->filter(fn (ProjectSubmission $s): bool => in_array($s->project?->difficulty, ['intermediate', 'advanced'], true))
            ->count();

        $milestonesCompleted = UserMilestoneProgress::query()
            ->where('user_id', $user->id)
            ->count();

        $checkedGithubCount = count(array_filter($githubChecklist));
        $totalGithubItems = count(self::githubChecklistItems());
        $githubPct = $totalGithubItems > 0 ? (int) round(($checkedGithubCount / $totalGithubItems) * 100) : 0;

        $rawScores = [
            'programming-fundamentals' => min(100, ($lessonsCompleted * 20) + ($exercisesPassed * 10)),
            'framework-knowledge' => min(100, ($quizzesPassed * 45) + ($submittedProjectsCount * 30)),
            'database-knowledge' => min(100, ($quizzesPassed * 35) + ($submittedProjectsCount * 35) + ($milestonesCompleted * 5)),
            'api-development' => min(100, ($intermediateOrAdvancedProjects * 60) + ($milestonesCompleted * 10)),
            'authentication-security' => min(100, ($intermediateOrAdvancedProjects * 55) + ($quizzesPassed * 25) + ($projectsWithTests * 20)),
            'git-github' => min(100, (int) round($githubPct * 0.6) + ($submittedProjectsCount * 25)),
            'debugging' => min(100, ($exercisesPassed * 22) + ($milestonesCompleted * 8)),
            'testing' => min(100, ($projectsWithTests * 60) + ($quizzesPassed * 25)),
            'problem-solving' => min(100, ($exercisesPassed * 20) + ($milestonesCompleted * 10) + ($submittedProjectsCount * 15)),
            'project-development' => min(100, ($submittedProjectsCount * 40) + ($approvedProjectsCount * 25) + ($milestonesCompleted * 8)),
            'deployment' => min(100, ($projectsWithLiveUrl * 70) + ($submittedProjectsCount * 15)),
            'technical-communication' => min(100, ($projectsWithReadme * 55) + (int) round($githubPct * 0.45)),
        ];

        $domains = JobReadinessDomain::query()->orderBy('sort_order')->get();
        $domainScores = [];
        $skillGaps = [];
        $weightedSum = 0;
        $totalWeight = 0;

        foreach ($domains as $domain) {
            $score = $rawScores[$domain->slug] ?? 0;
            $weightedSum += $score * $domain->weight;
            $totalWeight += $domain->weight;

            $status = match (true) {
                $score >= 80 => 'strong',
                $score >= 50 => 'developing',
                default => 'gap',
            };

            $gap = $score < 70
                ? $this->recommendationFor($domain->slug)
                : null;

            if ($gap !== null) {
                $skillGaps[] = "{$domain->name} ({$score}%): {$gap}";
            }

            $domainScores[] = [
                'slug' => $domain->slug,
                'name' => $domain->name,
                'score' => $score,
                'status' => $status,
                'gap' => $gap,
            ];
        }

        $overallScore = $totalWeight > 0 ? (int) round($weightedSum / $totalWeight) : 0;

        // Honest gate: never label someone job-ready from lessons alone.
        $meetsPracticalGate = $overallScore >= 80
            && $intermediateOrAdvancedProjects >= 1
            && $projectsWithTests >= 1
            && $projectsWithReadme >= 1
            && $quizzesPassed >= 1
            && $exercisesPassed >= 3;

        if (! $meetsPracticalGate && $intermediateOrAdvancedProjects < 1) {
            array_unshift($skillGaps, 'Practical Project Evidence Required: Complete and submit at least one Intermediate or Advanced real-world project with tests and a verified README.');
        }

        return [
            'domain_scores' => $domainScores,
            'overall_score' => $overallScore,
            'is_job_ready' => $meetsPracticalGate,
            'skill_gaps' => array_values(array_unique($skillGaps)),
            'evidence' => [
                'lessons_completed' => $lessonsCompleted,
                'exercises_passed' => $exercisesPassed,
                'quizzes_passed' => $quizzesPassed,
                'projects_submitted' => $submittedProjectsCount,
                'milestones_completed' => $milestonesCompleted,
            ],
        ];
    }

    /**
     * Persist a timestamped Job-Readiness Assessment snapshot for the learner.
     *
     * @param  array<string, bool>  $githubChecklist
     */
    public function recordAssessment(User $user, array $githubChecklist = []): JobReadinessAssessment
    {
        $evaluation = $this->evaluate($user, $githubChecklist);
        $activePath = $user->activeLearningPath();

        return JobReadinessAssessment::query()->create([
            'user_id' => $user->id,
            'learning_path_id' => $activePath?->id,
            'domain_scores' => $evaluation['domain_scores'],
            'overall_score' => $evaluation['overall_score'],
            'is_job_ready' => $evaluation['is_job_ready'],
            'skill_gaps' => $evaluation['skill_gaps'],
            'github_checklist' => $githubChecklist,
            'assessed_at' => now(),
        ]);
    }

    private function recommendationFor(string $domainSlug): string
    {
        return match ($domainSlug) {
            'programming-fundamentals' => 'Complete core Level 1–2 lessons and solve at least 4 beginner exercises.',
            'framework-knowledge' => 'Pass module assessments and build a framework-backed CRUD application.',
            'database-knowledge' => 'Design normalized migrations, foreign keys, and indexes inside a submitted project.',
            'api-development' => 'Build and submit an Intermediate or Advanced project exposing validated REST endpoints.',
            'authentication-security' => 'Implement login, policies/authorization, and validation in a real-world project.',
            'git-github' => 'Complete the GitHub Hygiene Checklist and link clean public repositories.',
            'debugging' => 'Solve debugging/find-the-error exercises and practice reading stack traces calmly.',
            'testing' => 'Add automated feature/unit tests to your submitted project and check "Tests Included".',
            'problem-solving' => 'Work through guided and independent coding exercises without skipping hints.',
            'project-development' => 'Complete project milestones and submit at least one full application.',
            'deployment' => 'Deploy a project to a live URL and verify production environment variables.',
            'technical-communication' => 'Write a clear portfolio README explaining problem, architecture, and trade-offs.',
            default => 'Continue building practical evidence through projects and assessments.',
        };
    }
}
