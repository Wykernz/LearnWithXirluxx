<div class="grid gap-6 lg:grid-cols-[260px_minmax(0,1fr)]">
    @php
        $markdownOptions = [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ];
    @endphp

    {{-- Conversation History Sidebar --}}
    <aside class="space-y-4">
        <x-card class="space-y-3">
            <x-button type="button" variant="primary" size="sm" wire:click="startNewConversation" class="w-full">
                <x-lucide-plus class="h-4 w-4" aria-hidden="true" />
                <span>New Tutor Session</span>
            </x-button>

            <div class="space-y-1.5">
                <label for="ai-lesson-context" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted">
                    Lesson Context
                </label>
                <select
                    id="ai-lesson-context"
                    wire:model.live="selectedLessonId"
                    class="block min-h-10 w-full rounded-lg border border-border-strong bg-canvas px-2.5 py-1.5 text-xs text-ink"
                >
                    <option value="">General programming help</option>
                    @foreach ($availableLessons as $lessonOption)
                        <option value="{{ $lessonOption->id }}">{{ $lessonOption->title }}</option>
                    @endforeach
                </select>
            </div>

            <div class="rounded-lg border border-border bg-canvas p-3 text-xs space-y-1.5">
                <div class="flex items-center justify-between">
                    <span class="font-medium text-ink-secondary">Daily Quota</span>
                    @if (! empty($quota['unlimited']))
                        <x-badge variant="success">Unlimited</x-badge>
                    @else
                        <span class="font-mono font-semibold text-ink">{{ $quota['remaining_today'] }}/{{ $quota['daily_limit'] }} left</span>
                    @endif
                </div>
                <p class="text-[11px] text-ink-muted">Model: <code>{{ $modelName }}</code></p>
                @if (! empty($configuredFreeProviders))
                    <div class="space-y-1 pt-0.5">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-ink-muted">Active Free AIs</p>
                        <div class="flex flex-wrap gap-1">
                            @foreach ($configuredFreeProviders as $providerLabel)
                                <x-badge variant="sage">{{ $providerLabel }}</x-badge>
                            @endforeach
                        </div>
                    </div>
                @endif
                @if (! empty($isProfessorMode))
                    <div class="pt-1">
                        <x-badge variant="lilac">Elite SWE Professor Mode</x-badge>
                    </div>
                @endif
            </div>
        </x-card>

        <x-card :padded="false">
            <div class="border-b border-border px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Recent Sessions</p>
            </div>
            <div class="divide-y divide-border">
                @forelse ($conversations as $conv)
                    <button
                        type="button"
                        wire:click="selectConversation({{ $conv->id }})"
                        class="flex w-full cursor-pointer flex-col gap-0.5 px-4 py-2.5 text-left text-xs transition-colors {{ $activeConversationId === $conv->id ? 'bg-accent-soft text-accent' : 'text-ink-secondary hover:bg-surface-muted hover:text-ink' }}"
                    >
                        <span class="truncate font-medium">{{ $conv->title }}</span>
                        <span class="text-[11px] text-ink-muted">
                            Hint Tier {{ $conv->hint_level }}/3 &bull; {{ $conv->last_message_at?->diffForHumans() ?? 'New' }}
                        </span>
                    </button>
                @empty
                    <p class="px-4 py-6 text-center text-xs text-ink-muted">No conversations yet.</p>
                @endforelse
            </div>
        </x-card>
    </aside>

    {{-- Main AI Tutor Chat Panel --}}
    <div class="space-y-4">
        @if (! $quota['allowed'])
            <x-alert variant="warning">
                {{ $quota['reason'] }}
            </x-alert>
        @endif

        @if ($errorBanner)
            <x-alert variant="danger">{{ $errorBanner }}</x-alert>
        @endif

        @if ($infoBanner)
            <x-alert variant="success">{{ $infoBanner }}</x-alert>
        @endif

        <x-card class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-3">
                <div>
                    <h2 class="text-base font-semibold text-ink">
                        {{ $activeConversation?->title ?? 'Ask Xirluxxkodo AI Tutor' }}
                    </h2>
                    <p class="text-xs text-ink-secondary">
                        Guided 3-tier hints: starts with gentle nudges before walking through the full solution.
                    </p>
                </div>

                @if ($activeConversation)
                    <x-badge variant="accent">Hint Tier {{ $activeConversation->hint_level }} / 3</x-badge>
                @endif
            </div>

            {{-- Messages Thread --}}
            <div class="space-y-4 max-h-[32rem] overflow-y-auto pr-1">
                @if ($activeConversation && $activeConversation->messages->isNotEmpty())
                    @foreach ($activeConversation->messages as $msg)
                        @if ($msg->role === 'user')
                            <div class="ml-auto max-w-2xl rounded-xl border border-accent/25 bg-accent-soft p-4 text-sm text-ink space-y-2">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-accent">You</p>
                                <p class="whitespace-pre-wrap leading-relaxed">{{ $msg->content }}</p>
                                @if ($msg->submitted_code)
                                    <pre class="overflow-x-auto rounded-lg bg-slate-950 p-3 font-mono text-xs text-slate-100"><code>{{ $msg->submitted_code }}</code></pre>
                                @endif
                            </div>
                        @else
                            <div class="max-w-3xl rounded-xl border border-border bg-canvas p-4 text-sm text-ink space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-accent">
                                        <x-lucide-sparkles class="h-3.5 w-3.5" aria-hidden="true" />
                                        <span>Xirluxxkodo AI Tutor</span>
                                    </span>
                                    @if ($msg->hint_tier > 0)
                                        <span class="text-[11px] text-ink-muted">Hint Tier {{ $msg->hint_tier }}</span>
                                    @endif
                                </div>

                                @if (is_array($msg->structured_payload))
                                    @php
                                        $debug = $msg->structured_payload;
                                    @endphp
                                    <div class="space-y-3">
                                        @foreach ([
                                            'problem_identified' => 'Problem Identified',
                                            'error_explanation' => 'Error Explanation',
                                            'why_it_happens' => 'Why It Happens',
                                            'hint' => 'Hint',
                                            'suggested_correction' => 'Suggested Correction',
                                            'line_by_line_explanation' => 'Line-by-Line Explanation',
                                            'how_to_avoid' => 'How to Avoid Next Time',
                                        ] as $fieldKey => $fieldTitle)
                                            @if (! empty($debug[$fieldKey]))
                                                <div class="rounded-lg border border-border bg-surface p-3">
                                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">{{ $fieldTitle }}</p>
                                                    <div class="cq-prose mt-1 text-sm">
                                                        {!! \Illuminate\Support\Str::markdown($debug[$fieldKey], $markdownOptions) !!}
                                                    </div>
                                                </div>
                                            @endif
                                        @endforeach

                                        @if (! empty($debug['corrected_code']))
                                            <div class="overflow-hidden rounded-lg border border-border bg-slate-950 text-slate-100">
                                                <div class="border-b border-slate-800 px-3 py-1.5 font-mono text-[11px] uppercase text-slate-400">
                                                    Corrected Code
                                                </div>
                                                <pre class="overflow-x-auto p-3.5 font-mono text-xs leading-relaxed"><code>{{ $debug['corrected_code'] }}</code></pre>
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <div class="cq-prose text-sm">
                                        {!! \Illuminate\Support\Str::markdown($msg->content, $markdownOptions) !!}
                                    </div>
                                @endif
                            </div>
                        @endif
                    @endforeach
                @else
                    <div class="rounded-lg border border-dashed border-border bg-canvas p-6 text-center space-y-2">
                        <x-lucide-sparkles class="mx-auto h-6 w-6 text-accent" aria-hidden="true" />
                        <p class="text-sm font-medium text-ink">Ask any question about your current lesson or paste code to debug.</p>
                        <p class="mx-auto max-w-md text-xs text-ink-secondary">
                            Xirluxxkodo AI Tutor explains concepts in everyday language, walks through error messages, and gives progressive hints instead of spoiling the answer immediately.
                        </p>
                    </div>
                @endif
            </div>

            {{-- Quick Instructor Actions --}}
            <div class="flex flex-wrap gap-2 border-t border-border pt-3">
                <x-button type="button" variant="secondary" size="sm" wire:click="askSimplerExplanation" wire:loading.attr="disabled">
                    <span>Explain Simply</span>
                </x-button>
                <x-button type="button" variant="secondary" size="sm" wire:click="requestNextHint" wire:loading.attr="disabled">
                    <x-lucide-lightbulb class="h-3.5 w-3.5 text-xp" aria-hidden="true" />
                    <span>Next Hint</span>
                </x-button>
                <x-button type="button" variant="secondary" size="sm" wire:click="queuePracticeExercise" wire:loading.attr="disabled">
                    <x-lucide-code-2 class="h-3.5 w-3.5" aria-hidden="true" />
                    <span>Generate Extra Practice</span>
                </x-button>
            </div>

            {{-- Prompt & Optional Code Submission Form --}}
            <form wire:submit="send" class="space-y-3">
                <div class="space-y-1.5">
                    <label for="ai-prompt-input" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted">
                        Your Question
                    </label>
                    <textarea
                        id="ai-prompt-input"
                        wire:model="prompt"
                        rows="3"
                        placeholder="e.g., Why did PHP say 'Undefined variable' on line 4?"
                        class="block w-full rounded-lg border border-border-strong bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-muted"
                    ></textarea>
                    @error('prompt')
                        <p class="text-xs font-medium text-danger" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-ink-secondary">
                        <input type="checkbox" wire:model.live="debugMode" class="h-4 w-4 rounded border-border-strong accent-teal-600" />
                        <span>Attach code for structured debugging</span>
                    </label>
                    @if ($parallelEnabled)
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-ink-secondary">
                            <input type="checkbox" wire:model.live="useParallelMode" class="h-4 w-4 rounded border-border-strong accent-teal-600" />
                            <span>Use multiple free AIs simultaneously</span>
                        </label>
                    @endif
                </div>

                @if ($debugMode)
                    <div class="space-y-1.5">
                        <label for="ai-code-input" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted">
                            Your Code Snippet (Optional)
                        </label>
                        <textarea
                            id="ai-code-input"
                            wire:model="submittedCode"
                            rows="5"
                            spellcheck="false"
                            placeholder="Paste the code or error message you want help understanding..."
                            class="block w-full rounded-lg border border-border-strong bg-slate-950 p-3 font-mono text-xs text-slate-100 placeholder:text-slate-500"
                        ></textarea>
                        @error('submittedCode')
                            <p class="text-xs font-medium text-danger" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                    <p class="text-[11px] text-ink-muted">
                        Privacy note: Avoid pasting real passwords, API keys, or personal information.
                    </p>
                    <x-button type="submit" variant="primary" size="sm" wire:loading.attr="disabled">
                        <x-lucide-send class="h-3.5 w-3.5" aria-hidden="true" />
                        <span wire:loading.remove wire:target="send">Ask AI Tutor</span>
                        <span wire:loading wire:target="send">Thinking...</span>
                    </x-button>
                </div>
            </form>
        </x-card>
    </div>
</div>
