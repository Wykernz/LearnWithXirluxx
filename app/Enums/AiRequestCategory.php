<?php

declare(strict_types=1);

namespace App\Enums;

enum AiRequestCategory: string
{
    case ProgrammingExplanation = 'programming_explanation';
    case ComplexDebugging = 'complex_debugging';
    case CodeReview = 'code_review';
    case QuizGeneration = 'quiz_generation';
    case AnswerEvaluation = 'answer_evaluation';
    case DocumentAnalysis = 'document_analysis';
    case SimpleChat = 'simple_chat';

    public function label(): string
    {
        return match ($this) {
            self::ProgrammingExplanation => 'Programming Explanations',
            self::ComplexDebugging => 'Complex Debugging',
            self::CodeReview => 'Code Review',
            self::QuizGeneration => 'Quiz Generation',
            self::AnswerEvaluation => 'Student Answer Evaluation',
            self::DocumentAnalysis => 'Document Analysis',
            self::SimpleChat => 'Simple Chatbot Questions',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ProgrammingExplanation => 'Strong teaching model for clear beginner-friendly concept breakdowns.',
            self::ComplexDebugging => 'Coding and reasoning model for tracing errors and broken code.',
            self::CodeReview => 'Coding-specialized model for reviewing structure, security, and clarity.',
            self::QuizGeneration => 'Fast and economical model for generating quizzes and extra practice.',
            self::AnswerEvaluation => 'Reliable reasoning model for grading and assessing learner answers.',
            self::DocumentAnalysis => 'Long-context model for analyzing documentation, logs, or specs.',
            self::SimpleChat => 'Fast model for quick follow-up questions and definitions.',
        };
    }

    /**
     * Automatically classify a learner request into a routing category without hardcoding providers.
     */
    public static function detectFromMessage(string $message, bool $isDebugging = false, bool $hasCode = false): self
    {
        $lower = strtolower(trim($message));

        if ($isDebugging || str_contains($lower, 'debug') || str_contains($lower, 'error') || str_contains($lower, 'exception') || str_contains($lower, 'stack trace')) {
            return self::ComplexDebugging;
        }

        if (str_contains($lower, 'review') || str_contains($lower, 'refactor') || str_contains($lower, 'improve my code')) {
            return self::CodeReview;
        }

        if (str_contains($lower, 'quiz') || str_contains($lower, 'practice exercise') || str_contains($lower, 'generate') && str_contains($lower, 'question')) {
            return self::QuizGeneration;
        }

        if (str_contains($lower, 'grade') || str_contains($lower, 'evaluate') || str_contains($lower, 'check my answer')) {
            return self::AnswerEvaluation;
        }

        if (strlen($message) > 900 || str_contains($lower, 'summarize this document') || str_contains($lower, 'analyze this spec')) {
            return self::DocumentAnalysis;
        }

        if ($hasCode) {
            return self::CodeReview;
        }

        if (str_contains($lower, 'explain') || str_contains($lower, 'how does') || str_contains($lower, 'why') || str_contains($lower, 'analogy')) {
            return self::ProgrammingExplanation;
        }

        return self::SimpleChat;
    }
}
