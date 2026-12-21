<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Exercise;

interface CodeExecutionContract
{
    /**
     * Evaluate a learner's submission against an exercise's test cases safely.
     * Implementations must NEVER execute untrusted learner code on the Laravel server.
     *
     * @return array{
     *     passed: bool,
     *     feedback: string,
     *     test_results: list<array{label: string, passed: bool, hidden: bool}>
     * }
     */
    public function evaluate(Exercise $exercise, string $submittedAnswer): array;
}
