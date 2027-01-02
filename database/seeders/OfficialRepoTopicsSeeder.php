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

        $moduleDefinitions = array_merge(
            require database_path('data/official_topics/laravel_and_sysdesign.php'),
            require database_path('data/official_topics/react_nextjs_rn.php'),
            require database_path('data/official_topics/node_express_nestjs.php'),
            require database_path('data/official_topics/java_spring_boot.php'),
            require database_path('data/official_topics/csharp_aspnetcore.php'),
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
                'name' => 'C# + ASP.NET Core',
                'language' => 'C#',
                'framework' => 'ASP.NET Core',
                'tagline' => 'Build strongly typed, high-performance backend APIs with C#, ASP.NET Core, EF Core, and PostgreSQL.',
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
}
