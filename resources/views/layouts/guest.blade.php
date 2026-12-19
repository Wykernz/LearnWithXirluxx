<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head-assets', ['title' => $title ?? null])
</head>
<body class="bg-canvas text-ink antialiased">
    <a href="#main-content" class="skip-link rounded-lg bg-accent px-4 py-2 text-sm font-medium text-white dark:text-slate-950">
        Skip to main content
    </a>

    <div class="flex min-h-screen flex-col">
        <header class="border-b border-border bg-surface">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
                <a href="{{ route('home') }}" class="rounded-lg">
                    <x-brand-logo />
                </a>

                <div class="flex items-center gap-2 sm:gap-3">
                    <livewire:theme-preference-toggle />

                    @auth
                        <x-button variant="primary" size="sm" :href="route('dashboard')">
                            Dashboard
                        </x-button>
                    @else
                        <x-button variant="ghost" size="sm" :href="route('login')">
                            Sign in
                        </x-button>
                        <x-button variant="primary" size="sm" :href="route('register')">
                            Get started
                        </x-button>
                    @endauth
                </div>
            </div>
        </header>

        <main id="main-content" class="flex-1">
            {{ $slot }}
        </main>

        <footer class="border-t border-border bg-surface py-6">
            <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-2 px-4 text-xs text-ink-muted sm:flex-row sm:px-6">
                <p>{{ config('codequest.name') }} — {{ config('codequest.tagline') }}</p>
                <p>Built with Laravel 12, Livewire 3 &amp; Tailwind CSS v4</p>
            </div>
        </footer>
    </div>

    @livewireScripts
</body>
</html>
