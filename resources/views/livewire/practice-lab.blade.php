<div class="space-y-6">
    {{-- Practice Mode Selector Banner --}}
    <x-card tone="lilac" class="space-y-4">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-xl font-extrabold tracking-tight text-ink">Interactive Skill Gym</h2>
                <p class="mt-0.5 text-sm text-ink-secondary">
                    Drill randomized quizzes, practice coding syntax, hunt down bugs, or write code from scratch—fresh order every run.
                </p>
            </div>
            @if ($practiceSolvedCount > 0)
                <x-badge variant="white">
                    <x-lucide-check-circle-2 class="h-3.5 w-3.5 text-success" aria-hidden="true" />
                    <span>{{ $practiceSolvedCount }} solved this session</span>
                </x-badge>
            @endif
        </div>

        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Practice modes">
            @foreach ([
                ['id' => 'quiz', 'label' => 'Random Quiz', 'icon' => 'shuffle'],
                ['id' => 'coding', 'label' => 'Practice Coding', 'icon' => 'code-2'],
                ['id' => 'debugging', 'label' => 'Debugging Drill', 'icon' => 'bug'],
                ['id' => 'making', 'label' => 'Make Code', 'icon' => 'terminal'],
            ] as $tab)
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $mode === $tab['id'] ? 'true' : 'false' }}"
                    wire:click="switchMode('{{ $tab['id'] }}')"
                    class="inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-full px-4 py-2 text-xs font-semibold transition-all duration-200 active:scale-[0.97] {{ $mode === $tab['id'] ? 'bg-ink text-white dark:text-slate-950' : 'bg-surface text-ink hover:bg-surface-muted' }}"
                >
                    <x-dynamic-component :component="'lucide-'.$tab['icon']" class="h-3.5 w-3.5" aria-hidden="true" />
                    <span>{{ $tab['label'] }}</span>
                </button>
            @endforeach
        </div>
    </x-card>

    {{-- MODE 1: RANDOMIZED QUIZ PRACTICE --}}
    @if ($mode === 'quiz')
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-[20px] bg-surface px-4 py-3 border border-border/70">
            <div class="flex flex-wrap items-center gap-2 text-xs text-ink-secondary">
                <span class="font-semibold text-ink">Questions per drill:</span>
                @foreach ([5, 10, 20] as $size)
                    <button
                        type="button"
                        wire:click="$set('quizSize', {{ $size }})"
                        class="cursor-pointer rounded-full px-3 py-1 font-semibold transition-colors {{ $quizSize === $size ? 'bg-ink text-white dark:text-slate-950' : 'bg-surface-muted text-ink-secondary hover:text-ink' }}"
                    >
                        {{ $size }}
                    </button>
                @endforeach
                <span class="text-ink-muted">({{ $poolCount }} in bank)</span>
            </div>

            <x-button type="button" variant="secondary" size="sm" wire:click="startNewQuizDrill">
                <x-lucide-shuffle class="h-3.5 w-3.5" aria-hidden="true" />
                <span>New Shuffled Set</span>
            </x-button>
        </div>

        @if ($quizSubmitted)
            @php
                $pct = $quizTotal > 0 ? (int) round(($quizScore / $quizTotal) * 100) : 0;
            @endphp
            <x-alert :variant="$pct >= 75 ? 'success' : 'warning'">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-semibold">
                        Practice Score: {{ $quizScore }} / {{ $quizTotal }} ({{ $pct }}%)
                    </p>
                    <x-button type="button" variant="secondary" size="sm" wire:click="startNewQuizDrill">
                        <x-lucide-shuffle class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Shuffle Another Drill</span>
                    </x-button>
                </div>
            </x-alert>
        @endif

        <form wire:submit="submitQuizDrill" class="cq-stagger space-y-4">
            @forelse ($quizQuestions as $index => $question)
                @php
                    $chosen = $quizSubmitted ? (int) ($quizAnswers[$question->id] ?? -1) : null;
                    $isCorrect = $quizSubmitted && $chosen === $question->correct_option_index;
                    $displayIndices = $quizOptionOrders[$question->id] ?? array_keys($question->options);
                @endphp

                <x-card class="space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
                                Random Question {{ $index + 1 }} of {{ $quizQuestions->count() }}
                            </p>
                            <h3 class="mt-1 text-base font-bold text-ink">{{ $question->question_text }}</h3>
                        </div>
                        @if ($quizSubmitted)
                            <x-badge :variant="$isCorrect ? 'success' : 'danger'">
                                {{ $isCorrect ? 'Correct' : 'Incorrect' }}
                            </x-badge>
                        @endif
                    </div>

                    @if ($question->code_snippet)
                        <pre class="overflow-x-auto rounded-2xl bg-slate-950 p-4 font-mono text-sm text-slate-100"><code>{{ $question->code_snippet }}</code></pre>
                    @endif

                    <fieldset class="space-y-2" @disabled($quizSubmitted)>
                        <legend class="sr-only">Options for Question {{ $index + 1 }}</legend>
                        @foreach ($displayIndices as $optIndex)
                            @php
                                $highlight = '';
                                if ($quizSubmitted) {
                                    if ($optIndex === $question->correct_option_index) {
                                        $highlight = 'border-success bg-success-soft';
                                    } elseif ($chosen === $optIndex) {
                                        $highlight = 'border-danger bg-danger-soft';
                                    }
                                }
                            @endphp
                            <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-2xl border border-border bg-canvas px-4 py-2.5 text-sm text-ink {{ $highlight }}">
                                <input
                                    type="radio"
                                    wire:model="quizAnswers.{{ $question->id }}"
                                    value="{{ $optIndex }}"
                                    @disabled($quizSubmitted)
                                    class="h-4 w-4 accent-slate-900 dark:accent-white"
                                />
                                <span>{{ $question->options[$optIndex] ?? '' }}</span>
                            </label>
                        @endforeach
                    </fieldset>

                    @error("quizAnswers.{$question->id}")
                        <p class="text-xs font-medium text-danger" role="alert">{{ $message }}</p>
                    @enderror

                    @if ($quizSubmitted)
                        <div class="rounded-2xl bg-canvas p-3.5 text-xs leading-relaxed text-ink-secondary">
                            <strong class="text-ink">Explanation:</strong> {{ $question->explanation }}
                        </div>
                    @endif
                </x-card>
            @empty
                <x-card>
                    <p class="text-sm text-ink-secondary">No quiz questions available yet.</p>
                </x-card>
            @endforelse

            @if (! $quizSubmitted && $quizQuestions->isNotEmpty())
                <div class="flex justify-end">
                    <x-button type="submit" variant="primary">
                        <x-lucide-check-circle-2 class="h-4 w-4" aria-hidden="true" />
                        <span>Check Random Drill</span>
                    </x-button>
                </div>
            @endif
        </form>
    @else
        {{-- MODES 2–4: CODING / DEBUGGING / MAKE CODE PRACTICE --}}
        @if ($exercise)
            <x-card class="cq-enter space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-badge variant="sage">{{ $exercise->type->label() }}</x-badge>
                            <x-badge variant="neutral">{{ $exercise->difficulty->label() }}</x-badge>
                            <x-badge variant="white">{{ $poolCount }} challenges in this mode</x-badge>
                        </div>
                        <h3 class="text-lg font-extrabold tracking-tight text-ink">{{ $exercise->title }}</h3>
                        <p class="text-xs text-ink-muted">Objective: {{ $exercise->learning_objective }}</p>
                    </div>

                    <x-button type="button" variant="secondary" size="sm" wire:click="nextRandomExercise">
                        <x-lucide-shuffle class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Next Random Challenge</span>
                    </x-button>
                </div>

                @if ($exercise->execution_mode->value === 'sandbox_pending')
                    <div class="flex items-start gap-2 rounded-2xl bg-surface-muted px-4 py-2.5 text-xs text-ink-secondary">
                        <x-lucide-shield-alert class="mt-0.5 h-4 w-4 shrink-0 text-xp" aria-hidden="true" />
                        <span>
                            <strong>{{ $exercise->execution_mode->label() }}:</strong>
                            Your code is verified deterministically—never executed directly on the server.
                        </span>
                    </div>
                @endif

                <p class="text-sm leading-relaxed text-ink">{{ $exercise->problem_description }}</p>

                @if ($exercise->starter_code && ! $exercise->type->usesCodeEditor())
                    <pre class="overflow-x-auto rounded-2xl bg-slate-950 p-4 font-mono text-sm text-slate-100"><code>{{ $exercise->starter_code }}</code></pre>
                @endif

                <form wire:submit="checkPracticeExercise" class="space-y-4">
                    @if ($exercise->type->value === 'mcq' && ! empty($exercise->options))
                        <fieldset class="space-y-2">
                            @foreach ($exercise->options as $key => $optionLabel)
                                <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-2xl border border-border bg-canvas px-4 py-2.5 text-sm text-ink">
                                    <input type="radio" wire:model="submittedAnswer" value="{{ $key }}" class="h-4 w-4 accent-slate-900 dark:accent-white" />
                                    <span class="font-mono text-xs uppercase text-ink-muted">{{ $key }}.</span>
                                    <span class="font-mono text-sm">{{ $optionLabel }}</span>
                                </label>
                            @endforeach
                        </fieldset>
                    @elseif ($exercise->type->usesCodeEditor())
                        <div class="space-y-1.5">
                            <label for="practice-code-editor" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted">
                                Code Editor ({{ $exercise->code_language ?? 'php' }})
                            </label>
                            <textarea
                                id="practice-code-editor"
                                wire:model="submittedAnswer"
                                rows="8"
                                spellcheck="false"
                                class="block w-full rounded-2xl border border-border-strong bg-slate-950 p-4 font-mono text-sm leading-relaxed text-slate-100"
                            ></textarea>
                        </div>
                    @else
                        <div class="space-y-1.5">
                            <label for="practice-text-input" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted">
                                Your Answer
                            </label>
                            <input
                                id="practice-text-input"
                                type="text"
                                wire:model="submittedAnswer"
                                placeholder="Type your answer..."
                                class="block min-h-11 w-full rounded-2xl border border-border-strong bg-canvas px-4 py-2 font-mono text-sm text-ink"
                            />
                        </div>
                    @endif

                    @error('submittedAnswer')
                        <p class="text-xs font-medium text-danger" role="alert">{{ $message }}</p>
                    @enderror

                    @php
                        $hints = $exercise->hints ?? [];
                        $totalHints = count($hints);
                    @endphp

                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-button type="submit" variant="primary" size="sm" wire:loading.attr="disabled">
                                <x-lucide-play class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Check Solution</span>
                            </x-button>

                            @if ($revealedHintsCount < $totalHints)
                                <x-button type="button" variant="secondary" size="sm" wire:click="revealNextHint">
                                    <x-lucide-lightbulb class="h-3.5 w-3.5 text-xp" aria-hidden="true" />
                                    <span>Hint {{ $revealedHintsCount + 1 }}/{{ $totalHints }}</span>
                                </x-button>
                            @endif

                            @if (! $showExplanation && $revealedHintsCount >= $totalHints)
                                <x-button type="button" variant="ghost" size="sm" wire:click="revealExplanation">
                                    <span>Show Explanation</span>
                                </x-button>
                            @endif
                        </div>

                        <x-button variant="ghost" size="sm" :href="route('ai.index', ['lesson' => $exercise->lesson->slug])">
                            <x-lucide-sparkles class="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Ask AI Tutor</span>
                        </x-button>
                    </div>
                </form>

                @if ($revealedHintsCount > 0 && ! empty($hints))
                    <div class="space-y-1.5 rounded-2xl bg-butter p-4 text-sm text-ink">
                        <p class="text-xs font-bold uppercase tracking-wider">Progressive Hints</p>
                        @foreach (array_slice($hints, 0, $revealedHintsCount) as $idx => $hint)
                            <p><strong>Hint {{ $idx + 1 }}:</strong> {{ $hint }}</p>
                        @endforeach
                    </div>
                @endif

                @if ($latestFeedback)
                    <x-alert :variant="$latestPassed ? 'success' : 'danger'">
                        <p class="font-semibold">{{ $latestFeedback }}</p>
                        @if (! empty($latestTestResults))
                            <ul class="mt-2 space-y-1 text-xs">
                                @foreach ($latestTestResults as $check)
                                    <li class="flex items-center gap-1.5">
                                        @if ($check['passed'])
                                            <x-lucide-check class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                        @else
                                            <x-lucide-x class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                        @endif
                                        <span>{{ $check['label'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </x-alert>
                @endif

                @if ($showExplanation)
                    <div class="rounded-2xl bg-canvas p-4 text-sm text-ink">
                        <p class="text-xs font-bold uppercase tracking-wider text-ink-muted">Explanation</p>
                        <p class="mt-1 leading-relaxed">{{ $exercise->explanation }}</p>
                    </div>
                @endif
            </x-card>
        @else
            <x-card>
                <p class="text-sm text-ink-secondary">No practice challenges found for this mode yet.</p>
            </x-card>
        @endif
    @endif
</div>
