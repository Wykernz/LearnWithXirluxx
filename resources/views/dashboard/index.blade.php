@component('layouts.app', ['title' => 'Dashboard', 'heading' => 'Your Progress Today'])
    @php
        $gaugePercent = $roadmap ? $roadmap['overall_percentage'] : $levelProgress['percentage'];
        // 240-degree horseshoe arc geometry (r=74, circumference=464.96, 240/360 = 309.97)
        $arcTotal = 310;
        $arcFill = round(($arcTotal * max(4, min(100, $gaugePercent))) / 100, 1);

        $firstDayOfMonth = $calendarNow->copy()->startOfMonth();
        // Monday=0 .. Sunday=6 leading blanks
        $leadingBlanks = ($firstDayOfMonth->dayOfWeekIso - 1);
        $daysInMonth = $calendarNow->daysInMonth;
        $todayDay = $calendarNow->day;
        $activeDayLookup = array_flip($activeDaysInMonth);
    @endphp

    <div class="grid gap-6 xl:grid-cols-12">
        {{-- Left Main Column (7 cols) --}}
        <div class="cq-stagger space-y-6 xl:col-span-7">
            {{-- Featured Active Path / Continue Learning Card (Sage Mint) --}}
            @if ($activePath && $roadmap)
                <x-card tone="sage" class="cq-card-lift flex flex-col justify-between gap-6">
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="flex h-11 w-11 items-center justify-center rounded-full bg-surface text-ink">
                                <x-dynamic-component :component="'lucide-'.$activePath->icon" class="h-5 w-5" aria-hidden="true" />
                            </span>
                            <div class="flex flex-wrap items-center gap-2">
                                <x-badge variant="white">Stage {{ $roadmap['current_stage_number'] }} of 8</x-badge>
                                <x-badge variant="white">{{ $roadmap['overall_percentage'] }}% complete</x-badge>
                            </div>
                        </div>

                        <div>
                            <p class="text-xs font-semibold text-ink-secondary">Welcome back, {{ $user->name }} &bull; {{ $activePath->name }}</p>
                            <h2 class="mt-1 text-2xl font-extrabold tracking-tight text-ink">
                                {{ $roadmap['next_lesson'] ? $roadmap['next_lesson']->title : 'All Published Lessons Complete!' }}
                            </h2>
                            <p class="mt-1.5 max-w-xl text-sm leading-relaxed text-ink-secondary">
                                @if ($roadmap['next_lesson'])
                                    {{ $roadmap['next_lesson']->summary }} ({{ $roadmap['next_lesson']->estimated_minutes }} min)
                                @else
                                    Review any completed lesson to reinforce retention, or explore another learning path.
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($roadmap['next_lesson'])
                                <x-button variant="primary" size="sm" :href="route('lessons.show', $roadmap['next_lesson'])">
                                    <span>Continue Learning</span>
                                </x-button>
                            @endif
                            <x-button variant="secondary" size="sm" :href="route('roadmap.index')">
                                <span>Full Roadmap</span>
                            </x-button>
                        </div>

                        @if ($roadmap['next_lesson'])
                            <x-circle-action :href="route('lessons.show', $roadmap['next_lesson'])" label="Start next lesson">
                                <x-lucide-arrow-right class="h-5 w-5" aria-hidden="true" />
                            </x-circle-action>
                        @endif
                    </div>
                </x-card>
            @else
                <x-card tone="sage" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-surface text-ink">
                            <x-lucide-compass class="h-5 w-5" aria-hidden="true" />
                        </span>
                        <x-badge variant="white">Step 1</x-badge>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-ink-secondary">Welcome, {{ $user->name }}</p>
                        <h2 class="mt-1 text-2xl font-extrabold tracking-tight text-ink">Choose your learning path</h2>
                        <p class="mt-1.5 text-sm leading-relaxed text-ink-secondary">
                            Pick PHP + Laravel, Java + Spring Boot, JavaScript + Next.js, or JavaScript + NestJS to unlock your 8-stage roadmap and first 12-step lesson.
                        </p>
                    </div>
                    <x-button variant="primary" :href="route('paths.index')">
                        <span>Explore Learning Paths</span>
                        <x-lucide-arrow-right class="h-4 w-4" aria-hidden="true" />
                    </x-button>
                </x-card>
            @endif

            {{-- Compact 2-Column KPI Cards (Dribbble Screen 2: Sage "Achieved" + Butter "Streak") --}}
            <div class="cq-stagger grid gap-4 sm:grid-cols-2">
                <x-card tone="sage" class="cq-card-lift flex flex-col justify-between gap-5">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-surface text-ink">
                            <x-lucide-check-circle-2 class="h-4.5 w-4.5" aria-hidden="true" />
                        </span>
                        <span class="text-sm font-semibold text-ink">Achieved</span>
                    </div>

                    <div class="flex items-end justify-between">
                        <div>
                            <p class="text-4xl font-extrabold tracking-tight tabular-nums text-ink">
                                {{ $roadmap ? $roadmap['completed_required_lessons'] : 0 }}
                            </p>
                            <p class="mt-0.5 text-xs font-medium text-ink-secondary">
                                {{ $roadmap ? 'of '.$roadmap['total_required_lessons'].' required lessons' : 'lessons completed' }}
                            </p>
                        </div>

                        <x-circle-action :href="route('lessons.index')" label="View lessons" size="sm">
                            <x-lucide-arrow-up-right class="h-4 w-4" aria-hidden="true" />
                        </x-circle-action>
                    </div>
                </x-card>

                <x-card tone="butter" class="cq-card-lift flex flex-col justify-between gap-5">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-surface text-ink">
                            <x-lucide-flame class="h-4.5 w-4.5" aria-hidden="true" />
                        </span>
                        <span class="text-sm font-semibold text-ink">Daily Streak</span>
                    </div>

                    <div class="flex items-end justify-between">
                        <div>
                            <p class="text-4xl font-extrabold tracking-tight tabular-nums text-ink">
                                {{ $user->streak?->current_streak ?? 0 }}
                            </p>
                            <p class="mt-0.5 text-xs font-medium text-ink-secondary">
                                Longest: {{ $user->streak?->longest_streak ?? 0 }} {{ Str::plural('day', $user->streak?->longest_streak ?? 0) }}
                            </p>
                        </div>

                        <x-circle-action :href="route('achievements.index')" label="View achievements" size="sm">
                            <x-lucide-arrow-up-right class="h-4 w-4" aria-hidden="true" />
                        </x-circle-action>
                    </div>
                </x-card>
            </div>

            {{-- Horizontal Soft-Sage Lesson Rows (Dribbble Screen 3 style) --}}
            @if ($activePath && $roadmap)
                @php
                    $upcomingItems = collect($roadmap['stages'])
                        ->flatMap(fn ($stage) => collect($stage['modules'])->flatMap(fn ($mod) => $mod['lessons']))
                        ->filter(fn ($item) => $item['status']->value !== 'completed')
                        ->take(4);
                @endphp

                <section class="space-y-3">
                    <div class="flex items-center justify-between px-1">
                        <h3 class="text-base font-bold tracking-tight text-ink">Up Next on Your Roadmap</h3>
                        <a href="{{ route('lessons.index') }}" class="text-xs font-semibold text-ink-secondary hover:text-ink">See all &rarr;</a>
                    </div>

                    <div class="space-y-2.5">
                        @forelse ($upcomingItems as $item)
                            @php
                                $lesson = $item['lesson'];
                                $status = $item['status'];
                            @endphp
                            <div class="cq-card-lift flex items-center justify-between gap-3 rounded-[20px] {{ $status->value === 'locked' ? 'bg-surface-muted' : 'bg-sage-soft' }} px-4 py-3.5">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-surface text-ink">
                                        @if ($status->value === 'locked')
                                            <x-lucide-lock class="h-4 w-4 text-ink-muted" aria-hidden="true" />
                                        @else
                                            <x-lucide-book-open class="h-4 w-4" aria-hidden="true" />
                                        @endif
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold {{ $status->value === 'locked' ? 'text-ink-muted' : 'text-ink' }}">
                                            {{ $lesson->title }}
                                        </p>
                                        <p class="text-xs text-ink-secondary">
                                            {{ $lesson->estimated_minutes }} min &bull; {{ $status->label() }}
                                        </p>
                                    </div>
                                </div>

                                @if ($status->value === 'locked')
                                    <x-badge variant="white">Locked</x-badge>
                                @else
                                    <x-circle-action :href="route('lessons.show', $lesson)" label="Open {{ $lesson->title }}" size="sm">
                                        <x-lucide-arrow-right class="h-4 w-4" aria-hidden="true" />
                                    </x-circle-action>
                                @endif
                            </div>
                        @empty
                            <x-card tone="surface">
                                <p class="text-sm text-ink-secondary">All published lessons in your path are complete! Visit <a href="{{ route('roadmap.index') }}" class="font-semibold text-ink underline">My Roadmap</a> to review.</p>
                            </x-card>
                        @endforelse
                    </div>
                </section>
            @endif

            {{-- Today's Daily Missions --}}
            <x-card tone="surface" class="space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold tracking-tight text-ink">Today&apos;s Daily Missions</h3>
                        <p class="text-xs text-ink-secondary">Small daily goals keep your streak and momentum alive.</p>
                    </div>
                    <a href="{{ route('achievements.index') }}" class="text-xs font-semibold text-ink-secondary hover:text-ink">All badges &rarr;</a>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($todayMissions as $userMission)
                        @php
                            $mission = $userMission->dailyMission;
                            $pct = $mission->target_count > 0
                                ? (int) round(($userMission->progress_count / $mission->target_count) * 100)
                                : 0;
                        @endphp
                        <div class="space-y-2 rounded-[18px] bg-canvas p-3.5">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="font-semibold text-ink">{{ $mission->title }}</span>
                                @if ($userMission->isCompleted())
                                    <x-badge variant="success">Done</x-badge>
                                @else
                                    <x-badge variant="xp">+{{ $mission->xp_reward }}</x-badge>
                                @endif
                            </div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-surface-muted">
                                <div class="h-full rounded-full {{ $userMission->isCompleted() ? 'bg-success' : 'bg-lilac-strong' }}" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-card>
        </div>

        {{-- Right Analytics Column (5 cols) — Radial Lilac Gauge + Sage Monthly Calendar --}}
        <div class="cq-stagger space-y-6 xl:col-span-5">
            {{-- Soft Lilac Radial Horseshoe Progress Gauge (Dribbble Screen 2) --}}
            <x-card tone="lilac" class="cq-card-lift space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-surface text-ink">
                            <x-lucide-gauge class="h-4.5 w-4.5" aria-hidden="true" />
                        </span>
                        <h3 class="text-base font-bold tracking-tight text-ink">Progress</h3>
                    </div>
                    <x-badge variant="white">Level {{ $levelProgress['current_level'] }}</x-badge>
                </div>

                <div class="relative mx-auto flex h-52 w-56 items-center justify-center">
                    <svg viewBox="0 0 200 180" class="h-full w-full" aria-label="Learning progress gauge">
                        {{-- 240-degree background white track --}}
                        <circle
                            cx="100"
                            cy="104"
                            r="74"
                            fill="none"
                            stroke="var(--cq-surface)"
                            stroke-width="18"
                            stroke-linecap="round"
                            stroke-dasharray="310 465"
                            transform="rotate(150 100 104)"
                        />
                        {{-- Active warm butter-gold progress arc --}}
                        <circle
                            cx="100"
                            cy="104"
                            r="74"
                            fill="none"
                            stroke="var(--cq-butter-strong)"
                            stroke-width="18"
                            stroke-linecap="round"
                            stroke-dasharray="{{ $arcFill }} 465"
                            transform="rotate(150 100 104)"
                            class="cq-arc-animate"
                            style="--cq-arc-length: {{ $arcFill }}"
                        />
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center pt-5 text-center">
                        <p class="text-4xl font-extrabold tracking-tight tabular-nums text-ink">{{ number_format($user->total_xp) }}</p>
                        <p class="mt-0.5 text-xs font-semibold text-ink-secondary">XP Score</p>
                    </div>
                </div>

                <div class="flex items-center justify-between rounded-full bg-surface/80 px-4 py-2 text-xs font-medium text-ink">
                    <span>Level progress</span>
                    <span class="font-mono font-bold">{{ $levelProgress['xp_in_level'] }} / {{ $levelProgress['xp_needed'] }} XP</span>
                </div>
            </x-card>

            {{-- Sage Mint Monthly Activity Calendar (Dribbble Screen 3) --}}
            <x-card tone="sage" class="space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-surface text-ink">
                            <x-lucide-calendar class="h-4.5 w-4.5" aria-hidden="true" />
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-ink">{{ $calendarNow->format('F Y') }}</h3>
                            <p class="text-[11px] text-ink-secondary">Learning Schedule Plan</p>
                        </div>
                    </div>
                    <x-badge variant="white">{{ count($activeDaysInMonth) }} active {{ Str::plural('day', count($activeDaysInMonth)) }}</x-badge>
                </div>

                <div class="grid grid-cols-7 gap-1.5 text-center">
                    @foreach (['M', 'T', 'W', 'T', 'F', 'S', 'S'] as $dow)
                        <span class="pb-1 text-[11px] font-bold text-ink-secondary">{{ $dow }}</span>
                    @endforeach

                    @for ($blank = 0; $blank < $leadingBlanks; $blank++)
                        <span></span>
                    @endfor

                    @for ($day = 1; $day <= $daysInMonth; $day++)
                        @php
                            $isToday = $day === $todayDay;
                            $isActive = isset($activeDayLookup[$day]);
                        @endphp
                        <span
                            class="mx-auto flex h-8 w-8 items-center justify-center rounded-full text-xs font-semibold tabular-nums {{ $isToday ? 'bg-ink text-white dark:text-slate-950' : ($isActive ? 'bg-lilac text-ink' : 'bg-surface text-ink') }}"
                            @if ($isToday) aria-current="date" @endif
                        >
                            {{ $day }}
                        </span>
                    @endfor
                </div>
            </x-card>

            {{-- Weekly Learning Activity --}}
            <x-card tone="surface" class="space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold tracking-tight text-ink">Weekly Learning Activity</h3>
                        <p class="text-xs text-ink-secondary">Last 7 days ({{ $user->timezone }})</p>
                    </div>
                    <x-badge variant="xp">{{ number_format(collect($weeklyActivity)->sum('points')) }} XP</x-badge>
                </div>

                <div class="grid h-32 grid-cols-7 items-end gap-2 pt-3" aria-label="XP earned per day over the last 7 days">
                    @foreach ($weeklyActivity as $day)
                        <div class="flex h-full flex-col items-center justify-end gap-1.5">
                            <span class="font-mono text-[10px] text-ink-muted">{{ $day['points'] > 0 ? $day['points'] : '' }}</span>
                            <div class="flex h-20 w-full items-end rounded-full bg-surface-muted p-0.5">
                                <div
                                    class="cq-bar-animate w-full rounded-full bg-lilac-strong"
                                    style="height: {{ $day['points'] > 0 ? max(16, $day['height_pct']) : 0 }}%"
                                    title="{{ $day['date'] }}: {{ $day['points'] }} XP"
                                ></div>
                            </div>
                            <span class="text-[11px] font-semibold text-ink-secondary">{{ $day['label'] }}</span>
                        </div>
                    @endforeach
                </div>

                @if ($recentAchievements->isNotEmpty())
                    <div class="border-t border-border pt-3">
                        <p class="mb-2 text-xs font-semibold text-ink-muted">Recent Badges</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($recentAchievements as $unlock)
                                <x-badge variant="lilac">
                                    <x-dynamic-component :component="'lucide-'.$unlock->achievement->icon" class="h-3 w-3" aria-hidden="true" />
                                    <span>{{ $unlock->achievement->title }}</span>
                                </x-badge>
                            @endforeach
                        </div>
                    </div>
                @endif
            </x-card>
        </div>
    </div>
@endcomponent
