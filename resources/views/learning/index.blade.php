@component('layouts.app', ['title' => 'Lessons', 'heading' => 'Lessons — '.$roadmap['path']->name])
    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <p class="text-sm text-ink-secondary">
            Every lesson follows the 12-step Xirluxxkodo teaching method: concept, analogy, line-by-line code breakdown, mistakes, practice, and review.
        </p>
        <x-button variant="secondary" size="sm" :href="route('roadmap.index')" class="shrink-0">
            <x-lucide-map class="h-4 w-4" aria-hidden="true" />
            <span>View Full Roadmap</span>
        </x-button>
    </div>

    @php
        $allLessons = collect($roadmap['stages'])
            ->flatMap(function ($stageBlock) {
                return collect($stageBlock['modules'])->flatMap(function ($moduleBlock) use ($stageBlock) {
                    return collect($moduleBlock['lessons'])->map(fn ($item) => array_merge($item, [
                        'stage' => $stageBlock['stage'],
                        'module' => $moduleBlock['module'],
                    ]));
                });
            });
    @endphp

    <div class="space-y-3">
        @forelse ($allLessons as $item)
            @php
                $lesson = $item['lesson'];
                $status = $item['status'];
            @endphp
            <x-card class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div class="space-y-1.5 min-w-0">
                    <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted">
                        <span>Stage {{ $item['stage']->stage_number }}</span>
                        <span>&bull;</span>
                        <span>{{ $item['module']->title }}</span>
                        <span>&bull;</span>
                        <span>{{ $lesson->estimated_minutes }} min</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-semibold text-ink">{{ $lesson->title }}</h2>
                        @unless ($lesson->is_required)
                            <x-badge variant="neutral">Optional</x-badge>
                        @endunless
                        <x-badge :variant="match ($status->value) {
                            'completed' => 'success',
                            'locked' => 'neutral',
                            default => 'accent',
                        }">
                            {{ $status->label() }}
                        </x-badge>
                    </div>

                    <p class="text-sm text-ink-secondary">{{ $lesson->summary }}</p>
                </div>

                <div class="shrink-0">
                    @if ($status->value === 'locked')
                        <span class="inline-flex items-center gap-1.5 text-xs font-medium text-ink-muted">
                            <x-lucide-lock class="h-4 w-4" aria-hidden="true" />
                            <span>Locked</span>
                        </span>
                    @elseif ($status->value === 'completed')
                        <x-button variant="secondary" size="sm" :href="route('lessons.show', $lesson)">
                            <span>Review Lesson</span>
                        </x-button>
                    @else
                        <x-button variant="primary" size="sm" :href="route('lessons.show', $lesson)">
                            <span>{{ $status->value === 'in_progress' ? 'Resume Lesson' : 'Start Lesson' }}</span>
                        </x-button>
                    @endif
                </div>
            </x-card>
        @empty
            <x-card>
                <p class="text-sm text-ink-secondary">No lessons are published for this learning path yet.</p>
            </x-card>
        @endforelse
    </div>
@endcomponent
