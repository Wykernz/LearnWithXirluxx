@component('layouts.app', ['title' => $project->title, 'heading' => $project->learningPath->name.' — Project'])
    @php
        $markdownOptions = ['html_input' => 'strip', 'allow_unsafe_links' => false];
        $totalMilestones = $project->milestones->count();
        $doneMilestones = $project->milestones->filter(fn ($m) => $completedMilestoneIds->has($m->id))->count();
        $pct = $totalMilestones > 0 ? (int) round(($doneMilestones / $totalMilestones) * 100) : 0;
    @endphp

    <div class="space-y-2 text-xs text-ink-muted">
        <a href="{{ route('projects.index') }}" class="hover:text-ink hover:underline">&larr; All Projects</a>
    </div>

    {{-- Header --}}
    <x-card class="space-y-4">
        <div class="flex flex-wrap items-center gap-2">
            <x-badge variant="accent">{{ ucfirst($project->difficulty) }} Project</x-badge>
            <x-badge variant="xp">+{{ $project->xp_reward }} XP</x-badge>
            <x-badge variant="neutral">~{{ $project->estimated_hours }} hours</x-badge>
            @if ($submission)
                <x-badge :variant="$submission->status === 'approved' ? 'success' : 'accent'">
                    Status: {{ ucfirst(str_replace('_', ' ', $submission->status)) }}
                </x-badge>
            @endif
        </div>

        <div>
            <h1 class="text-2xl font-bold tracking-tight text-ink">{{ $project->title }}</h1>
            <div class="cq-prose mt-2 text-sm">
                {!! \Illuminate\Support\Str::markdown($project->description_md, $markdownOptions) !!}
            </div>
        </div>

        <div class="rounded-lg border border-border bg-canvas p-4">
            <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Learning Objectives</p>
            <ul class="mt-2 space-y-1.5 text-sm text-ink">
                @foreach ($project->learning_objectives as $obj)
                    <li class="flex items-start gap-2">
                        <x-lucide-check class="mt-0.5 h-4 w-4 shrink-0 text-accent" aria-hidden="true" />
                        <span>{{ $obj }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </x-card>

    {{-- Step-by-Step Milestones Checklist --}}
    <x-card class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-lg font-semibold text-ink">Step-by-Step Milestones</h2>
                <p class="text-xs text-ink-secondary">Check off each milestone as you build and verify it locally.</p>
            </div>
            <span class="font-mono text-xs font-semibold text-accent">{{ $doneMilestones }}/{{ $totalMilestones }} ({{ $pct }}%)</span>
        </div>

        <div class="divide-y divide-border rounded-lg border border-border bg-canvas">
            @foreach ($project->milestones as $milestone)
                @php
                    $isDone = $completedMilestoneIds->has($milestone->id);
                @endphp
                <div class="flex flex-col justify-between gap-3 p-4 sm:flex-row sm:items-start">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-xs text-ink-muted">#{{ $milestone->sort_order }}</span>
                            <h3 class="text-sm font-semibold {{ $isDone ? 'line-through text-ink-muted' : 'text-ink' }}">
                                {{ $milestone->title }}
                            </h3>
                        </div>
                        <p class="text-xs text-ink-secondary">{{ $milestone->description }}</p>
                        <p class="text-xs text-ink-muted"><strong>Acceptance:</strong> {{ $milestone->acceptance_criteria }}</p>
                    </div>

                    <form method="POST" action="{{ route('projects.milestones.toggle', [$project, $milestone]) }}" class="shrink-0">
                        @csrf
                        <x-button type="submit" :variant="$isDone ? 'secondary' : 'primary'" size="sm">
                            @if ($isDone)
                                <x-lucide-check-circle-2 class="h-3.5 w-3.5 text-success" aria-hidden="true" />
                                <span>Done</span>
                            @else
                                <span>Mark Done</span>
                            @endif
                        </x-button>
                    </form>
                </div>
            @endforeach
        </div>
    </x-card>

    {{-- Engineering Blueprint Sections --}}
    <div class="grid gap-5 lg:grid-cols-2">
        @foreach ([
            ['title' => 'Features to Implement', 'content' => $project->features_md],
            ['title' => 'Suggested Database Design', 'content' => $project->suggested_schema_md],
            ['title' => 'Acceptance Criteria', 'content' => $project->acceptance_criteria_md],
            ['title' => 'Testing Requirements', 'content' => $project->testing_requirements_md],
            ['title' => 'Deployment Instructions', 'content' => $project->deployment_guide_md],
            ['title' => 'Portfolio README Template', 'content' => $project->portfolio_template_md],
        ] as $section)
            <x-card class="space-y-2.5">
                <h2 class="text-base font-semibold text-ink">{{ $section['title'] }}</h2>
                <div class="cq-prose text-sm">
                    {!! \Illuminate\Support\Str::markdown($section['content'], $markdownOptions) !!}
                </div>
            </x-card>
        @endforeach
    </div>

    {{-- Project Submission Form --}}
    <x-card class="space-y-4">
        <div>
            <h2 class="text-lg font-semibold text-ink">Submit Your Project for Portfolio &amp; Job-Readiness Evidence</h2>
            <p class="text-sm text-ink-secondary">Link your public GitHub repository and summarize what you built and tested.</p>
        </div>

        <form method="POST" action="{{ route('projects.submit', $project) }}" class="space-y-4">
            @csrf

            <div class="grid gap-4 md:grid-cols-2">
                <x-input
                    label="GitHub Repository URL"
                    name="repository_url"
                    type="url"
                    :value="$submission?->repository_url"
                    required
                    placeholder="https://github.com/username/my-project"
                />

                <x-input
                    label="Live Demo URL (Optional)"
                    name="live_url"
                    type="url"
                    :value="$submission?->live_url"
                    placeholder="https://my-project.example.com"
                />
            </div>

            <div class="space-y-1.5">
                <label for="summary_md" class="block text-sm font-medium text-ink">
                    Project Summary &amp; Engineering Notes <span class="text-danger">*</span>
                </label>
                <textarea
                    id="summary_md"
                    name="summary_md"
                    rows="4"
                    required
                    placeholder="Explain what problem your app solves, key architecture choices, and what you learned..."
                    class="block w-full rounded-lg border border-border-strong bg-surface px-3.5 py-2.5 text-sm text-ink"
                >{{ old('summary_md', $submission?->summary_md) }}</textarea>
                @error('summary_md')
                    <p class="text-xs font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-border bg-canvas p-3 text-sm text-ink">
                    <input
                        type="checkbox"
                        name="readme_verified"
                        value="1"
                        @checked(old('readme_verified', $submission?->readme_verified))
                        class="h-4 w-4 rounded accent-teal-600"
                    />
                    <span>Includes a clear README with setup instructions</span>
                </label>

                <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-border bg-canvas p-3 text-sm text-ink">
                    <input
                        type="checkbox"
                        name="tests_included"
                        value="1"
                        @checked(old('tests_included', $submission?->tests_included))
                        class="h-4 w-4 rounded accent-teal-600"
                    />
                    <span>Includes passing automated tests</span>
                </label>
            </div>

            <x-button type="submit" variant="primary">
                <x-lucide-send class="h-4 w-4" aria-hidden="true" />
                <span>{{ $submission ? 'Update Submission' : 'Submit Project' }}</span>
            </x-button>
        </form>
    </x-card>
@endcomponent
