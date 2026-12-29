<?php

declare(strict_types=1);

namespace App\Services\AI\Routing;

use App\Enums\AiRequestCategory;

class CategoryDetector
{
    /**
     * Classify a learner prompt into a routing category without hardcoding providers.
     */
    public function detect(string $message, bool $isDebugging = false, bool $hasCode = false): AiRequestCategory
    {
        $lower = strtolower(trim($message));

        if ($isDebugging || str_contains($lower, 'debug') || str_contains($lower, 'error') || str_contains($lower, 'exception') || str_contains($lower, 'stack trace')) {
            return AiRequestCategory::ComplexDebugging;
        }

        if (str_contains($lower, 'review') || str_contains($lower, 'refactor') || str_contains($lower, 'improve my code')) {
            return AiRequestCategory::CodeReview;
        }

        if (str_contains($lower, 'quiz') || str_contains($lower, 'practice exercise') || (str_contains($lower, 'generate') && str_contains($lower, 'question'))) {
            return AiRequestCategory::QuizGeneration;
        }

        if (str_contains($lower, 'grade') || str_contains($lower, 'evaluate') || str_contains($lower, 'check my answer')) {
            return AiRequestCategory::AnswerEvaluation;
        }

        if (strlen($message) > 900 || str_contains($lower, 'summarize this document') || str_contains($lower, 'analyze this spec')) {
            return AiRequestCategory::DocumentAnalysis;
        }

        if ($hasCode) {
            return AiRequestCategory::CodeReview;
        }

        if (str_contains($lower, 'explain') || str_contains($lower, 'how does') || str_contains($lower, 'why') || str_contains($lower, 'analogy')) {
            return AiRequestCategory::ProgrammingExplanation;
        }

        return AiRequestCategory::SimpleChat;
    }
}
