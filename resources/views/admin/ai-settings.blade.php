@component('layouts.admin', ['title' => 'AI Tutor & Multi-LLM Settings'])
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-ink">Multi-LLM AI Governance &amp; Analytics</h1>
        <p class="mt-1 text-sm text-ink-secondary">
            Manage providers, model registry, category routing, fallback chains, parallel execution, rate limits, and token/cost telemetry.
        </p>
    </div>

    @include('admin.partials.ai-analytics-cards')

    <div class="grid gap-6 lg:grid-cols-2">
        <x-card class="space-y-4">
            <h2 class="text-base font-semibold text-ink">Usage Limits &amp; Execution Controls</h2>

            <form method="POST" action="{{ route('admin.ai-settings.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-border bg-canvas p-3 text-sm text-ink">
                    <input
                        type="checkbox"
                        name="is_enabled"
                        value="1"
                        @checked(old('is_enabled', $settings->is_enabled))
                        class="h-4 w-4 rounded accent-teal-600"
                    />
                    <span>Enable Xirluxx AI Tutor globally</span>
                </label>

                <x-input
                    label="Daily Requests Per Learner"
                    name="daily_user_limit"
                    type="number"
                    :value="$settings->daily_user_limit"
                    required
                    hint="Recommended: 10–25 for free tiers."
                />

                <x-input
                    label="Max Requests Per Minute (Per Learner)"
                    name="requests_per_minute"
                    type="number"
                    :value="$settings->requests_per_minute"
                    required
                />

                @include('admin.partials.ai-parallel-controls')

                <x-button type="submit" variant="primary" size="sm">Save AI Settings</x-button>
            </form>
        </x-card>

        @include('admin.partials.ai-provider-status')
    </div>

    @include('admin.partials.ai-routing-rules-table')

    @include('admin.partials.ai-model-registry-table')

    <x-card :padded="false">
        <div class="border-b border-border px-5 py-4">
            <h2 class="text-base font-semibold text-ink">Recent AI Usage Logs</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-border bg-surface-muted uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th class="px-5 py-3 font-medium">User</th>
                        <th class="px-5 py-3 font-medium">Provider / Model</th>
                        <th class="px-5 py-3 font-medium">Category</th>
                        <th class="px-5 py-3 font-medium">Status &amp; Flags</th>
                        <th class="px-5 py-3 font-medium">Tokens (In/Out)</th>
                        <th class="px-5 py-3 font-medium">Cost</th>
                        <th class="px-5 py-3 font-medium">Latency</th>
                        <th class="px-5 py-3 font-medium">Time</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($recentLogs as $log)
                        <tr>
                            <td class="px-5 py-2.5 text-ink">{{ $log->user?->name ?? 'Unknown' }}</td>
                            <td class="px-5 py-2.5 font-mono text-ink-secondary">
                                {{ $log->provider ?? 'gemini' }} / {{ $log->model }}
                            </td>
                            <td class="px-5 py-2.5 text-ink-secondary">{{ $log->request_category ?? '-' }}</td>
                            <td class="px-5 py-2.5 space-x-1">
                                <x-badge :variant="$log->status === 'success' ? 'success' : 'danger'">{{ $log->status }}</x-badge>
                                @if ($log->was_cached)
                                    <x-badge variant="accent">Cached</x-badge>
                                @endif
                                @if ($log->was_fallback)
                                    <x-badge variant="warning">Fallback</x-badge>
                                @endif
                                @if ($log->is_parallel)
                                    <x-badge variant="lilac">Parallel</x-badge>
                                @endif
                            </td>
                            <td class="px-5 py-2.5 font-mono text-ink-secondary">
                                {{ $log->prompt_tokens ?? '-' }} / {{ $log->completion_tokens ?? '-' }}
                            </td>
                            <td class="px-5 py-2.5 font-mono text-ink-secondary">
                                ${{ number_format((float) $log->estimated_cost_usd, 5) }}
                            </td>
                            <td class="px-5 py-2.5 font-mono text-ink-secondary">{{ $log->latency_ms !== null ? $log->latency_ms.' ms' : '-' }}</td>
                            <td class="px-5 py-2.5 text-ink-muted">{{ $log->created_at?->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-6 text-center text-ink-muted">No AI usage logged yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
@endcomponent
