<?php

declare(strict_types=1);

namespace App\Services\Projects;

use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\ProjectSubmission;
use App\Models\User;
use App\Models\UserMilestoneProgress;
use App\Services\Gamification\AchievementService;
use App\Services\Gamification\StreakService;
use App\Services\Gamification\XpService;
use Illuminate\Support\Facades\DB;

class ProjectProgressService
{
    public function __construct(
        private readonly XpService $xpService,
        private readonly StreakService $streakService,
        private readonly AchievementService $achievementService,
    ) {}

    /**
     * Toggle a project milestone completion for the learner.
     * Returns true if now completed, false if unchecked.
     */
    public function toggleMilestone(User $user, ProjectMilestone $milestone): bool
    {
        $existing = UserMilestoneProgress::query()
            ->where('user_id', $user->id)
            ->where('project_milestone_id', $milestone->id)
            ->first();

        if ($existing) {
            $existing->delete();

            return false;
        }

        UserMilestoneProgress::query()->create([
            'user_id' => $user->id,
            'project_milestone_id' => $milestone->id,
            'completed_at' => now(),
        ]);

        $this->streakService->recordActivity($user);

        return true;
    }

    /**
     * Save or update a learner's real-world project submission and award idempotent XP.
     *
     * @param  array{
     *     repository_url: string,
     *     live_url?: ?string,
     *     summary_md: string,
     *     readme_verified: bool,
     *     tests_included: bool
     * }  $data
     */
    public function saveSubmission(User $user, Project $project, array $data): ProjectSubmission
    {
        $submission = DB::transaction(function () use ($user, $project, $data): ProjectSubmission {
            $submission = ProjectSubmission::query()->firstOrNew([
                'user_id' => $user->id,
                'project_id' => $project->id,
            ]);

            $submission->fill([
                'repository_url' => $data['repository_url'],
                'live_url' => $data['live_url'] ?? null,
                'summary_md' => $data['summary_md'],
                'readme_verified' => $data['readme_verified'],
                'tests_included' => $data['tests_included'],
                'status' => $submission->status === 'approved' ? 'approved' : 'submitted',
                'submitted_at' => $submission->submitted_at ?? now(),
            ])->save();

            return $submission;
        });

        $this->xpService->award(
            $user,
            "project_submitted:{$project->id}:user:{$user->id}",
            'project_submitted',
            $project->id,
            max(50, $project->xp_reward),
            "Submitted real-world project: {$project->title}"
        );

        $this->streakService->recordActivity($user);
        $this->achievementService->evaluateForUser($user);

        return $submission;
    }
}
