<?php

declare(strict_types=1);

namespace App\Services\Learning;

use App\Enums\LessonProgressStatus;
use App\Models\LearningPath;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\RoadmapStage;
use App\Models\User;
use App\Models\UserLearningPath;
use App\Models\UserLessonProgress;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RoadmapService
{
    public function __construct(
        private readonly PrerequisiteService $prerequisites,
    ) {}

    /**
     * Enroll the learner in a published path and make it their active roadmap.
     * Existing progress on other paths is preserved safely.
     */
    public function enrollUser(User $user, LearningPath $path): UserLearningPath
    {
        return DB::transaction(function () use ($user, $path): UserLearningPath {
            UserLearningPath::query()
                ->where('user_id', $user->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $enrollment = UserLearningPath::query()->firstOrNew([
                'user_id' => $user->id,
                'learning_path_id' => $path->id,
            ]);

            $enrollment->fill([
                'is_active' => true,
                'started_at' => $enrollment->started_at ?? now(),
            ]);
            $enrollment->save();

            return $enrollment;
        });
    }

    /**
     * Load a complete, N+1-free roadmap view model for the learner.
     *
     * @return array{
     *     path: LearningPath,
     *     stages: Collection<int, array<string, mixed>>,
     *     total_required_lessons: int,
     *     completed_required_lessons: int,
     *     total_lessons: int,
     *     completed_lessons: int,
     *     overall_percentage: int,
     *     current_stage_number: int,
     *     current_stage_title: string,
     *     next_lesson: ?Lesson
     * }
     */
    public function getRoadmapForUser(User $user, LearningPath $path): array
    {
        $path->load([
            'stages' => fn ($q) => $q->where('is_published', true)->orderBy('sort_order'),
            'stages.modules' => fn ($q) => $q->where('is_published', true)->orderBy('sort_order'),
            'stages.modules.lessons' => fn ($q) => $q->where('is_published', true)->orderBy('sort_order'),
            'stages.modules.lessons.prerequisites' => fn ($q) => $q->where('is_published', true),
        ]);

        $progressByLessonId = UserLessonProgress::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('lesson_id');

        $completedIds = $progressByLessonId
            ->filter(fn (UserLessonProgress $p): bool => $p->isCompleted())
            ->keys()
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();

        $totalRequired = 0;
        $completedRequired = 0;
        $totalLessons = 0;
        $completedLessons = 0;
        $nextLesson = null;
        $currentStageNumber = 1;
        $currentStageTitle = 'Absolute Beginner';

        $hydratedStages = $path->stages->map(function (RoadmapStage $stage) use (
            $user,
            $progressByLessonId,
            $completedIds,
            &$totalRequired,
            &$completedRequired,
            &$totalLessons,
            &$completedLessons,
            &$nextLesson,
            &$currentStageNumber,
            &$currentStageTitle
        ): array {
            $stageRequired = 0;
            $stageCompletedRequired = 0;

            $hydratedModules = $stage->modules->map(function (Module $module) use (
                $user,
                $progressByLessonId,
                $completedIds,
                $stage,
                &$totalRequired,
                &$completedRequired,
                &$totalLessons,
                &$completedLessons,
                &$stageRequired,
                &$stageCompletedRequired,
                &$nextLesson,
                &$currentStageNumber,
                &$currentStageTitle
            ): array {
                $moduleRequired = 0;
                $moduleCompletedRequired = 0;

                $hydratedLessons = $module->lessons->map(function (Lesson $lesson) use (
                    $user,
                    $progressByLessonId,
                    $completedIds,
                    $stage,
                    &$totalRequired,
                    &$completedRequired,
                    &$totalLessons,
                    &$completedLessons,
                    &$stageRequired,
                    &$stageCompletedRequired,
                    &$moduleRequired,
                    &$moduleCompletedRequired,
                    &$nextLesson,
                    &$currentStageNumber,
                    &$currentStageTitle
                ): array {
                    $totalLessons++;
                    $progress = $progressByLessonId->get($lesson->id);
                    $missingPrereqs = $this->prerequisites->missingPrerequisites($user, $lesson, $completedIds);

                    if ($progress?->isCompleted()) {
                        $status = LessonProgressStatus::Completed;
                        $completedLessons++;
                    } elseif ($missingPrereqs->isNotEmpty() && ! $user->isAdmin()) {
                        $status = LessonProgressStatus::Locked;
                    } elseif ($progress?->status === LessonProgressStatus::InProgress) {
                        $status = LessonProgressStatus::InProgress;
                    } else {
                        $status = LessonProgressStatus::Available;
                    }

                    if ($lesson->is_required) {
                        $totalRequired++;
                        $stageRequired++;
                        $moduleRequired++;

                        if ($status === LessonProgressStatus::Completed) {
                            $completedRequired++;
                            $stageCompletedRequired++;
                            $moduleCompletedRequired++;
                        }
                    }

                    if ($nextLesson === null && in_array($status, [LessonProgressStatus::InProgress, LessonProgressStatus::Available], true)) {
                        $nextLesson = $lesson;
                        $currentStageNumber = $stage->stage_number;
                        $currentStageTitle = $stage->title;
                    }

                    return [
                        'lesson' => $lesson,
                        'status' => $status,
                        'progress' => $progress,
                        'missing_prerequisites' => $missingPrereqs,
                    ];
                });

                $modulePercentage = $moduleRequired > 0
                    ? (int) round(($moduleCompletedRequired / $moduleRequired) * 100)
                    : 0;

                return [
                    'module' => $module,
                    'lessons' => $hydratedLessons,
                    'completed_required' => $moduleCompletedRequired,
                    'total_required' => $moduleRequired,
                    'percentage' => $modulePercentage,
                ];
            });

            $stagePercentage = $stageRequired > 0
                ? (int) round(($stageCompletedRequired / $stageRequired) * 100)
                : 0;

            return [
                'stage' => $stage,
                'modules' => $hydratedModules,
                'completed_required' => $stageCompletedRequired,
                'total_required' => $stageRequired,
                'percentage' => $stagePercentage,
            ];
        });

        $overallPercentage = $totalRequired > 0
            ? (int) round(($completedRequired / $totalRequired) * 100)
            : 0;

        if ($nextLesson === null && $path->stages->isNotEmpty()) {
            $firstStage = $path->stages->first();
            $currentStageNumber = $firstStage->stage_number;
            $currentStageTitle = $firstStage->title;
        }

        return [
            'path' => $path,
            'stages' => $hydratedStages,
            'total_required_lessons' => $totalRequired,
            'completed_required_lessons' => $completedRequired,
            'total_lessons' => $totalLessons,
            'completed_lessons' => $completedLessons,
            'overall_percentage' => $overallPercentage,
            'current_stage_number' => $currentStageNumber,
            'current_stage_title' => $currentStageTitle,
            'next_lesson' => $nextLesson,
        ];
    }

    /**
     * Find the immediately preceding and following published lessons within the same learning path.
     *
     * @return array{previous: ?Lesson, next: ?Lesson}
     */
    public function getNeighborLessons(Lesson $lesson): array
    {
        $lesson->loadMissing('module.roadmapStage');
        $pathId = $lesson->module->roadmapStage->learning_path_id;

        $orderedLessons = Lesson::query()
            ->select('lessons.*')
            ->join('modules', 'modules.id', '=', 'lessons.module_id')
            ->join('roadmap_stages', 'roadmap_stages.id', '=', 'modules.roadmap_stage_id')
            ->where('roadmap_stages.learning_path_id', $pathId)
            ->where('roadmap_stages.is_published', true)
            ->where('modules.is_published', true)
            ->where('lessons.is_published', true)
            ->orderBy('roadmap_stages.sort_order')
            ->orderBy('modules.sort_order')
            ->orderBy('lessons.sort_order')
            ->get()
            ->values();

        $index = $orderedLessons->search(fn (Lesson $item): bool => $item->id === $lesson->id);

        if ($index === false) {
            return ['previous' => null, 'next' => null];
        }

        return [
            'previous' => $index > 0 ? $orderedLessons->get($index - 1) : null,
            'next' => $index < $orderedLessons->count() - 1 ? $orderedLessons->get($index + 1) : null,
        ];
    }
}
