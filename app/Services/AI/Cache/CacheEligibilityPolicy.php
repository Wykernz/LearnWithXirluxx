<?php

declare(strict_types=1);

namespace App\Services\AI\Cache;

use App\Enums\AiRequestCategory;

class CacheEligibilityPolicy
{
    /**
     * Phrases indicating personalized context, learner progress, or evaluation that must NEVER be shared.
     *
     * @var list<string>
     */
    private const PERSONALIZED_MARKERS = [
        'my code',
        'my answer',
        'my solution',
        'my progress',
        'my score',
        'my quiz',
        'my error',
        'my project',
        'grade my',
        'evaluate my',
        'check my',
        'review my',
        'i am stuck',
        'next hint',
        'next level hint',
    ];

    public function isCacheable(
        AiRequestCategory $category,
        string $userMessage,
        ?string $submittedCode,
        bool $isDebugging,
        bool $requestNextHint,
        int $priorConversationTurns,
        bool $hasExerciseContext,
    ): bool {
        if (! (bool) config('ai.cache.enabled', true)) {
            return false;
        }

        if ($isDebugging || $requestNextHint || filled($submittedCode) || $hasExerciseContext) {
            return false;
        }

        // Multi-turn conversations carry personalized history and must never share cache across users.
        if ($priorConversationTurns > 0) {
            return false;
        }

        /** @var list<string> $allowedCategories */
        $allowedCategories = config('ai.cache.cacheable_categories', [
            AiRequestCategory::ProgrammingExplanation->value,
            AiRequestCategory::QuizGeneration->value,
            AiRequestCategory::SimpleChat->value,
        ]);

        if (! in_array($category->value, $allowedCategories, true)) {
            return false;
        }

        $trimmed = trim($userMessage);
        $maxLen = (int) config('ai.cache.max_prompt_length', 400);
        if ($trimmed === '' || strlen($trimmed) > $maxLen) {
            return false;
        }

        $lower = strtolower($trimmed);
        foreach (self::PERSONALIZED_MARKERS as $marker) {
            if (str_contains($lower, $marker)) {
                return false;
            }
        }

        return true;
    }
}
