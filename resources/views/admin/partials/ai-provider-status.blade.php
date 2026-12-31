<x-card class="space-y-3">
    <h2 class="text-base font-semibold text-ink">Provider Key Status &amp; Health (30d)</h2>
    <div class="grid gap-2 sm:grid-cols-2">
        @foreach ($providers as $provider)
            <div class="flex flex-col justify-between gap-1.5 rounded-lg border border-border bg-canvas px-3.5 py-2.5 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-semibold text-ink">{{ $provider['label'] }}</span>
                    <x-badge :variant="$provider['configured'] ? 'success' : 'neutral'">
                        {{ $provider['configured'] ? 'Configured (Hidden)' : 'Not Set' }}
                    </x-badge>
                </div>
                <p class="text-[11px] text-ink-secondary">
                    {{ number_format($provider['stats']['requests']) }} reqs &bull;
                    {{ number_format($provider['stats']['failures']) }} fail &bull;
                    {{ number_format($provider['stats']['avg_latency_ms']) }} ms
                </p>
            </div>
        @endforeach
    </div>
    <p class="text-xs text-ink-muted">API keys stay strictly in server environment variables and are never rendered in views or logs.</p>
</x-card>
