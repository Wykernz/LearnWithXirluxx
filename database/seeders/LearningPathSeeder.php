<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\LearningPath;
use App\Models\Module;
use App\Models\RoadmapStage;
use Illuminate\Database\Seeder;

class LearningPathSeeder extends Seeder
{
    public function run(): void
    {
        $paths = [
            [
                'slug' => 'php-laravel',
                'name' => 'PHP + Laravel',
                'language' => 'PHP',
                'framework' => 'Laravel',
                'tagline' => 'Master modern PHP, relational databases, and full-stack Laravel engineering.',
                'description' => 'Go from writing your very first line of PHP to building secure, tested, production-ready Laravel web applications and REST APIs.',
                'icon' => 'server',
                'estimated_weeks' => 16,
                'sort_order' => 1,
                'modules_by_stage' => [
                    1 => [
                        ['slug' => 'php-getting-started', 'title' => 'How Code Runs & First PHP Scripts', 'description' => 'Understand what a program is, write your first PHP script, and store data in variables.', 'is_required' => true],
                    ],
                    2 => [
                        ['slug' => 'php-control-flow', 'title' => 'Control Flow, Functions & Error Handling', 'description' => 'Make decisions with if/else, repeat work with loops, organize code into functions, and handle errors safely.', 'is_required' => true],
                    ],
                    3 => [
                        ['slug' => 'php-oop-composer-sql', 'title' => 'OOP, Composer & SQL Fundamentals', 'description' => 'Learn classes, objects, Composer dependency management, and relational SQL queries.', 'is_required' => true],
                    ],
                    4 => [
                        ['slug' => 'laravel-mvc-eloquent', 'title' => 'Laravel MVC, Routing & Eloquent ORM', 'description' => 'Build clean web pages with routes, controllers, Blade components, migrations, and Eloquent relationships.', 'is_required' => true],
                    ],
                    5 => [
                        ['slug' => 'laravel-auth-apis-testing', 'title' => 'Authentication, REST APIs & Automated Testing', 'description' => 'Protect apps with Policies, build JSON APIs, and write Pest feature and unit tests.', 'is_required' => true],
                    ],
                    6 => [
                        ['slug' => 'laravel-real-projects', 'title' => 'Real-World Laravel Applications', 'description' => 'Combine everything to build CRUD apps, inventory systems, and portfolio-ready projects.', 'is_required' => true],
                    ],
                    7 => [
                        ['slug' => 'laravel-production-skills', 'title' => 'Queues, Caching, Security & Deployment', 'description' => 'Prepare applications for real traffic using background jobs, indexing, and safe deployment checklists.', 'is_required' => true],
                    ],
                    8 => [
                        ['slug' => 'laravel-job-readiness', 'title' => 'Portfolio, GitHub Workflow & Junior Interviews', 'description' => 'Demonstrate job readiness through verified projects, clean Git history, and technical interview prep.', 'is_required' => true],
                    ],
                ],
            ],
            [
                'slug' => 'java-spring-boot',
                'name' => 'Java + Spring Boot',
                'language' => 'Java',
                'framework' => 'Spring Boot',
                'tagline' => 'Build strongly-typed enterprise backends with Java, Spring Data JPA, and Spring Security.',
                'description' => 'Learn Java from absolute zero—covering OOP, Collections, Generics, SQL, Dependency Injection, Spring Boot APIs, testing, and deployment.',
                'icon' => 'cpu',
                'estimated_weeks' => 18,
                'sort_order' => 2,
                'modules_by_stage' => [
                    1 => [['slug' => 'java-getting-started', 'title' => 'First Java Programs & Types', 'description' => 'Understand how Java compiles and runs, and work with basic types and variables.', 'is_required' => true]],
                    2 => [['slug' => 'java-control-flow-methods', 'title' => 'Conditions, Loops, Methods & Exceptions', 'description' => 'Write structured logic, reusable methods, and safe exception handling.', 'is_required' => true]],
                    3 => [['slug' => 'java-oop-collections-sql', 'title' => 'OOP, Collections, Generics, Maven & SQL', 'description' => 'Model real domains with classes, interfaces, Lists/Maps, Generics, build tools, and SQL.', 'is_required' => true]],
                    4 => [['slug' => 'spring-core-boot-jpa', 'title' => 'Spring Framework, DI, Spring Boot & JPA', 'description' => 'Understand Inversion of Control, auto-configuration, and relational persistence with Spring Data JPA.', 'is_required' => true]],
                    5 => [['slug' => 'spring-security-rest-testing', 'title' => 'Spring Security, REST APIs & JUnit Testing', 'description' => 'Secure endpoints, validate DTOs, and test controllers and services with JUnit and MockMvc.', 'is_required' => true]],
                    6 => [['slug' => 'spring-real-projects', 'title' => 'Real-World Spring Boot Backends', 'description' => 'Build complete multi-layer APIs with database migrations and authentication.', 'is_required' => true]],
                    7 => [['slug' => 'spring-advanced-deployment', 'title' => 'Transactions, Caching, Observability & Deployment', 'description' => 'Harden Spring Boot services for production environments.', 'is_required' => true]],
                    8 => [['slug' => 'spring-job-readiness', 'title' => 'Portfolio, GitHub & Java Backend Interviews', 'description' => 'Polish repositories, system explanations, and backend interview readiness.', 'is_required' => true]],
                ],
            ],
            [
                'slug' => 'javascript-nextjs',
                'name' => 'JavaScript + Next.js',
                'language' => 'JavaScript / TypeScript',
                'framework' => 'Next.js',
                'tagline' => 'Create modern full-stack web applications with JavaScript, TypeScript, React, and Next.js.',
                'description' => 'Start with HTML, CSS, and JavaScript fundamentals before progressing through async JS, TypeScript, React hooks, Next.js App Router, auth, databases, and deployment.',
                'icon' => 'globe',
                'estimated_weeks' => 18,
                'sort_order' => 3,
                'modules_by_stage' => [
                    1 => [['slug' => 'web-html-css-js-start', 'title' => 'HTML, CSS & Your First JavaScript', 'description' => 'Learn how browsers render pages and run your very first interactive scripts.', 'is_required' => true]],
                    2 => [['slug' => 'js-fundamentals-dom', 'title' => 'JavaScript Fundamentals, DOM & ES6+', 'description' => 'Master variables, functions, arrays, objects, DOM manipulation, and modern syntax.', 'is_required' => true]],
                    3 => [['slug' => 'js-async-typescript', 'title' => 'Asynchronous JavaScript & TypeScript', 'description' => 'Understand promises, async/await, HTTP fetch, and static typing with TypeScript.', 'is_required' => true]],
                    4 => [['slug' => 'react-components-hooks', 'title' => 'React Fundamentals, State & Hooks', 'description' => 'Build composable user interfaces with components, props, state, and effects.', 'is_required' => true]],
                    5 => [['slug' => 'nextjs-app-router-auth', 'title' => 'Next.js App Router, APIs, Auth & Databases', 'description' => 'Combine Server and Client Components with secure authentication and database integration.', 'is_required' => true]],
                    6 => [['slug' => 'nextjs-real-projects', 'title' => 'Full-Stack Next.js Projects', 'description' => 'Ship real full-stack applications from requirements to live deployment.', 'is_required' => true]],
                    7 => [['slug' => 'nextjs-testing-deployment', 'title' => 'Testing, Performance & Production Deployment', 'description' => 'Add automated tests, optimize Core Web Vitals, and deploy cleanly.', 'is_required' => true]],
                    8 => [['slug' => 'nextjs-job-readiness', 'title' => 'Frontend/Full-Stack Portfolio & Interviews', 'description' => 'Prepare technical demos, clean GitHub repos, and React/Next.js interview answers.', 'is_required' => true]],
                ],
            ],
            [
                'slug' => 'javascript-nestjs',
                'name' => 'JavaScript + NestJS',
                'language' => 'TypeScript / Node.js',
                'framework' => 'NestJS',
                'tagline' => 'Architect structured Node.js APIs with TypeScript, NestJS, PostgreSQL, and API security.',
                'description' => 'Start from web and JavaScript basics, transition into TypeScript and Node.js, and build maintainable REST APIs using NestJS modules, DI, DTOs, validation, and PostgreSQL.',
                'icon' => 'layers',
                'estimated_weeks' => 17,
                'sort_order' => 4,
                'modules_by_stage' => [
                    1 => [['slug' => 'node-web-js-start', 'title' => 'Web Basics, JavaScript & Node.js Start', 'description' => 'Understand how JavaScript runs outside the browser with Node.js and npm.', 'is_required' => true]],
                    2 => [['slug' => 'js-ts-fundamentals', 'title' => 'JavaScript & TypeScript Foundations', 'description' => 'Master functions, async programming, types, and interfaces.', 'is_required' => true]],
                    3 => [['slug' => 'http-rest-node-basics', 'title' => 'HTTP Fundamentals & REST API Principles', 'description' => 'Learn request/response cycles, status codes, JSON contracts, and RESTful design.', 'is_required' => true]],
                    4 => [['slug' => 'nestjs-modules-di-dtos', 'title' => 'NestJS Modules, Controllers, Providers & DI', 'description' => 'Structure scalable backends with NestJS architecture, DTOs, and validation pipes.', 'is_required' => true]],
                    5 => [['slug' => 'nestjs-postgres-auth-security', 'title' => 'PostgreSQL, ORM, Auth & API Security', 'description' => 'Connect TypeORM or Prisma to PostgreSQL and secure endpoints with guards and JWTs.', 'is_required' => true]],
                    6 => [['slug' => 'nestjs-real-projects', 'title' => 'Production-Style NestJS APIs', 'description' => 'Design and build complete backend services with clear documentation.', 'is_required' => true]],
                    7 => [['slug' => 'nestjs-testing-deployment', 'title' => 'Automated API Testing & Deployment', 'description' => 'Write unit and e2e API tests and deploy containerized Node backends.', 'is_required' => true]],
                    8 => [['slug' => 'nestjs-job-readiness', 'title' => 'Backend Portfolio & Node/NestJS Interviews', 'description' => 'Demonstrate architecture, database, and debugging mastery for junior backend roles.', 'is_required' => true]],
                ],
            ],
        ];

        $stageTemplates = [
            1 => ['slug' => 'level-1-absolute-beginner', 'title' => 'LEVEL 1 — Absolute Beginner', 'description' => 'Zero prior experience assumed. Understand how programs think, run your first code, and store information safely.'],
            2 => ['slug' => 'level-2-programming-fundamentals', 'title' => 'LEVEL 2 — Programming Fundamentals', 'description' => 'Learn decisions, loops, reusable functions, data collections, and how to read and fix errors calmly.'],
            3 => ['slug' => 'level-3-intermediate-programming', 'title' => 'LEVEL 3 — Intermediate Programming', 'description' => 'Organize larger programs with OOP or TypeScript, manage packages, and query relational databases with SQL.'],
            4 => ['slug' => 'level-4-framework-fundamentals', 'title' => 'LEVEL 4 — Framework Fundamentals', 'description' => 'Step into your chosen production framework and understand its core request lifecycle and data layer.'],
            5 => ['slug' => 'level-5-professional-development', 'title' => 'LEVEL 5 — Professional Development', 'description' => 'Implement authentication, authorization, validation, REST APIs, and automated testing like a working engineer.'],
            6 => ['slug' => 'level-6-real-world-projects', 'title' => 'LEVEL 6 — Real-World Projects', 'description' => 'Move beyond isolated syntax by designing, building, and documenting realistic multi-feature applications.'],
            7 => ['slug' => 'level-7-advanced-skills', 'title' => 'LEVEL 7 — Advanced Skills', 'description' => 'Master performance, background jobs, security hardening, observability, and production deployment.'],
            8 => ['slug' => 'level-8-job-readiness', 'title' => 'LEVEL 8 — Job Readiness', 'description' => 'Verify practical competencies, organize your portfolio, follow GitHub best practices, and prepare for interviews.'],
        ];

        foreach ($paths as $pathData) {
            $modulesByStage = $pathData['modules_by_stage'];
            unset($pathData['modules_by_stage']);

            $path = LearningPath::query()->updateOrCreate(
                ['slug' => $pathData['slug']],
                $pathData
            );

            foreach ($stageTemplates as $stageNumber => $stageMeta) {
                $stage = RoadmapStage::query()->updateOrCreate(
                    [
                        'learning_path_id' => $path->id,
                        'stage_number' => $stageNumber,
                    ],
                    [
                        'slug' => $stageMeta['slug'],
                        'title' => $stageMeta['title'],
                        'description' => $stageMeta['description'],
                        'sort_order' => $stageNumber,
                        'is_published' => true,
                    ]
                );

                foreach ($modulesByStage[$stageNumber] ?? [] as $index => $moduleData) {
                    Module::query()->updateOrCreate(
                        [
                            'roadmap_stage_id' => $stage->id,
                            'slug' => $moduleData['slug'],
                        ],
                        [
                            'title' => $moduleData['title'],
                            'description' => $moduleData['description'],
                            'is_required' => $moduleData['is_required'],
                            'sort_order' => $index + 1,
                            'is_published' => true,
                        ]
                    );
                }
            }
        }
    }
}
