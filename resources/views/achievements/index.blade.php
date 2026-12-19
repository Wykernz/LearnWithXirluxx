@component('layouts.app', ['title' => 'Achievements & Missions', 'heading' => 'Achievements & Progress'])
    {{-- XP, Level & Streak Overview --}}
    <section class="grid gap-4 sm:grid-cols-3">
        <x-card class="space-y-2">
            <div class="flex items-center justify-between text-ink-muted">
                <span class="text-xs font-medium uppercase tracking-wider">Level &amp; XP</span>
                <x-lucide-zap class="h-4 w-4 text-xp" aria-hidden="true" />
            </div>
            <p class="text-2xl font-bold tabular-nums text-ink">Level {{ $levelProgress['current_level'] }}</p>
            <div class="h-1.5 w-full overflow-hidden rounded-full bg-surface-muted" role="progressbar" aria-valuenow="{{ $levelProgress['percentage'] }}" aria-valuemin="0" aria-valuemax="100">
                <div class="h-full rounded-full bg-xp transition-all duration-300" style="width: {{ $levelProgress['percentage'] }}%"></div>
            </div>
            <p class="text-xs text-ink-secondary">
                {{ number_format($user->total_xp) }} total XP &bull; {{ $levelProgress['xp_in_level'] }}/{{ $levelProgress['xp_needed'] }} to next level
            </p>
        </x-card>

        <x-card class="space-y-2">
            <div class="flex items-center justify-between text-ink-muted">
                <span class="text-xs font-medium uppercase tracking-wider">Daily Streak</span>
                <x-lucide-flame class="h-4 w-4 text-xp" aria-hidden="true" />
            </div>
            <p class="text-2xl font-bold tabular-nums text-ink">
                {{ $user->streak?->current_streak ?? 0 }} {{ Str::plural('day', $user->streak?->current_streak ?? 0) }}
            </p>
            <p class="text-xs text-ink-secondary">
                Longest streak: {{ $user->streak?->longest_streak ?? 0 }} {{ Str::plural('day', $user->streak?->longest_streak ?? 0) }} ({{ $user->timezone }})
            </p>
        </x-card>

        <x-card class="space-y-2">
            <div class="flex items-center justify-between text-ink-muted">
                <span class="text-xs font-medium uppercase tracking-wider">Unlocked Badges</span>
                <x-lucide-trophy class="h-4 w-4 text-accent" aria-hidden="true" />
            </div>
            <p class="text-2xl font-bold tabular-nums text-ink">{{ $unlockedById->count() }} / {{ $achievements->count() }}</p>
            <p class="text-xs text-ink-secondary">Earned through real lessons, exercises &amp; quizzes</p>
        </x-card>
    </section>

    {{-- Today's Daily Missions --}}
    <section class="space-y-3">
        <div>
            <h2 class="text-lg font-semibold text-ink">Today&apos;s Daily Missions</h2>
            <p class="text-sm text-ink-secondary">Small, consistent daily habits build lasting engineering skills.</p>
        </div>

        <div class="grid gap-3 md:grid-cols-2">
            @foreach ($todayMissions as $userMission)
                @php
                    $mission = $userMission->dailyMission;
                    $pct = $mission->target_count > 0
                        ? (int) round(($userMission->progress_count / $mission->target_count) * 100)
                        : 0;
                @endphp
                <x-card class="space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-semibold text-ink">{{ $mission->title }}</h3>
                            <p class="mt-0.5 text-xs text-ink-secondary">{{ $mission->description }}</p>
                        </div>
                        @if ($userMission->isCompleted())
                            <x-badge variant="success">Completed</x-badge>
                        @else
                            <x-badge variant="xp">+{{ $mission->xp_reward }} XP</x-badge>
                        @endif
                    </div>

                    <div class="space-y-1">
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-surface-muted" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="h-full rounded-full {{ $userMission->isCompleted() ? 'bg-success' : 'bg-accent' }}" style="width: {{ $pct }}%"></div>
                        </div>
                        <p class="text-xs tabular-nums text-ink-muted">{{ $userMission->progress_count }} / {{ $mission->target_count }}</p>
                    </div>
                </x-card>
            @endforeach
        </div>
    </section>

    {{-- Achievement Badges Grid --}}
    <section class="space-y-3">
        <div>
            <h2 class="text-lg font-semibold text-ink">Achievement Badges</h2>
            <p class="text-sm text-ink-secondary">Milestones unlocked automatically as you build real competence.</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($achievements as $achievement)
                @php
                    $unlock = $unlockedById->get($achievement->id);
                    $isUnlocked = $unlock !== null;
                @endphp
                <x-card class="flex flex-col justify-between gap-3 {{ $isUnlocked ? 'border-accent/40' : 'opacity-75' }}">
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <div class="flex h-10 w-10 items-center justify-center rounded-lg border {{ $isUnlocked ? 'border-accent/30 bg-accent-soft text-accent' : 'border-border bg-surface-muted text-ink-muted' }}">
                                <x-dynamic-component :component="'lucide-'.$achievement->icon" class="h-5 w-5" aria-hidden="true" />
                            </div>
                            @if ($isUnlocked)
                                <x-badge variant="success">Unlocked</x-badge>
                            @elseif ($achievement->xp_bonus > 0)
                                <x-badge variant="neutral">+{{ $achievement->xp_bonus }} XP</x-badge>
                            @endif
                        </div>

                        <div>
                            <h3 class="text-sm font-semibold text-ink">{{ $achievement->title }}</h3>
                            <p class="mt-1 text-xs leading-relaxed text-ink-secondary">{{ $achievement->description }}</p>
                        </div>
                    </div>

                    <p class="text-[11px] text-ink-muted">
                        @if ($isUnlocked)
                            Earned {{ $unlock->unlocked_at->toDateString() }}
                        @else
                            Locked
                        @endif
                    </p>
                </x-card>
            @endforeach
        </div>
    </section>

    {{-- Recent XP Ledger & Optional Leaderboard --}}
    <div class="grid gap-6 lg:grid-cols-2">
        <x-card :padded="false">
            <div class="border-b border-border px-5 py-4">
                <h2 class="text-base font-semibold text-ink">Recent XP History</h2>
                <p class="text-xs text-ink-muted">Verified append-only ledger (duplicate actions never double-award).</p>
            </div>
            <ul class="divide-y divide-border">
                @forelse ($recentXp as $entry)
                    <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                        <div class="min-w-0">
                            <p class="truncate font-medium text-ink">{{ $entry->description }}</p>
                            <p class="text-xs text-ink-muted">{{ $entry->awarded_at->diffForHumans() }}</p>
                        </div>
                        <x-badge variant="xp" class="shrink-0">+{{ $entry->points }} XP</x-badge>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-ink-muted">
                        Complete your first lesson or exercise to start earning XP.
                    </li>
                @endforelse
            </ul>
        </x-card>

        <x-card :padded="false">
            <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-4">
                <div>
                    <h2 class="text-base font-semibold text-ink">Optional Leaderboard</h2>
                    <p class="text-xs text-ink-muted">Only learners who opted in via Settings appear here.</p>
                </div>
                <x-button variant="ghost" size="sm" :href="route('settings.index')">
                    <span>{{ $user->leaderboard_opt_in ? 'Opted in' : 'Private' }}</span>
                </x-button>
            </div>
            <ol class="divide-y divide-border">
                @forelse ($leaderboard as $rank => $leader)
                    <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm {{ $leader->id === $user->id ? 'bg-accent-soft/50' : '' }}">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-5 text-center font-mono text-xs font-semibold text-ink-muted">#{{ $rank + 1 }}</span>
                            <div class="min-w-0">
                                <p class="truncate font-medium text-ink">
                                    {{ $leader->name }}
                                    @if ($leader->id === $user->id)
                                        <span class="text-xs text-accent">(You)</span>
                                    @endif
                                </p>
                                <p class="text-xs text-ink-muted">Level {{ $leader->current_level }}</p>
                            </div>
                        </div>
                        <span class="font-mono text-xs font-semibold text-xp">{{ number_format($leader->total_xp) }} XP</span>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-ink-muted">
                        No learners have opted into the public leaderboard yet. Enable it anytime in <a href="{{ route('settings.index') }}" class="font-medium text-accent hover:underline">Settings</a>.
                    </li>
                @endforelse
            </ol>
        </x-card>
    </div>
@endcomponent
