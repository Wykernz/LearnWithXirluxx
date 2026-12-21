<?php

declare(strict_types=1);

namespace App\Services\Assessment;

use App\Contracts\CodeExecutionContract;
use App\Models\Exercise;
use App\Models\ExerciseTestCase;

class DeterministicExerciseValidator implements CodeExecutionContract
{
    /**
     * Validate learner submissions purely through deterministic string/token/pattern checks.
     * Learner input is always treated as untrusted text and never executed.
     *
     * @return array{
     *     passed: bool,
     *     feedback: string,
     *     test_results: list<array{label: string, passed: bool, hidden: bool}>
     * }
     */
    public function evaluate(Exercise $exercise, string $submittedAnswer): array
    {
        $testCases = $exercise->relationLoaded('testCases')
            ? $exercise->testCases
            : $exercise->testCases()->get();

        if ($testCases->isEmpty()) {
            return [
                'passed' => false,
                'feedback' => 'This exercise has no configured checks yet. Please notify an administrator.',
                'test_results' => [],
            ];
        }

        $results = [];
        $allPassed = true;

        foreach ($testCases as $case) {
            $casePassed = $this->matchesTestCase($case, $submittedAnswer);

            if (! $casePassed) {
                $allPassed = false;
            }

            $results[] = [
                'label' => $case->is_hidden ? 'Hidden verification check' : $case->label,
                'passed' => $casePassed,
                'hidden' => $case->is_hidden,
            ];
        }

        $passedCount = count(array_filter($results, fn (array $r): bool => $r['passed']));
        $totalCount = count($results);

        $feedback = $allPassed
            ? "Great work! All {$totalCount} verification ".($totalCount === 1 ? 'check' : 'checks').' passed.'
            : "Not quite yet ({$passedCount}/{$totalCount} checks passed). Review your answer carefully or unlock a hint before trying again.";

        return [
            'passed' => $allPassed,
            'feedback' => $feedback,
            'test_results' => $results,
        ];
    }

    private function matchesTestCase(ExerciseTestCase $case, string $submittedAnswer): bool
    {
        $submitted = trim($submittedAnswer);
        $expected = trim($case->expected_output);

        return match ($case->match_strategy) {
            'exact' => $submitted === $expected,
            'normalized' => $this->normalize($submitted) === $this->normalize($expected),
            'contains_tokens' => $this->containsAllTokens($submitted, $expected),
            'regex' => $this->matchesRegex($submitted, $expected),
            default => $this->normalize($submitted) === $this->normalize($expected),
        };
    }

    private function normalize(string $value): string
    {
        $collapsed = preg_replace('/\s+/', ' ', trim($value)) ?? trim($value);

        return mb_strtolower($collapsed);
    }

    private function containsAllTokens(string $submitted, string $expectedTokens): bool
    {
        $normalizedSubmission = preg_replace('/\s+/', ' ', $submitted) ?? $submitted;
        $tokens = array_filter(array_map('trim', explode('||', $expectedTokens)), fn (string $t): bool => $t !== '');

        if ($tokens === []) {
            return false;
        }

        foreach ($tokens as $token) {
            if (! str_contains($normalizedSubmission, $token)) {
                return false;
            }
        }

        return true;
    }

    private function matchesRegex(string $submitted, string $pattern): bool
    {
        return @preg_match($pattern, $submitted) === 1;
    }
}
