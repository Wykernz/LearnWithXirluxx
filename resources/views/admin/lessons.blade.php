@component('layouts.admin', ['title' => 'Manage Lessons'])
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-ink">Lessons &amp; Prerequisites</h1>
        <p class="mt-1 text-sm text-ink-secondary">Create lessons, toggle publish status, and enforce prerequisite ordering with automatic circular-loop protection.</p>
    </div>

    <x-card class="space-y-4">
        <h2 class="text-base font-semibold text-ink">Create New Lesson</h2>

        <form method="POST" action="{{ route('admin.lessons.store') }}" class="grid gap-4 md:grid-cols-2">
            @csrf

            <x-select label="Module" name="module_id" required>
                @foreach ($modules as $mod)
                    <option value="{{ $mod->id }}">
                        {{ $mod->roadmapStage->learningPath->name }} &mdash; Stage {{ $mod->roadmapStage->stage_number }}: {{ $mod->title }}
                    </option>
                @endforeach
            </x-select>

            <x-input label="Lesson Title" name="title" required placeholder="Loops in PHP: for and foreach" />
            <x-input label="Short Summary" name="summary" required placeholder="Learn how to repeat work cleanly without copy-pasting code." />
            <x-input label="Estimated Minutes" name="estimated_minutes" type="number" :value="15" required />

            <x-select label="Prerequisite Lesson (Optional)" name="prerequisite_lesson_id">
                <option value="">None (Unlocked immediately)</option>
                @foreach ($lessons as $existingLesson)
                    <option value="{{ $existingLesson->id }}">
                        {{ $existingLesson->module->roadmapStage->learningPath->name }}: {{ $existingLesson->title }}
                    </option>
                @endforeach
            </x-select>

            <div class="flex items-end gap-4 pb-2">
                <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-ink">
                    <input type="checkbox" name="is_required" value="1" checked class="h-4 w-4 rounded accent-teal-600" />
                    <span>Required</span>
                </label>
                <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-ink">
                    <input type="checkbox" name="is_published" value="1" checked class="h-4 w-4 rounded accent-teal-600" />
                    <span>Published</span>
                </label>
            </div>

            <div class="md:col-span-2 space-y-1.5">
                <label for="concept_markdown" class="block text-sm font-medium text-ink">Step 1: Concept Explanation (Markdown)</label>
                <textarea id="concept_markdown" name="concept_markdown" rows="3" required class="block w-full rounded-lg border border-border-strong bg-surface px-3 py-2 text-sm text-ink">{{ old('concept_markdown') }}</textarea>
            </div>

            <div class="md:col-span-2 flex justify-end">
                <x-button type="submit" variant="primary" size="sm">Create Lesson</x-button>
            </div>
        </form>
    </x-card>

    <div class="space-y-3">
        @foreach ($lessons as $lesson)
            <x-card class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <div class="space-y-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-sm font-semibold text-ink">{{ $lesson->title }}</h3>
                        <x-badge :variant="$lesson->is_published ? 'success' : 'neutral'">
                            {{ $lesson->is_published ? 'Published' : 'Draft' }}
                        </x-badge>
                        <x-badge variant="neutral">{{ $lesson->contents_count }} steps</x-badge>
                    </div>
                    <p class="text-xs text-ink-muted">
                        {{ $lesson->module->roadmapStage->learningPath->name }} &bull; {{ $lesson->module->title }}
                        @if ($lesson->prerequisites->isNotEmpty())
                            &bull; Requires: {{ $lesson->prerequisites->pluck('title')->implode(', ') }}
                        @endif
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <form method="POST" action="{{ route('admin.lessons.toggle-publish', $lesson) }}">
                        @csrf
                        <x-button type="submit" variant="secondary" size="sm">
                            {{ $lesson->is_published ? 'Unpublish' : 'Publish' }}
                        </x-button>
                    </form>
                </div>
            </x-card>
        @endforeach
    </div>
@endcomponent
