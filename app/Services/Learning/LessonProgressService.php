<?php

declare(strict_types=1);

namespace App\Services\Learning;

use App\Enums\LessonProgressStatus;
use App\Events\LessonCompleted;
use App\Events\LessonReviewed;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\User;
use App\Models\UserLearningPath;
use App\Models\UserLessonProgress;
use App\Models\UserModuleProgress;
use Illuminate\Support\Facades\DB;

class LessonProgressService
{
    /**
     * Mark a lesson as started when opened, without ever resetting an already completed lesson.
     */
    public function recordOpen(User $user, Lesson $lesson): UserLessonProgress
    {
        $progress = UserLessonProgress::query()->firstOrNew([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
        ]);

        if (! $progress->exists) {
            $progress->fill([
                'status' => LessonProgressStatus::InProgress,
                'started_at' => now(),
                'review_count' => 0,
            ])->save();

            return $progress;
        }

        if ($progress->status === LessonProgressStatus::Available || $progress->status === LessonProgressStatus::Locked) {
            $progress->fill([
                'status' => LessonProgressStatus::InProgress,
                'started_at' => $progress->started_at ?? now(),
            ])->save();
        }

        return $progress;
    }

    /**
     * Return true when the learner has a recorded mastery failure (<70%) that requires re-teaching before advancing.
     */
    public function requiresMasteryReteach(User $user, Lesson $lesson): bool
    {
        $progress = UserLessonProgress::query()
            ->where('user_id', $user->id)
            ->where('lesson_id', $lesson->id)
            ->first();

        return $progress !== null
            && $progress->mastery_band !== null
            && $progress->mastery_band->requiresReteach();
    }

    /**
     * Mark a lesson as completed idempotently inside a transaction and recalculate module/path progress.
     */
    public function markCompleted(User $user, Lesson $lesson): UserLessonProgress
    {
        return DB::transaction(function () use ($user, $lesson): UserLessonProgress {
            $progress = UserLessonProgress::query()->firstOrNew([
                'user_id' => $user->id,
                'lesson_id' => $lesson->id,
            ]);

            $alreadyCompleted = $progress->exists && $progress->isCompleted();

            $progress->fill([
                'status' => LessonProgressStatus::Completed,
                'started_at' => $progress->started_at ?? now(),
                'completed_at' => $alreadyCompleted ? $progress->completed_at : now(),
            ])->save();

            $lesson->loadMissing('module.roadmapStage');
            $this->recalculateModuleProgress($user, $lesson->module);
            $this->recalculatePathCompletion($user, $lesson->module->roadmapStage->learning_path_id);

            DB::afterCommit(static fn () => LessonCompleted::dispatch($user, $lesson));

            return $progress;
        });
    }

    /**
     * Log an optional review session on a completed lesson without losing completed progress.
     */
    public function recordReview(User $user, Lesson $lesson): UserLessonProgress
    {
        return DB::transaction(function () use ($user, $lesson): UserLessonProgress {
            $progress = UserLessonProgress::query()
                ->where('user_id', $user->id)
                ->where('lesson_id', $lesson->id)
                ->lockForUpdate()
                ->first();

            if (! $progress || ! $progress->isCompleted()) {
                return $this->markCompleted($user, $lesson);
            }

            $progress->forceFill([
                'review_count' => $progress->review_count + 1,
                'last_reviewed_at' => now(),
            ])->save();

            $reviewCount = $progress->review_count;
            DB::afterCommit(static fn () => LessonReviewed::dispatch($user, $lesson, $reviewCount));

            return $progress;
        });
    }

    private function recalculateModuleProgress(User $user, Module $module): void
    {
        $requiredLessonIds = $module->lessons()
            ->where('is_published', true)
            ->where('is_required', true)
            ->pluck('id');

        $totalRequired = $requiredLessonIds->count();

        $completedCount = $totalRequired > 0
            ? UserLessonProgress::query()
                ->where('user_id', $user->id)
                ->whereIn('lesson_id', $requiredLessonIds)
                ->where('status', LessonProgressStatus::Completed->value)
                ->count()
            : 0;

        $percentage = $totalRequired > 0
            ? (int) round(($completedCount / $totalRequired) * 100)
            : 0;

        $moduleProgress = UserModuleProgress::query()->firstOrNew([
            'user_id' => $user->id,
            'module_id' => $module->id,
        ]);

        $moduleProgress->fill([
            'completed_lessons_count' => $completedCount,
            'total_required_lessons_count' => $totalRequired,
            'completion_percentage' => $percentage,
            'completed_at' => ($totalRequired > 0 && $completedCount >= $totalRequired)
                ? ($moduleProgress->completed_at ?? now())
                : null,
        ])->save();
    }

    private function recalculatePathCompletion(User $user, int $learningPathId): void
    {
        $requiredLessonIds = Lesson::query()
            ->join('modules', 'modules.id', '=', 'lessons.module_id')
            ->join('roadmap_stages', 'roadmap_stages.id', '=', 'modules.roadmap_stage_id')
            ->where('roadmap_stages.learning_path_id', $learningPathId)
            ->where('roadmap_stages.is_published', true)
            ->where('modules.is_published', true)
            ->where('lessons.is_published', true)
            ->where('lessons.is_required', true)
            ->pluck('lessons.id');

        if ($requiredLessonIds->isEmpty()) {
            return;
        }

        $completedCount = UserLessonProgress::query()
            ->where('user_id', $user->id)
            ->whereIn('lesson_id', $requiredLessonIds)
            ->where('status', LessonProgressStatus::Completed->value)
            ->count();

        if ($completedCount >= $requiredLessonIds->count()) {
            UserLearningPath::query()
                ->where('user_id', $user->id)
                ->where('learning_path_id', $learningPathId)
                ->whereNull('completed_at')
                ->update(['completed_at' => now()]);
        }
    }
}
