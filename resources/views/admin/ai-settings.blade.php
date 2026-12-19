@component('layouts.admin', ['title' => 'AI Tutor Settings'])
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-ink">AI Tutor Usage Limits &amp; Governance</h1>
        <p class="mt-1 text-sm text-ink-secondary">Configure per-user daily caps and rate limits to stay safely within Gemini API free-tier quotas.</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-card class="space-y-4">
            <h2 class="text-base font-semibold text-ink">Usage Limits</h2>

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
                    <span>Enable Xirluxxkodo AI Tutor globally</span>
                </label>

                <x-input
                    label="Daily Requests Per Learner"
                    name="daily_user_limit"
                    type="number"
                    :value="$settings->daily_user_limit"
                    required
                    hint="Recommended: 10–25 for Gemini free tier."
                />

                <x-input
                    label="Max Requests Per Minute (Per Learner)"
                    name="requests_per_minute"
                    type="number"
                    :value="$settings->requests_per_minute"
                    required
                />

                <x-button type="submit" variant="primary" size="sm">Save AI Settings</x-button>
            </form>
        </x-card>

        <x-card class="space-y-3">
            <h2 class="text-base font-semibold text-ink">Environment Status</h2>
            <dl class="space-y-2 text-sm">
                <div class="flex items-center justify-between rounded-lg border border-border bg-canvas px-3.5 py-2.5">
                    <dt class="text-ink-secondary">Configured Model</dt>
                    <dd class="font-mono text-xs text-ink">{{ $configuredModel }}</dd>
                </div>
                <div class="flex items-center justify-between rounded-lg border border-border bg-canvas px-3.5 py-2.5">
                    <dt class="text-ink-secondary">GEMINI_API_KEY Present</dt>
                    <dd>
                        <x-badge :variant="$hasApiKey ? 'success' : 'neutral'">
                            {{ $hasApiKey ? 'Configured (Hidden)' : 'Not Set' }}
                        </x-badge>
                    </dd>
                </div>
            </dl>
            <p class="text-xs text-ink-muted">API credentials are stored exclusively in environment variables and are never rendered in views or logs.</p>
        </x-card>
    </div>

    <x-card :padded="false">
        <div class="border-b border-border px-5 py-4">
            <h2 class="text-base font-semibold text-ink">Recent AI Usage Logs</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-border bg-surface-muted uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th class="px-5 py-3 font-medium">User</th>
                        <th class="px-5 py-3 font-medium">Model</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium">Tokens (In/Out)</th>
                        <th class="px-5 py-3 font-medium">Latency</th>
                        <th class="px-5 py-3 font-medium">Time</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($recentLogs as $log)
                        <tr>
                            <td class="px-5 py-2.5 text-ink">{{ $log->user?->name ?? 'Unknown' }}</td>
                            <td class="px-5 py-2.5 font-mono text-ink-secondary">{{ $log->model }}</td>
                            <td class="px-5 py-2.5">
                                <x-badge :variant="$log->status === 'success' ? 'success' : 'danger'">{{ $log->status }}</x-badge>
                            </td>
                            <td class="px-5 py-2.5 font-mono text-ink-secondary">
                                {{ $log->prompt_tokens ?? '-' }} / {{ $log->completion_tokens ?? '-' }}
                            </td>
                            <td class="px-5 py-2.5 font-mono text-ink-secondary">{{ $log->latency_ms ? $log->latency_ms.' ms' : '-' }}</td>
                            <td class="px-5 py-2.5 text-ink-muted">{{ $log->created_at?->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-6 text-center text-ink-muted">No AI usage logged yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
@endcomponent
