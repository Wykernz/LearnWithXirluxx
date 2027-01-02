<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div class="max-w-2xl space-y-1.5">
            <x-badge variant="sage">
                <x-lucide-book-open class="h-3.5 w-3.5" aria-hidden="true" />
                <span>{{ $totalCount }} Official Source Repositories</span>
            </x-badge>
            <h2 class="text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">
                Official Docs &amp; System Design Library
            </h2>
            <p class="text-sm leading-relaxed text-ink-secondary">
                Bookmark the primary upstream documentation repositories behind every Xirluxxkodo stack — including Markdown, MDX, AsciiDoc, and machine-readable indexes.
            </p>
        </div>

        <form method="GET" action="{{ route('resources.index') }}" class="flex w-full items-center gap-2 md:w-auto">
            @if ($activeCategory !== '')
                <input type="hidden" name="category" value="{{ $activeCategory }}">
            @endif
            <label for="resource-search" class="sr-only">Search documentation resources</label>
            <input
                id="resource-search"
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Search Next.js, Laravel, .adoc..."
                class="h-10 w-full rounded-full border border-border bg-surface px-4 text-sm text-ink placeholder:text-ink-secondary/70 focus:border-ink focus:outline-none md:w-64"
            >
            <x-button type="submit" variant="primary" size="sm">Search</x-button>
        </form>
    </div>

    {{-- Category filter pills --}}
    <div class="flex flex-wrap items-center gap-2" role="navigation" aria-label="Resource categories">
        <a
            href="{{ route('resources.index', array_filter(['q' => $search])) }}"
            class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition-colors {{ $activeCategory === '' ? 'bg-ink text-white dark:text-slate-950' : 'bg-surface text-ink-secondary hover:bg-surface-muted hover:text-ink' }}"
        >
            All ({{ $totalCount }})
        </a>
        @foreach ($categories as $category)
            <a
                href="{{ route('resources.index', array_filter(['category' => $category, 'q' => $search])) }}"
                class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition-colors {{ $activeCategory === $category ? 'bg-ink text-white dark:text-slate-950' : 'bg-surface text-ink-secondary hover:bg-surface-muted hover:text-ink' }}"
            >
                {{ $category }}
            </a>
        @endforeach
    </div>

    {{-- Recommended strip for authenticated learners --}}
    @if ($activePath && $recommended->isNotEmpty() && $activeCategory === '' && $search === '')
        <x-card tone="surface" class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-ink-secondary">Recommended for your active path</p>
                    <h3 class="text-base font-bold text-ink">{{ $activePath->name }}</h3>
                </div>
                <x-badge variant="lilac">{{ $recommended->count() }} essential docs</x-badge>
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach ($recommended as $rec)
                    <a
                        href="{{ $rec['url'] }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 rounded-full bg-surface-muted px-3 py-1.5 text-xs font-semibold text-ink transition-colors hover:bg-ink hover:text-white dark:hover:text-slate-950"
                    >
                        <span>{{ $rec['name'] }}</span>
                        <span class="opacity-60">({{ $rec['repo_label'] }})</span>
                        <x-lucide-external-link class="h-3 w-3" aria-hidden="true" />
                    </a>
                @endforeach
            </div>
        </x-card>
    @endif

    @if ($resources->isEmpty())
        <x-card tone="surface" class="py-10 text-center space-y-3">
            <p class="text-sm font-semibold text-ink">No matching documentation resources found.</p>
            <x-button variant="secondary" size="sm" :href="route('resources.index')">Reset filters</x-button>
        </x-card>
    @else
        <div class="cq-stagger grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($resources as $resource)
                <x-card :tone="$resource['tone'] ?? 'surface'" class="cq-card-lift flex h-full flex-col justify-between gap-5">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-surface text-ink">
                                <x-dynamic-component :component="'lucide-'.($resource['icon'] ?? 'book-open')" class="h-5 w-5" aria-hidden="true" />
                            </span>
                            <x-badge variant="white">{{ $resource['format'] }}</x-badge>
                        </div>

                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-ink-secondary">{{ $resource['category'] }}</p>
                            <h3 class="mt-0.5 text-lg font-bold tracking-tight text-ink">{{ $resource['name'] }}</h3>
                            <p class="mt-0.5 font-mono text-xs text-ink-secondary">{{ $resource['repo_label'] }}</p>
                        </div>

                        <p class="text-sm leading-relaxed text-ink-secondary">{{ $resource['description'] }}</p>

                        <div class="rounded-2xl bg-surface/80 px-3 py-2 text-xs leading-relaxed text-ink">
                            <span class="font-semibold">Docs path:</span>
                            <span class="text-ink-secondary">{{ $resource['docs_location'] }}</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <a
                            href="{{ $resource['url'] }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-9 items-center gap-1.5 rounded-full bg-ink px-4 py-1.5 text-xs font-semibold text-white transition-opacity hover:opacity-90 dark:text-slate-950"
                        >
                            <span>Open Repo Docs</span>
                            <x-lucide-external-link class="h-3.5 w-3.5" aria-hidden="true" />
                        </a>

                        @if (! empty($resource['secondary_url']))
                            <a
                                href="{{ $resource['secondary_url'] }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-9 items-center gap-1.5 rounded-full bg-surface px-3.5 py-1.5 text-xs font-semibold text-ink transition-colors hover:bg-surface-muted"
                            >
                                <span>{{ $resource['secondary_label'] }}</span>
                                <x-lucide-external-link class="h-3 w-3" aria-hidden="true" />
                            </a>
                        @endif
                    </div>
                </x-card>
            @endforeach
        </div>
    @endif
</div>
