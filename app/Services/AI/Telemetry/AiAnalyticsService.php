<?php

declare(strict_types=1);

namespace App\Services\AI\Telemetry;

use App\Models\AiUsageLog;
use Carbon\Carbon;

class AiAnalyticsService
{
    /**
     * Summarize Multi-LLM usage, latency, cache hit rate, fallback rate, cost, and provider health.
     *
     * @return array{
     *     total_requests: int,
     *     successful_requests: int,
     *     failed_requests: int,
     *     cached_requests: int,
     *     fallback_requests: int,
     *     cache_hit_rate: float,
     *     total_prompt_tokens: int,
     *     total_completion_tokens: int,
     *     total_estimated_cost_usd: float,
     *     avg_latency_ms: int,
     *     by_provider: array<string, array{requests: int, failures: int, tokens: int, cost_usd: float, avg_latency_ms: int}>
     * }
     */
    public function summary(int $days = 30): array
    {
        $since = Carbon::now()->subDays(max(1, $days));

        $logs = AiUsageLog::query()
            ->since($since)
            ->get([
                'provider',
                'status',
                'prompt_tokens',
                'completion_tokens',
                'estimated_cost_usd',
                'latency_ms',
                'was_cached',
                'was_fallback',
            ]);

        $total = $logs->count();
        $successful = $logs->where('status', 'success')->count();
        $failed = $total - $successful;
        $cached = $logs->where('was_cached', true)->count();
        $fallback = $logs->where('was_fallback', true)->count();

        $promptTokens = (int) $logs->sum('prompt_tokens');
        $completionTokens = (int) $logs->sum('completion_tokens');
        $totalCost = round((float) $logs->sum('estimated_cost_usd'), 6);

        $latencies = $logs->pluck('latency_ms')->filter(static fn ($v): bool => is_numeric($v));
        $avgLatency = $latencies->isNotEmpty() ? (int) round((float) $latencies->avg()) : 0;

        $byProvider = [];
        foreach ($logs->groupBy(fn (AiUsageLog $log): string => $log->provider ?: 'unknown') as $provider => $group) {
            $pLatencies = $group->pluck('latency_ms')->filter(static fn ($v): bool => is_numeric($v));

            $byProvider[(string) $provider] = [
                'requests' => $group->count(),
                'failures' => $group->where('status', '!=', 'success')->count(),
                'tokens' => (int) $group->sum('prompt_tokens') + (int) $group->sum('completion_tokens'),
                'cost_usd' => round((float) $group->sum('estimated_cost_usd'), 6),
                'avg_latency_ms' => $pLatencies->isNotEmpty() ? (int) round((float) $pLatencies->avg()) : 0,
            ];
        }

        return [
            'total_requests' => $total,
            'successful_requests' => $successful,
            'failed_requests' => $failed,
            'cached_requests' => $cached,
            'fallback_requests' => $fallback,
            'cache_hit_rate' => $total > 0 ? round(($cached / $total) * 100, 1) : 0.0,
            'total_prompt_tokens' => $promptTokens,
            'total_completion_tokens' => $completionTokens,
            'total_estimated_cost_usd' => $totalCost,
            'avg_latency_ms' => $avgLatency,
            'by_provider' => $byProvider,
        ];
    }
}
