@component('layouts.admin', ['title' => 'Project Submission Reviews'])
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-ink">Project Submission Reviews</h1>
        <p class="mt-1 text-sm text-ink-secondary">Review learner GitHub repositories, verify tests &amp; README quality, and approve or request revisions.</p>
    </div>

    <div class="space-y-4">
        @forelse ($submissions as $sub)
            <x-card class="space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-semibold text-ink">{{ $sub->project->title }}</h2>
                            <x-badge :variant="$sub->status === 'approved' ? 'success' : ($sub->status === 'needs_revision' ? 'danger' : 'accent')">
                                {{ ucfirst(str_replace('_', ' ', $sub->status)) }}
                            </x-badge>
                        </div>
                        <p class="text-xs text-ink-muted">
                            Learner: <strong class="text-ink">{{ $sub->user->name }}</strong> ({{ $sub->user->email }}) &bull;
                            Submitted {{ $sub->submitted_at?->diffForHumans() ?? 'recently' }}
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2 text-xs">
                        <a href="{{ $sub->repository_url }}" target="_blank" rel="noopener noreferrer" class="font-medium text-accent hover:underline">Repository &nearr;</a>
                        @if ($sub->live_url)
                            <a href="{{ $sub->live_url }}" target="_blank" rel="noopener noreferrer" class="font-medium text-accent hover:underline">Live Demo &nearr;</a>
                        @endif
                    </div>
                </div>

                <p class="rounded-lg border border-border bg-canvas p-3 text-sm text-ink-secondary">{{ $sub->summary_md }}</p>

                <form method="POST" action="{{ route('admin.submissions.review', $sub) }}" class="grid gap-3 border-t border-border pt-3 md:grid-cols-[180px_1fr_auto] md:items-end">
                    @csrf

                    <x-select label="Decision" name="status" :id="'status-'.$sub->id" required>
                        <option value="approved" @selected($sub->status === 'approved')>Approved</option>
                        <option value="needs_revision" @selected($sub->status === 'needs_revision')>Needs Revision</option>
                        <option value="submitted" @selected($sub->status === 'submitted')>Submitted (Pending)</option>
                    </x-select>

                    <x-input label="Reviewer Notes" name="reviewer_notes" :id="'notes-'.$sub->id" :value="$sub->reviewer_notes" placeholder="Feedback on code structure, tests, or README..." />

                    <x-button type="submit" variant="primary" size="sm">Save Review</x-button>
                </form>
            </x-card>
        @empty
            <x-card>
                <p class="text-sm text-ink-secondary">No learner project submissions yet.</p>
            </x-card>
        @endforelse
    </div>
@endcomponent
