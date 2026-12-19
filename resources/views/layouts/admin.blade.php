<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head-assets', ['title' => $title ?? 'Admin Panel'])
</head>
<body class="bg-canvas text-ink antialiased">
    <a href="#main-content" class="skip-link rounded-lg bg-accent px-4 py-2 text-sm font-medium text-white dark:text-slate-950">
        Skip to main content
    </a>

    <div class="flex min-h-screen flex-col">
        <header class="border-b border-border bg-surface">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                        <x-brand-logo />
                        <x-badge variant="accent">Admin</x-badge>
                    </a>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    <x-button variant="secondary" size="sm" :href="route('dashboard')">
                        <x-lucide-arrow-left class="h-4 w-4" aria-hidden="true" />
                        <span class="hidden sm:inline">Learner View</span>
                    </x-button>

                    <livewire:theme-preference-toggle />

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-button variant="ghost" size="sm" type="submit">
                            <x-lucide-log-out class="h-4 w-4" aria-hidden="true" />
                            <span class="sr-only sm:not-sr-only">Sign out</span>
                        </x-button>
                    </form>
                </div>
            </div>
        </header>

        <nav class="border-b border-border bg-surface" aria-label="Admin sections">
            <div class="mx-auto flex max-w-6xl items-center gap-1 overflow-x-auto px-4 py-2 sm:px-6">
                @foreach ([
                    ['route' => 'admin.dashboard', 'match' => 'admin.dashboard', 'label' => 'Overview'],
                    ['route' => 'admin.paths.index', 'match' => 'admin.paths.*', 'label' => 'Learning Paths'],
                    ['route' => 'admin.lessons.index', 'match' => 'admin.lessons.*', 'label' => 'Lessons'],
                    ['route' => 'admin.submissions.index', 'match' => 'admin.submissions.*', 'label' => 'Project Reviews'],
                    ['route' => 'admin.users.index', 'match' => 'admin.users.*', 'label' => 'Users & Roles'],
                    ['route' => 'admin.ai-settings.index', 'match' => 'admin.ai-settings.*', 'label' => 'AI Settings'],
                ] as $tab)
                    <a
                        href="{{ route($tab['route']) }}"
                        class="shrink-0 rounded-lg px-3 py-1.5 text-sm font-medium transition-colors {{ request()->routeIs($tab['match']) ? 'bg-accent-soft text-accent' : 'text-ink-secondary hover:bg-surface-muted hover:text-ink' }}"
                    >
                        {{ $tab['label'] }}
                    </a>
                @endforeach
            </div>
        </nav>

        <main id="main-content" class="mx-auto w-full max-w-6xl flex-1 space-y-6 p-4 sm:p-6 lg:p-8">
            @if (session('status'))
                <x-alert variant="success">{{ session('status') }}</x-alert>
            @endif

            @if ($errors->any())
                <x-alert variant="danger">{{ $errors->first() }}</x-alert>
            @endif

            {{ $slot }}
        </main>
    </div>

    @livewireScripts
</body>
</html>
