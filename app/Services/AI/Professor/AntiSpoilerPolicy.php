<?php

declare(strict_types=1);

namespace App\Services\AI\Professor;

class AntiSpoilerPolicy
{
    public function directiveForTier(int $hintTier): string
    {
        return match (true) {
            $hintTier <= 1 => 'HINT TIER 1 (ANTI-SPOILER): Identify the core issue, explain what is wrong and why in simple language, and give ONLY one small gentle hint. Do NOT reveal the final exercise solution, corrected code, or quiz answers yet.',
            $hintTier === 2 => 'HINT TIER 2 (ANTI-SPOILER): Give a more specific hint pointing close to the exact line, concept, or edge case. Still let the learner produce the final fix—do NOT paste the complete final answer yet.',
            default => 'HINT TIER 3+: The learner has exhausted prior hints or explicitly requested the full walkthrough. Provide the step-by-step explanation, clean solution code, line-by-line breakdown, and prevention tips.',
        };
    }
}
