<?php

declare(strict_types=1);

namespace App\Services\AI\Parallel;

use App\Enums\AiRequestCategory;
use App\Models\AiSetting;

class ParallelEligibilityPolicy
{
    /**
     * Parallel mode is disabled by default for simple requests and requires explicit opt-in + admin enablement.
     */
    public function shouldUseParallel(
        AiRequestCategory $category,
        bool $requestedByCaller,
        int $availableCandidateCount,
        ?AiSetting $settings = null,
    ): bool {
        if (! $requestedByCaller || $availableCandidateCount < 2) {
            return false;
        }

        $settings ??= AiSetting::current();
        if (! $settings->parallel_enabled) {
            return false;
        }

        /** @var list<string> $eligibleCategories */
        $eligibleCategories = config('ai.parallel.eligible_categories', array_map(
            static fn (AiRequestCategory $cat): string => $cat->value,
            AiRequestCategory::cases(),
        ));

        return in_array($category->value, $eligibleCategories, true);
    }

    public function resolveMaxModels(?AiSetting $settings = null): int
    {
        $settings ??= AiSetting::current();
        $hardCap = max(2, min(6, (int) config('ai.parallel.hard_max_models', 6)));

        return max(2, min($hardCap, (int) $settings->max_parallel_models));
    }

    public function resolveTimeoutSeconds(?AiSetting $settings = null): int
    {
        $settings ??= AiSetting::current();

        return max(5, min(30, (int) $settings->parallel_timeout_seconds));
    }
}
