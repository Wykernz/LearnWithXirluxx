@component('layouts.admin', ['title' => 'Admin Overview'])
    <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-ink">Platform Analytics &amp; Overview</h1>
            <p class="mt-1 text-sm text-ink-secondary">
                Manage learning paths, lessons, project reviews, user roles, and AI usage limits from one central control panel.
            </p>
        </div>
        <x-badge variant="accent">role:admin verified</x-badge>
    </div>

    <section aria-label="Platform metrics" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-card class="space-y-1">
            <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Total Accounts</p>
            <p class="text-3xl font-bold tabular-nums text-ink">{{ number_format($metrics['total_users']) }}</p>
            <p class="text-xs text-ink-secondary">{{ $metrics['learners'] }} learners &bull; {{ $metrics['admins'] }} admins</p>
        </x-card>

        <x-card class="space-y-1">
            <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Published Curriculum</p>
            <p class="text-3xl font-bold tabular-nums text-ink">{{ $metrics['published_paths'] }} paths</p>
            <p class="text-xs text-ink-secondary">{{ $metrics['published_lessons'] }} published lessons</p>
        </x-card>

        <x-card class="space-y-1">
            <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Learning Activity</p>
            <p class="text-3xl font-bold tabular-nums text-ink">{{ number_format($metrics['completed_lessons']) }}</p>
            <p class="text-xs text-ink-secondary">Completed lessons &bull; {{ $metrics['exercise_pass_rate'] }}% exercise pass rate</p>
        </x-card>

        <x-card class="space-y-1">
            <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Reviews &amp; AI Today</p>
            <p class="text-3xl font-bold tabular-nums text-ink">{{ $metrics['pending_submissions'] }} pending</p>
            <p class="text-xs text-ink-secondary">
                {{ $metrics['ai_calls_today'] }} AI calls ({{ $metrics['ai_failures_today'] }} fail &bull; {{ $metrics['ai_cache_hit_rate'] }}% cached)
                <a href="{{ route('admin.ai-settings.index') }}" class="font-medium text-accent hover:underline">Configure</a>
            </p>
        </x-card>
    </section>

    <x-card :padded="false">
        <div class="flex items-center justify-between border-b border-border px-5 py-4">
            <h2 class="text-base font-semibold text-ink">Recent Accounts</h2>
            <a href="{{ route('admin.users.index') }}" class="text-xs font-medium text-accent hover:underline">Manage all users</a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-border bg-surface-muted text-xs uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th class="px-5 py-3 font-medium">Name</th>
                        <th class="px-5 py-3 font-medium">Email</th>
                        <th class="px-5 py-3 font-medium">Role</th>
                        <th class="px-5 py-3 font-medium">XP / Level</th>
                        <th class="px-5 py-3 font-medium">Joined</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach ($recentUsers as $account)
                        <tr>
                            <td class="px-5 py-3 font-medium text-ink">{{ $account->name }}</td>
                            <td class="px-5 py-3 text-ink-secondary">{{ $account->email }}</td>
                            <td class="px-5 py-3">
                                <x-badge :variant="$account->isAdmin() ? 'accent' : 'neutral'">
                                    {{ $account->role?->name ?? 'Unassigned' }}
                                </x-badge>
                            </td>
                            <td class="px-5 py-3 font-mono text-xs text-ink-secondary">{{ number_format($account->total_xp) }} XP (Lvl {{ $account->current_level }})</td>
                            <td class="px-5 py-3 text-ink-muted">{{ $account->created_at?->toDateString() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>
@endcomponent
