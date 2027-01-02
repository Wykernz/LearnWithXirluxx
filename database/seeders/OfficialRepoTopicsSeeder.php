<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\LearningPath;
use App\Models\Lesson;
use App\Models\LessonContent;
use App\Models\Module;
use App\Models\RoadmapStage;
use App\Services\Learning\SweTopicContentBuilder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class OfficialRepoTopicsSeeder extends Seeder
{
    public function run(): void
    {
        $builder = app(SweTopicContentBuilder::class);

        $this->ensureCsharpAspNetCorePath();
        $this->ensureNodeExpressPath();
        $this->ensureReactPath();

        $moduleDefinitions = array_merge(
            require database_path('data/official_topics/laravel_and_sysdesign.php'),
            require database_path('data/official_topics/react_nextjs_rn.php'),
            require database_path('data/official_topics/node_express_nestjs.php'),
            require database_path('data/official_topics/java_spring_boot.php'),
            require database_path('data/official_topics/csharp_aspnetcore.php'),
            require database_path('data/official_topics/express_roadmap.php'),
            require database_path('data/official_topics/react_roadmap.php'),
        );

        foreach ($moduleDefinitions as $moduleSlug => $definition) {
            $path = LearningPath::query()->where('slug', $definition['path_slug'])->first();
            if (! $path) {
                continue;
            }

            $stage = RoadmapStage::query()
                ->where('learning_path_id', $path->id)
                ->where('stage_number', $definition['stage_number'])
                ->first();

            if (! $stage) {
                continue;
            }

            if (isset($definition['create_module'])) {
                $meta = $definition['create_module'];
                $module = Module::query()->updateOrCreate(
                    [
                        'roadmap_stage_id' => $stage->id,
                        'slug' => $moduleSlug,
                    ],
                    [
                        'title' => $meta['title'],
                        'description' => $meta['description'],
                        'is_required' => $meta['is_required'],
                        'sort_order' => $meta['sort_order'],
                        'is_published' => true,
                    ],
                );
            } else {
                $module = Module::query()
                    ->where('roadmap_stage_id', $stage->id)
                    ->where('slug', $moduleSlug)
                    ->first();
            }

            if (! $module) {
                continue;
            }

            $officialSlugs = array_column($definition['topics'], 'slug');

            $existingMaxSort = (int) Lesson::query()
                ->where('module_id', $module->id)
                ->whereNotIn('slug', $officialSlugs)
                ->max('sort_order');

            $previousLesson = Lesson::query()
                ->where('module_id', $module->id)
                ->whereNotIn('slug', $officialSlugs)
                ->orderByDesc('sort_order')
                ->first();

            foreach ($definition['topics'] as $index => $topic) {
                $sourceRepo = $topic['source_repo'];
                $sourceFile = $topic['source_file'];
                $sourceNote = "Upstream source: `{$sourceRepo}` (`{$sourceFile}`).";

                $lesson = Lesson::query()->updateOrCreate(
                    ['slug' => $topic['slug']],
                    [
                        'module_id' => $module->id,
                        'title' => $topic['title'],
                        'summary' => Str::limit($topic['core'].' '.$sourceNote, 280),
                        'learning_objectives' => [
                            "[MUST KNOW] {$topic['must_know']}",
                            "[SHOULD KNOW] {$topic['should_know']}",
                            "[ADVANCED] {$topic['advanced']}",
                        ],
                        'estimated_minutes' => 15,
                        'is_required' => $module->is_required,
                        'sort_order' => $existingMaxSort + $index + 1,
                        'is_published' => true,
                    ],
                );

                $steps = $builder->buildSteps($module->title, [
                    'title' => $topic['title'],
                    'core' => $topic['core'],
                    'must_know' => $topic['must_know'],
                    'should_know' => $topic['should_know'],
                    'advanced' => $topic['advanced'],
                    'system' => "Referenced directly from **{$sourceRepo}** (`{$sourceFile}`) — applied in production APIs, SaaS dashboards, authentication, and distributed backends",
                    'lang' => $topic['lang'],
                    'code' => $topic['code'],
                    'checkpoint' => $topic['checkpoint'],
                ]);

                foreach ($steps as $step) {
                    $markdown = $step['step_number'] === 1
                        ? $step['content_markdown']."\n\n> {$sourceNote}"
                        : $step['content_markdown'];

                    LessonContent::query()->updateOrCreate(
                        [
                            'lesson_id' => $lesson->id,
                            'step_number' => $step['step_number'],
                        ],
                        [
                            'step_type' => $step['step_type'],
                            'heading' => $step['heading'],
                            'content_markdown' => $markdown,
                            'code_snippet' => $step['code_snippet'],
                            'code_language' => $step['code_language'],
                            'line_explanations' => $step['line_explanations'],
                            'expected_output' => $step['expected_output'],
                        ],
                    );
                }

                if ($previousLesson && $previousLesson->id !== $lesson->id) {
                    $lesson->prerequisites()->syncWithoutDetaching([$previousLesson->id]);
                }

                $previousLesson = $lesson;
            }
        }
    }

    private function ensureCsharpAspNetCorePath(): void
    {
        $path = LearningPath::query()->updateOrCreate(
            ['slug' => 'csharp-aspnetcore'],
            [
                'name' => 'C# + .NET (ASP.NET Core)',
                'language' => 'C# / .NET',
                'framework' => 'ASP.NET Core',
                'tagline' => 'Build strongly typed, high-performance backend APIs with C#, .NET, ASP.NET Core, EF Core, and PostgreSQL.',
                'description' => 'Progress from C# fundamentals and async/await to Minimal APIs, Dependency Injection lifetimes, EF Core PostgreSQL, JWT security, xUnit testing, and system design — aligned with official Microsoft dotnet/AspNetCore.Docs.',
                'icon' => 'shield-check',
                'estimated_weeks' => 16,
                'sort_order' => 6,
                'is_published' => true,
            ],
        );

        $stages = [
            1 => ['slug' => 'level-1-absolute-beginner', 'title' => 'LEVEL 1 — Absolute Beginner', 'description' => 'Learn C# types, control flow, pattern matching, and the .NET CLI.', 'module' => ['slug' => 'csharp-getting-started', 'title' => 'C# Basics & .NET CLI', 'description' => 'Write your first strongly typed C# programs and manage projects cleanly.']],
            2 => ['slug' => 'level-2-programming-fundamentals', 'title' => 'LEVEL 2 — Programming Fundamentals', 'description' => 'Master records, interfaces, LINQ, and non-blocking async/await with CancellationToken.', 'module' => ['slug' => 'csharp-oop-async', 'title' => 'Records, LINQ & Async C#', 'description' => 'Structure immutable DTOs and write responsive asynchronous code.']],
            3 => ['slug' => 'level-3-intermediate-programming', 'title' => 'LEVEL 3 — Intermediate Programming', 'description' => 'Step into Minimal APIs, DI lifetimes, middleware, and Options configuration.', 'module' => ['slug' => 'aspnetcore-fundamentals', 'title' => 'ASP.NET Core Fundamentals', 'description' => 'Official dotnet/AspNetCore.Docs essentials: Minimal APIs, DI, middleware, and configuration.']],
            4 => ['slug' => 'level-4-framework-fundamentals', 'title' => 'LEVEL 4 — Framework Fundamentals', 'description' => 'Persist data cleanly with EF Core PostgreSQL, ProblemDetails, and IHttpClientFactory.', 'module' => ['slug' => 'aspnetcore-data-efcore', 'title' => 'EF Core, ProblemDetails & HTTP Clients', 'description' => 'Connect PostgreSQL safely and standardize API errors and outbound calls.']],
            5 => ['slug' => 'level-5-professional-development', 'title' => 'LEVEL 5 — Professional Development', 'description' => 'Secure APIs with JWT Bearer, policies, OpenAPI specs, and xUnit testing.', 'module' => ['slug' => 'aspnetcore-security-testing', 'title' => 'Auth, OpenAPI & xUnit Testing', 'description' => 'Harden endpoints with RBAC policies and test critical thresholds automatically.']],
            6 => ['slug' => 'level-6-real-world-projects', 'title' => 'LEVEL 6 — Real-World Projects', 'description' => 'Build strongly typed grading, background worker, and health-checked services.', 'module' => ['slug' => 'aspnetcore-real-projects', 'title' => 'Real-World ASP.NET Core Services', 'description' => 'Ship production-style APIs with SM-2 scheduling, Channels, and health checks.']],
            7 => ['slug' => 'level-7-advanced-skills', 'title' => 'LEVEL 7 — Advanced Skills', 'description' => 'Optimize caching, Native AOT, observability, and distributed system design.', 'module' => ['slug' => 'aspnetcore-production-sysdesign', 'title' => 'Production Performance & System Design', 'description' => 'Output caching, OpenTelemetry, load balancing, sharding, and System Design Primer case studies.']],
            8 => ['slug' => 'level-8-job-readiness', 'title' => 'LEVEL 8 — Job Readiness', 'description' => 'Prepare for .NET backend interviews and verify a portfolio-ready repository.', 'module' => ['slug' => 'aspnetcore-job-readiness', 'title' => '.NET Interviews & Portfolio Checklist', 'description' => 'Demonstrate DI, async, EF Core, and deployment mastery for junior backend roles.']],
        ];

        foreach ($stages as $stageNumber => $stageData) {
            $stage = RoadmapStage::query()->updateOrCreate(
                [
                    'learning_path_id' => $path->id,
                    'stage_number' => $stageNumber,
                ],
                [
                    'slug' => $stageData['slug'],
                    'title' => $stageData['title'],
                    'description' => $stageData['description'],
                    'sort_order' => $stageNumber,
                    'is_published' => true,
                ],
            );

            Module::query()->updateOrCreate(
                [
                    'roadmap_stage_id' => $stage->id,
                    'slug' => $stageData['module']['slug'],
                ],
                [
                    'title' => $stageData['module']['title'],
                    'description' => $stageData['module']['description'],
                    'is_required' => true,
                    'sort_order' => 1,
                    'is_published' => true,
                ],
            );
        }
    }

    private function ensureNodeExpressPath(): void
    {
        $path = LearningPath::query()->updateOrCreate(
            ['slug' => 'javascript-express'],
            [
                'name' => 'Node.js + Express.js',
                'language' => 'JavaScript / TypeScript',
                'framework' => 'Express.js',
                'tagline' => 'Build fast, secure REST APIs, webhooks, and real-time SSE services with Node.js, Express.js, and PostgreSQL.',
                'description' => 'Go from Node.js runtime basics and ESM modules to Express routing, middleware pipelines, centralized error handling, PostgreSQL transactions, JWT security, SSE/webhooks, Vitest testing, and production scaling.',
                'icon' => 'terminal',
                'estimated_weeks' => 14,
                'sort_order' => 7,
                'is_published' => true,
            ],
        );

        $stages = [
            1 => ['slug' => 'level-1-absolute-beginner', 'title' => 'LEVEL 1 — Absolute Beginner', 'description' => 'Understand Node.js, ESM modules, npm setup, and your first Express HTTP server.', 'module' => ['slug' => 'express-js-node-start', 'title' => 'Node.js Runtime & First Express Server', 'description' => 'Set up clean TypeScript/ESM projects and serve your first JSON endpoints.']],
            2 => ['slug' => 'level-2-programming-fundamentals', 'title' => 'LEVEL 2 — Programming Fundamentals', 'description' => 'Organize modular routers, middleware pipelines, and strict Zod request validation.', 'module' => ['slug' => 'express-routing-middleware', 'title' => 'Routing, Middleware & Validation', 'description' => 'Master express.Router(), execution order, payload limits, and Zod schemas.']],
            3 => ['slug' => 'level-3-intermediate-programming', 'title' => 'LEVEL 3 — Intermediate Programming', 'description' => 'Handle async errors centrally, stream files safely, and emit structured JSON logs.', 'module' => ['slug' => 'express-async-errors-files', 'title' => 'Async Errors, Streams & Logging', 'description' => '4-arg error middleware, safe uploads, and fail-fast environment checks.']],
            4 => ['slug' => 'level-4-framework-fundamentals', 'title' => 'LEVEL 4 — Framework Fundamentals', 'description' => 'Connect PostgreSQL safely with pooled queries, transactions, indexes, and idempotency.', 'module' => ['slug' => 'express-postgres-data', 'title' => 'PostgreSQL, Transactions & Idempotency', 'description' => 'Parameterized SQL, EXPLAIN ANALYZE, and safe retryable REST endpoints.']],
            5 => ['slug' => 'level-5-professional-development', 'title' => 'LEVEL 5 — Professional Development', 'description' => 'Secure Express APIs with JWT verification, RBAC, Helmet, CORS, and rate limiting.', 'module' => ['slug' => 'express-auth-security', 'title' => 'Auth, RBAC & API Security', 'description' => 'Harden endpoints against IDOR, brute force, and misconfigured proxies.']],
            6 => ['slug' => 'level-6-real-world-projects', 'title' => 'LEVEL 6 — Real-World Projects', 'description' => 'Build real-time SSE streams, HMAC webhook receivers, and cohesive service blueprints.', 'module' => ['slug' => 'express-realtime-projects', 'title' => 'Realtime SSE, Webhooks & Projects', 'description' => 'Ship production-style Express services with signed webhooks and live streams.']],
            7 => ['slug' => 'level-7-advanced-skills', 'title' => 'LEVEL 7 — Advanced Skills', 'description' => 'Test with Vitest/Supertest, shut down gracefully on SIGTERM, and scale horizontally.', 'module' => ['slug' => 'express-testing-scaling', 'title' => 'Testing, Graceful Shutdown & Scaling', 'description' => 'Verify contracts automatically and apply System Design Primer scaling patterns.']],
            8 => ['slug' => 'level-8-job-readiness', 'title' => 'LEVEL 8 — Job Readiness', 'description' => 'Prepare for Node.js/Express backend interviews and polish your deployed portfolio.', 'module' => ['slug' => 'express-job-readiness', 'title' => 'Express Interviews & Portfolio Checklist', 'description' => 'Articulate event loop behavior, middleware design, and security trade-offs clearly.']],
        ];

        foreach ($stages as $stageNumber => $stageData) {
            $stage = RoadmapStage::query()->updateOrCreate(
                [
                    'learning_path_id' => $path->id,
                    'stage_number' => $stageNumber,
                ],
                [
                    'slug' => $stageData['slug'],
                    'title' => $stageData['title'],
                    'description' => $stageData['description'],
                    'sort_order' => $stageNumber,
                    'is_published' => true,
                ],
            );

            Module::query()->updateOrCreate(
                [
                    'roadmap_stage_id' => $stage->id,
                    'slug' => $stageData['module']['slug'],
                ],
                [
                    'title' => $stageData['module']['title'],
                    'description' => $stageData['module']['description'],
                    'is_required' => true,
                    'sort_order' => 1,
                    'is_published' => true,
                ],
            );
        }
    }

    private function ensureReactPath(): void
    {
        $path = LearningPath::query()->updateOrCreate(
            ['slug' => 'javascript-react'],
            [
                'name' => 'React & React Native',
                'language' => 'JavaScript / TypeScript',
                'framework' => 'React / React Native',
                'tagline' => 'Master modern React components, hooks, state architecture, and cross-platform mobile apps with React Native.',
                'description' => 'Progress from JSX, props, lists, and pure components to reducers, context, refs, effects, accessible forms, testing, and React Native New Architecture (JSI, Fabric, TurboModules, Hermes) — aligned with reactjs/react.dev and react/react-native-website.',
                'icon' => 'code-2',
                'estimated_weeks' => 16,
                'sort_order' => 8,
                'is_published' => true,
            ],
        );

        $stages = [
            1 => ['slug' => 'level-1-absolute-beginner', 'title' => 'LEVEL 1 — Absolute Beginner', 'description' => 'Learn JSX, reusable components, props, composition, and list rendering with keys.', 'module' => ['slug' => 'react-ui-foundations', 'title' => 'React UI Foundations & JSX', 'description' => 'Build clean, composable components from official reactjs/react.dev guides.']],
            2 => ['slug' => 'level-2-programming-fundamentals', 'title' => 'LEVEL 2 — Programming Fundamentals', 'description' => 'Handle user events, immutable state updates, and render snapshots accurately.', 'module' => ['slug' => 'react-interactivity-state', 'title' => 'Interactivity, State & Immutability', 'description' => 'Master useState, updater functions, and pure rendering lifecycles.']],
            3 => ['slug' => 'level-3-intermediate-programming', 'title' => 'LEVEL 3 — Intermediate Programming', 'description' => 'Model minimal state, derived values, useReducer transitions, and Context.', 'module' => ['slug' => 'react-state-architecture', 'title' => 'State Structure, Reducers & Context', 'description' => 'Keep component trees predictable as app complexity grows.']],
            4 => ['slug' => 'level-4-framework-fundamentals', 'title' => 'LEVEL 4 — Framework Fundamentals', 'description' => 'Synchronize cleanly with external systems using refs, effects, and custom hooks.', 'module' => ['slug' => 'react-effects-refs', 'title' => 'Refs, Effects & Custom Hooks', 'description' => 'Escape hatches, dependency hygiene, cleanup, and reusable hooks.']],
            5 => ['slug' => 'level-5-professional-development', 'title' => 'LEVEL 5 — Professional Development', 'description' => 'Build accessible forms, resilient async fetching, and error boundaries.', 'module' => ['slug' => 'react-ts-data-routing', 'title' => 'Forms, Async Data & Accessibility', 'description' => 'Handle loading, empty, error states, and keyboard accessibility properly.']],
            6 => ['slug' => 'level-6-real-world-projects', 'title' => 'LEVEL 6 — Real-World Projects', 'description' => 'Take React skills to iOS and Android with React Native core components.', 'module' => ['slug' => 'react-native-essentials', 'title' => 'React Native Essentials', 'description' => 'FlatList, safe areas, AppState, secure storage, and native-driver animations.']],
            7 => ['slug' => 'level-7-advanced-skills', 'title' => 'LEVEL 7 — Advanced Skills', 'description' => 'Understand JSI, Fabric, TurboModules, Hermes, and React profiling.', 'module' => ['slug' => 'react-native-architecture-perf', 'title' => 'New Architecture & Performance', 'description' => 'Modern React Native internals and web profiling techniques.']],
            8 => ['slug' => 'level-8-job-readiness', 'title' => 'LEVEL 8 — Job Readiness', 'description' => 'Test like users, nail React/RN interviews, and ship a polished portfolio.', 'module' => ['slug' => 'react-job-readiness', 'title' => 'Testing, Interviews & Portfolio', 'description' => 'Prepare user-centric tests and production demos across React and RN.']],
        ];

        foreach ($stages as $stageNumber => $stageData) {
            $stage = RoadmapStage::query()->updateOrCreate(
                [
                    'learning_path_id' => $path->id,
                    'stage_number' => $stageNumber,
                ],
                [
                    'slug' => $stageData['slug'],
                    'title' => $stageData['title'],
                    'description' => $stageData['description'],
                    'sort_order' => $stageNumber,
                    'is_published' => true,
                ],
            );

            Module::query()->updateOrCreate(
                [
                    'roadmap_stage_id' => $stage->id,
                    'slug' => $stageData['module']['slug'],
                ],
                [
                    'title' => $stageData['module']['title'],
                    'description' => $stageData['module']['description'],
                    'is_required' => true,
                    'sort_order' => 1,
                    'is_published' => true,
                ],
            );
        }
    }
}
