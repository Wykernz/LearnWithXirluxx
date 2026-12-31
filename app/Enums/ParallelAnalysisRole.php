<?php

declare(strict_types=1);

namespace App\Enums;

enum ParallelAnalysisRole: string
{
    case ErrorAnalysis = 'error_analysis';
    case SolutionReview = 'solution_review';
    case EdgeCases = 'edge_cases';

    public function label(): string
    {
        return match ($this) {
            self::ErrorAnalysis => 'Root Cause & Error Analysis',
            self::SolutionReview => 'Solution & Architecture Review',
            self::EdgeCases => 'Edge Cases & Improvements',
        };
    }

    public function instruction(): string
    {
        return match ($this) {
            self::ErrorAnalysis => 'Focus specifically on diagnosing the root cause, error message, or logic flaw clearly for a learner.',
            self::SolutionReview => 'Focus specifically on reviewing the proposed approach, structure, readability, and security practices.',
            self::EdgeCases => 'Focus specifically on identifying hidden edge cases, failure modes, and practical improvements.',
        };
    }
}
