<?php

declare(strict_types=1);

return [
    [
        'stage_number' => 5,
        'slug' => 'swe-level-5-ai-assisted',
        'title' => 'LEVEL 5: AI-Assisted Engineering',
        'description' => 'Partner effectively with AI coding tools while keeping engineering judgment, verification, and security in human hands.',
        'modules' => [
            [
                'number' => 13,
                'slug' => 'swe-m13-ai-assisted-engineering',
                'title' => 'Module 13: AI-Assisted Software Engineering',
                'description' => 'Master prompting, context engineering, code validation, hallucination detection, and agentic workflows.',
                'topics' => [
                    ['title' => 'Prompt Engineering for Coding', 'core' => 'Writing precise prompts with goals, constraints, tech stack, and edge cases.'],
                    ['title' => 'AI-Assisted Code Generation', 'core' => 'Accelerating scaffolding and implementation while retaining ownership of architecture and clarity.'],
                    ['title' => 'AI Code Review', 'core' => 'Using AI as a first-pass reviewer to catch edge cases and security issues before human review.'],
                    ['title' => 'AI Debugging', 'core' => 'Providing exact errors, stack traces, and minimal repro steps to narrow down root causes faster.'],
                    ['title' => 'AI-Assisted Testing', 'core' => 'Generating unit/boundary tests with AI and verifying they assert real behavior.'],
                    ['title' => 'Context Engineering', 'core' => 'Supplying exact files, schemas, and project conventions so AI fits the codebase instead of guessing.'],
                    ['title' => 'Understanding AI-Generated Code', 'core' => 'Never shipping code you cannot explain line by line.'],
                    ['title' => 'Validating AI-Generated Solutions', 'core' => 'Proving AI output works via type checks, linters, automated tests, and edge-case checks.'],
                    ['title' => 'AI Hallucination Detection', 'core' => 'Spotting fabricated APIs, outdated syntax, subtle logic bugs, and insecure defaults.'],
                    ['title' => 'Agentic Coding Workflows', 'core' => 'Breaking multi-file work into scoped plans, checkpoints, and verifiable phases.'],
                    ['title' => 'AI Tool Integration', 'core' => 'Combining IDE copilots, CLI agents, and docs cleanly without slowing down simple edits.'],
                    ['title' => 'Human-in-the-Loop Development', 'core' => 'Treating AI as a fast pair programmer while the engineer owns design, security, and final approval.'],
                ],
            ],
        ],
    ],
    [
        'stage_number' => 6,
        'slug' => 'swe-level-6-real-world',
        'title' => 'LEVEL 6: Real-World Engineering',
        'description' => 'Deliver complete software systems end to end—from requirements gathering through deployment and iteration.',
        'modules' => [
            [
                'number' => 15,
                'slug' => 'swe-m15-project-development',
                'title' => 'Module 15: Software Project Development',
                'description' => 'Execute real-world engineering lifecycles iteratively, safely, and with clear documentation.',
                'topics' => [
                    ['title' => 'Requirements Gathering', 'core' => 'Defining user stories and prioritizing a realistic MVP scope.'],
                    ['title' => 'Project Planning', 'core' => 'Breaking features into milestones, small tasks, dependencies, and risk mitigation.'],
                    ['title' => 'System Analysis', 'core' => 'Mapping user flows, data flows, integrations, and edge cases before coding.'],
                    ['title' => 'Database Design', 'core' => 'Turning requirements into normalized ERDs, migrations, and seeders supporting core queries.'],
                    ['title' => 'UI/UX Fundamentals', 'core' => 'Building accessible, responsive interfaces with clear hierarchy and helpful empty/error states.'],
                    ['title' => 'System Architecture (Project)', 'core' => 'Picking the right stack, folder structure, API contract, and auth flow for the project\'s scale.'],
                    ['title' => 'Implementation', 'core' => 'Delivering iteratively in working vertical slices with clean commits and modular code.'],
                    ['title' => 'Testing and QA', 'core' => 'Combining automated suites with structured acceptance testing across devices and edge cases.'],
                    ['title' => 'Deployment', 'core' => 'Shipping to production with env vars, HTTPS, migrations, and post-deploy smoke checks.'],
                    ['title' => 'Documentation', 'core' => 'Maintaining clear setup guides (README), API docs, and architecture notes.'],
                    ['title' => 'Maintenance and Iteration', 'core' => 'Monitoring health, triaging feedback, fixing bugs, and shipping incremental improvements.'],
                ],
            ],
        ],
    ],
];
