<?php

declare(strict_types=1);

namespace App\Services\AI\Professor;

use App\Models\Lesson;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Models\UserLessonProgress;
use App\Services\Learning\MasteryGradingService;

class LearnerStateSnapshotService
{
    public function __construct(
        private readonly MasteryGradingService $masteryGrading,
    ) {}

    /**
     * Collect a strictly PII-free snapshot of a learner's real roadmap state for dynamic prompt injection.
     * Never includes email, full name, user ID, password, or credentials.
     *
     * @return array{
     *     current_module: string,
     *     current_topic: string,
     *     completed_topics: string,
     *     weak_concepts: string,
     *     quiz_scores: string
     * }
     */
    public function snapshot(User $user, ?Lesson $lesson = null): array
    {
        $lesson?->loadMissing('module');

        $completedTitles = UserLessonProgress::query()
            ->where('user_id', $user->id)
            ->whereNotNull('completed_at')
            ->with('lesson:id,title')
            ->latest('completed_at')
            ->limit(10)
            ->get()
            ->map(fn (UserLessonProgress $progress): ?string => $progress->lesson?->title)
            ->filter(static fn (?string $title): bool => filled($title))
            ->values()
            ->all();

        $weakConcepts = $this->masteryGrading->weakConceptsForUser($user, 10);

        $quizScores = QuizAttempt::query()
            ->where('user_id', $user->id)
            ->with('quiz:id,title')
            ->latest('completed_at')
            ->limit(5)
            ->get()
            ->map(function (QuizAttempt $attempt): string {
                $quizTitle = $attempt->quiz?->title ?? 'Quiz';

                return "{$quizTitle}: {$attempt->percentage}%";
            })
            ->values()
            ->all();

        return [
            'current_module' => $lesson?->module?->title ?? 'General Software Engineering',
            'current_topic' => $lesson?->title ?? 'General Programming Topic',
            'completed_topics' => $completedTitles !== [] ? implode(', ', $completedTitles) : 'None yet (starting fresh)',
            'weak_concepts' => $weakConcepts !== [] ? implode(', ', $weakConcepts) : 'None flagged yet',
            'quiz_scores' => $quizScores !== [] ? implode('; ', $quizScores) : 'No quizzes completed yet',
        ];
    }
}
