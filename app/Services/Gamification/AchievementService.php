<?php

declare(strict_types=1);

namespace App\Services\Gamification;

use App\Enums\LessonProgressStatus;
use App\Models\Achievement;
use App\Models\ExerciseAttempt;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Models\UserAchievement;
use App\Models\UserLessonProgress;
use App\Models\UserStreak;
use Illuminate\Support\Collection;

class AchievementService
{
    public function __construct(
        private readonly XpService $xpService,
    ) {}

    /**
     * Evaluate all published achievements against real learner metrics and unlock newly earned badges.
     *
     * @return Collection<int, Achievement>
     */
    public function evaluateForUser(User $user): Collection
    {
        $alreadyUnlockedIds = UserAchievement::query()
            ->where('user_id', $user->id)
            ->pluck('achievement_id')
            ->all();

        $candidates = Achievement::query()
            ->where('is_published', true)
            ->when($alreadyUnlockedIds !== [], fn ($q) => $q->whereNotIn('id', $alreadyUnlockedIds))
            ->orderBy('sort_order')
            ->get();

        if ($candidates->isEmpty()) {
            return collect();
        }

        $metrics = $this->metricsForUser($user);
        $unlockedNow = collect();

        foreach ($candidates as $achievement) {
            $currentValue = $metrics[$achievement->criteria_type] ?? 0;

            if ($currentValue < $achievement->criteria_target) {
                continue;
            }

            $record = UserAchievement::query()->firstOrCreate(
                [
                    'user_id' => $user->id,
                    'achievement_id' => $achievement->id,
                ],
                [
                    'unlocked_at' => now(),
                ]
            );

            if ($record->wasRecentlyCreated) {
                $unlockedNow->push($achievement);

                if ($achievement->xp_bonus > 0) {
                    $this->xpService->award(
                        $user,
                        "achievement:{$achievement->id}:user:{$user->id}",
                        'achievement',
                        $achievement->id,
                        $achievement->xp_bonus,
                        "Unlocked achievement: {$achievement->title}"
                    );
                }
            }
        }

        return $unlockedNow;
    }

    /**
     * @return array<string, int>
     */
    private function metricsForUser(User $user): array
    {
        $lessonsCompleted = UserLessonProgress::query()
            ->where('user_id', $user->id)
            ->where('status', LessonProgressStatus::Completed->value)
            ->count();

        $reviewsCompleted = (int) UserLessonProgress::query()
            ->where('user_id', $user->id)
            ->sum('review_count');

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

        $streak = UserStreak::query()->where('user_id', $user->id)->first();
        $freshUser = $user->fresh();

        return [
            'lessons_completed' => $lessonsCompleted,
            'exercises_passed' => $exercisesPassed,
            'quizzes_passed' => $quizzesPassed,
            'reviews_completed' => $reviewsCompleted,
            'streak_days' => max($streak?->current_streak ?? 0, $streak?->longest_streak ?? 0),
            'xp_total' => $freshUser?->total_xp ?? $user->total_xp,
        ];
    }
}
