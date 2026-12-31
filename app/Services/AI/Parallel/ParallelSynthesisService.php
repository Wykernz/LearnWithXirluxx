<?php

declare(strict_types=1);

namespace App\Services\AI\Parallel;

use App\Enums\ParallelAnalysisRole;

class ParallelSynthesisService
{
    /**
     * Combine 1-3 successful specialist model perspectives into one coherent, readable response.
     *
     * @param  list<array{
     *     role: ParallelAnalysisRole,
     *     provider: string,
     *     model: string,
     *     content: string
     * }>  $successfulAnalyses
     */
    public function synthesize(array $successfulAnalyses, int $totalInvoked): string
    {
        if ($successfulAnalyses === []) {
            return '';
        }

        if (count($successfulAnalyses) === 1) {
            $only = $successfulAnalyses[0];
            $note = $totalInvoked > 1
                ? "\n\n_Note: Multi-model analysis completed with 1 of {$totalInvoked} models responding within the timeout._"
                : '';

            return "### {$only['role']->label()}\n{$only['content']}{$note}";
        }

        $sections = [
            "## Multi-Model Synthesis ({$this->countSummary(count($successfulAnalyses), $totalInvoked)})",
        ];

        foreach ($successfulAnalyses as $entry) {
            $sections[] = "### {$entry['role']->label()}\n{$entry['content']}";
        }

        return implode("\n\n", $sections);
    }

    private function countSummary(int $succeeded, int $total): string
    {
        return $succeeded === $total
            ? "{$succeeded} models analyzed concurrently"
            : "{$succeeded} of {$total} models responded within timeout";
    }
}
