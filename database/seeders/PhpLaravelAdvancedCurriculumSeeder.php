<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\LessonStepType;
use App\Models\Lesson;
use App\Models\LessonContent;
use App\Models\Module;
use Illuminate\Database\Seeder;

class PhpLaravelAdvancedCurriculumSeeder extends Seeder
{
    public function run(): void
    {
        $level2Lesson = Lesson::query()->where('slug', 'php-conditionals-if-else')->first();

        $modules = [
            3 => Module::query()->where('slug', 'php-oop-composer-sql')->firstOrFail(),
            4 => Module::query()->where('slug', 'laravel-mvc-eloquent')->firstOrFail(),
            5 => Module::query()->where('slug', 'laravel-auth-apis-testing')->firstOrFail(),
            6 => Module::query()->where('slug', 'laravel-real-projects')->firstOrFail(),
            7 => Module::query()->where('slug', 'laravel-production-skills')->firstOrFail(),
            8 => Module::query()->where('slug', 'laravel-job-readiness')->firstOrFail(),
        ];

        $lessons = [
            // LEVEL 3 — Intermediate Programming
            [
                'stage' => 3,
                'slug' => 'php-oop-classes-objects',
                'title' => 'Classes & Objects in PHP (OOP Basics)',
                'summary' => 'Group related data and behavior into reusable blueprints so larger programs stay clean and readable.',
                'objectives' => [
                    'Explain the difference between a class (blueprint) and an object (instance)',
                    'Write a PHP class with constructor property promotion and a method',
                    'Spot common OOP mistakes like missing $this->',
                ],
                'minutes' => 22,
                'sort_order' => 1,
                'concept' => 'A **class** is a blueprint describing what data (properties) and actions (methods) a thing has. An **object** is a real copy built from that blueprint using the `new` keyword.',
                'why' => 'Without classes, variables and functions float everywhere in loose files. OOP keeps related data and rules together—like a `Learner` owning their name, XP, and `earnXp()` action.',
                'analogy' => 'Think of a **class** like an architectural house plan and an **object** like an actual house built on a street. One blueprint can build many houses, each with its own paint color.',
                'code' => "<?php\n\nclass Learner\n{\n    public function __construct(\n        public string \$name,\n        public int \$xp = 0,\n    ) {}\n\n    public function earnXp(int \$points): void\n    {\n        \$this->xp += \$points;\n    }\n}\n\n\$alex = new Learner('Alex');\n\$alex->earnXp(50);\necho \$alex->name . ': ' . \$alex->xp . ' XP';",
                'language' => 'php',
                'lines' => [
                    ['line' => 'class Learner { ... }', 'what' => 'Defines a reusable blueprint named Learner.', 'why' => 'Groups learner state and behavior in one place.', 'if_removed' => 'new Learner(...) throws a fatal Class not found error.', 'if_changed' => 'Renaming Learner requires matching the name where new is called.'],
                    ['line' => 'public function __construct(public string $name, public int $xp = 0)', 'what' => 'Runs automatically when creating a new Learner and stores properties.', 'why' => 'Constructor property promotion keeps PHP 8 classes concise and type-safe.', 'if_removed' => 'Properties would need to be declared and assigned manually.', 'if_changed' => 'Changing int $xp = 0 to int $xp forces every caller to pass a starting XP.'],
                    ['line' => '$this->xp += $points;', 'what' => 'Adds $points to THIS specific object\'s xp property.', 'why' => '$this points to the current object instance.', 'if_removed' => 'Calling earnXp(50) leaves $alex->xp at 0.', 'if_changed' => 'Forgetting $this-> creates a temporary local variable that disappears immediately.'],
                ],
                'output' => 'Alex: 50 XP',
                'mistakes' => "- Forgetting `\$this->` when accessing a property inside a method.\n- Passing a string where an `int` type hint is expected.\n- Confusing the class name with the object variable.",
                'guided' => 'Add a `level(): int` method that returns `intdiv($this->xp, 100) + 1`. Use `$this->xp` inside the method.',
                'independent' => 'Write a `Lesson` class with `title` and `minutes` properties and a `label()` method returning `"Title (15 min)"`.',
                'check' => "- What is the difference between a class and an object?\n- Inside a method, why do we write `\$this->xp` instead of `\$xp`?",
                'practical' => 'Every Laravel model (`User`, `Lesson`, `Project`), controller, and service you work with is a PHP class.',
                'review' => "- Classes are blueprints; objects are instances created with `new`.\n- `__construct()` runs automatically on creation.\n- Use `\$this->` to access properties and methods on the current object.",
            ],
            [
                'stage' => 3,
                'slug' => 'php-composer-sql-basics',
                'title' => 'Composer & SQL Relational Basics',
                'summary' => 'Understand how Composer manages PHP packages and how SQL stores, joins, and queries structured data.',
                'objectives' => [
                    'Explain what composer.json, vendor/, and autoloading do',
                    'Write SELECT, INSERT, UPDATE, and WHERE queries in SQL',
                    'Understand why primary keys, foreign keys, and indexes matter',
                ],
                'minutes' => 25,
                'sort_order' => 2,
                'concept' => '**Composer** is PHP\'s package manager—it downloads trusted libraries (like Laravel and Pest) and autoloads your classes. **SQL** is the language used to read and write data inside relational databases like PostgreSQL.',
                'why' => 'You shouldn\'t rebuild authentication, email, or testing frameworks from scratch, and you need a safe, reliable database that survives server restarts.',
                'analogy' => 'Composer is like a workshop supply manager that orders and labels parts from `composer.json`. SQL tables are like linked spreadsheets where foreign keys guarantee every row points to a real parent.',
                'code' => "SELECT name, total_xp\nFROM users\nWHERE total_xp >= 100\nORDER BY total_xp DESC\nLIMIT 5;",
                'language' => 'sql',
                'lines' => [
                    ['line' => 'SELECT name, total_xp', 'what' => 'Chooses only the columns we need.', 'why' => 'Selecting specific columns is faster and avoids leaking sensitive fields like passwords.', 'if_removed' => 'SQL syntax error.', 'if_changed' => 'SELECT * returns every column including password hashes.'],
                    ['line' => 'FROM users WHERE total_xp >= 100', 'what' => 'Reads from users and filters rows with at least 100 XP.', 'why' => 'Filtering in SQL avoids loading unnecessary rows into PHP memory.', 'if_removed' => 'Returns every user regardless of XP.', 'if_changed' => 'Use parameterized bindings in Laravel to prevent SQL injection.'],
                    ['line' => 'ORDER BY total_xp DESC LIMIT 5;', 'what' => 'Sorts highest XP first and keeps only the top 5.', 'why' => 'LIMIT prevents huge result sets from slowing down the page.', 'if_removed' => 'Returns rows in unpredictable order and no cap.', 'if_changed' => 'ASC sorts lowest XP first.'],
                ],
                'output' => "name | total_xp\n-----+---------\nMaya | 350\nAlex | 150",
                'mistakes' => "- Running `UPDATE` or `DELETE` **without** a `WHERE` clause (affects every row!).\n- Committing `vendor/` or `.env` to Git.\n- Concatenating user input directly into SQL strings (SQL injection risk).",
                'guided' => 'Write a SQL query that lists all published lessons (`is_published = true`) ordered by `sort_order ASC`.',
                'independent' => 'Run `composer show --direct` in your terminal to see every top-level package installed in Xirluxxkodo.',
                'check' => "- Why should you never concatenate raw user input into SQL?\n- Which file tracks your PHP dependencies?",
                'practical' => 'Laravel migrations generate PostgreSQL tables, foreign keys, and indexes; Eloquent compiles PHP methods into safe parameterized SQL.',
                'review' => "- Composer manages packages via `composer.json` and `composer.lock`.\n- Always filter SQL with `WHERE` and use parameterized bindings.\n- Indexes speed up lookups on frequently queried columns.",
            ],

            // LEVEL 4 — Framework Fundamentals
            [
                'stage' => 4,
                'slug' => 'laravel-mvc-routing',
                'title' => 'Laravel Routing, Controllers & Blade Views',
                'summary' => 'Trace a complete HTTP request from a browser URL through a Laravel route, controller, and Blade view.',
                'objectives' => [
                    'Define a named GET route pointing to a controller method',
                    'Keep controllers thin by validating input and delegating business rules',
                    'Render escaped data safely inside Blade templates with {{ }}',
                ],
                'minutes' => 22,
                'sort_order' => 1,
                'concept' => 'Laravel follows **MVC** (Model–View–Controller): **Routes** match the URL, **Controllers** coordinate the request, **Models** talk to the database, and **Blade Views** render safe HTML.',
                'why' => 'Separating concerns prevents messy "spaghetti PHP" files where SQL queries, login checks, and HTML tags are mixed together.',
                'analogy' => 'Think of a restaurant: the **Route** is the host seating you, the **Controller** is the waiter taking your order, the **Model** is the kitchen pantry, and the **View** is the plated dish.',
                'code' => "<?php\n\nuse App\\Http\\Controllers\\LessonController;\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::middleware('auth')->group(function () {\n    Route::get('/lessons/{lesson}', [LessonController::class, 'show'])\n        ->name('lessons.show');\n});",
                'language' => 'php',
                'lines' => [
                    ['line' => "Route::middleware('auth')->group(...)", 'what' => 'Protects every route inside so only signed-in users can enter.', 'why' => 'Middleware runs before the controller and redirects guests to /login.', 'if_removed' => 'Unauthenticated guests could hit LessonController and trigger null-user errors.', 'if_changed' => "Adding 'role:admin' restricts the group to admins only."],
                    ['line' => "Route::get('/lessons/{lesson}', ...)", 'what' => 'Uses Route Model Binding to load the Lesson from the URL automatically.', 'why' => 'Laravel returns a clean 404 if the lesson slug does not exist.', 'if_removed' => 'Visiting /lessons/php-first-script returns 404.', 'if_changed' => 'Changing GET to POST makes browser links fail with 405 Method Not Allowed.'],
                    ['line' => "->name('lessons.show')", 'what' => 'Assigns a stable route name.', 'why' => "Views call route('lessons.show', \$lesson) so URLs can change in one place.", 'if_removed' => 'Any call to route(\'lessons.show\') throws a RouteNotFoundException.', 'if_changed' => 'Always update Blade links if you rename a route.'],
                ],
                'output' => 'GET /lessons/php-first-script -> HTTP 200 OK (Lesson rendered)',
                'mistakes' => "- Putting heavy business logic directly inside `routes/web.php` closures.\n- Using `{!! \$userInput !!}` instead of `{{ \$userInput }}` (opens XSS holes!).\n- Forgetting `@csrf` inside POST/PUT/DELETE forms.",
                'guided' => 'Open `routes/web.php` in this project and find the `/practice` route you are using right now.',
                'independent' => 'Trace what happens when you click **Dashboard** in the sidebar: route -> controller -> service -> Blade view.',
                'check' => "- Why does Blade use `{{ }}` by default instead of raw echo?\n- What HTTP error happens when a POST form forgets `@csrf`?",
                'practical' => 'Every screen in Xirluxxkodo—Dashboard, Roadmap, Lessons, Challenges, Projects, Admin—follows this exact MVC flow.',
                'review' => "- Routes match URLs, Controllers coordinate, Models handle data, Views render HTML.\n- Always escape untrusted output with `{{ }}`.\n- Protect state-changing routes with `auth` middleware and `@csrf`.",
            ],
            [
                'stage' => 4,
                'slug' => 'laravel-eloquent-orm',
                'title' => 'Migrations & Eloquent ORM Relationships',
                'summary' => 'Model real relational tables with Eloquent relationships and eliminate slow N+1 query bugs using eager loading.',
                'objectives' => [
                    'Define hasMany and belongsTo relationships on Eloquent models',
                    'Spot and fix N+1 queries with ->with()',
                    'Protect models against mass-assignment vulnerabilities with $fillable',
                ],
                'minutes' => 24,
                'sort_order' => 2,
                'concept' => '**Migrations** are version-controlled blueprints for your database tables. **Eloquent ORM** lets each table be represented by a PHP model with readable relationships like `$lesson->exercises`.',
                'why' => 'Version-controlled migrations keep every developer and production server on the exact same schema, while eager loading keeps pages fast.',
                'analogy' => 'Think of `migrations/` as Git commits for your database structure, and `$fillable` as a guest list at the door—only listed fields are allowed in.',
                'code' => "<?php\n\n// Good: 2 queries total using eager loading\n\$lessons = Lesson::query()\n    ->where('is_published', true)\n    ->with(['module', 'exercises'])\n    ->get();",
                'language' => 'php',
                'lines' => [
                    ['line' => "->where('is_published', true)", 'what' => 'Filters out draft lessons right in the SQL query.', 'why' => 'Draft content should never accidentally leak to learners.', 'if_removed' => 'Unpublished draft lessons would appear on the site.', 'if_changed' => 'Admins can view drafts separately inside /admin/lessons.'],
                    ['line' => "->with(['module', 'exercises'])", 'what' => 'Eager loads related modules and exercises in bulk.', 'why' => 'Eliminates N+1 queries (running one extra SQL query per loop item).', 'if_removed' => 'With Model::preventLazyLoading() enabled, Laravel throws an exception immediately!', 'if_changed' => 'Only eager load relationships the view actually uses.'],
                ],
                'output' => '3 fast SQL queries instead of 1 + 2N queries.',
                'mistakes' => "- Leaving `\$guarded = []` with `Model::create(\$request->all())` (mass-assignment bug!).\n- Loading related models inside a Blade `@foreach` loop without `->with()`.\n- Editing an old migration after it already ran in production.",
                'guided' => 'Check `app/Models/Lesson.php` and list its three main relationships.',
                'independent' => 'Look at `app/Providers/AppServiceProvider.php` to see how Xirluxxkodo enforces `Model::preventLazyLoading()`.',
                'check' => "- Why should privileged columns like `role_id` stay out of `\$fillable`?\n- How do you fix an N+1 query?",
                'practical' => 'This platform\'s RoadmapService eager-loads stages -> modules -> lessons -> prerequisites in one clean query chain.',
                'review' => "- Use migrations for every schema change.\n- Whitelist safe columns in `\$fillable`.\n- Eager load relationships with `->with()` to keep apps fast.",
            ],

            // LEVEL 5 — Professional Development
            [
                'stage' => 5,
                'slug' => 'laravel-auth-rest-apis',
                'title' => 'Authentication, Policies & REST APIs',
                'summary' => 'Verify who users are, enforce what they may access, and return consistent JSON APIs with proper HTTP status codes.',
                'objectives' => [
                    'Distinguish Authentication (who you are) from Authorization (what you can do)',
                    'Prevent IDOR bugs by scoping queries and using Policies',
                    'Return proper REST status codes (200, 201, 401, 403, 404, 422, 429)',
                ],
                'minutes' => 24,
                'sort_order' => 1,
                'concept' => '**Authentication** checks your identity (login/session). **Authorization** checks your permission (Policy/role). **REST APIs** expose structured JSON data over standard HTTP methods and status codes.',
                'why' => 'An authenticated learner must never be able to open another learner\'s private AI chat or access `/admin` just by guessing a URL.',
                'analogy' => 'Authentication is showing your ID at the building lobby; Authorization is your keycard only opening your own office door.',
                'code' => "<?php\n\npublic function view(User \$user, AiConversation \$conversation): bool\n{\n    return \$conversation->user_id === \$user->id;\n}",
                'language' => 'php',
                'lines' => [
                    ['line' => 'return $conversation->user_id === $user->id;', 'what' => 'Confirms the signed-in user strictly owns this conversation.', 'why' => 'Uses strict === comparison to prevent subtle type juggling bugs.', 'if_removed' => 'Any signed-in learner could read another user\'s private AI tutor thread (IDOR vulnerability).', 'if_changed' => 'Always test unauthorized cross-user access in feature tests.'],
                ],
                'output' => 'Owner -> HTTP 200 OK | Other learner -> HTTP 403 / 404',
                'mistakes' => "- Trusting a `user_id` sent from a hidden form input instead of `\$request->user()->id`.\n- Returning HTTP `200 OK` when validation fails instead of `422`.\n- Using `==` instead of `===` for ownership checks.",
                'guided' => 'Match each status code: `201` (Created), `401` (Unauthenticated), `403` (Forbidden), `422` (Validation Error), `429` (Rate Limited).',
                'independent' => 'Inspect `app/Http/Middleware/EnsureUserHasRole.php` and trace what happens when a learner opens `/admin`.',
                'check' => "- What is an IDOR vulnerability and how do you stop it?\n- What is the difference between `401` and `403`?",
                'practical' => 'Xirluxxkodo enforces Policies, `auth` middleware, `role:admin`, and rate limiters on login and AI tutor requests.',
                'review' => "- Always derive ownership from the authenticated session, never request inputs.\n- Use strict `===` comparisons and proper HTTP status codes.\n- Rate-limit login and expensive API routes.",
            ],
            [
                'stage' => 5,
                'slug' => 'laravel-automated-testing-pest',
                'title' => 'Automated Testing with Pest',
                'summary' => 'Prove your features work—and stay working—using fast, readable Pest feature and unit tests.',
                'objectives' => [
                    'Write an expressive Pest test using Arrange–Act–Assert',
                    'Test happy paths, validation errors, and unauthorized access',
                    'Use Http::fake() so tests never depend on external APIs',
                ],
                'minutes' => 20,
                'sort_order' => 2,
                'concept' => '**Automated tests** are small programs that verify your application behaves properly in seconds—replacing fragile manual clicking after every edit.',
                'why' => 'Without tests, fixing one bug can silently break login, XP awards, or permissions elsewhere.',
                'analogy' => 'Think of tests like a pilot\'s pre-flight checklist: fast, repeatable, and able to catch problems before passengers ever board.',
                'code' => "<?php\n\ntest('learners cannot open the admin dashboard', function () {\n    \$learner = User::factory()->create();\n\n    \$this->actingAs(\$learner)\n        ->get(route('admin.dashboard'))\n        ->assertForbidden();\n});",
                'language' => 'php',
                'lines' => [
                    ['line' => '$learner = User::factory()->create();', 'what' => 'Arrange: creates a clean test learner in memory.', 'why' => 'Factories keep tests repeatable and independent.', 'if_removed' => 'There is no user to act as.', 'if_changed' => 'Calling ->admin()->create() would test the admin branch instead.'],
                    ['line' => "->get(route('admin.dashboard'))->assertForbidden();", 'what' => 'Act & Assert: verifies the HTTP response status is exactly 403.', 'why' => 'Proves RBAC blocks unauthorized access automatically on every run.', 'if_removed' => 'The test asserts nothing and gives false confidence.', 'if_changed' => 'If someone accidentally removes role:admin middleware, this test fails immediately!'],
                ],
                'output' => 'PASS  learners cannot open the admin dashboard (0.06s)',
                'mistakes' => "- Only testing happy paths and forgetting `403`, empty input, and duplicate submissions.\n- Calling live external APIs (like Gemini) inside automated tests instead of `Http::fake()`.",
                'guided' => 'Run `php artisan test` in your terminal and observe all 45+ tests completing in seconds.',
                'independent' => 'Open `tests/Feature/GamificationTest.php` and see how duplicate XP prevention is tested.',
                'check' => "- Why should external APIs be faked in automated tests?\n- What are the three parts of a clean test (Arrange, Act, Assert)?",
                'practical' => 'Tests caught real listener double-firing and SQLite date-cast bugs during Xirluxxkodo\'s own build!',
                'review' => "- Write tests for happy paths, validation errors, and security boundaries.\n- Use `Http::fake()` for external services.\n- Run `php artisan test` before every commit.",
            ],

            // LEVEL 6 — Real-World Projects
            [
                'stage' => 6,
                'slug' => 'laravel-project-architecture',
                'title' => 'Designing a Real-World Inventory App',
                'summary' => 'Combine schemas, transactions, row locks, RBAC, and audit logs to architect production-grade features.',
                'objectives' => [
                    'Break a real business problem into normalized tables and services',
                    'Prevent race conditions with DB::transaction() and lockForUpdate()',
                    'Use an append-only ledger so changes are always auditable',
                ],
                'minutes' => 26,
                'sort_order' => 1,
                'concept' => 'Real applications connect multiple concepts at once: **database constraints**, **transactions**, **services**, **roles**, **queued notifications**, and **tests** working together.',
                'why' => 'Two users buying the last item at the same millisecond can produce `-1` stock unless you wrap the check and update in a transaction with a row lock.',
                'analogy' => 'Think of `lockForUpdate()` like a single-person fitting room lock: the second person waits a fraction of a second until the first finishes updating the count.',
                'code' => "<?php\n\nDB::transaction(function () use (\$productId, \$delta) {\n    \$product = Product::query()->whereKey(\$productId)->lockForUpdate()->firstOrFail();\n\n    if (\$product->stock_quantity + \$delta < 0) {\n        throw new RuntimeException('Insufficient stock.');\n    }\n\n    StockMovement::query()->create([\n        'product_id' => \$product->id,\n        'delta' => \$delta,\n    ]);\n\n    \$product->increment('stock_quantity', \$delta);\n});",
                'language' => 'php',
                'lines' => [
                    ['line' => 'DB::transaction(function () { ... });', 'what' => 'Runs all writes atomically—either every write succeeds or all roll back.', 'why' => 'Prevents half-updated data if an error happens midway.', 'if_removed' => 'A failed stock update could leave an orphaned ledger entry.', 'if_changed' => 'Also pair with a DB CHECK (stock_quantity >= 0) constraint.'],
                    ['line' => '->lockForUpdate()->firstOrFail()', 'what' => 'Locks the row until the transaction finishes.', 'why' => 'Stops two concurrent requests from overselling the last unit.', 'if_removed' => 'Concurrent requests can both read stock = 1 and both subtract 1.', 'if_changed' => 'Keep locked transactions short so other requests never stall.'],
                ],
                'output' => 'Stock always matches SUM(stock_movements.delta) and never goes negative.',
                'mistakes' => "- Storing money as floating-point (`float`) instead of integer cents (`amount_cents`).\n- Skipping audit logs for critical mutations like XP or inventory changes.",
                'guided' => 'Open the **Projects** tab and inspect the **Complete Inventory Management System** milestones.',
                'independent' => 'Sketch the tables and foreign keys for an Expense Tracker before writing any migration.',
                'check' => "- Why use an append-only ledger instead of only overwriting a single total column?\n- Why should money be stored as integer cents?",
                'practical' => 'Xirluxxkodo\'s own `XpService` uses this exact append-only ledger + `DB::transaction()` + `lockForUpdate()` pattern.',
                'review' => "- Design schemas with foreign keys and constraints first.\n- Wrap multi-table updates in `DB::transaction()` with `lockForUpdate()`.\n- Keep an immutable audit trail for critical totals.",
            ],

            // LEVEL 7 — Advanced Skills
            [
                'stage' => 7,
                'slug' => 'laravel-queues-caching-deploy',
                'title' => 'Queues, Caching, Security & Deployment',
                'summary' => 'Move slow work to background queues, harden environment settings, and deploy Laravel apps safely.',
                'objectives' => [
                    'Offload slow external API calls to ShouldQueue jobs',
                    'Apply the production checklist (APP_DEBUG=false, HTTPS, caching)',
                    'Configure database SSL and never expose .env secrets',
                ],
                'minutes' => 24,
                'sort_order' => 1,
                'concept' => '**Queues** move slow work (emails, AI calls, reports) into background jobs so users get instant page responses. **Deployment hardening** protects live users from leaked stack traces and secrets.',
                'why' => 'Nobody wants a browser tab frozen for 15 seconds while a server waits for an external API, and leaving `APP_DEBUG=true` in production can leak passwords and API keys!',
                'analogy' => 'A queue is like a coffee shop receipt ticket: the cashier hands you a ticket instantly and moves to the next customer while the barista prepares your drink in the background.',
                'code' => "APP_ENV=production\nAPP_DEBUG=false\nDB_CONNECTION=pgsql\nDB_SSLMODE=require\n\n# Cache compiled config, routes, and Blade views\nphp artisan config:cache\nphp artisan route:cache\nphp artisan view:cache",
                'language' => 'bash',
                'lines' => [
                    ['line' => 'APP_DEBUG=false', 'what' => 'Hides detailed stack traces and environment variables on errors.', 'why' => 'Shows your clean custom 500 page instead of leaking internal code or secrets.', 'if_removed' => 'Defaults vary—always set APP_DEBUG=false explicitly in production!', 'if_changed' => 'Use APP_DEBUG=true strictly on your private local laptop.'],
                    ['line' => 'DB_SSLMODE=require', 'what' => 'Encrypts traffic between Laravel and managed PostgreSQL (e.g., Neon).', 'why' => 'Protects data in transit across cloud networks.', 'if_removed' => 'Some cloud Postgres hosts refuse unencrypted connections.', 'if_changed' => 'Localhost dev Postgres usually uses prefer.'],
                ],
                'output' => 'Configuration, routes, and Blade templates cached for fast production responses.',
                'mistakes' => "- Leaving `APP_DEBUG=true` on a public server.\n- Calling `env()` outside `config/*.php` (breaks once `config:cache` runs!).\n- Forgetting to run `npm run build` before deploying.",
                'guided' => 'Check `app/Jobs/GeneratePracticeExerciseJob.php` to see a real `ShouldQueue` job with `$tries` and `$backoff`.',
                'independent' => 'Review the Production Deployment Checklist inside `README.md`.',
                'check' => "- Why should application code read `config('services.gemini.api_key')` instead of `env('GEMINI_API_KEY')`?\n- What happens if `APP_DEBUG=true` is left on in production?",
                'practical' => 'This app uses `config()` everywhere, custom 403/404/429/500 pages, HSTS on HTTPS, and queued AI practice generation.',
                'review' => "- Offload slow work to queued jobs.\n- Always set `APP_DEBUG=false` in production.\n- Read settings via `config()`, never direct `env()` inside controllers or services.",
            ],

            // LEVEL 8 — Job Readiness
            [
                'stage' => 8,
                'slug' => 'laravel-portfolio-interviews',
                'title' => 'Portfolio, GitHub Workflow & Junior Interviews',
                'summary' => 'Turn your built projects into a recruiter-ready portfolio and explain your engineering decisions clearly.',
                'objectives' => [
                    'Maintain clean Git commits, branches, and a clear project README',
                    'Present real trade-offs, testing evidence, and bugs you solved',
                    'Complete the 12-domain Job-Readiness Assessment honestly',
                ],
                'minutes' => 20,
                'sort_order' => 1,
                'concept' => 'Hiring managers do not hire syntax memorizers—they hire juniors who can **read unfamiliar code**, **ship tested features**, **debug calmly**, and **communicate clearly**.',
                'why' => 'Two clean, tested projects with strong READMEs and commit history beat ten unfinished tutorial clones.',
                'analogy' => 'Your GitHub portfolio is your carpenter\'s showroom: interviewers want to see straight joints, clean wiring, and hear why you chose each material.',
                'code' => "# Clear, human, atomic Git commits\ngit checkout -b feat/practice-lab\ngit add app/Livewire/PracticeLab.php\ngit commit -m \"Add randomized quiz and coding practice lab\"\ngit push -u origin feat/practice-lab",
                'language' => 'bash',
                'lines' => [
                    ['line' => 'git checkout -b feat/practice-lab', 'what' => 'Creates a focused feature branch.', 'why' => 'Keeps main clean and makes pull requests easy to review.', 'if_removed' => 'All experimental work lands directly on main.', 'if_changed' => 'Prefix branches clearly: feat/, fix/, docs/.'],
                    ['line' => 'git commit -m "Add randomized quiz..."', 'what' => 'Writes a descriptive message explaining WHAT changed.', 'why' => 'Future you and teammates can read git log like a story.', 'if_removed' => 'Vague messages like "update" hide intent during debugging.', 'if_changed' => 'Never commit .env or credentials.'],
                ],
                'output' => 'Clean pull request history ready for technical reviewers.',
                'mistakes' => "- Listing tutorial projects without tests, setup instructions, or live links.\n- Guessing in interviews instead of calmly walking through how you'd debug or verify.",
                'guided' => 'Head to **Job Readiness** and run your GitHub Checklist + 12-Domain Assessment.',
                'independent' => 'Practice answering 3 interview questions out loud from **Job Readiness → Interview Preparation** before opening the answer guide.',
                'check' => "- What makes a junior developer README stand out?\n- How should you answer a technical question when you don't know the exact syntax?",
                'practical' => 'Use the **Practice Lab** regularly to stay sharp on randomized quizzes, debugging, and writing clean code from scratch!',
                'review' => "- Showcase tested, documented real projects—never just completed slides.\n- Keep Git history clean and secret-free.\n- Communicate trade-offs honestly during interviews.",
            ],
        ];

        $previousLesson = $level2Lesson;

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
