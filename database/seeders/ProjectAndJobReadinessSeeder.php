<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\InterviewQuestion;
use App\Models\JobReadinessDomain;
use App\Models\LearningPath;
use App\Models\Project;
use App\Models\ProjectMilestone;
use Illuminate\Database\Seeder;

class ProjectAndJobReadinessSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedProjects();
        $this->seedJobReadinessDomainsAndQuestions();
    }

    private function seedProjects(): void
    {
        $projects = [
            [
                'path_slug' => 'php-laravel',
                'slug' => 'php-contact-manager',
                'title' => 'Personal Contact & Note Manager',
                'difficulty' => 'beginner',
                'summary' => 'Build your first structured PHP + Laravel CRUD app to create, search, edit, and organize contacts safely.',
                'description_md' => 'Move beyond isolated syntax by building a clean, database-backed **Contact Manager**. You will design a normalized table, validate every form input with Laravel Form Requests, and protect against XSS and SQL injection.',
                'learning_objectives' => [
                    'Create a relational migration and Eloquent model with explicit $fillable fields',
                    'Implement full Create, Read, Update, Delete (CRUD) routes and thin controllers',
                    'Write automated Pest feature tests verifying validation and persistence',
                ],
                'features_md' => "- Add, view, edit, and delete contacts (name, email, phone, notes)\n- Search contacts by name or email\n- Clean validation errors and flash success alerts\n- Responsive light/dark Blade layout",
                'suggested_schema_md' => "Table: `contacts`\n- `id` (PK)\n- `user_id` (FK -> `users.id`)\n- `name` (varchar 120)\n- `email` (varchar 255, indexed)\n- `phone` (varchar 40, nullable)\n- `notes` (text, nullable)\n- `created_at`, `updated_at`",
                'acceptance_criteria_md' => "- Users can only view/edit/delete their own contacts (Policy enforced)\n- Invalid emails or empty names are rejected with clear inline errors\n- Zero N+1 queries on the contact list page",
                'testing_requirements_md' => "- Feature test: creating a valid contact saves to DB\n- Feature test: invalid input returns validation errors\n- Feature test: user B gets 403 when trying to edit user A's contact",
                'deployment_guide_md' => "1. Copy `.env.example` to `.env` and set `APP_DEBUG=false` in production.\n2. Configure PostgreSQL credentials and run `php artisan migrate --force`.\n3. Run `npm run build` and `php artisan config:cache`.",
                'portfolio_template_md' => "## Contact Manager (PHP + Laravel)\n**Problem Solved:** Lightweight private contact directory with strict per-user authorization.\n**Stack:** PHP 8.3+, Laravel 12, PostgreSQL, Tailwind CSS, Pest.\n**Key Engineering Highlights:** Policy-based ownership checks, Form Request validation, automated feature tests.",
                'estimated_hours' => 8,
                'xp_reward' => 150,
                'sort_order' => 1,
                'milestones' => [
                    ['title' => 'Design migration & Contact model', 'description' => 'Create the contacts table with foreign key to users and define relationships.', 'acceptance_criteria' => 'Migration runs cleanly and User->contacts() returns related rows.'],
                    ['title' => 'Build CRUD controller & Form Requests', 'description' => 'Implement index, create, store, edit, update, destroy with validated requests.', 'acceptance_criteria' => 'All CRUD flows work in the browser with proper CSRF tokens.'],
                    ['title' => 'Add ContactPolicy authorization', 'description' => 'Ensure learners cannot access another user\'s contacts by guessing IDs.', 'acceptance_criteria' => 'Unauthorized requests return HTTP 403.'],
                    ['title' => 'Write Pest feature tests & README', 'description' => 'Cover happy paths, validation errors, and ownership rules with Pest.', 'acceptance_criteria' => 'php artisan test passes 100% and README documents setup clearly.'],
                ],
            ],
            [
                'path_slug' => 'php-laravel',
                'slug' => 'laravel-expense-tracker-api',
                'title' => 'Expense Tracker with Auth & REST API',
                'difficulty' => 'intermediate',
                'summary' => 'Build an authenticated personal finance tracker featuring categories, monthly summaries, and a JSON REST API.',
                'description_md' => 'Practice real backend engineering: relational schemas, database transactions, API Resources, Policies, and monthly aggregate queries.',
                'learning_objectives' => [
                    'Model one-to-many relationships across users, categories, and expenses',
                    'Build versioned JSON API endpoints using Laravel API Resources',
                    'Enforce authentication, authorization, and rate limiting',
                ],
                'features_md' => "- Authenticated web dashboard + JSON REST API\n- Expense categories, date filtering, and monthly totals\n- CSV export of filtered transactions\n- Automated API and authorization tests",
                'suggested_schema_md' => 'Tables: `categories` (`id`, `user_id`, `name`), `expenses` (`id`, `user_id`, `category_id`, `amount_cents`, `spent_on`, `description`). Store money as integer cents—never floating-point!',
                'acceptance_criteria_md' => "- Amounts are stored accurately as integer cents\n- API returns consistent JSON via ExpenseResource\n- Unauthorized users receive 401/403",
                'testing_requirements_md' => "- Test monthly sum calculation accuracy\n- Test API authentication, pagination, and validation status codes (201, 422, 403)",
                'deployment_guide_md' => "1. Provision PostgreSQL database.\n2. Run migrations and verify `APP_ENV=production`.\n3. Configure HTTPS and verify rate limits on API endpoints.",
                'portfolio_template_md' => "## Expense Tracker & REST API (Laravel)\n**Highlights:** Integer-cent financial storage, normalized PostgreSQL schema, API Resources, Policy-enforced multi-user isolation, and Pest test suite.",
                'estimated_hours' => 16,
                'xp_reward' => 250,
                'sort_order' => 2,
                'milestones' => [
                    ['title' => 'Schema for categories & integer-cent expenses', 'description' => 'Create normalized migrations with indexes on (user_id, spent_on).', 'acceptance_criteria' => 'Migrations and seeders run cleanly on PostgreSQL/SQLite.'],
                    ['title' => 'Web CRUD & monthly summary dashboard', 'description' => 'Build filtered expense views and category breakdown totals.', 'acceptance_criteria' => 'Monthly totals match exact database sums.'],
                    ['title' => 'JSON API with API Resources & rate limits', 'description' => 'Expose authenticated GET/POST/PUT/DELETE endpoints.', 'acceptance_criteria' => 'Consistent JSON envelopes and proper HTTP status codes.'],
                    ['title' => 'Automated tests & live deployment', 'description' => 'Write feature + unit tests and publish README + live demo.', 'acceptance_criteria' => 'All tests green and repository is recruiter-ready.'],
                ],
            ],
            [
                'path_slug' => 'php-laravel',
                'slug' => 'laravel-inventory-management-system',
                'title' => 'Complete Inventory Management System',
                'difficulty' => 'advanced',
                'summary' => 'Design and ship a production-style inventory platform with stock ledger transactions, low-stock alerts, roles, and audit trails.',
                'description_md' => 'Combine every professional Laravel skill: concurrency-safe stock updates (`DB::transaction` + `lockForUpdate`), role-based access control, queued low-stock notifications, and complete portfolio documentation.',
                'learning_objectives' => [
                    'Prevent race conditions on stock adjustments using database transactions and row locks',
                    'Implement append-only stock movement audit logs',
                    'Deliver a production-ready README, test suite, and deployment checklist',
                ],
                'features_md' => "- Products, SKUs, suppliers, and warehouses\n- Append-only stock-in / stock-out ledger\n- Low-stock threshold alerts via queued jobs\n- Role-based Admin vs Staff permissions",
                'suggested_schema_md' => 'Tables: `products` (`sku` unique, `stock_quantity` CHECK >= 0), `stock_movements` (`product_id`, `user_id`, `delta`, `reason`, `created_at`), `suppliers`.',
                'acceptance_criteria_md' => "- Stock quantity can never drop below zero\n- Every stock change writes an immutable audit row in `stock_movements`\n- Staff cannot delete products or alter roles",
                'testing_requirements_md' => "- Test atomic stock adjustments and negative-stock rejection\n- Test queued low-stock notification dispatch\n- Test RBAC permissions for Staff vs Admin",
                'deployment_guide_md' => "1. Run migrations on PostgreSQL.\n2. Configure a persistent queue worker (`php artisan queue:work`).\n3. Enable HTTPS, caching, and monitoring.",
                'portfolio_template_md' => "## Inventory Management System (Laravel 12 + PostgreSQL)\n**Highlights:** Concurrency-safe stock ledger with row locking, RBAC, queued alerts, and full automated Pest coverage.",
                'estimated_hours' => 28,
                'xp_reward' => 400,
                'sort_order' => 3,
                'milestones' => [
                    ['title' => 'Relational schema & CHECK constraints', 'description' => 'Design products, suppliers, and append-only stock_movements.', 'acceptance_criteria' => 'Zero negative stock possible at DB and service layer.'],
                    ['title' => 'Transactional StockAdjustmentService', 'description' => 'Wrap stock updates and ledger inserts in DB::transaction with lockForUpdate.', 'acceptance_criteria' => 'Stock totals always equal SUM(stock_movements.delta).'],
                    ['title' => 'RBAC & queued low-stock alerts', 'description' => 'Restrict destructive actions to Admins and queue threshold alerts.', 'acceptance_criteria' => 'Staff receive 403 on admin routes; queued job dispatches on low stock.'],
                    ['title' => 'Full test suite, deployment & case study', 'description' => 'Ship automated tests, live demo URL, and architectural README.', 'acceptance_criteria' => 'Ready to showcase in junior developer interviews.'],
                ],
            ],
            [
                'path_slug' => 'java-spring-boot',
                'slug' => 'spring-boot-task-api',
                'title' => 'Secured Task & Team REST API (Spring Boot)',
                'difficulty' => 'intermediate',
                'summary' => 'Build a layered Spring Boot REST API with Spring Data JPA, DTO validation, Spring Security, and JUnit tests.',
                'description_md' => 'Apply clean Spring Boot architecture with Controllers, Services, Repositories, PostgreSQL, and automated integration tests.',
                'learning_objectives' => [
                    'Structure Controller -> Service -> Repository layers with Dependency Injection',
                    'Validate incoming DTOs and return standardized ProblemDetail errors',
                    'Test endpoints using JUnit 5 and MockMvc',
                ],
                'features_md' => "- User registration/auth with Spring Security\n- Task CRUD with status filtering & pagination\n- Global exception handler with clean JSON errors",
                'suggested_schema_md' => 'Tables: `users`, `tasks` (`id`, `user_id`, `title`, `status`, `due_date`, `created_at`).',
                'acceptance_criteria_md' => '- Clean DTO separation (never expose JPA entities directly)\n- Passing JUnit/MockMvc suite',
                'testing_requirements_md' => '- Unit tests for service logic + MockMvc integration tests for auth and CRUD.',
                'deployment_guide_md' => 'Build executable JAR with Maven/Gradle and deploy with environment-driven datasource URL.',
                'portfolio_template_md' => '## Task Management API (Java + Spring Boot)\nLayered REST backend with Spring Security, JPA/PostgreSQL, and JUnit coverage.',
                'estimated_hours' => 18,
                'xp_reward' => 250,
                'sort_order' => 1,
                'milestones' => [
                    ['title' => 'Bootstrap Spring Boot & PostgreSQL schema', 'description' => 'Configure Spring Data JPA and Flyway/schema migrations.', 'acceptance_criteria' => 'App boots and connects cleanly to PostgreSQL.'],
                    ['title' => 'Implement Task DTOs & CRUD endpoints', 'description' => 'Create validated request/response DTOs and controller routes.', 'acceptance_criteria' => 'All CRUD operations return proper HTTP status codes.'],
                    ['title' => 'Secure endpoints with Spring Security', 'description' => 'Protect private routes and enforce task ownership.', 'acceptance_criteria' => 'Unauthenticated calls return 401; cross-user calls return 403.'],
                    ['title' => 'JUnit tests & portfolio README', 'description' => 'Add automated tests and clear API documentation.', 'acceptance_criteria' => 'mvn test / gradle test passes 100%.'],
                ],
            ],
            [
                'path_slug' => 'javascript-nextjs',
                'slug' => 'nextjs-fullstack-tracker',
                'title' => 'Full-Stack Habit & Goal Tracker (Next.js)',
                'difficulty' => 'intermediate',
                'summary' => 'Build a TypeScript Next.js App Router application with Server Components, authentication, and PostgreSQL persistence.',
                'description_md' => 'Combine React hooks, Server Actions/API routes, Zod validation, and responsive Tailwind UI into a deployed full-stack app.',
                'learning_objectives' => [
                    'Separate Server Components for data loading from Client Components for interactivity',
                    'Validate inputs with TypeScript and Zod',
                    'Deploy a live full-stack Next.js app with environment-protected secrets',
                ],
                'features_md' => "- Authenticated habit tracker with daily check-ins\n- Optimistic UI updates and accessible keyboard controls\n- Weekly progress summary",
                'suggested_schema_md' => 'Tables: `users`, `habits` (`id`, `user_id`, `title`, `target_per_week`), `habit_logs` (`habit_id`, `logged_date`).',
                'acceptance_criteria_md' => '- TypeScript builds with zero errors\n- Protected routes redirect unauthenticated visitors',
                'testing_requirements_md' => '- Unit tests for streak/progress helpers + component tests.',
                'deployment_guide_md' => 'Deploy to Vercel or Node host with PostgreSQL connection string stored in environment variables.',
                'portfolio_template_md' => '## Habit Tracker (Next.js + TypeScript + PostgreSQL)\nFull-stack App Router application with auth, validation, and responsive UI.',
                'estimated_hours' => 18,
                'xp_reward' => 250,
                'sort_order' => 1,
                'milestones' => [
                    ['title' => 'App Router layout & PostgreSQL models', 'description' => 'Set up TypeScript, Tailwind, and database schema.', 'acceptance_criteria' => 'Schema migrates and layout renders responsively.'],
                    ['title' => 'Habit CRUD & daily check-in mutations', 'description' => 'Implement validated create/toggle/delete endpoints.', 'acceptance_criteria' => 'Check-ins persist cleanly across reloads.'],
                    ['title' => 'Authentication & route protection', 'description' => 'Scope all habits strictly to the signed-in user.', 'acceptance_criteria' => 'Guests cannot access private dashboard routes.'],
                    ['title' => 'Tests, live deployment & README', 'description' => 'Verify build, deploy live URL, and document architecture.', 'acceptance_criteria' => 'Live demo link works with clean README.'],
                ],
            ],
            [
                'path_slug' => 'javascript-nestjs',
                'slug' => 'nestjs-inventory-api',
                'title' => 'Secured Inventory REST API (NestJS + PostgreSQL)',
                'difficulty' => 'intermediate',
                'summary' => 'Build a modular NestJS backend with TypeScript, Dependency Injection, DTO validation pipes, and PostgreSQL.',
                'description_md' => 'Practice enterprise Node.js architecture using NestJS Modules, Controllers, Providers, Guards, and automated e2e API tests.',
                'learning_objectives' => [
                    'Organize domain modules with NestJS Dependency Injection',
                    'Validate payloads using class-validator DTOs and ValidationPipe',
                    'Write Jest unit and Supertest e2e tests',
                ],
                'features_md' => "- JWT auth module with Guards\n- Products & stock adjustments backed by PostgreSQL\n- OpenAPI/Swagger documentation",
                'suggested_schema_md' => 'Tables: `users`, `products`, `stock_movements` with foreign keys and non-negative constraints.',
                'acceptance_criteria_md' => '- Global ValidationPipe with whitelist: true enabled\n- All private endpoints protected by AuthGuard',
                'testing_requirements_md' => '- Jest unit tests for services + Supertest e2e tests for auth and CRUD.',
                'deployment_guide_md' => 'Compile TypeScript (`npm run build`), run migrations, and start `node dist/main` with production env vars.',
                'portfolio_template_md' => '## Inventory REST API (NestJS + TypeScript + PostgreSQL)\nModular backend featuring DTO validation, JWT guards, OpenAPI docs, and Jest tests.',
                'estimated_hours' => 18,
                'xp_reward' => 250,
                'sort_order' => 1,
                'milestones' => [
                    ['title' => 'Scaffold NestJS modules & PostgreSQL ORM', 'description' => 'Configure TypeORM/Prisma with PostgreSQL migrations.', 'acceptance_criteria' => 'Migrations run cleanly and app boots.'],
                    ['title' => 'Implement validated DTOs & controllers', 'description' => 'Add global ValidationPipe and product CRUD routes.', 'acceptance_criteria' => 'Invalid requests return clean 400 responses.'],
                    ['title' => 'Add AuthGuard & role checks', 'description' => 'Protect mutations behind authenticated JWT guards.', 'acceptance_criteria' => 'Unauthorized requests return 401/403.'],
                    ['title' => 'Jest/Supertest suite & README', 'description' => 'Add automated API tests and OpenAPI documentation.', 'acceptance_criteria' => 'npm test passes 100%.'],
                ],
            ],
        ];

        foreach ($projects as $projData) {
            $path = LearningPath::query()->where('slug', $projData['path_slug'])->first();
            if (! $path) {
                continue;
            }

            $milestones = $projData['milestones'];
            unset($projData['path_slug'], $projData['milestones']);

            $project = Project::query()->updateOrCreate(
                ['slug' => $projData['slug']],
                array_merge($projData, [
                    'learning_path_id' => $path->id,
                    'is_published' => true,
                ])
            );

            foreach ($milestones as $idx => $ms) {
                ProjectMilestone::query()->updateOrCreate(
                    [
                        'project_id' => $project->id,
                        'sort_order' => $idx + 1,
                    ],
                    [
                        'title' => $ms['title'],
                        'description' => $ms['description'],
                        'acceptance_criteria' => $ms['acceptance_criteria'],
                    ]
                );
            }
        }
    }

    private function seedJobReadinessDomainsAndQuestions(): void
    {
        $domains = [
            ['slug' => 'programming-fundamentals', 'name' => 'Programming Fundamentals', 'description' => 'Variables, types, conditionals, loops, functions, and clean readable logic.', 'weight' => 10],
            ['slug' => 'framework-knowledge', 'name' => 'Framework Knowledge', 'description' => 'Routing, MVC/DI architecture, validation, and idiomatic framework patterns.', 'weight' => 10],
            ['slug' => 'database-knowledge', 'name' => 'Database Knowledge', 'description' => 'Relational modeling, SQL, migrations, foreign keys, indexes, and transactions.', 'weight' => 10],
            ['slug' => 'api-development', 'name' => 'API Development', 'description' => 'REST conventions, HTTP status codes, pagination, and consistent JSON contracts.', 'weight' => 8],
            ['slug' => 'authentication-security', 'name' => 'Authentication & Security', 'description' => 'Password hashing, sessions/tokens, Policies/RBAC, CSRF, XSS, and SQLi prevention.', 'weight' => 10],
            ['slug' => 'git-github', 'name' => 'Git & GitHub', 'description' => 'Atomic commits, branches, pull requests, .gitignore hygiene, and collaboration.', 'weight' => 8],
            ['slug' => 'debugging', 'name' => 'Debugging', 'description' => 'Reading stack traces, reproducing bugs systematically, and checking logs.', 'weight' => 8],
            ['slug' => 'testing', 'name' => 'Testing', 'description' => 'Automated unit and feature tests verifying happy paths, edge cases, and regressions.', 'weight' => 8],
            ['slug' => 'problem-solving', 'name' => 'Problem-Solving', 'description' => 'Breaking unfamiliar requirements into small testable steps.', 'weight' => 8],
            ['slug' => 'project-development', 'name' => 'Project Development', 'description' => 'Delivering complete multi-feature applications beyond isolated syntax exercises.', 'weight' => 10],
            ['slug' => 'deployment', 'name' => 'Deployment', 'description' => 'Environment variables, production configs, migrations, and live verification.', 'weight' => 5],
            ['slug' => 'technical-communication', 'name' => 'Technical Communication', 'description' => 'Explaining architecture decisions, trade-offs, and bugs clearly in writing and speech.', 'weight' => 5],
        ];

        $domainMap = [];
        foreach ($domains as $idx => $domain) {
            $model = JobReadinessDomain::query()->updateOrCreate(
                ['slug' => $domain['slug']],
                array_merge($domain, ['sort_order' => $idx + 1])
            );
            $domainMap[$domain['slug']] = $model;
        }

        $questions = [
            [
                'domain' => 'programming-fundamentals',
                'category' => 'technical',
                'difficulty' => 'beginner',
                'question' => 'What is the difference between == and === (strict equality), and why do senior developers prefer strict comparisons?',
                'ideal_answer_guide' => 'Loose equality (==) converts types automatically (e.g. 0 == "0" or subtle truthy bugs), while strict equality (===) checks both value AND type, preventing silent logic bugs.',
                'follow_up_tip' => 'Give a concrete example where a loose check could allow unintended access.',
            ],
            [
                'domain' => 'problem-solving',
                'category' => 'coding',
                'difficulty' => 'beginner',
                'question' => 'How would you write a function that counts how many times each word appears in a sentence, ignoring uppercase/lowercase differences?',
                'ideal_answer_guide' => 'Normalize to lowercase, split into words, loop once through the words using an associative array/map ($counts[$word] = ($counts[$word] ?? 0) + 1) in O(n) time.',
                'follow_up_tip' => 'Mention edge cases: empty strings, extra spaces, and punctuation.',
            ],
            [
                'domain' => 'framework-knowledge',
                'category' => 'framework',
                'difficulty' => 'intermediate',
                'question' => 'Why should controllers stay thin and delegate business logic to dedicated Services or Actions?',
                'ideal_answer_guide' => 'Controllers should only coordinate HTTP concerns (validate request, call service, return response). Moving business rules to Services makes logic reusable across web, API, CLI, and jobs—and much easier to unit test.',
                'follow_up_tip' => 'Reference a real service you built in your portfolio project.',
            ],
            [
                'domain' => 'database-knowledge',
                'category' => 'database',
                'difficulty' => 'intermediate',
                'question' => 'What is an N+1 query problem and how do you detect and fix it?',
                'ideal_answer_guide' => 'An N+1 problem runs 1 query for a parent list (e.g. 20 modules) and then 1 separate query per item inside a loop (20 extra queries). Fix it with eager loading (e.g. Module::with("lessons")->get()) so it executes in 2 queries total.',
                'follow_up_tip' => 'Mention adding database indexes on foreign keys to keep JOIN/IN queries fast.',
            ],
            [
                'domain' => 'database-knowledge',
                'category' => 'database',
                'difficulty' => 'intermediate',
                'question' => 'When should you wrap multiple database writes inside a database transaction?',
                'ideal_answer_guide' => 'Whenever multiple tables must stay consistent together (e.g., recording an XP ledger entry and updating total_xp, or deducting stock and writing an audit log). If any step fails, the transaction rolls back everything cleanly.',
                'follow_up_tip' => 'Bonus: mention using unique constraints or idempotency keys to prevent duplicate writes.',
            ],
            [
                'domain' => 'authentication-security',
                'category' => 'technical',
                'difficulty' => 'intermediate',
                'question' => 'What is the difference between Authentication and Authorization? Give an example of an IDOR vulnerability.',
                'ideal_answer_guide' => 'Authentication verifies WHO you are (login). Authorization verifies WHAT you are allowed to do (Policies/RBAC). An IDOR bug happens when a signed-in user changes /notes/10 to /notes/11 and reads someone else\'s record because ownership wasn\'t checked.',
                'follow_up_tip' => 'Explain how Laravel Policies or scoping queries to Auth::id() prevent IDOR.',
            ],
            [
                'domain' => 'api-development',
                'category' => 'framework',
                'difficulty' => 'intermediate',
                'question' => 'Which HTTP status codes should a REST API return for: created resource, validation error, unauthenticated, and forbidden?',
                'ideal_answer_guide' => '201 Created, 422 Unprocessable Content (or 400 Bad Request), 401 Unauthorized (not signed in), and 403 Forbidden (signed in, but lacks permission).',
                'follow_up_tip' => 'Emphasize consistent JSON error shapes and never leaking stack traces in production.',
            ],
            [
                'domain' => 'testing',
                'category' => 'technical',
                'difficulty' => 'beginner',
                'question' => 'Why do we test both happy paths and failure cases (empty input, unauthorized access, duplicate submissions)?',
                'ideal_answer_guide' => 'Happy paths prove a feature works once; edge-case and security tests prove it won\'t crash, leak data, or double-charge when real users or attackers interact with it.',
                'follow_up_tip' => 'Mention mocking external HTTP APIs (like Http::fake()) so tests stay fast and reliable.',
            ],
            [
                'domain' => 'debugging',
                'category' => 'behavioral',
                'difficulty' => 'beginner',
                'question' => 'Tell me about a tricky bug you encountered in a project and how you tracked down the root cause.',
                'ideal_answer_guide' => 'Use a clear structure: (1) What broke & how you reproduced it, (2) How you read logs/tests to isolate the real root cause instead of guessing, (3) The clean fix, and (4) The regression test you added so it cannot return.',
                'follow_up_tip' => 'Interviewers love honest, calm debugging stories over pretending you never hit bugs.',
            ],
            [
                'domain' => 'technical-communication',
                'category' => 'behavioral',
                'difficulty' => 'beginner',
                'question' => 'How do you approach a feature requirement when you are not 100% sure how to build part of it?',
                'ideal_answer_guide' => 'Clarify ambiguous requirements first, break the feature into small verifiable pieces, check official documentation, build a minimal working slice with tests, and ask specific, well-researched questions when blocked.',
                'follow_up_tip' => 'Show self-reliance paired with proactive communication.',
            ],
        ];

        foreach ($questions as $idx => $q) {
            $domain = $domainMap[$q['domain']] ?? null;
            if (! $domain) {
                continue;
            }

            InterviewQuestion::query()->updateOrCreate(
                [
                    'job_readiness_domain_id' => $domain->id,
                    'sort_order' => $idx + 1,
                ],
                [
                    'category' => $q['category'],
                    'difficulty' => $q['difficulty'],
                    'question' => $q['question'],
                    'ideal_answer_guide' => $q['ideal_answer_guide'],
                    'follow_up_tip' => $q['follow_up_tip'],
                    'is_published' => true,
                ]
            );
        }
    }
}
