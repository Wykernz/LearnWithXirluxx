@component('layouts.app', ['title' => 'Job Readiness', 'heading' => 'Job Readiness & Portfolio'])
    {{-- Honest Job-Readiness Verdict Banner --}}
    <x-card class="space-y-4">
        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge :variant="$evaluation['is_job_ready'] ? 'success' : 'xp'">
                        {{ $evaluation['is_job_ready'] ? 'Job-Ready Criteria Met' : 'In Progress — Not Yet Job-Ready' }}
                    </x-badge>
                    @if ($latestAssessment)
                        <span class="text-xs text-ink-muted">Last assessed {{ $latestAssessment->assessed_at->diffForHumans() }}</span>
                    @endif
                </div>
                <h2 class="text-2xl font-bold tracking-tight text-ink">
                    Competency Score: {{ $evaluation['overall_score'] }}%
                </h2>
                <p class="max-w-2xl text-sm text-ink-secondary">
                    Xirluxxkodo never marks a learner job-ready just for clicking through lessons. Readiness requires demonstrated evidence across exercises, quizzes, real-world projects with tests &amp; READMEs, and GitHub workflow hygiene.
                </p>
            </div>

            <div class="grid grid-cols-2 gap-2 text-center sm:grid-cols-4 shrink-0">
                @foreach ([
                    ['label' => 'Lessons', 'val' => $evaluation['evidence']['lessons_completed']],
                    ['label' => 'Exercises', 'val' => $evaluation['evidence']['exercises_passed']],
                    ['label' => 'Quizzes', 'val' => $evaluation['evidence']['quizzes_passed']],
                    ['label' => 'Projects', 'val' => $evaluation['evidence']['projects_submitted']],
                ] as $ev)
                    <div class="rounded-lg border border-border bg-canvas px-3 py-2">
                        <p class="text-lg font-bold tabular-nums text-ink">{{ $ev['val'] }}</p>
                        <p class="text-[11px] text-ink-muted">{{ $ev['label'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        @if (! empty($evaluation['skill_gaps']))
            <div class="rounded-lg border border-xp/30 bg-xp-soft p-4 space-y-2">
                <p class="text-xs font-semibold uppercase tracking-wider text-xp">Remaining Skill Gaps to Close</p>
                <ul class="space-y-1 text-xs leading-relaxed text-ink">
                    @foreach (array_slice($evaluation['skill_gaps'], 0, 5) as $gap)
                        <li class="flex items-start gap-2">
                            <x-lucide-arrow-right class="mt-0.5 h-3.5 w-3.5 shrink-0 text-xp" aria-hidden="true" />
                            <span>{{ $gap }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </x-card>

    {{-- 12 Competency Domains Breakdown --}}
    <section class="space-y-3">
        <div>
            <h3 class="text-lg font-semibold text-ink">12 Junior Developer Competency Domains</h3>
            <p class="text-sm text-ink-secondary">Measured from your completed lessons, coding exercises, module quizzes, submitted projects, and GitHub practices.</p>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($evaluation['domain_scores'] as $domain)
                <x-card class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <h4 class="text-sm font-semibold text-ink">{{ $domain['name'] }}</h4>
                        <span class="font-mono text-xs font-semibold {{ $domain['score'] >= 70 ? 'text-success' : 'text-ink-secondary' }}">
                            {{ $domain['score'] }}%
                        </span>
                    </div>
                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-surface-muted">
                        <div class="h-full rounded-full {{ $domain['score'] >= 70 ? 'bg-success' : 'bg-accent' }}" style="width: {{ $domain['score'] }}%"></div>
                    </div>
                    @if ($domain['gap'])
                        <p class="text-xs text-ink-muted">{{ $domain['gap'] }}</p>
                    @else
                        <p class="text-xs text-success">Strong demonstrated evidence.</p>
                    @endif
                </x-card>
            @endforeach
        </div>
    </section>

    {{-- GitHub Checklist + Save Assessment Snapshot --}}
    <div class="grid gap-6 lg:grid-cols-2">
        <x-card class="space-y-4">
            <div>
                <h3 class="text-base font-semibold text-ink">GitHub Workflow Checklist &amp; Assessment</h3>
                <p class="mt-1 text-xs text-ink-secondary">Verify the practices you follow on your repositories, then save a timestamped Job-Readiness snapshot.</p>
            </div>

            <form method="POST" action="{{ route('job-readiness.assess') }}" class="space-y-3">
                @csrf

                @foreach ($githubItems as $key => $label)
                    <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-border bg-canvas p-3 text-xs leading-relaxed text-ink">
                        <input
                            type="checkbox"
                            name="github[{{ $key }}]"
                            value="1"
                            @checked(! empty($savedGithubChecklist[$key]))
                            class="mt-0.5 h-4 w-4 rounded accent-teal-600"
                        />
                        <span>{{ $label }}</span>
                    </label>
                @endforeach

                <x-button type="submit" variant="primary" size="sm" class="w-full">
                    <x-lucide-clipboard-check class="h-4 w-4" aria-hidden="true" />
                    <span>Save Checklist &amp; Run Job-Readiness Assessment</span>
                </x-button>
            </form>
        </x-card>

        {{-- Portfolio Builder --}}
        <x-card class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-base font-semibold text-ink">Portfolio Builder</h3>
                    <p class="text-xs text-ink-secondary">Your submitted real-world projects organized for recruiters.</p>
                </div>
                <x-button variant="secondary" size="sm" :href="route('projects.index')">
                    <span>Browse Projects</span>
                </x-button>
            </div>

            @forelse ($portfolioSubmissions as $sub)
                <div class="space-y-2 rounded-lg border border-border bg-canvas p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h4 class="text-sm font-semibold text-ink">{{ $sub->project->title }}</h4>
                        <x-badge variant="accent">{{ ucfirst($sub->project->difficulty) }}</x-badge>
                    </div>
                    <p class="text-xs leading-relaxed text-ink-secondary">{{ $sub->summary_md }}</p>
                    <div class="flex flex-wrap items-center gap-3 text-xs">
                        <a href="{{ $sub->repository_url }}" target="_blank" rel="noopener noreferrer" class="font-medium text-accent hover:underline">
                            GitHub Repo &nearr;
                        </a>
                        @if ($sub->live_url)
                            <a href="{{ $sub->live_url }}" target="_blank" rel="noopener noreferrer" class="font-medium text-accent hover:underline">
                                Live Demo &nearr;
                            </a>
                        @endif
                        @if ($sub->tests_included)
                            <x-badge variant="success">Tests Included</x-badge>
                        @endif
                        @if ($sub->readme_verified)
                            <x-badge variant="neutral">README Ready</x-badge>
                        @endif
                    </div>
                </div>
            @empty
                <div class="rounded-lg border border-dashed border-border bg-canvas p-6 text-center space-y-2">
                    <p class="text-sm font-medium text-ink">No portfolio projects submitted yet</p>
                    <p class="text-xs text-ink-secondary">Open any project blueprint, build it locally, and submit your GitHub link to populate your portfolio.</p>
                </div>
            @endforelse
        </x-card>
    </div>

    {{-- Interview Preparation --}}
    <section class="space-y-4">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <div>
                <h3 class="text-lg font-semibold text-ink">Junior Developer Interview Preparation</h3>
                <p class="text-sm text-ink-secondary">Practice answering out loud before revealing the senior engineer answer guide.</p>
            </div>

            <div class="flex flex-wrap gap-1.5">
                @foreach (['all' => 'All', 'technical' => 'Technical', 'coding' => 'Coding', 'framework' => 'Framework', 'database' => 'Database', 'behavioral' => 'Behavioral'] as $catKey => $catLabel)
                    <a
                        href="{{ route('job-readiness.index', ['category' => $catKey]) }}"
                        class="rounded-lg border px-2.5 py-1 text-xs font-medium transition-colors {{ $selectedCategory === $catKey ? 'border-accent bg-accent-soft text-accent' : 'border-border bg-surface text-ink-secondary hover:text-ink' }}"
                    >
                        {{ $catLabel }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="space-y-3">
            @foreach ($interviewQuestions as $iq)
                <x-card x-data="{ open: false }" class="space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-badge variant="neutral">{{ ucfirst($iq->category) }}</x-badge>
                                <x-badge variant="accent">{{ $iq->domain->name }}</x-badge>
                            </div>
                            <h4 class="text-sm font-semibold text-ink">{{ $iq->question }}</h4>
                        </div>
                        <button
                            type="button"
                            @click="open = !open"
                            class="cursor-pointer rounded-lg border border-border bg-surface-muted px-3 py-1.5 text-xs font-medium text-ink hover:border-accent"
                        >
                            <span x-text="open ? 'Hide Guide' : 'Show Answer Guide'"></span>
                        </button>
                    </div>

                    <div x-show="open" x-cloak class="space-y-2 rounded-lg border border-border bg-canvas p-4 text-xs leading-relaxed">
                        <p class="text-ink"><strong>Ideal Answer Guide:</strong> {{ $iq->ideal_answer_guide }}</p>
                        @if ($iq->follow_up_tip)
                            <p class="text-ink-secondary"><strong>Pro Tip:</strong> {{ $iq->follow_up_tip }}</p>
                        @endif
                    </div>
                </x-card>
            @endforeach
        </div>
    </section>
@endcomponent
