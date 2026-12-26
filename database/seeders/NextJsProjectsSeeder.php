<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\LearningPath;
use App\Models\Project;
use App\Models\ProjectMilestone;
use Illuminate\Database\Seeder;

class NextJsProjectsSeeder extends Seeder
{
    public function run(): void
    {
        $path = LearningPath::query()->where('slug', 'javascript-nextjs')->first();
        if (! $path) {
            return;
        }

        $projects = [
            [
                'slug' => 'nextjs-interactive-task-board',
                'title' => 'Full-Stack Next.js Task Tracker (App Router + PostgreSQL)',
                'difficulty' => 'intermediate',
                'summary' => 'Build an authenticated full-stack task manager using Next.js App Router, TypeScript, Zod validation, and PostgreSQL.',
                'description_md' => 'Combine Server Components, small Client Components, validated Route Handlers, and PostgreSQL persistence into a real portfolio-ready **Next.js Task Tracker**.',
                'learning_objectives' => [
                    'Separate fast Server Component data loading from interactive Client Components',
                    'Validate every POST/PATCH payload with Zod and return clean HTTP status codes',
                    'Enforce server-side authentication and per-user ownership on every task',
                ],
                'features_md' => "- Sign up / sign in with server-verified sessions\n- Create, filter, complete, and delete personal tasks\n- Zod runtime validation with inline field errors\n- Responsive accessible UI with dark/light theme support",
                'suggested_schema_md' => "Table: `tasks`\n- `id` (PK)\n- `user_id` (FK -> `users.id`, indexed)\n- `title` (varchar 120)\n- `status` (`todo` | `in_progress` | `done`)\n- `due_date` (date, nullable)\n- `created_at`, `updated_at`",
                'acceptance_criteria_md' => "- Users can only read, update, or delete their own tasks\n- Zero secrets prefixed with `NEXT_PUBLIC_`\n- `npm run lint`, `npx tsc --noEmit`, and `npm run build` pass with zero errors",
                'testing_requirements_md' => "- Unit test Zod validation schema for valid and invalid inputs\n- Integration test POST `/api/tasks` returns `201` on valid data and `422` on short titles\n- Verify unauthorized requests return `401`",
                'deployment_guide_md' => "1. Provision a PostgreSQL database (e.g. Neon).\n2. Configure `DATABASE_URL` and auth secrets in your hosting provider.\n3. Run migrations and deploy after verifying `npm run build` locally.",
                'portfolio_template_md' => "## Full-Stack Task Tracker (Next.js App Router + TypeScript)\n**Highlights:** Server Components for fast initial loads, Zod-validated Route Handlers, per-user PostgreSQL authorization, and clean CI checks.",
                'estimated_hours' => 16,
                'xp_reward' => 250,
                'sort_order' => 1,
                'milestones' => [
                    ['title' => 'Initialize Next.js App Router + TypeScript + PostgreSQL schema', 'description' => 'Set up strict TypeScript config, database schema for tasks, and .env.example.', 'acceptance_criteria' => 'Migrations apply cleanly and npx tsc --noEmit passes.'],
                    ['title' => 'Build Server Component task list & Client filter bar', 'description' => 'Load tasks securely on the server and pass data to focused interactive UI.', 'acceptance_criteria' => 'Task list renders server-side with zero leaked secrets.'],
                    ['title' => 'Add Zod-validated Route Handlers with auth checks', 'description' => 'Implement POST, PATCH, and DELETE /api/tasks verifying session ownership.', 'acceptance_criteria' => 'Invalid payloads return 422 and cross-user access is blocked.'],
                    ['title' => 'Add automated tests, README & production build verification', 'description' => 'Test critical flows and verify npm run build passes cleanly.', 'acceptance_criteria' => 'All tests pass and README includes setup + live demo link.'],
                ],
            ],
        ];

        foreach ($projects as $data) {
            $milestones = $data['milestones'];
            unset($data['milestones']);

            $project = Project::query()->updateOrCreate(
                ['slug' => $data['slug']],
                array_merge($data, [
                    'learning_path_id' => $path->id,
                    'is_published' => true,
                ])
            );

            $project->milestones()->delete();

            foreach ($milestones as $idx => $milestone) {
                ProjectMilestone::query()->create([
                    'project_id' => $project->id,
                    'title' => $milestone['title'],
                    'description' => $milestone['description'],
                    'acceptance_criteria' => $milestone['acceptance_criteria'],
                    'sort_order' => $idx + 1,
                ]);
            }
        }
    }
}
