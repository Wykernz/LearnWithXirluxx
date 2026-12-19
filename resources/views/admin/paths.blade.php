@component('layouts.admin', ['title' => 'Manage Learning Paths'])
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-ink">Learning Paths</h1>
        <p class="mt-1 text-sm text-ink-secondary">Add, reorder, edit, and publish learning paths directly in the database without changing code.</p>
    </div>

    <x-card class="space-y-4">
        <h2 class="text-base font-semibold text-ink">Create New Learning Path (Auto-Generates 8 Roadmap Stages)</h2>

        <form method="POST" action="{{ route('admin.paths.store') }}" class="grid gap-4 md:grid-cols-2">
            @csrf

            <x-input label="Path Name" name="name" required placeholder="Python + FastAPI" />
            <x-input label="Language" name="language" required placeholder="Python" />
            <x-input label="Framework" name="framework" required placeholder="FastAPI" />
            <x-input label="Tagline" name="tagline" required placeholder="Build fast async APIs with Python and FastAPI." />
            <x-input label="Estimated Weeks" name="estimated_weeks" type="number" :value="16" required />
            <x-input label="Sort Order" name="sort_order" type="number" :value="$paths->count() + 1" required />

            <div class="md:col-span-2 space-y-1.5">
                <label for="description" class="block text-sm font-medium text-ink">Description</label>
                <textarea id="description" name="description" rows="2" required class="block w-full rounded-lg border border-border-strong bg-surface px-3 py-2 text-sm text-ink">{{ old('description') }}</textarea>
            </div>

            <div class="md:col-span-2 flex flex-wrap items-center justify-between gap-3">
                <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-ink">
                    <input type="checkbox" name="is_published" value="1" checked class="h-4 w-4 rounded accent-teal-600" />
                    <span>Publish immediately</span>
                </label>

                <x-button type="submit" variant="primary" size="sm">Create Learning Path</x-button>
            </div>
        </form>
    </x-card>

    <div class="space-y-3">
        @foreach ($paths as $path)
            <x-card class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-semibold text-ink">{{ $path->name }}</h3>
                            <x-badge :variant="$path->is_published ? 'success' : 'neutral'">
                                {{ $path->is_published ? 'Published' : 'Draft' }}
                            </x-badge>
                        </div>
                        <p class="text-xs text-ink-muted">
                            Slug: <code>{{ $path->slug }}</code> &bull; {{ $path->stages_count }} stages &bull; {{ $path->modules_count }} modules &bull; {{ $path->enrollments_count }} learners
                        </p>
                    </div>

                    <form method="POST" action="{{ route('admin.paths.toggle-publish', $path) }}">
                        @csrf
                        <x-button type="submit" variant="secondary" size="sm">
                            {{ $path->is_published ? 'Unpublish' : 'Publish' }}
                        </x-button>
                    </form>
                </div>

                <form method="POST" action="{{ route('admin.paths.update', $path) }}" class="grid gap-3 border-t border-border pt-3 md:grid-cols-[1fr_2fr_100px_auto] md:items-end">
                    @csrf
                    @method('PUT')

                    <x-input label="Name" name="name" :id="'name-'.$path->id" :value="$path->name" required />
                    <x-input label="Tagline" name="tagline" :id="'tagline-'.$path->id" :value="$path->tagline" required />
                    <x-input label="Order" name="sort_order" :id="'order-'.$path->id" type="number" :value="$path->sort_order" required />
                    <input type="hidden" name="is_published" value="{{ $path->is_published ? '1' : '0' }}" />
                    <x-button type="submit" variant="secondary" size="sm">Save</x-button>
                </form>
            </x-card>
        @endforeach
    </div>
@endcomponent
