@component('layouts.app', ['title' => $lesson->title, 'heading' => $lesson->module->roadmapStage->learningPath->name])
    @php
        $isCompleted = $progress->isCompleted();
        $markdownOptions = [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ];
    @endphp

    {{-- Right context panel (Desktop XL) --}}
    @slot('rightPanel')
        <div class="sticky top-20 space-y-6">
            <div class="space-y-2">
                <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Lesson Status</p>
                <div class="flex items-center gap-2">
                    <x-badge :variant="$isCompleted ? 'success' : 'accent'">
                        {{ $isCompleted ? 'Completed' : 'In Progress' }}
                    </x-badge>
                    @if ($progress->review_count > 0)
                        <span class="text-xs text-ink-muted">Reviewed {{ $progress->review_count }}&times;</span>
                    @endif
                </div>
                <p class="text-xs text-ink-secondary">Estimated reading &amp; practice: {{ $lesson->estimated_minutes }} min</p>
            </div>

            <nav aria-label="12-Step Lesson Outline" class="space-y-1">
                <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">12-Step Outline</p>
                <ol class="mt-2 space-y-1">
                    @foreach ($lesson->contents as $step)
                        <li>
                            <a
                                href="#step-{{ $step->step_number }}"
                                class="flex items-center gap-2 rounded-md px-2 py-1 text-xs text-ink-secondary transition-colors hover:bg-surface-muted hover:text-ink"
                            >
                                <span class="w-4 shrink-0 font-mono text-[11px] text-ink-muted">{{ $step->step_number }}.</span>
                                <span class="truncate">{{ $step->step_type->shortLabel() }}</span>
                            </a>
                        </li>
                    @endforeach
                    @if ($lesson->exercises->isNotEmpty())
                        <li class="pt-1">
                            <a
                                href="#practice-exercises"
                                class="flex items-center gap-2 rounded-md px-2 py-1 text-xs font-medium text-accent transition-colors hover:bg-accent-soft"
                            >
                                <x-lucide-code-2 class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                <span>Practice ({{ $lesson->exercises->count() }})</span>
                            </a>
                        </li>
                    @endif
                </ol>
            </nav>

            <div class="border-t border-border pt-5 space-y-2.5">
                <x-button variant="secondary" size="sm" :href="route('ai.index', ['lesson' => $lesson->slug])" class="w-full">
                    <x-lucide-sparkles class="h-3.5 w-3.5 text-accent" aria-hidden="true" />
                    <span>Ask AI Tutor About Lesson</span>
                </x-button>

                @if (! empty($copyableTopicPrompt))
                    <x-copy-topic-prompt :prompt="$copyableTopicPrompt" :topic-title="$lesson->title" />
                @endif
            </div>

            <div class="border-t border-border pt-5">
                <livewire:lesson-quick-notes :lesson="$lesson" />
            </div>
        </div>
    @endslot

    {{-- Breadcrumb & Lesson Header --}}
    <div class="space-y-4">
        <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted">
            <a href="{{ route('roadmap.index') }}" class="hover:text-ink hover:underline">My Roadmap</a>
            <span>/</span>
            <span>Stage {{ $lesson->module->roadmapStage->stage_number }}</span>
            <span>/</span>
            <span>{{ $lesson->module->title }}</span>
        </div>

        <x-card class="space-y-4">
            <div class="flex flex-wrap items-center gap-2">
                <x-badge :variant="$lesson->is_required ? 'accent' : 'neutral'">
                    {{ $lesson->is_required ? 'Required Lesson' : 'Optional Topic' }}
                </x-badge>
                <x-badge variant="neutral">
                    <x-lucide-clock class="h-3 w-3" aria-hidden="true" />
                    <span>{{ $lesson->estimated_minutes }} min</span>
                </x-badge>
                @if ($isCompleted)
                    <x-badge variant="success">
                        <x-lucide-check-circle-2 class="h-3 w-3" aria-hidden="true" />
                        <span>Review Mode (Progress Saved)</span>
                    </x-badge>
                @endif
                @if ($progress->mastery_band)
                    <x-badge :variant="$progress->mastery_band->badgeVariant()">
                        <span>{{ $progress->mastery_band->label() }} &bull; {{ $progress->mastery_score }}%</span>
                    </x-badge>
                @endif
            </div>

            @if ($progress->isBlockedByMastery() && ! empty($progress->weak_concepts))
                <x-alert variant="warning">
                    <strong>Focus Areas to Re-Study:</strong> {{ implode(', ', $progress->weak_concepts) }}.
                    {{ $progress->mastery_band->guidance() }}
                </x-alert>
            @endif

            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">{{ $lesson->title }}</h1>
                <p class="mt-2 text-sm leading-relaxed text-ink-secondary sm:text-base">{{ $lesson->summary }}</p>
            </div>

            @if (! empty($lesson->learning_objectives))
                <div class="rounded-lg border border-border bg-canvas p-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">What You Will Learn</p>
                    <ul class="mt-2 space-y-1.5 text-sm text-ink">
                        @foreach ($lesson->learning_objectives as $objective)
                            <li class="flex items-start gap-2">
                                <x-lucide-check class="mt-0.5 h-4 w-4 shrink-0 text-accent" aria-hidden="true" />
                                <span>{{ $objective }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </x-card>
    </div>

    {{-- 12-Step Professional Teaching Engine Content --}}
    <div class="space-y-5">
        @foreach ($lesson->contents as $step)
            <article id="step-{{ $step->step_number }}" class="scroll-mt-20 rounded-xl border border-border bg-surface p-5 sm:p-6">
                <div class="mb-3 flex items-center gap-2.5">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-accent-soft font-mono text-xs font-semibold text-accent">
                        {{ $step->step_number }}
                    </span>
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">{{ $step->step_type->label() }}</p>
                        <h2 class="text-lg font-semibold text-ink">{{ $step->heading }}</h2>
                    </div>
                </div>

                <div class="cq-prose">
                    {!! \Illuminate\Support\Str::markdown($step->content_markdown, $markdownOptions) !!}
                </div>

                @if ($step->code_snippet)
                    <div class="mt-4 overflow-hidden rounded-lg border border-border bg-slate-950 text-slate-100">
                        <div class="flex items-center justify-between border-b border-slate-800 px-3.5 py-2 text-xs text-slate-400">
                            <span class="font-mono uppercase">{{ $step->code_language ?? 'code' }}</span>
                            <span>Example Code</span>
                        </div>
                        <pre class="overflow-x-auto p-4 font-mono text-sm leading-relaxed"><code>{{ $step->code_snippet }}</code></pre>
                    </div>
                @endif

                @if (! empty($step->line_explanations))
                    <div class="mt-4 space-y-3">
                        @foreach ($step->line_explanations as $lineInfo)
                            <div class="rounded-lg border border-border bg-canvas p-4 text-sm">
                                <p class="font-mono text-xs font-semibold text-accent">{{ $lineInfo['line'] ?? '' }}</p>
                                <dl class="mt-2.5 grid gap-2 sm:grid-cols-2">
                                    <div>
                                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">What it does</dt>
                                        <dd class="mt-0.5 text-ink">{{ $lineInfo['what'] ?? '' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Why written this way</dt>
                                        <dd class="mt-0.5 text-ink-secondary">{{ $lineInfo['why'] ?? '' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">If removed</dt>
                                        <dd class="mt-0.5 text-ink-secondary">{{ $lineInfo['if_removed'] ?? '' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">If changed</dt>
                                        <dd class="mt-0.5 text-ink-secondary">{{ $lineInfo['if_changed'] ?? '' }}</dd>
                                    </div>
                                </dl>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($step->expected_output)
                    <div class="mt-4 overflow-hidden rounded-lg border border-border bg-surface-muted">
                        <div class="border-b border-border px-3.5 py-1.5 text-xs font-medium text-ink-muted">
                            Expected Output
                        </div>
                        <pre class="overflow-x-auto p-3.5 font-mono text-sm text-ink"><code>{{ $step->expected_output }}</code></pre>
                    </div>
                @endif
            </article>
        @endforeach
    </div>

    {{-- Interactive Practice Exercises for This Lesson --}}
    @if ($lesson->exercises->isNotEmpty())
        <section id="practice-exercises" class="scroll-mt-20 space-y-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-accent">Hands-On Practice</p>
                <h2 class="text-xl font-bold tracking-tight text-ink">Interactive Exercises</h2>
                <p class="text-sm text-ink-secondary">Test your understanding before moving on. Hints unlock step by step without spoiling the answer.</p>
            </div>

            @foreach ($lesson->exercises as $exercise)
                <livewire:exercise-runner :exercise="$exercise" :key="'exercise-'.$exercise->id" />
            @endforeach
        </section>
    @endif

    {{-- Mobile/Tablet Quick Notes (since right panel hides below xl) --}}
    <div class="xl:hidden">
        <x-card>
            <livewire:lesson-quick-notes :lesson="$lesson" />
        </x-card>
    </div>

    {{-- Completion & Previous / Next Navigation --}}
    <x-card class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            @if ($previousLesson)
                <x-button variant="secondary" size="sm" :href="route('lessons.show', $previousLesson)">
                    <x-lucide-arrow-left class="h-4 w-4" aria-hidden="true" />
                    <span>Previous</span>
                </x-button>
            @else
                <x-button variant="ghost" size="sm" :href="route('roadmap.index')">
                    <x-lucide-map class="h-4 w-4" aria-hidden="true" />
                    <span>Back to Roadmap</span>
                </x-button>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if ($isCompleted)
                <form method="POST" action="{{ route('lessons.review', $lesson) }}">
                    @csrf
                    <x-button type="submit" variant="secondary" size="sm">
                        <x-lucide-rotate-ccw class="h-4 w-4" aria-hidden="true" />
                        <span>Log Review Practice</span>
                    </x-button>
                </form>

                @if ($nextLesson && $canAccessNext)
                    <x-button variant="primary" size="sm" :href="route('lessons.show', $nextLesson)">
                        <span>Next: {{ \Illuminate\Support\Str::limit($nextLesson->title, 28) }}</span>
                        <x-lucide-arrow-right class="h-4 w-4" aria-hidden="true" />
                    </x-button>
                @endif
            @else
                <form method="POST" action="{{ route('lessons.complete', $lesson) }}">
                    @csrf
                    <x-button type="submit" variant="primary">
                        <x-lucide-check-circle-2 class="h-4 w-4" aria-hidden="true" />
                        <span>Complete Lesson &amp; Continue</span>
                    </x-button>
                </form>
            @endif
        </div>
    </x-card>
@endcomponent
