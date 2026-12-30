<?php

declare(strict_types=1);

namespace App\Services\AI\Telemetry;

use App\Enums\AiRequestCategory;
use App\Models\AiConversation;
use App\Models\AiUsageLog;
use App\Models\User;

class AiUsageLoggerService
{
    public function __construct(
        private readonly CostEstimatorService $costEstimator,
    ) {}

    public function record(
        User $user,
        ?AiConversation $conversation,
        ?string $provider,
        string $model,
        ?AiRequestCategory $category,
        ?int $promptTokens,
        ?int $completionTokens,
        ?int $latencyMs,
        string $status,
        ?string $errorCode = null,
        ?int $quotaRemaining = null,
        bool $wasCached = false,
        bool $wasFallback = false,
        bool $isParallel = false,
    ): AiUsageLog {
        $estimatedCost = $wasCached
            ? 0.0
            : $this->costEstimator->estimateUsd($provider, $model, $promptTokens, $completionTokens);

        return AiUsageLog::query()->create([
            'user_id' => $user->id,
            'ai_conversation_id' => $conversation?->id,
            'provider' => $provider,
            'model' => $model,
            'request_category' => $category?->value,
            'prompt_tokens' => $promptTokens,
            'completion_tokens' => $completionTokens,
            'estimated_cost_usd' => $estimatedCost,
            'quota_remaining' => $quotaRemaining,
            'latency_ms' => $latencyMs,
            'was_cached' => $wasCached,
            'was_fallback' => $wasFallback,
            'is_parallel' => $isParallel,
            'status' => $status,
            'error_code' => $errorCode,
        ]);
    }
}
