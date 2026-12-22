<div class="space-y-6">
    @if ($submitted && $latestAttempt)
        <x-alert :variant="$latestAttempt->passed ? 'success' : 'warning'">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="font-semibold">
                        {{ $latestAttempt->passed ? 'Quiz Passed!' : 'Keep Practicing — Not Passed Yet' }}
                        ({{ $latestAttempt->score }}/{{ $latestAttempt->total_questions }} &bull; {{ $latestAttempt->percentage }}%)
                    </p>
                    <p class="mt-0.5 text-xs">
                        Passing score: {{ $quiz->passing_score_percentage }}% &bull; Best score: {{ $bestPercentage }}% ({{ $attemptCount }} {{ Str::plural('attempt', $attemptCount) }})
                    </p>
                </div>
                <x-button type="button" variant="secondary" size="sm" wire:click="retake">
                    <x-lucide-shuffle class="h-3.5 w-3.5" aria-hidden="true" />
                    <span>Retake (Shuffled)</span>
                </x-button>
            </div>
        </x-alert>
    @else
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-[18px] bg-surface-muted px-4 py-2.5 text-xs text-ink-secondary">
            <div class="flex flex-wrap items-center gap-2">
                <x-badge variant="white">
                    <x-lucide-shuffle class="h-3 w-3" aria-hidden="true" />
                    <span>Questions &amp; options randomized</span>
                </x-badge>
                @if ($attemptCount > 0)
                    <span>Attempts: {{ $attemptCount }} &bull; Best: <strong class="text-ink">{{ $bestPercentage }}%</strong></span>
                @endif
            </div>
            <button
                type="button"
                wire:click="retake"
                class="inline-flex cursor-pointer items-center gap-1 rounded-full bg-surface px-3 py-1 font-semibold text-ink transition-colors hover:bg-lilac"
            >
                <x-lucide-shuffle class="h-3 w-3" aria-hidden="true" />
                <span>Reshuffle</span>
            </button>
        </div>
    @endif

    <form wire:submit="submit" class="cq-stagger space-y-5">
        @foreach ($orderedQuestions as $index => $question)
            @php
                $selectedIndex = $submitted && $latestAttempt
                    ? ($latestAttempt->answers[(string) $question->id] ?? null)
                    : null;
                $isQuestionCorrect = $submitted && $selectedIndex === $question->correct_option_index;
                $displayOptionIndices = $optionOrders[$question->id] ?? array_keys($question->options);
            @endphp

            <x-card class="space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Question {{ $index + 1 }} of {{ $orderedQuestions->count() }}</p>
                        <h2 class="text-base font-bold text-ink">{{ $question->question_text }}</h2>
                    </div>

                    @if ($submitted)
                        <x-badge :variant="$isQuestionCorrect ? 'success' : 'danger'">
                            {{ $isQuestionCorrect ? 'Correct' : 'Incorrect' }}
                        </x-badge>
                    @endif
                </div>

                @if ($question->code_snippet)
                    <pre class="overflow-x-auto rounded-2xl bg-slate-950 p-4 font-mono text-sm text-slate-100"><code>{{ $question->code_snippet }}</code></pre>
                @endif

                <fieldset class="space-y-2" @disabled($submitted)>
                    <legend class="sr-only">Options for Question {{ $index + 1 }}</legend>
                    @foreach ($displayOptionIndices as $optIndex)
                        @php
                            $optionText = $question->options[$optIndex] ?? '';
                            $highlight = '';
                            if ($submitted) {
                                if ($optIndex === $question->correct_option_index) {
                                    $highlight = 'border-success bg-success-soft';
                                } elseif ($selectedIndex === $optIndex) {
                                    $highlight = 'border-danger bg-danger-soft';
                                }
                            }
                        @endphp
                        <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-2xl border border-border bg-canvas px-4 py-2.5 text-sm text-ink transition-colors hover:border-ink/40 {{ $highlight }}">
                            <input
                                type="radio"
                                wire:model="answers.{{ $question->id }}"
                                value="{{ $optIndex }}"
                                @disabled($submitted)
                                class="h-4 w-4 accent-slate-900 dark:accent-white"
                            />
                            <span>{{ $optionText }}</span>
                        </label>
                    @endforeach
                </fieldset>

                @error("answers.{$question->id}")
                    <p class="text-xs font-medium text-danger" role="alert">{{ $message }}</p>
                @enderror

                @if ($submitted)
                    <div class="rounded-2xl bg-canvas p-3.5 text-xs leading-relaxed text-ink-secondary">
                        <strong class="text-ink">Why:</strong> {{ $question->explanation }}
                    </div>
                @endif
            </x-card>
        @endforeach

        @unless ($submitted)
            <div class="flex justify-end">
                <x-button type="submit" variant="primary" wire:loading.attr="disabled">
                    <x-lucide-check-circle-2 class="h-4 w-4" aria-hidden="true" />
                    <span wire:loading.remove wire:target="submit">Submit Assessment</span>
                    <span wire:loading wire:target="submit">Grading...</span>
                </x-button>
            </div>
        @endunless
    </form>
</div>
