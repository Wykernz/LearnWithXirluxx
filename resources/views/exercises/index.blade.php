@component('layouts.app', ['title' => 'Challenges & Quizzes', 'heading' => 'Challenges & Quizzes — '.$activePath->name])
    <section class="space-y-3">
        <div>
            <h2 class="text-lg font-semibold text-ink">Module Knowledge Assessments</h2>
            <p class="text-sm text-ink-secondary">Verify genuine understanding with graded quizzes and detailed explanations.</p>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            @forelse ($quizzes as $quiz)
                @php
                    $scoreRow = $bestQuizScores->get($quiz->id);
                    $passed = $scoreRow && (bool) $scoreRow->has_passed;
                @endphp
                <x-card class="flex flex-col justify-between gap-4">
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-badge variant="accent">Stage {{ $quiz->module->roadmapStage->stage_number }}</x-badge>
                            <x-badge variant="xp">+{{ $quiz->xp_reward }} XP</x-badge>
                            @if ($passed)
                                <x-badge variant="success">Passed ({{ $scoreRow->best_pct }}%)</x-badge>
                            @elseif ($scoreRow)
                                <x-badge variant="neutral">Best: {{ $scoreRow->best_pct }}%</x-badge>
                            @endif
                        </div>
                        <h3 class="text-base font-semibold text-ink">{{ $quiz->title }}</h3>
                        <p class="text-sm text-ink-secondary">{{ $quiz->description }}</p>
                        <p class="text-xs text-ink-muted">{{ $quiz->questions_count }} questions &bull; Pass at {{ $quiz->passing_score_percentage }}%</p>
                    </div>

                    <x-button variant="primary" size="sm" :href="route('quizzes.show', $quiz)">
                        <span>{{ $scoreRow ? 'Retake / Review Quiz' : 'Start Assessment' }}</span>
                        <x-lucide-arrow-right class="h-4 w-4" aria-hidden="true" />
                    </x-button>
                </x-card>
            @empty
                <x-card>
                    <p class="text-sm text-ink-secondary">No module quizzes published for this learning path yet.</p>
                </x-card>
            @endforelse
        </div>
    </section>

    <section class="space-y-3">
        <div>
            <h2 class="text-lg font-semibold text-ink">Interactive Coding Exercises</h2>
            <p class="text-sm text-ink-secondary">Practice directly inside each lesson—every exercise validates deterministically with progressive hints.</p>
        </div>

        <div class="space-y-3">
            @forelse ($exerciseCards as $card)
                @php
                    $exercise = $card['exercise'];
                @endphp
                <x-card class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-sm font-semibold text-ink">{{ $exercise->title }}</h3>
                            <x-badge variant="neutral">{{ $exercise->type->label() }}</x-badge>
                            @if ($card['passed'])
                                <x-badge variant="success">Solved</x-badge>
                            @elseif (! $card['unlocked'])
                                <x-badge variant="neutral">Locked</x-badge>
                            @endif
                        </div>
                        <p class="text-xs text-ink-secondary">
                            Lesson: {{ $exercise->lesson->title }}
                            @if ($card['attempts'] > 0)
                                &bull; {{ $card['attempts'] }} {{ Str::plural('attempt', $card['attempts']) }}
                            @endif
                        </p>
                    </div>

                    <div class="shrink-0">
                        @if ($card['unlocked'])
                            <x-button variant="secondary" size="sm" :href="route('lessons.show', $exercise->lesson).'#practice-exercises'">
                                <span>{{ $card['passed'] ? 'Review Exercise' : 'Open Exercise' }}</span>
                            </x-button>
                        @else
                            <span class="inline-flex items-center gap-1 text-xs font-medium text-ink-muted">
                                <x-lucide-lock class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Complete prerequisite lesson</span>
                            </span>
                        @endif
                    </div>
                </x-card>
            @empty
                <x-card>
                    <p class="text-sm text-ink-secondary">No exercises published for this path yet.</p>
                </x-card>
            @endforelse
        </div>
    </section>
@endcomponent
