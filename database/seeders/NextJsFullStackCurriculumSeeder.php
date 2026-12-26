<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\LessonStepType;
use App\Models\Lesson;
use App\Models\LessonContent;
use App\Models\Module;
use Illuminate\Database\Seeder;

class NextJsFullStackCurriculumSeeder extends Seeder
{
    public function run(): void
    {
        $level4Lesson = Lesson::query()->where('slug', 'js-next-react-components-hooks')->first();

        $modules = [
            5 => Module::query()->where('slug', 'nextjs-app-router-auth')->firstOrFail(),
            6 => Module::query()->where('slug', 'nextjs-real-projects')->firstOrFail(),
            7 => Module::query()->where('slug', 'nextjs-testing-deployment')->firstOrFail(),
            8 => Module::query()->where('slug', 'nextjs-job-readiness')->firstOrFail(),
        ];

        $lessons = [
            // LEVEL 5 — Next.js App Router, APIs, Auth & Databases
            [
                'stage' => 5,
                'slug' => 'js-next-app-router-server-components',
                'title' => 'Next.js App Router: Server vs Client Components',
                'summary' => 'Understand file-based routing under app/, fetch data securely in Server Components, and keep secrets off the browser.',
                'objectives' => [
                    'Explain how app/dashboard/page.tsx maps automatically to /dashboard',
                    'Choose between Server Components (default) and Client Components ("use client")',
                    'Keep database credentials and API keys strictly on the server',
                ],
                'minutes' => 24,
                'sort_order' => 1,
                'concept' => 'In the **Next.js App Router**, every component inside `app/` is a **Server Component by default**. It runs on the server, can query your database directly, and sends zero extra JavaScript for server-only code to the browser.',
                'why' => 'Keeping data fetching and secret keys on the server makes pages load faster and prevents leaking database URLs or API keys in browser DevTools.',
                'analogy' => 'A Server Component is like a chef plating a finished meal in the kitchen; a Client Component is like a condiment shaker on the dining table that guests interact with directly.',
                'code' => "// app/lessons/page.tsx (Server Component by default)\nimport { db } from '@/lib/db';\n\nexport default async function LessonsPage() {\n  const lessons = await db.lesson.findMany({ where: { isPublished: true } });\n\n  return (\n    <ul>\n      {lessons.map((lesson) => (\n        <li key={lesson.id}>{lesson.title}</li>\n      ))}\n    </ul>\n  );\n}",
                'language' => 'tsx',
                'lines' => [
                    ['line' => 'export default async function LessonsPage()', 'what' => 'Defines an async Server Component mapped to /lessons.', 'why' => 'Server Components can await database or API calls directly without useEffect.', 'if_removed' => 'Next.js cannot render a page without a default export in page.tsx.', 'if_changed' => 'Adding "use client" at the top would break direct database imports.'],
                    ['line' => 'const lessons = await db.lesson.findMany(...);', 'what' => 'Queries only published lessons directly on the server.', 'why' => 'Secrets and DB clients never enter the client JavaScript bundle.', 'if_removed' => 'lessons is undefined and .map() throws.', 'if_changed' => 'Always filter drafts/private records on the server before returning JSX.'],
                    ['line' => '<li key={lesson.id}>{lesson.title}</li>', 'what' => 'Renders each list item with a stable unique key.', 'why' => 'React uses key to track list items cleanly during updates.', 'if_removed' => 'React warns about missing key props in lists.', 'if_changed' => 'Avoid using array index as key when lists can reorder or delete items.'],
                ],
                'output' => 'Server-rendered HTML list of published lessons with zero client fetch waterfall.',
                'mistakes' => "- Prefixing secret API keys with `NEXT_PUBLIC_` (that exposes them to every browser visitor!).\n- Adding `'use client'` to every file instead of only interactive leaves.\n- Skipping authentication checks inside Route Handlers (`app/api/.../route.ts`) or Server Actions.",
                'guided' => 'List two things that belong in a Server Component and two things that require a Client Component.',
                'independent' => 'Design the folder structure under `app/` for `/`, `/projects`, `/projects/[slug]`, and `/api/health`.',
                'check' => "- Why should `DATABASE_URL` or `GEMINI_API_KEY` NEVER start with `NEXT_PUBLIC_`?\n- What is the default component type inside Next.js `app/`?",
                'practical' => 'Production Next.js apps combine Server Components for fast data loading with small Client Components for interactive controls.',
                'review' => "- Components in `app/` are Server Components by default.\n- Only add `'use client'` when you need hooks, browser APIs, or event handlers.\n- Never expose private env vars with `NEXT_PUBLIC_`.",
            ],

            // LEVEL 6 — Full-Stack Next.js Projects
            [
                'stage' => 6,
                'slug' => 'js-next-route-handlers-validation',
                'title' => 'Route Handlers, Zod Validation & PostgreSQL',
                'summary' => 'Build type-safe Next.js API Route Handlers with input validation, auth checks, and clean HTTP status codes.',
                'objectives' => [
                    'Create a POST Route Handler in app/api/*/route.ts',
                    'Validate untrusted request JSON with Zod before touching PostgreSQL',
                    'Return accurate status codes (201, 401, 422)',
                ],
                'minutes' => 25,
                'sort_order' => 1,
                'concept' => 'A **Route Handler** (`route.ts`) lets Next.js serve REST endpoints (`GET`, `POST`, `PATCH`, `DELETE`) right beside your pages. Pairing it with **Zod** validates every incoming JSON body at runtime—not just compile time.',
                'why' => 'TypeScript types disappear at runtime! Anyone can send malformed JSON via `curl`, so runtime validation with Zod protects your database.',
                'analogy' => 'TypeScript is your architectural blueprint before construction; Zod is the security scanner at the building entrance checking every bag that actually walks in.',
                'code' => "import { NextResponse } from 'next/server';\nimport { z } from 'zod';\n\nconst createTaskSchema = z.object({\n  title: z.string().trim().min(3).max(120),\n});\n\nexport async function POST(request: Request) {\n  const parsed = createTaskSchema.safeParse(await request.json());\n  if (!parsed.success) {\n    return NextResponse.json({ errors: parsed.error.flatten() }, { status: 422 });\n  }\n  return NextResponse.json({ title: parsed.data.title }, { status: 201 });\n}",
                'language' => 'typescript',
                'lines' => [
                    ['line' => 'const createTaskSchema = z.object({ title: z.string().trim().min(3).max(120) });', 'what' => 'Defines strict runtime rules for incoming task titles.', 'why' => 'Rejects empty, overly short, or oversized payloads cleanly.', 'if_removed' => 'Untrusted or empty strings could be saved straight to PostgreSQL.', 'if_changed' => 'Adding .optional() allows the field to be omitted.'],
                    ['line' => 'const parsed = createTaskSchema.safeParse(await request.json());', 'what' => 'Validates the request body without throwing an unhandled exception.', 'why' => 'Lets you return a clean 422 JSON response with field errors.', 'if_removed' => 'Validation never executes.', 'if_changed' => 'Always check the authenticated user session before saving rows!'],
                ],
                'output' => 'Valid JSON -> HTTP 201 Created | Short title -> HTTP 422 Unprocessable Content',
                'mistakes' => "- Trusting TypeScript `as CreateTaskBody` instead of validating with Zod at runtime.\n- Returning HTTP `200` on validation failure instead of `422` or `400`.\n- Forgetting to check ownership (`where: { id, userId: session.user.id }`) on updates and deletes.",
                'guided' => 'Extend `createTaskSchema` with a `priority: z.enum(["low", "medium", "high"])` field.',
                'independent' => 'Write a `DELETE` Route Handler outline that verifies authentication (`401`) and ownership (`403`/`404`).',
                'check' => "- Why doesn't TypeScript alone protect your API endpoints from bad JSON?\n- What status code should you return when Zod validation fails?",
                'practical' => 'Full-stack Next.js projects use Route Handlers or Server Actions + Zod + PostgreSQL to power every form and mutation safely.',
                'review' => "- Validate every external payload at runtime with Zod.\n- Enforce authentication and ownership on every mutating handler.\n- Return proper HTTP status codes (`201`, `401`, `403`, `422`).",
            ],

            // LEVEL 7 — Testing, Performance & Production Deployment
            [
                'stage' => 7,
                'slug' => 'js-next-testing-performance-deploy',
                'title' => 'Testing, Core Web Vitals & Production Deployment',
                'summary' => 'Optimize images and bundles, test critical flows automatically, and deploy Next.js cleanly with environment variables.',
                'objectives' => [
                    'Use next/image and Server Components to keep JavaScript bundles small',
                    'Write automated component/API tests with Vitest or Playwright',
                    'Verify production builds with npm run build before deploying',
                ],
                'minutes' => 22,
                'sort_order' => 1,
                'concept' => 'Before shipping a Next.js app to real users, verify three pillars: **automated tests** (Vitest/Playwright), **performance** (`next/image`, minimal client bundles, proper caching), and **clean production builds** (`npm run build`).',
                'why' => 'Local `npm run dev` skips strict TypeScript and static-generation checks that only fail during `npm run build`.',
                'analogy' => 'Running `npm run build` locally is like test-driving a car on a closed track before merging onto the highway.',
                'code' => "# Pre-deploy verification checklist\nnpm run lint\nnpx tsc --noEmit\nnpm test\nnpm run build",
                'language' => 'bash',
                'lines' => [
                    ['line' => 'npx tsc --noEmit', 'what' => 'Runs the TypeScript compiler to verify every type across the project.', 'why' => 'Catches broken props and API mismatches before deployment.', 'if_removed' => 'Type errors might only surface midway through a cloud deploy.', 'if_changed' => 'Keep strict: true enabled in tsconfig.json.'],
                    ['line' => 'npm run build', 'what' => 'Creates the optimized production Next.js build.', 'why' => 'Verifies Server/Client boundaries, routes, and static assets compile cleanly.', 'if_removed' => 'You cannot be sure the app builds cleanly in production.', 'if_changed' => 'Never commit .env.local or .next/ to Git.'],
                ],
                'output' => 'Lint, TypeScript, tests, and production Next.js build all pass with 0 errors.',
                'mistakes' => "- Importing giant libraries inside Client Components when they could run on the server.\n- Committing `.env.local` or `.next/` into Git.\n- Skipping `npm run build` before pushing to production.",
                'guided' => 'Check why `next/image` improves Largest Contentful Paint (LCP) and prevents layout shift (CLS).',
                'independent' => 'Write a checklist of 5 environment variables and build checks you would run before deploying a Next.js + PostgreSQL app.',
                'check' => "- Why should you run `npm run build` locally even if `npm run dev` works?\n- What happens if you commit `.env.local` to a public GitHub repository?",
                'practical' => 'Teams run `lint`, `tsc`, tests, and `next build` automatically in GitHub Actions on every pull request.',
                'review' => "- Keep Client Components small and use `next/image`.\n- Run `lint`, `tsc --noEmit`, tests, and `npm run build` before deploying.\n- Store secrets in your hosting provider's environment settings, never in Git.",
            ],

            // LEVEL 8 — Frontend/Full-Stack Portfolio & Interviews
            [
                'stage' => 8,
                'slug' => 'js-next-portfolio-interviews',
                'title' => 'Next.js Portfolio Demos & Technical Interviews',
                'summary' => 'Present your full-stack Next.js projects with architecture diagrams, live demos, and clear interview explanations.',
                'objectives' => [
                    'Explain Server vs Client Component trade-offs clearly in interviews',
                    'Document setup, schema, screenshots, and tests in your GitHub README',
                    'Walk through real debugging and performance improvements you shipped',
                ],
                'minutes' => 20,
                'sort_order' => 1,
                'concept' => 'Strong junior React/Next.js candidates stand out by showing **deployed full-stack apps**, **clean TypeScript**, **clear architectural explanations**, and **real tests**—not just static landing pages.',
                'why' => 'Interviewers frequently ask why you chose a Server Component vs Client Component, how you validated forms, and how you handled auth and loading/error states.',
                'analogy' => 'Your live demo gets you in the door; your README, tests, and calm code walkthrough win the offer.',
                'code' => "## Architecture Highlights (README Template)\n- **Stack:** Next.js App Router, TypeScript, Tailwind CSS, PostgreSQL, Zod\n- **Auth & Security:** Server-verified sessions, per-user ownership checks, Zod validation\n- **Verification:** `npm run lint`, `npx tsc --noEmit`, `npm test`, `npm run build`",
                'language' => 'markdown',
                'lines' => [
                    ['line' => '**Auth & Security:** Server-verified sessions...', 'what' => 'Shows interviewers you think about security beyond UI styling.', 'why' => 'Junior roles value engineers who prevent IDOR and validate inputs.', 'if_removed' => 'Recruiters only see generic buzzwords instead of concrete engineering habits.', 'if_changed' => 'Back every bullet with real code you can explain line by line.'],
                ],
                'output' => 'Recruiter-ready GitHub portfolio with live Next.js demo and clear engineering proof.',
                'mistakes' => "- Listing broken demo URLs or missing `.env.example` setup steps.\n- Memorizing React definitions without being able to explain a component you actually wrote.",
                'guided' => 'Open **Job Readiness** and review the Next.js & React interview questions.',
                'independent' => 'Record a 2-minute walkthrough explaining your Next.js Task Tracker schema, Route Handlers, and tests.',
                'check' => "- How would you explain the difference between a Server Component and a Client Component in 30 seconds?\n- What three things belong at the top of every portfolio README?",
                'practical' => 'Use Xirluxxkodo\'s **Practice Lab** and **Projects** to keep your JavaScript, TypeScript, React, and Next.js skills sharp every week.',
                'review' => "- Ship live, tested full-stack projects with `.env.example` and clear READMEs.\n- Practice explaining trade-offs calmly in plain language.\n- Keep verifying your skills in the Practice Lab.",
            ],
        ];

        $previousLesson = $level4Lesson;

        foreach ($lessons as $data) {
            $module = $modules[$data['stage']];

            $lesson = Lesson::query()->updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'module_id' => $module->id,
                    'title' => $data['title'],
                    'summary' => $data['summary'],
                    'learning_objectives' => $data['objectives'],
                    'estimated_minutes' => $data['minutes'],
                    'is_required' => true,
                    'sort_order' => $data['sort_order'],
                    'is_published' => true,
                ]
            );

