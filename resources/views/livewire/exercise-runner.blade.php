<div class="rounded-xl border border-border bg-surface p-5 sm:p-6 space-y-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <x-badge variant="accent">{{ $exercise->type->label() }}</x-badge>
                <x-badge variant="neutral">{{ $exercise->difficulty->label() }}</x-badge>
                <x-badge variant="xp">+{{ $exercise->xp_reward }} XP</x-badge>
                @if ($hasPassed)
                    <x-badge variant="success">
                        <x-lucide-check-circle-2 class="h-3 w-3" aria-hidden="true" />
                        <span>Solved</span>
                    </x-badge>
                @endif
            </div>
            <h3 class="text-base font-semibold text-ink sm:text-lg">{{ $exercise->title }}</h3>
            <p class="text-xs text-ink-muted">Objective: {{ $exercise->learning_objective }}</p>
        </div>

        @if ($attemptCount > 0)
            <span class="text-xs text-ink-muted">
                {{ $attemptCount }} {{ Str::plural('attempt', $attemptCount) }}
            </span>
        @endif
    </div>

    @if ($exercise->execution_mode->value === 'sandbox_pending')
        <div class="flex items-start gap-2 rounded-lg border border-border bg-surface-muted px-3.5 py-2.5 text-xs text-ink-secondary">
            <x-lucide-shield-alert class="mt-0.5 h-4 w-4 shrink-0 text-xp" aria-hidden="true" />
            <span>
                <strong>{{ $exercise->execution_mode->label() }}:</strong>
                Your code is checked deterministically without executing arbitrary code on the server.
            </span>
        </div>
    @endif

    <p class="text-sm leading-relaxed text-ink">{{ $exercise->problem_description }}</p>

    @if ($exercise->starter_code && ! $exercise->type->usesCodeEditor())
        <div class="overflow-hidden rounded-lg border border-border bg-slate-950 text-slate-100">
            <div class="border-b border-slate-800 px-3.5 py-1.5 font-mono text-[11px] uppercase text-slate-400">
                {{ $exercise->code_language ?? 'code' }}
            </div>
            <pre class="overflow-x-auto p-4 font-mono text-sm leading-relaxed"><code>{{ $exercise->starter_code }}</code></pre>
        </div>
    @endif

    <form wire:submit="submit" class="space-y-4">
        @if ($exercise->type->value === 'mcq' && ! empty($exercise->options))
            <fieldset class="space-y-2">
                <legend class="sr-only">Choose the best answer</legend>
                @foreach ($exercise->options as $key => $optionLabel)
                    <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border border-border bg-canvas px-3.5 py-2.5 text-sm text-ink transition-colors hover:border-accent">
                        <input
                            type="radio"
                            wire:model="submittedAnswer"
                            value="{{ $key }}"
                            class="h-4 w-4 accent-teal-600"
                        />
                        <span class="font-mono text-xs uppercase text-ink-muted">{{ $key }}.</span>
                        <span class="font-mono text-sm">{{ $optionLabel }}</span>
                    </label>
                @endforeach
            </fieldset>
        @elseif ($exercise->type->usesCodeEditor())
            <div class="space-y-1.5">
                <label for="exercise-code-{{ $exercise->id }}" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted">
                    Your Code ({{ $exercise->code_language ?? 'code' }})
                </label>
                <textarea
                    id="exercise-code-{{ $exercise->id }}"
                    wire:model="submittedAnswer"
                    rows="6"
                    spellcheck="false"
                    class="block w-full rounded-lg border border-border-strong bg-slate-950 p-3.5 font-mono text-sm leading-relaxed text-slate-100 placeholder:text-slate-500"
                ></textarea>
            </div>
        @else
            <div class="space-y-1.5">
                <label for="exercise-answer-{{ $exercise->id }}" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted">
                    Your Answer
                </label>
                <input
                    id="exercise-answer-{{ $exercise->id }}"
                    type="text"
                    wire:model="submittedAnswer"
                    placeholder="Type your exact answer..."
                    class="block min-h-11 w-full rounded-lg border border-border-strong bg-canvas px-3.5 py-2 font-mono text-sm text-ink placeholder:text-ink-muted"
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

        <div class="flex flex-wrap items-center gap-2.5">
            <x-button type="submit" variant="primary" size="sm" wire:loading.attr="disabled">
                <x-lucide-play class="h-3.5 w-3.5" aria-hidden="true" />
                <span wire:loading.remove wire:target="submit">Check Answer</span>
                <span wire:loading wire:target="submit">Checking...</span>
            </x-button>

            @if ($revealedHintsCount < $totalHints)
                <x-button type="button" variant="secondary" size="sm" wire:click="revealNextHint">
                    <x-lucide-lightbulb class="h-3.5 w-3.5 text-xp" aria-hidden="true" />
                    <span>Show Hint {{ $revealedHintsCount + 1 }} of {{ $totalHints }}</span>
                </x-button>
            @endif

            @if (! $showExplanation && $attemptCount > 0 && $revealedHintsCount >= $totalHints)
                <x-button type="button" variant="ghost" size="sm" wire:click="revealExplanation">
                    <span>Show Explanation</span>
                </x-button>
            @endif
        </div>
    </form>

    @if ($revealedHintsCount > 0 && ! empty($hints))
        <div class="space-y-2 rounded-lg border border-xp/25 bg-xp-soft p-4">
            <p class="text-xs font-semibold uppercase tracking-wider text-xp">Progressive Hints</p>
            <ol class="space-y-1.5 text-sm text-ink">
                @foreach (array_slice($hints, 0, $revealedHintsCount) as $idx => $hint)
                    <li><span class="font-semibold">Hint {{ $idx + 1 }}:</span> {{ $hint }}</li>
                @endforeach
            </ol>
        </div>
    @endif

    @if ($latestFeedback)
        <x-alert :variant="$latestPassed ? 'success' : 'danger'">
            <p class="font-medium">{{ $latestFeedback }}</p>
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
        <div class="rounded-lg border border-border bg-canvas p-4 text-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-accent">Explanation</p>
            <p class="mt-1.5 leading-relaxed text-ink">{{ $exercise->explanation }}</p>
        </div>
    @endif
</div>
