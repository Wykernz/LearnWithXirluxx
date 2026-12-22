<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ExercisePassed;
use App\Events\LessonCompleted;
use App\Events\LessonReviewed;
use App\Events\QuizPassed;
use App\Services\Gamification\AchievementService;
use App\Services\Gamification\DailyMissionService;
use App\Services\Gamification\StreakService;
use App\Services\Gamification\XpService;

class GamificationEventSubscriber
{
    public function __construct(
        private readonly XpService $xpService,
        private readonly StreakService $streakService,
        private readonly DailyMissionService $dailyMissionService,
        private readonly AchievementService $achievementService,
    ) {}

    public function handleLessonCompleted(LessonCompleted $event): void
    {
        $xp = (int) config('codequest.xp.lesson_completed', 50);

        $awarded = $this->xpService->award(
            $event->user,
            "lesson_completed:{$event->lesson->id}:user:{$event->user->id}",
            'lesson_completed',
            $event->lesson->id,
            $xp,
            "Completed lesson: {$event->lesson->title}"
        );

        $this->streakService->recordActivity($event->user);

        if ($awarded !== null) {
            $this->dailyMissionService->recordAction($event->user, 'lesson_completed');
        }

        $this->achievementService->evaluateForUser($event->user);
    }

    public function handleLessonReviewed(LessonReviewed $event): void
    {
        $this->streakService->recordActivity($event->user);
        $this->dailyMissionService->recordAction($event->user, 'lesson_reviewed');
        $this->achievementService->evaluateForUser($event->user);
    }

    public function handleExercisePassed(ExercisePassed $event): void
    {
        $xp = $event->exercise->xp_reward > 0
            ? $event->exercise->xp_reward
            : (int) config('codequest.xp.exercise_passed', 25);

        $awarded = $this->xpService->award(
            $event->user,
            "exercise_passed:{$event->exercise->id}:user:{$event->user->id}",
            'exercise_passed',
            $event->exercise->id,
            $xp,
            "Solved exercise: {$event->exercise->title}"
        );

        $this->streakService->recordActivity($event->user);

        if ($awarded !== null) {
            $this->dailyMissionService->recordAction($event->user, 'exercise_passed');
        }

        $this->achievementService->evaluateForUser($event->user);
    }

    public function handleQuizPassed(QuizPassed $event): void
    {
        $xp = $event->quiz->xp_reward > 0
            ? $event->quiz->xp_reward
            : (int) config('codequest.xp.quiz_passed', 60);

        $awarded = $this->xpService->award(
            $event->user,
            "quiz_passed:{$event->quiz->id}:user:{$event->user->id}",
            'quiz_passed',
            $event->quiz->id,
            $xp,
            "Passed quiz: {$event->quiz->title}"
        );

        $this->streakService->recordActivity($event->user);

        if ($awarded !== null) {
            $this->dailyMissionService->recordAction($event->user, 'quiz_passed');
        }

        $this->achievementService->evaluateForUser($event->user);
    }
}
