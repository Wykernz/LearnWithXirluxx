<section aria-label="Multi-LLM usage analytics (last 30 days)" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <x-card class="space-y-1">
        <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">AI Requests (30d)</p>
        <p class="text-2xl font-bold tabular-nums text-ink">{{ number_format($analytics['total_requests']) }}</p>
        <p class="text-xs text-ink-secondary">
            {{ number_format($analytics['successful_requests']) }} ok &bull; {{ number_format($analytics['failed_requests']) }} failed
        </p>
    </x-card>

    <x-card class="space-y-1">
        <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Cache &amp; Fallback</p>
        <p class="text-2xl font-bold tabular-nums text-ink">{{ $analytics['cache_hit_rate'] }}%</p>
        <p class="text-xs text-ink-secondary">
            {{ number_format($analytics['cached_requests']) }} cached &bull; {{ number_format($analytics['fallback_requests']) }} fallbacks
        </p>
    </x-card>

    <x-card class="space-y-1">
        <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Tokens Processed</p>
        <p class="text-2xl font-bold tabular-nums text-ink">
            {{ number_format($analytics['total_prompt_tokens'] + $analytics['total_completion_tokens']) }}
        </p>
        <p class="text-xs text-ink-secondary">
            {{ number_format($analytics['total_prompt_tokens']) }} in / {{ number_format($analytics['total_completion_tokens']) }} out
        </p>
    </x-card>

    <x-card class="space-y-1">
        <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Latency &amp; Est. Cost</p>
        <p class="text-2xl font-bold tabular-nums text-ink">{{ number_format($analytics['avg_latency_ms']) }} ms</p>
        <p class="text-xs text-ink-secondary">
            Est. cost: ${{ number_format($analytics['total_estimated_cost_usd'], 4) }}
        </p>
    </x-card>
</section>
