<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ExecutionMode;
use App\Enums\ExerciseDifficulty;
use App\Enums\ExerciseType;
use App\Models\Exercise;
use App\Models\ExerciseTestCase;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use Illuminate\Database\Seeder;

class NextJsPracticeSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedExercises();
        $this->seedQuizzes();
    }

    private function seedExercises(): void
    {
        $definitions = [
            [
                'lesson_slug' => 'js-next-functions-arrays-dom',
                'slug' => 'js-next-filter-passing-scores',
                'title' => 'Filter Passing Scores with ES6 Arrow Function',
                'type' => ExerciseType::CompleteCode,
                'execution_mode' => ExecutionMode::SandboxPending,
                'difficulty' => ExerciseDifficulty::Beginner,
                'learning_objective' => 'Use Array.prototype.filter() with an arrow function without mutating the source array.',
                'problem_description' => 'Complete the expression so `passed` contains only scores `>= 75` from `scores`.',
                'starter_code' => "const scores = [40, 85, 92, 60];\nconst passed = scores.",
                'code_language' => 'javascript',
                'expected_behavior' => 'Filters scores using .filter((score) => score >= 75).',
                'example_input' => '[40, 85, 92, 60]',
                'example_output' => '[85, 92]',
                'hints' => [
                    'Use the .filter(...) method on scores.',
                    'Inside filter, write (score) => score >= 75.',
                ],
                'explanation' => 'Array.filter() returns a brand-new array containing only elements that pass your condition, keeping the original array untouched.',
                'xp_reward' => 30,
                'is_required' => true,
                'sort_order' => 1,
                'test_cases' => [
                    ['label' => 'Calls .filter() on scores', 'expected_output' => '/scores\.filter\s*\(/', 'match_strategy' => 'regex'],
                    ['label' => 'Checks >= 75 condition', 'expected_output' => '/>=\s*75/', 'match_strategy' => 'regex'],
                ],
            ],
            [
                'lesson_slug' => 'js-next-async-await-typescript',
                'slug' => 'js-next-debug-fetch-response-ok',
                'title' => 'Debug Missing response.ok Check in Async Fetch',
                'type' => ExerciseType::DebugCode,
                'execution_mode' => ExecutionMode::SandboxPending,
                'difficulty' => ExerciseDifficulty::Intermediate,
                'learning_objective' => 'Guard fetch() calls with if (!response.ok) before parsing JSON.',
                'problem_description' => 'This async helper forgets to check `response.ok` and forgets `await` before `response.json()`. Fix both bugs.',
                'starter_code' => "async function loadLesson(url: string) {\n  const response = await fetch(url);\n  return response.json();\n}",
                'code_language' => 'typescript',
                'expected_behavior' => 'Checks if (!response.ok) and awaits response.json().',
                'example_input' => 'loadLesson("/api/lessons/1")',
                'example_output' => 'Throws on 404/500 and returns parsed JSON on 200 OK',
                'hints' => [
                    'Add if (!response.ok) { throw new Error("Request failed"); } right after fetch().',
                    'Add await before response.json() when returning inside an async block.',
                ],
                'explanation' => 'fetch() does not throw on HTTP 404/500 by itself—checking response.ok ensures broken responses are caught cleanly.',
                'xp_reward' => 40,
                'is_required' => true,
                'sort_order' => 1,
                'test_cases' => [
                    ['label' => 'Checks !response.ok', 'expected_output' => '/if\s*\(\s*!response\.ok\s*\)/', 'match_strategy' => 'regex'],
                    ['label' => 'Throws an Error on bad status', 'expected_output' => '/throw\s+new\s+Error/', 'match_strategy' => 'regex'],
                ],
            ],
            [
                'lesson_slug' => 'js-next-react-components-hooks',
                'slug' => 'js-next-debug-client-hook',
                'title' => 'Fix Missing "use client" & Infinite onClick Bug',
                'type' => ExerciseType::DebugCode,
                'execution_mode' => ExecutionMode::SandboxPending,
                'difficulty' => ExerciseDifficulty::Intermediate,
                'learning_objective' => 'Add "use client" for React hooks and pass a callback function to onClick.',
                'problem_description' => 'This Next.js counter component is missing the `"use client"` directive and invokes `setCount` immediately during render. Fix both issues.',
                'starter_code' => "import { useState } from 'react';\n\nexport function Counter() {\n  const [count, setCount] = useState(0);\n  return <button onClick={setCount(count + 1)}>{count}</button>;\n}",
                'code_language' => 'tsx',
                'expected_behavior' => 'Adds "use client" at top and wraps setCount inside an arrow function.',
                'example_input' => 'Clicking <Counter />',
                'example_output' => 'Increments count cleanly on each click',
                'hints' => [
                    'Add \'use client\'; on line 1.',
                    'Change onClick={setCount(count + 1)} to onClick={() => setCount((prev) => prev + 1)} or onClick={() => setCount(count + 1)}.',
                ],
                'explanation' => 'Next.js components default to Server Components, so hooks require "use client". Passing () => setCount(...) prevents running the setter on every render.',
                'xp_reward' => 45,
                'is_required' => true,
                'sort_order' => 1,
                'test_cases' => [
                    ['label' => 'Includes use client directive', 'expected_output' => '/[\'"]use client[\'"]/', 'match_strategy' => 'regex'],
                    ['label' => 'Passes arrow callback to onClick', 'expected_output' => '/onClick=\{\s*\(\s*\)\s*=>/', 'match_strategy' => 'regex'],
                ],
            ],
            [
                'lesson_slug' => 'js-next-app-router-server-components',
                'slug' => 'js-next-find-leaked-env-var',
                'title' => 'Find the Leaked Secret in Next.js .env.local',
                'type' => ExerciseType::FindError,
                'execution_mode' => ExecutionMode::Deterministic,
                'difficulty' => ExerciseDifficulty::Intermediate,
                'learning_objective' => 'Never prefix private server secrets with NEXT_PUBLIC_.',
                'problem_description' => 'Which line number (type only 1, 2, 3, or 4) accidentally exposes a private secret to every browser user?',
                'starter_code' => "1: NEXT_PUBLIC_APP_NAME=Xirluxxkodo\n2: DATABASE_URL=postgres://user:pass@localhost:5432/app\n3: NEXT_PUBLIC_GEMINI_API_KEY=AIzaSecret123\n4: NODE_ENV=production",
                'code_language' => 'ini',
                'expected_behavior' => 'Identifies line 3 (NEXT_PUBLIC_GEMINI_API_KEY) as the secret leak.',
                'example_input' => null,
                'example_output' => '3',
                'hints' => [
                    'Next.js bundles any environment variable starting with NEXT_PUBLIC_ directly into client JavaScript.',
                    'API keys and database credentials must NEVER use the NEXT_PUBLIC_ prefix.',
                ],
                'explanation' => 'Line 3 prefixes a private Gemini API key with NEXT_PUBLIC_, embedding it in browser JavaScript where anyone can steal it.',
                'xp_reward' => 35,
                'is_required' => true,
                'sort_order' => 1,
                'test_cases' => [
                    ['label' => 'Identifies leaked secret line', 'expected_output' => '3', 'match_strategy' => 'normalized'],
                ],
            ],
            [
                'lesson_slug' => 'js-next-route-handlers-validation',
                'slug' => 'js-next-write-zod-route-handler',
                'title' => 'Make a Validated Next.js POST Route Handler',
                'type' => ExerciseType::WriteCode,
                'execution_mode' => ExecutionMode::SandboxPending,
                'difficulty' => ExerciseDifficulty::Advanced,
                'learning_objective' => 'Validate incoming JSON with Zod safeParse and return 422 on invalid data.',
                'problem_description' => 'Write an exported `async function POST(request: Request)` that validates the JSON body with `schema.safeParse(...)` and returns status `422` when `!parsed.success`.',
                'starter_code' => "import { NextResponse } from 'next/server';\nimport { z } from 'zod';\n\nconst schema = z.object({ title: z.string().min(3) });\n\n// Write export async function POST(request: Request) below:\n",
                'code_language' => 'typescript',
                'expected_behavior' => 'Exports async POST handler calling schema.safeParse and returning status 422 on failure.',
                'example_input' => 'POST { "title": "Hi" }',
                'example_output' => 'HTTP 422 Unprocessable Content',
                'hints' => [
                    'Start with export async function POST(request: Request) {',
                    'Call const parsed = schema.safeParse(await request.json()); and check if (!parsed.success) return NextResponse.json(..., { status: 422 });',
                ],
                'explanation' => 'Runtime validation with Zod ensures malformed external payloads never reach your database.',
                'xp_reward' => 55,
                'is_required' => true,
                'sort_order' => 1,
                'test_cases' => [
                    ['label' => 'Exports async POST function', 'expected_output' => '/export\s+async\s+function\s+POST\s*\(/', 'match_strategy' => 'regex'],
                    ['label' => 'Validates with safeParse', 'expected_output' => 'safeParse', 'match_strategy' => 'contains_tokens'],
                    ['label' => 'Returns 422 status on invalid input', 'expected_output' => '/status\s*:\s*422/', 'match_strategy' => 'regex'],
                ],
            ],
        ];

        foreach ($definitions as $def) {
            $lesson = Lesson::query()->where('slug', $def['lesson_slug'])->first();
            if (! $lesson) {
                continue;
            }

            $testCases = $def['test_cases'];
            unset($def['lesson_slug'], $def['test_cases']);

            $exercise = Exercise::query()->updateOrCreate(
                ['slug' => $def['slug']],
                array_merge($def, [
                    'lesson_id' => $lesson->id,
                    'is_published' => true,
                ])
            );

            $exercise->testCases()->delete();

            foreach ($testCases as $idx => $case) {
                ExerciseTestCase::query()->create([
                    'exercise_id' => $exercise->id,
                    'label' => $case['label'],
                    'input_data' => null,
                    'expected_output' => $case['expected_output'],
                    'match_strategy' => $case['match_strategy'],
                    'is_hidden' => false,
                    'sort_order' => $idx + 1,
                ]);
            }
        }
    }

    private function seedQuizzes(): void
    {
        $quizzes = [
            [
                'module_slug' => 'react-components-hooks',
                'slug' => 'nextjs-react-typescript-check',
                'title' => 'JavaScript, TypeScript & React Check',
                'description' => 'Verify your understanding of ES6 arrays, async fetch, TypeScript types, and React state.',
                'passing' => 75,
                'xp' => 70,
                'questions' => [
                    [
                        'text' => 'What does Array.prototype.filter() return?',
                        'options' => ['A new array containing matching items', 'It mutates the original array in place and returns void', 'Only the first matching item', 'A JSON string'],
                        'correct' => 0,
                        'explanation' => 'filter() creates a new array without mutating the original array.',
                    ],
                    [
                        'text' => 'Why should you check if (!response.ok) after calling await fetch(url)?',
                        'options' => ['fetch() does not throw automatically on HTTP 404 or 500 errors', 'fetch() only works with XML', 'response.ok converts JSON to TypeScript', 'It disables CORS'],
                        'correct' => 0,
                        'explanation' => 'fetch() resolves on HTTP 404/500 responses, so checking response.ok prevents silently parsing error HTML as JSON.',
                    ],
                    [
                        'text' => 'In React, why is onClick={setCount(count + 1)} a bug?',
                        'options' => ['It calls setCount immediately during render instead of waiting for a click', 'React forbids numbers in useState', 'onClick only works on <div> tags', 'It requires jQuery'],
                        'correct' => 0,
                        'explanation' => 'Pass a callback function like onClick={() => setCount((prev) => prev + 1)} so it runs only when clicked.',
                    ],
                    [
                        'text' => 'When is the "use client" directive required in Next.js App Router?',
                        'options' => ['When a component uses browser hooks like useState or event handlers', 'On every single file in app/', 'Inside PostgreSQL migrations', 'Only in CSS files'],
                        'correct' => 0,
                        'explanation' => 'App Router components are Server Components by default; add "use client" only where browser interactivity is needed.',
                    ],
                ],
            ],
            [
                'module_slug' => 'nextjs-app-router-auth',
                'slug' => 'nextjs-app-router-production-check',
                'title' => 'Next.js App Router, Security & Deployment Check',
                'description' => 'Test your mastery of Server Components, Zod validation, env security, and production builds.',
                'passing' => 75,
                'xp' => 80,
                'questions' => [
                    [
                        'text' => 'What happens if you name a secret API key NEXT_PUBLIC_SECRET_KEY in Next.js?',
                        'options' => ['Next.js inlines it into the browser JavaScript bundle where anyone can read it', 'Next.js encrypts it in PostgreSQL', 'It only runs during tests', 'Next.js deletes it automatically'],
                        'correct' => 0,
                        'explanation' => 'Never prefix private secrets with NEXT_PUBLIC_. Keep server secrets unprefixed and read them only on the server.',
                    ],
                    [
                        'text' => 'Why do Next.js Route Handlers still need Zod validation even when written in TypeScript?',
                        'options' => ['TypeScript types are erased at runtime and cannot stop malformed HTTP JSON', 'Zod replaces PostgreSQL', 'TypeScript cannot compile POST routes', 'Zod minifies Tailwind CSS'],
                        'correct' => 0,
                        'explanation' => 'Runtime validation with Zod guarantees untrusted client payloads match your expected schema before touching the database.',
                    ],
                    [
                        'text' => 'Which command verifies your Next.js production bundle, routes, and Server/Client boundaries locally?',
                        'options' => ['npm run build', 'git status', 'rm -rf node_modules', 'echo NEXT'],
                        'correct' => 0,
                        'explanation' => 'npm run build runs strict production compilation and catches build-time errors that dev mode can defer.',
                    ],
                    [
                        'text' => 'Where should database queries and session authorization checks live in a Next.js App Router project?',
                        'options' => ['On the server (Server Components, Server Actions, or Route Handlers)', 'Inside localStorage in the browser', 'Inside CSS stylesheets', 'Inside public/robots.txt'],
                        'correct' => 0,
                        'explanation' => 'Always enforce database access and authorization on the server—never trust client-side state alone.',
                    ],
                ],
            ],
        ];

        foreach ($quizzes as $def) {
            $module = Module::query()->where('slug', $def['module_slug'])->first();
            if (! $module) {
                continue;
            }

            $quiz = Quiz::query()->updateOrCreate(
                ['slug' => $def['slug']],
                [
                    'module_id' => $module->id,
                    'title' => $def['title'],
                    'description' => $def['description'],
                    'passing_score_percentage' => $def['passing'],
                    'xp_reward' => $def['xp'],
                    'is_published' => true,
                ]
            );

            $quiz->questions()->delete();

            foreach ($def['questions'] as $index => $q) {
                QuizQuestion::query()->create([
                    'quiz_id' => $quiz->id,
                    'question_text' => $q['text'],
                    'code_snippet' => null,
                    'code_language' => null,
                    'options' => $q['options'],
                    'correct_option_index' => $q['correct'],
                    'explanation' => $q['explanation'],
                    'sort_order' => $index + 1,
                ]);
            }
        }
    }
}
