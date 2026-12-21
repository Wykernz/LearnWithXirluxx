<?php

declare(strict_types=1);

namespace App\Services\Learning;

use App\Enums\LessonProgressStatus;
use App\Models\Lesson;
use App\Models\User;
use App\Models\UserLessonProgress;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PrerequisiteService
{
    /**
     * Return all lesson IDs completed by the given user.
     *
     * @return list<int>
     */
    public function completedLessonIdsFor(User $user): array
    {
        return UserLessonProgress::query()
            ->where('user_id', $user->id)
            ->where('status', LessonProgressStatus::Completed->value)
            ->pluck('lesson_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * Return published prerequisites that the learner has not completed yet.
     *
     * @param  list<int>|null  $completedIds  Optional preloaded IDs to avoid N+1 queries.
     * @return Collection<int, Lesson>
     */
    public function missingPrerequisites(User $user, Lesson $lesson, ?array $completedIds = null): Collection
    {
        $completedLookup = array_flip($completedIds ?? $this->completedLessonIdsFor($user));

        $prerequisites = $lesson->relationLoaded('prerequisites')
            ? $lesson->prerequisites
            : $lesson->prerequisites()->where('is_published', true)->get();

        return $prerequisites
            ->filter(fn (Lesson $prereq): bool => $prereq->is_published && ! isset($completedLookup[$prereq->id]))
            ->values();
    }

    public function canAccessLesson(User $user, Lesson $lesson, ?array $completedIds = null): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $lesson->is_published) {
            return false;
        }

        return $this->missingPrerequisites($user, $lesson, $completedIds)->isEmpty();
    }

    /**
     * Detect whether adding ($lesson requires $candidatePrerequisite) would create a cycle.
     * A cycle happens if $lesson is already an ancestor prerequisite of $candidatePrerequisite.
     */
    public function wouldCreateCycle(Lesson $lesson, Lesson $candidatePrerequisite): bool
    {
        if ($lesson->id === $candidatePrerequisite->id) {
            return true;
        }

        $edges = DB::table('lesson_prerequisites')
            ->select(['lesson_id', 'prerequisite_lesson_id'])
            ->get()
            ->groupBy('lesson_id')
            ->map(fn ($rows): array => $rows->pluck('prerequisite_lesson_id')->map(fn ($id): int => (int) $id)->all())
            ->all();

        $visited = [];
        $queue = [$candidatePrerequisite->id];

        while ($queue !== []) {
            $current = array_shift($queue);

            if ($current === $lesson->id) {
                return true;
            }

            if (isset($visited[$current])) {
                continue;
            }

            $visited[$current] = true;

            foreach ($edges[$current] ?? [] as $prereqId) {
                if (! isset($visited[$prereqId])) {
                    $queue[] = $prereqId;
                }
            }
        }

        return false;
    }
}
