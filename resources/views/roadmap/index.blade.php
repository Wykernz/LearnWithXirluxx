@component('layouts.app', ['title' => 'My Roadmap', 'heading' => 'Learning Pathway Status'])
    <x-card tone="lilac" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <x-badge variant="white">{{ $roadmap['path']->name }}</x-badge>
                <x-badge variant="white">
                    {{ $roadmap['completed_required_lessons'] }}/{{ $roadmap['total_required_lessons'] }} required ({{ $roadmap['overall_percentage'] }}%)
                </x-badge>
            </div>
            <h2 class="text-xl font-extrabold tracking-tight text-ink">{{ $roadmap['stages']->count() }}-Stage Structured Roadmap</h2>
            <p class="text-sm text-ink-secondary">
                Required lessons unlock step by step once prerequisites are mastered. Optional topics never block your track.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if ($roadmap['next_lesson'])
                <x-button variant="primary" size="sm" :href="route('lessons.show', $roadmap['next_lesson'])">
                    <span>Continue Learning</span>
                    <x-lucide-arrow-right class="h-4 w-4" aria-hidden="true" />
                </x-button>
            @endif
            <x-button variant="secondary" size="sm" :href="route('paths.index')">
                <span>Switch Path</span>
            </x-button>
        </div>
    </x-card>

    <div class="cq-stagger space-y-5">
        @foreach ($roadmap['stages'] as $stageBlock)
            @php
                $stage = $stageBlock['stage'];
            @endphp

            <x-card tone="surface" class="space-y-4">
                <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                    <div>
                        <x-badge variant="sage" class="mb-1.5">Stage {{ $stage->stage_number }}</x-badge>
                        <h3 class="text-base font-bold tracking-tight text-ink">{{ $stage->title }}</h3>
                        <p class="mt-0.5 text-sm text-ink-secondary">{{ $stage->description }}</p>
                    </div>

                    <div class="shrink-0">
                        @if ($stageBlock['total_required'] > 0)
                            <x-badge variant="lilac">{{ $stageBlock['percentage'] }}% &bull; {{ $stageBlock['completed_required'] }}/{{ $stageBlock['total_required'] }}</x-badge>
                        @else
                            <x-badge variant="neutral">Curriculum expanding</x-badge>
                        @endif
                    </div>
                </div>

                <div class="space-y-4">
                    @foreach ($stageBlock['modules'] as $moduleBlock)
                        @php
                            $module = $moduleBlock['module'];
                        @endphp
                        <div class="space-y-3 rounded-[20px] bg-canvas p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h4 class="text-sm font-bold text-ink">{{ $module->title }}</h4>
                                    <p class="text-xs text-ink-secondary">{{ $module->description }}</p>
                                </div>
                                <x-badge variant="white">
                                    {{ $module->is_required ? 'Required Module' : 'Optional Module' }}
                                </x-badge>
                            </div>

                            @if ($moduleBlock['lessons']->isNotEmpty())
                                <ul class="space-y-2">
                                    @foreach ($moduleBlock['lessons'] as $lessonItem)
                                        @php
                                            $lesson = $lessonItem['lesson'];
                                            $status = $lessonItem['status'];
                                            $missing = $lessonItem['missing_prerequisites'];
                                        @endphp
                                        <li class="cq-card-lift flex flex-col justify-between gap-3 rounded-[18px] {{ $status->value === 'locked' ? 'bg-surface-muted' : ($status->value === 'completed' ? 'bg-sage-soft' : 'bg-sage') }} px-4 py-3.5 sm:flex-row sm:items-center">
                                            <div class="flex items-start gap-3 min-w-0">
                                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-surface text-ink">
                                                    @if ($status->value === 'completed')
                                                        <x-lucide-check-circle-2 class="h-4.5 w-4.5 text-success" aria-hidden="true" />
                                                    @elseif ($status->value === 'locked')
                                                        <x-lucide-lock class="h-4 w-4 text-ink-muted" aria-hidden="true" />
                                                    @else
                                                        <x-lucide-book-open class="h-4 w-4" aria-hidden="true" />
                                                    @endif
                                                </span>

                                                <div class="min-w-0 space-y-0.5">
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <span class="text-sm font-bold {{ $status->value === 'locked' ? 'text-ink-muted' : 'text-ink' }}">
                                                            {{ $lesson->title }}
                                                        </span>
                                                        @unless ($lesson->is_required)
                                                            <x-badge variant="white">Optional</x-badge>
                                                        @endunless
                                                        <span class="text-xs text-ink-secondary">{{ $lesson->estimated_minutes }} min</span>
                                                    </div>

                                                    @if ($status->value === 'locked' && $missing->isNotEmpty())
                                                        <p class="text-xs text-ink-muted">
                                                            Complete first: <span class="font-semibold text-ink-secondary">{{ $missing->pluck('title')->implode(', ') }}</span>
                                                        </p>
                                                    @else
                                                        <p class="text-xs text-ink-secondary">{{ $lesson->summary }}</p>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="shrink-0 pl-13 sm:pl-0">
                                                @if ($status->value === 'locked')
                                                    <x-badge variant="white">Locked</x-badge>
                                                @elseif ($status->value === 'completed')
                                                    <x-button variant="secondary" size="sm" :href="route('lessons.show', $lesson)">
                                                        <x-lucide-rotate-ccw class="h-3.5 w-3.5" aria-hidden="true" />
                                                        <span>Review</span>
                                                    </x-button>
                                                @else
                                                    <x-circle-action :href="route('lessons.show', $lesson)" label="Start {{ $lesson->title }}" size="sm">
                                                        <x-lucide-arrow-right class="h-4 w-4" aria-hidden="true" />
                                                    </x-circle-action>
                                                @endif
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="rounded-[16px] bg-surface px-4 py-3 text-xs text-ink-muted">
                                    Lessons for this stage can be authored and published anytime in the Admin Panel.
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </x-card>
        @endforeach
    </div>
@endcomponent
