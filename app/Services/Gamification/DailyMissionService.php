<?php

declare(strict_types=1);

namespace App\Services\Gamification;

use App\Models\DailyMission;
use App\Models\User;
use App\Models\UserMission;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DailyMissionService
{
    public function __construct(
        private readonly XpService $xpService,
    ) {}

    /**
     * Ensure today's active missions exist for the learner (using their local timezone).
     *
     * @return Collection<int, UserMission>
     */
    public function getOrCreateTodayMissions(User $user): Collection
    {
        $today = $this->localDateFor($user);
        $activeMissions = DailyMission::query()->where('is_active', true)->orderBy('id')->get();

        $existingMissionIds = UserMission::query()
            ->where('user_id', $user->id)
            ->whereDate('mission_date', $today)
            ->pluck('daily_mission_id')
            ->flip();

        foreach ($activeMissions as $mission) {
            if ($existingMissionIds->has($mission->id)) {
                continue;
            }

            UserMission::query()->create([
                'user_id' => $user->id,
                'daily_mission_id' => $mission->id,
                'mission_date' => $today,
                'progress_count' => 0,
                'completed_at' => null,
            ]);
        }

        return UserMission::query()
            ->where('user_id', $user->id)
            ->whereDate('mission_date', $today)
            ->with('dailyMission')
            ->orderBy('daily_mission_id')
            ->get();
    }

    /**
     * Advance any active mission matching the action type and award idempotent XP when completed.
     *
     * @return Collection<int, UserMission>
     */
    public function recordAction(User $user, string $actionType): Collection
    {
        $today = $this->localDateFor($user);
        $this->getOrCreateTodayMissions($user);

        $newlyCompleted = collect();

        DB::transaction(function () use ($user, $actionType, $today, &$newlyCompleted): void {
            $missions = UserMission::query()
                ->where('user_id', $user->id)
                ->whereDate('mission_date', $today)
                ->whereNull('completed_at')
                ->whereHas('dailyMission', fn ($q) => $q->where('action_type', $actionType)->where('is_active', true))
                ->with('dailyMission')
                ->lockForUpdate()
                ->get();

            foreach ($missions as $userMission) {
                $target = $userMission->dailyMission->target_count;
                $nextProgress = min($target, $userMission->progress_count + 1);

                $userMission->progress_count = $nextProgress;

                if ($nextProgress >= $target) {
                    $userMission->completed_at = now();
                    $newlyCompleted->push($userMission);
                }

                $userMission->save();
            }
        });

        foreach ($newlyCompleted as $completed) {
            $mission = $completed->dailyMission;
            $this->xpService->award(
                $user,
                "daily_mission:{$mission->id}:date:{$today}:user:{$user->id}",
                'daily_mission',
                $mission->id,
                $mission->xp_reward,
                "Completed daily mission: {$mission->title}"
            );
        }

        return $newlyCompleted;
    }

    private function localDateFor(User $user): string
    {
        return Carbon::now($user->timezone ?: 'UTC')->toDateString();
    }
}
