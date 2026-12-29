<?php

declare(strict_types=1);

namespace App\Services\AI\Routing;

use App\Models\AiModel;

class PaidModelGuard
{
    /**
     * Never silently allow paid models unless explicitly authorized by config or routing rule.
     */
    public function isAllowed(AiModel $model, bool $isFallback, bool $ruleAllowsPaidFallback): bool
    {
        if (! $model->is_paid) {
            return true;
        }

        $globalAllowPaid = (bool) config('ai.allow_paid_models', false);

        if ($isFallback) {
            return $ruleAllowsPaidFallback || $globalAllowPaid;
        }

        return $globalAllowPaid || $ruleAllowsPaidFallback;
    }
}
