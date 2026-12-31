<?php

declare(strict_types=1);

namespace App\Services\Learning;

use App\Enums\LessonProgressStatus;
use App\Enums\MasteryBand;
use App\Models\Lesson;
use App\Models\User;
use App\Models\UserLessonProgress;

class MasteryGradingService
{
    public function __construct(
        private readonly LessonProgressService $progressService,
    ) {}

    /**
     * Evaluate a learner's topic mastery score (0-100) using the 90/80/70/<70 rubric.
     * Scores below 80% track weak concepts and block auto-advancement below 70%.
     *
     * @param  list<string>  $weakConcepts
     * @return array{
     *     score: int,
     *     band: MasteryBand,
     *     can_advance: bool,
     *     weak_concepts: list<string>,
     *     guidance: string,
     *     progress: UserLessonProgress
     * }
     */
    public function recordAssessment(
        User $user,
        Lesson $lesson,
        int $scorePercentage,
        array $weakConcepts = [],
    ): array {
        $score = max(0, min(100, $scorePercentage));
        $band = MasteryBand::fromScore($score);
        $normalizedWeak = array_values(array_unique(array_filter(
            array_map(static fn (string $c): string => trim($c), $weakConcepts),
            static fn (string $c): bool => $c !== '',
        )));

        // If mastered (90-100%), clear previously flagged weak concepts.
        if ($band === MasteryBand::Mastered) {
            $normalizedWeak = [];
        }

        if ($band->canAdvance()) {
            $progress = $this->progressService->markCompleted($user, $lesson);
            $progress->forceFill([
                'mastery_score' => $score,
                'mastery_band' => $band,
                'weak_concepts' => $normalizedWeak,
            ])->save();
        } else {
            $progress = UserLessonProgress::query()->firstOrNew([
                'user_id' => $user->id,
                'lesson_id' => $lesson->id,
            ]);

            $progress->fill([
                'status' => $progress->isCompleted()
                    ? LessonProgressStatus::Completed
                    : LessonProgressStatus::InProgress,
                'started_at' => $progress->started_at ?? now(),
                'mastery_score' => $score,
                'mastery_band' => $band,
                'weak_concepts' => $normalizedWeak,
            ])->save();
        }

        return [
            'score' => $score,
            'band' => $band,
            'can_advance' => $band->canAdvance(),
            'weak_concepts' => $normalizedWeak,
            'guidance' => $band->guidance(),
            'progress' => $progress,
        ];
    }

    /**
     * Collect all unresolved weak concepts across a learner's lessons for AI tutor context injection.
     *
     * @return list<string>
     */
    public function weakConceptsForUser(User $user, int $limit = 12): array
    {
        $rows = UserLessonProgress::query()
            ->where('user_id', $user->id)
            ->whereNotNull('weak_concepts')
            ->latest('updated_at')
            ->limit(25)
            ->pluck('weak_concepts');

        $flat = [];
        foreach ($rows as $list) {
            if (! is_array($list)) {
                continue;
            }
            foreach ($list as $concept) {
                if (is_string($concept) && trim($concept) !== '') {
                    $flat[] = trim($concept);
                }
            }
        }

        return array_slice(array_values(array_unique($flat)), 0, $limit);
    }
}
