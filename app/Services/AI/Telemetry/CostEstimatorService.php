<?php

declare(strict_types=1);

namespace App\Services\AI\Telemetry;

use App\Models\AiModel;

class CostEstimatorService
{
    /**
     * Estimate USD cost for a single AI call based on registered per-million token rates.
     * Free models always return 0.0.
     */
    public function estimateUsd(?string $provider, string $modelId, ?int $promptTokens, ?int $completionTokens): float
    {
        if (($promptTokens ?? 0) <= 0 && ($completionTokens ?? 0) <= 0) {
            return 0.0;
        }

        $query = AiModel::query()->where('model_id', $modelId);
        if (filled($provider)) {
            $query->where('provider', $provider);
        }

        $model = $query->first();
        if (! $model || ! $model->is_paid) {
            return 0.0;
        }

        $inputCost = (($promptTokens ?? 0) / 1_000_000) * $model->input_cost_per_million;
        $outputCost = (($completionTokens ?? 0) / 1_000_000) * $model->output_cost_per_million;

        return round($inputCost + $outputCost, 6);
    }
}
