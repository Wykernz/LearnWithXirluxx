@component('layouts.app', ['title' => 'Learning Paths', 'heading' => 'Choose Your Learning Path'])
    <p class="max-w-3xl text-sm leading-relaxed text-ink-secondary">
        Pick the programming language and framework you want to master. Each path progresses through 8 structured stages—from absolute beginner to job readiness. Switching paths never deletes your previous progress.
    </p>

    @php
        $tones = ['sage', 'lilac', 'butter', 'sage'];
    @endphp

    <div class="cq-stagger grid gap-5 md:grid-cols-2">
        @foreach ($paths as $index => $path)
            @php
                $isActive = $activePath?->id === $path->id;
                $lessonCount = $path->stages->sum(fn ($s) => $s->modules->sum(fn ($m) => $m->lessons->count()));
                $tone = $tones[$index % count($tones)];
            @endphp

            <x-card :tone="$tone" class="cq-card-lift flex flex-col justify-between gap-6 {{ $isActive ? 'ring-2 ring-ink' : '' }}">
                <div class="space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-surface text-ink">
                            <x-dynamic-component :component="'lucide-'.$path->icon" class="h-5 w-5" aria-hidden="true" />
                        </span>

                        <div class="flex flex-wrap items-center gap-1.5">
                            <x-badge variant="white">~{{ $path->estimated_weeks }} wks</x-badge>
                            @if ($isActive)
                                <x-badge variant="accent">Active Path</x-badge>
                            @endif
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-semibold text-ink-secondary">{{ $path->language }} &bull; {{ $path->framework }}</p>
                        <h2 class="mt-1 text-xl font-extrabold tracking-tight text-ink">{{ $path->name }}</h2>
                        <p class="mt-1.5 text-sm font-medium text-ink">{{ $path->tagline }}</p>
                        <p class="mt-1 text-sm leading-relaxed text-ink-secondary">{{ $path->description }}</p>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3 pt-1">
                    <span class="text-xs font-semibold text-ink-secondary">
                        {{ $path->stages_count }} stages &bull; {{ $lessonCount }} {{ Str::plural('lesson', $lessonCount) }}
                    </span>

                    @if ($isActive)
                        <x-button variant="primary" size="sm" :href="route('roadmap.index')">
                            <span>Open Roadmap</span>
                            <x-lucide-arrow-right class="h-4 w-4" aria-hidden="true" />
                        </x-button>
                    @else
                        <form method="POST" action="{{ route('paths.enroll', $path) }}">
                            @csrf
                            <x-button type="submit" variant="primary" size="sm">
                                <span>{{ $activePath ? 'Switch Path' : 'Start Learning' }}</span>
                                <x-lucide-arrow-right class="h-4 w-4" aria-hidden="true" />
                            </x-button>
                        </form>
                    @endif
                </div>
            </x-card>
        @endforeach
    </div>
@endcomponent
