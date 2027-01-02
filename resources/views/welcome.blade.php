@component('layouts.guest', ['title' => 'Learn software development from zero to job-ready'])
    <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:py-20">
        <div class="cq-enter mx-auto max-w-3xl text-center">
            <x-badge variant="sage" class="mb-5">
                <x-lucide-compass class="h-3.5 w-3.5" aria-hidden="true" />
                <span>Beginner-first software engineering roadmaps</span>
            </x-badge>

            <h1 class="text-balance text-4xl font-extrabold tracking-tight text-ink sm:text-5xl">
                Learn to build real software from absolute zero.
            </h1>

            <p class="mx-auto mt-5 max-w-2xl text-base leading-relaxed text-ink-secondary sm:text-lg">
                Structured 8-stage roadmaps, a calm 12-step teaching method, interactive exercises, real-world projects, and an AI tutor that teaches like a patient senior engineer.
            </p>

            <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                @auth
                    <x-button variant="primary" size="lg" :href="route('dashboard')">
                        <span>Open your dashboard</span>
                        <x-lucide-arrow-right class="h-4 w-4" aria-hidden="true" />
                    </x-button>
                @else
                    <x-button variant="primary" size="lg" :href="route('register')">
                        <span>Start learning free</span>
                        <x-lucide-arrow-right class="h-4 w-4" aria-hidden="true" />
                    </x-button>
                    <x-button variant="secondary" size="lg" :href="route('login')">
                        <span>Sign in</span>
                    </x-button>
                @endauth
                <x-button variant="secondary" size="lg" :href="route('resources.index')">
                    <x-lucide-book-open class="h-4 w-4" aria-hidden="true" />
                    <span>Official Docs</span>
                </x-button>
            </div>
        </div>

        {{-- Dynamic tactile pastel roadmap cards for every published learning path --}}
        @php
            $tones = ['sage', 'lilac', 'butter', 'sage'];
        @endphp
        <div class="cq-stagger mt-14 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($paths as $index => $path)
                <x-card :tone="$tones[$index % count($tones)]" class="cq-card-lift flex flex-col justify-between gap-6">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-surface text-ink">
                                <x-dynamic-component :component="'lucide-'.($path->icon ?: 'compass')" class="h-5 w-5" aria-hidden="true" />
                            </span>
                            <x-badge variant="white">{{ $path->estimated_weeks }} wks</x-badge>
                        </div>

                        <div>
                            <p class="text-xs font-medium text-ink-secondary">{{ $path->framework ?: $path->language }}</p>
                            <h2 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ $path->name }}</h2>
                            <p class="mt-1.5 text-sm leading-relaxed text-ink-secondary">{{ $path->tagline }}</p>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <span class="text-xs font-semibold text-ink-secondary">{{ $path->stages_count }} stages &bull; Zero to Job-Ready</span>
                        <x-circle-action :href="auth()->check() ? route('paths.index') : route('register')" label="Explore {{ $path->name }}" size="sm">
                            <x-lucide-arrow-right class="h-4 w-4" aria-hidden="true" />
                        </x-circle-action>
                    </div>
                </x-card>
            @empty
                @foreach ([
                    ['name' => 'PHP + Laravel', 'tag' => 'Laravel', 'desc' => 'OOP, SQL, MVC, Eloquent, auth, REST APIs & Pest testing.', 'icon' => 'server', 'tone' => 'sage', 'weeks' => '16 wks'],
                    ['name' => 'Java + Spring Boot', 'tag' => 'Spring Boot', 'desc' => 'Java fundamentals, Collections, Generics, JPA & Spring Security.', 'icon' => 'cpu', 'tone' => 'lilac', 'weeks' => '18 wks'],
                    ['name' => 'JavaScript + Next.js', 'tag' => 'Next.js', 'desc' => 'HTML, CSS, TS, React hooks, App Router & full-stack apps.', 'icon' => 'globe', 'tone' => 'butter', 'weeks' => '18 wks'],
                    ['name' => 'JavaScript + NestJS', 'tag' => 'NestJS', 'desc' => 'Node.js, TypeScript, Modules, DI, DTOs & PostgreSQL.', 'icon' => 'layers', 'tone' => 'sage', 'weeks' => '17 wks'],
                    ['name' => 'C# + .NET (ASP.NET Core)', 'tag' => 'ASP.NET Core', 'desc' => 'C#, Minimal APIs, DI lifetimes, EF Core PostgreSQL & xUnit.', 'icon' => 'shield-check', 'tone' => 'lilac', 'weeks' => '16 wks'],
                    ['name' => 'Node.js + Express.js', 'tag' => 'Express.js', 'desc' => 'Routing, middleware pipelines, PostgreSQL, JWT, SSE & webhooks.', 'icon' => 'terminal', 'tone' => 'butter', 'weeks' => '14 wks'],
                    ['name' => 'React & React Native', 'tag' => 'React / React Native', 'desc' => 'JSX, hooks, state architecture, accessibility & mobile New Architecture.', 'icon' => 'code-2', 'tone' => 'sage', 'weeks' => '16 wks'],
                ] as $path)
                    <x-card :tone="$path['tone']" class="cq-card-lift flex flex-col justify-between gap-6">
                        <div class="space-y-4">
                            <div class="flex items-center justify-between">
                                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-surface text-ink">
                                    <x-dynamic-component :component="'lucide-'.$path['icon']" class="h-5 w-5" aria-hidden="true" />
                                </span>
                                <x-badge variant="white">{{ $path['weeks'] }}</x-badge>
                            </div>

                            <div>
                                <p class="text-xs font-medium text-ink-secondary">{{ $path['tag'] }}</p>
                                <h2 class="mt-1 text-lg font-bold tracking-tight text-ink">{{ $path['name'] }}</h2>
                                <p class="mt-1.5 text-sm leading-relaxed text-ink-secondary">{{ $path['desc'] }}</p>
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-1">
                            <span class="text-xs font-semibold text-ink-secondary">8 stages &bull; Zero to Job-Ready</span>
                            <x-circle-action :href="route('register')" label="Explore {{ $path['name'] }}" size="sm">
                                <x-lucide-arrow-right class="h-4 w-4" aria-hidden="true" />
                            </x-circle-action>
                        </div>
                    </x-card>
                @endforeach
            @endforelse
        </div>

        <div class="mt-10 grid gap-4 md:grid-cols-3">
            @foreach ([
                ['icon' => 'book-open-check', 'title' => '12-Step Teaching Engine', 'body' => 'Every lesson moves calmly from plain-language concept and analogy to line-by-line code, mistakes, practice, and review.'],
                ['icon' => 'git-branch', 'title' => 'Prerequisite-Gated Roadmaps', 'body' => 'Never skip foundations. Unlock each required lesson by proving understanding before advancing.'],
                ['icon' => 'shield-check', 'title' => 'Honest Job-Readiness', 'body' => 'Readiness is earned through real projects, tests, and assessments—never clicking through slides.'],
            ] as $pillar)
                <x-card tone="surface" class="space-y-2.5">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-surface-muted text-ink">
                        <x-dynamic-component :component="'lucide-'.$pillar['icon']" class="h-4.5 w-4.5" aria-hidden="true" />
                    </span>
                    <h3 class="text-base font-bold text-ink">{{ $pillar['title'] }}</h3>
                    <p class="text-sm leading-relaxed text-ink-secondary">{{ $pillar['body'] }}</p>
                </x-card>
            @endforeach
        </div>
    </section>
@endcomponent