            $steps = [
                [1, LessonStepType::Concept, 'Concept Explained Simply', $data['concept'], null, null, null, null],
                [2, LessonStepType::WhyItExists, 'Why Developers Use This', $data['why'], null, null, null, null],
                [3, LessonStepType::Analogy, 'Real-World Analogy', $data['analogy'], null, null, null, null],
                [4, LessonStepType::SimpleExample, 'Simple Working Example', 'Study this minimal example from top to bottom:', $data['code'], $data['language'], null, null],
                [5, LessonStepType::LineByLine, 'Line-by-Line Breakdown', 'Understand what each line does and what breaks if you change it:', $data['code'], $data['language'], $data['lines'], null],
                [6, LessonStepType::ExpectedOutput, 'Expected Output / Result', 'When executed or verified, this produces:', null, null, null, $data['output']],
                [7, LessonStepType::CommonMistakes, 'Common Beginner Mistakes', $data['mistakes'], null, null, null, null],
                [8, LessonStepType::GuidedPractice, 'Guided Practice', $data['guided'], null, null, null, null],
                [9, LessonStepType::IndependentPractice, 'Try It Yourself', $data['independent'], null, null, null, null],
                [10, LessonStepType::KnowledgeCheck, 'Check Your Understanding', $data['check'], null, null, null, null],
                [11, LessonStepType::PracticalApplication, 'How This Is Used in Real Apps', $data['practical'], null, null, null, null],
                [12, LessonStepType::Review, 'Summary & Key Takeaways', $data['review'], null, null, null, null],
            ];

            foreach ($steps as [$num, $type, $heading, $md, $code, $lang, $lines, $output]) {
                LessonContent::query()->updateOrCreate(
                    ['lesson_id' => $lesson->id, 'step_number' => $num],
                    [
                        'step_type' => $type,
                        'heading' => $heading,
                        'content_markdown' => $md,
                        'code_snippet' => $code,
                        'code_language' => $lang,
                        'line_explanations' => $lines,
                        'expected_output' => $output,
                    ]
                );
            }

            if ($previousLesson !== null) {
                $lesson->prerequisites()->sync([$previousLesson->id]);
            }

            $previousLesson = $lesson;
        }
    }
}
