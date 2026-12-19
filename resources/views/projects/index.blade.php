@component('layouts.app', ['title' => 'Real-World Projects', 'heading' => 'Real-World Projects — '.$activePath->name])
    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <p class="max-w-3xl text-sm leading-relaxed text-ink-secondary">
            Move beyond isolated syntax by designing, building, testing, and documenting realistic applications. Complete milestones and submit your repository to build verified Job-Readiness evidence.
        </p>
        <x-button variant="secondary" size="sm" :href="route('job-readiness.index')" class="shrink-0">
            <x-lucide-briefcase class="h-4 w-4" aria-hidden="true" />
            <span>Job Readiness</span>
        </x-button>
    </div>

    <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
        @forelse ($projects as $project)
            @php
                $totalMilestones = $project->milestones->count();
                $doneMilestones = $project->milestones->filter(fn ($m) => $completedMilestoneIds->has($m->id))->count();
                $pct = $totalMilestones > 0 ? (int) round(($doneMilestones / $totalMilestones) * 100) : 0;
                $submission = $submissionsByProjectId->get($project->id);
            @endphp

            <x-card class="flex flex-col justify-between gap-5">
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge :variant="match ($project->difficulty) {
                            'advanced' => 'xp',
                            'intermediate' => 'accent',
                            default => 'neutral',
                        }">
                            {{ ucfirst($project->difficulty) }}
                        </x-badge>
                        <x-badge variant="xp">+{{ $project->xp_reward }} XP</x-badge>
                        @if ($submission)
                            <x-badge :variant="$submission->status === 'approved' ? 'success' : 'accent'">
                                {{ ucfirst(str_replace('_', ' ', $submission->status)) }}
                            </x-badge>
                        @endif
                    </div>

                    <div>
                        <h2 class="text-base font-semibold text-ink">{{ $project->title }}</h2>
                        <p class="mt-1 text-sm leading-relaxed text-ink-secondary">{{ $project->summary }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between text-xs text-ink-muted">
                            <span>Milestones: {{ $doneMilestones }}/{{ $totalMilestones }}</span>
                            <span>~{{ $project->estimated_hours }} hrs</span>
                        </div>
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-surface-muted">
                            <div class="h-full rounded-full bg-accent" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                </div>

                <x-button variant="primary" size="sm" :href="route('projects.show', $project)" class="w-full">
                    <span>{{ $submission ? 'View Project & Submission' : 'Open Project Blueprint' }}</span>
                    <x-lucide-arrow-right class="h-4 w-4" aria-hidden="true" />
                </x-button>
            </x-card>
        @empty
            <x-card class="md:col-span-2 lg:col-span-3">
                <p class="text-sm text-ink-secondary">No real-world projects are published for this learning path yet.</p>
            </x-card>
        @endforelse
    </div>
@endcomponent
