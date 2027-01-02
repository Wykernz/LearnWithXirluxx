<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head-assets', ['title' => $title ?? null])
</head>
<body class="bg-canvas text-ink antialiased" x-data="{ sidebarOpen: false }">
    <a href="#main-content" class="skip-link rounded-full bg-ink px-4 py-2 text-sm font-semibold text-white dark:text-slate-950">
        Skip to main content
    </a>

    <div class="flex min-h-screen">
        {{-- Mobile sidebar backdrop --}}
        <div
            x-show="sidebarOpen"
            x-cloak
            x-transition.opacity
            @click="sidebarOpen = false"
            class="fixed inset-0 z-30 bg-slate-950/40 lg:hidden"
            aria-hidden="true"
        ></div>

        {{-- Left navigation sidebar — soft airy panel with charcoal pill active states --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-surface px-3 py-4 transition-transform duration-200 lg:static lg:translate-x-0 lg:border-r lg:border-border/60"
            aria-label="Primary navigation"
        >
            <div class="flex h-12 items-center justify-between px-2">
                <a href="{{ route('dashboard') }}" class="rounded-full">
                    <x-brand-logo />
                </a>
                <button
                    type="button"
                    @click="sidebarOpen = false"
                    class="inline-flex h-10 w-10 cursor-pointer items-center justify-center rounded-full bg-surface-muted text-ink lg:hidden"
                    aria-label="Close navigation menu"
                >
                    <x-lucide-x class="h-5 w-5" aria-hidden="true" />
                </button>
            </div>

            <nav class="mt-5 flex-1 space-y-1.5 overflow-y-auto px-1">
                <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    <x-lucide-layout-dashboard class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>Dashboard</span>
                </x-nav-link>

                <x-nav-link :href="route('paths.index')" :active="request()->routeIs('paths.*')">
                    <x-lucide-compass class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>Learning Paths</span>
                </x-nav-link>

                <x-nav-link :href="route('roadmap.index')" :active="request()->routeIs('roadmap.*')">
                    <x-lucide-map class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>My Roadmap</span>
                </x-nav-link>

                <x-nav-link :href="route('lessons.index')" :active="request()->routeIs('lessons.*')">
                    <x-lucide-book-open class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>Lessons</span>
                </x-nav-link>

                <x-nav-link :href="route('challenges.index')" :active="request()->routeIs('challenges.*') || request()->routeIs('quizzes.*')">
                    <x-lucide-code-2 class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>Challenges &amp; Quizzes</span>
                </x-nav-link>

                <x-nav-link :href="route('practice.index')" :active="request()->routeIs('practice.*')">
                    <x-lucide-dumbbell class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>Practice Lab</span>
                </x-nav-link>

                <x-nav-link :href="route('achievements.index')" :active="request()->routeIs('achievements.*')">
                    <x-lucide-trophy class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>Achievements</span>
                </x-nav-link>

                <x-nav-link :href="route('ai.index')" :active="request()->routeIs('ai.*')">
                    <x-lucide-sparkles class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>AI Tutor</span>
                </x-nav-link>

                <x-nav-link :href="route('projects.index')" :active="request()->routeIs('projects.*')">
                    <x-lucide-folder-git-2 class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>Projects</span>
                </x-nav-link>

                <x-nav-link :href="route('job-readiness.index')" :active="request()->routeIs('job-readiness.*')">
                    <x-lucide-briefcase class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>Job Readiness</span>
                </x-nav-link>

                <x-nav-link :href="route('resources.index')" :active="request()->routeIs('resources.*')">
                    <x-lucide-book-marked class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>Docs &amp; Resources</span>
                </x-nav-link>

                <x-nav-link :href="route('settings.index')" :active="request()->routeIs('settings.*')">
                    <x-lucide-settings class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>Settings</span>
                </x-nav-link>

                @if (auth()->user()?->isAdmin())
                    <div class="pt-3">
                        <x-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.*')">
                            <x-lucide-shield-check class="h-4 w-4 shrink-0" aria-hidden="true" />
                            <span>Admin Panel</span>
                        </x-nav-link>
                    </div>
                @endif
            </nav>

            {{-- Compact learner profile footer inspired by Screen 1 avatar + linear lilac bar --}}
            <div class="mt-4 space-y-2 rounded-[20px] bg-canvas p-3">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-lilac text-sm font-bold text-ink">
                        {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-ink">{{ auth()->user()->name }}</p>
                        <div class="mt-1 flex items-center gap-1.5">
                            <x-lucide-book-open class="h-3 w-3 shrink-0 text-lilac-strong" aria-hidden="true" />
                            <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-surface-muted">
                                <div class="h-full rounded-full bg-lilac-strong" style="width: {{ max(8, auth()->user()->total_xp % 100) }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="flex min-h-9 w-full cursor-pointer items-center justify-center gap-2 rounded-full bg-surface px-3 py-1.5 text-xs font-semibold text-ink-secondary transition-colors hover:bg-danger-soft hover:text-danger"
                    >
                        <x-lucide-log-out class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                        <span>Sign out</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main content area --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-4 bg-canvas/90 px-4 backdrop-blur-xs sm:px-6 lg:px-8">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        @click="sidebarOpen = true"
                        class="inline-flex h-10 w-10 cursor-pointer items-center justify-center rounded-full bg-surface text-ink lg:hidden"
                        aria-label="Open navigation menu"
                    >
                        <x-lucide-menu class="h-5 w-5" aria-hidden="true" />
                    </button>
                    <h1 class="truncate text-lg font-bold tracking-tight text-ink sm:text-xl">{{ $heading ?? 'Dashboard' }}</h1>
                </div>

                <div class="flex items-center gap-2.5">
                    <a
                        href="{{ route('achievements.index') }}"
                        class="hidden items-center gap-1.5 rounded-full bg-butter px-3.5 py-1.5 text-xs font-bold text-ink sm:inline-flex"
                    >
                        <x-lucide-zap class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>{{ number_format(auth()->user()->total_xp) }} XP</span>
                        <span class="opacity-40">&bull;</span>
                        <span>Lvl {{ auth()->user()->current_level }}</span>
                    </a>

                    <livewire:theme-preference-toggle />
                </div>
            </header>

            <div class="flex flex-1">
                <main id="main-content" class="min-w-0 flex-1 px-4 pb-10 pt-2 sm:px-6 lg:px-8">
                    <div class="cq-enter mx-auto max-w-6xl space-y-6">
                        @if (session('status'))
                            <x-alert variant="success">{{ session('status') }}</x-alert>
                        @endif

                        @if (session('warning'))
                            <x-alert variant="warning">{{ session('warning') }}</x-alert>
                        @endif

                        {{ $slot }}
                    </div>
                </main>

                @isset($rightPanel)
                    <aside class="hidden w-76 shrink-0 border-l border-border/60 bg-surface p-5 xl:block" aria-label="Lesson context">
                        {{ $rightPanel }}
                    </aside>
                @endisset
            </div>
        </div>
    </div>

    @livewireScripts
</body>
</html>
