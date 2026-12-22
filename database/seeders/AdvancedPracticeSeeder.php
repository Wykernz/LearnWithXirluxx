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

class AdvancedPracticeSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedExercises();
        $this->seedModuleQuizzes();
    }

    private function seedExercises(): void
    {
        $definitions = [
            // LEVEL 3 — OOP & SQL
            [
                'lesson_slug' => 'php-oop-classes-objects',
                'slug' => 'php-oop-debug-this-pointer',
                'title' => 'Debug Missing $this-> Inside a Class Method',
                'type' => ExerciseType::DebugCode,
                'execution_mode' => ExecutionMode::SandboxPending,
                'difficulty' => ExerciseDifficulty::Intermediate,
                'learning_objective' => 'Use $this-> to update an object property instead of creating a local variable.',
                'problem_description' => 'This earnXp() method forgets to update the object property, so $xp stays 0 forever. Fix the line inside earnXp().',
                'starter_code' => "<?php\n\nclass Learner {\n    public int \$xp = 0;\n\n    public function earnXp(int \$points): void {\n        \$xp += \$points;\n    }\n}",
                'code_language' => 'php',
                'expected_behavior' => 'Adds $points to $this->xp on the current object instance.',
                'example_input' => '$alex->earnXp(50)',
                'example_output' => '$alex->xp === 50',
                'hints' => [
                    'Look inside earnXp(): does $xp refer to the object property or a temporary variable?',
                    'Inside a class method, PHP requires $this-> before a property name.',
                ],
                'explanation' => 'Using $this->xp += $points; updates the object\'s own property instead of modifying an undefined local variable.',
                'xp_reward' => 35,
                'is_required' => true,
                'sort_order' => 1,
                'test_cases' => [
                    ['label' => 'Updates property using $this->xp', 'expected_output' => '/\$this->xp\s*\+=\s*\$points\s*;/', 'match_strategy' => 'regex'],
                ],
            ],
            [
                'lesson_slug' => 'php-oop-classes-objects',
                'slug' => 'php-oop-write-class',
                'title' => 'Make a Learner Greeting Class',
                'type' => ExerciseType::WriteCode,
                'execution_mode' => ExecutionMode::SandboxPending,
                'difficulty' => ExerciseDifficulty::Intermediate,
                'learning_objective' => 'Write a clean PHP class with a method that returns a greeting string.',
                'problem_description' => 'Write a PHP class named `Greeter` with a public method `greet(string $name)` that returns `"Hello, " . $name` (or interpolated string).',
                'starter_code' => "<?php\n\nclass Greeter\n{\n    // Write your public function greet(...) here\n}\n",
                'code_language' => 'php',
                'expected_behavior' => 'Defines class Greeter with a public greet() method returning a greeting.',
                'example_input' => '(new Greeter())->greet("Maya")',
                'example_output' => 'Hello, Maya',
                'hints' => [
                    'Start with public function greet(string $name): string inside class Greeter.',
                    'Use return "Hello, " . $name; or return "Hello, $name";.',
                ],
                'explanation' => 'Classes bundle related methods cleanly. Returning a value (instead of echoing directly) makes your class reusable in web views, APIs, and tests.',
                'xp_reward' => 45,
                'is_required' => true,
                'sort_order' => 2,
                'test_cases' => [
                    ['label' => 'Declares class Greeter', 'expected_output' => '/class\s+Greeter\b/', 'match_strategy' => 'regex'],
                    ['label' => 'Defines public greet method', 'expected_output' => '/public\s+function\s+greet\s*\(/', 'match_strategy' => 'regex'],
                    ['label' => 'Returns greeting text', 'expected_output' => '/return\s+[^;]*\$name[^;]*;/', 'match_strategy' => 'regex'],
                ],
            ],
            [
                'lesson_slug' => 'php-composer-sql-basics',
                'slug' => 'php-sql-write-select',
                'title' => 'Write a Filtered SQL SELECT Query',
                'type' => ExerciseType::WriteCode,
                'execution_mode' => ExecutionMode::Deterministic,
                'difficulty' => ExerciseDifficulty::Intermediate,
                'learning_objective' => 'Select only needed columns with WHERE instead of SELECT *.',
                'problem_description' => 'Write a SQL query that selects `name` and `total_xp` from the `users` table where `total_xp >= 100`.',
                'starter_code' => "SELECT \nFROM \nWHERE ;",
                'code_language' => 'sql',
                'expected_behavior' => 'Selects name and total_xp from users filtered by total_xp >= 100.',
                'example_input' => null,
                'example_output' => 'SELECT name, total_xp FROM users WHERE total_xp >= 100;',
                'hints' => [
                    'Avoid SELECT * — list name, total_xp explicitly.',
                    'Remember the table name is users and the threshold is >= 100.',
                ],
                'explanation' => 'Listing explicit columns keeps queries fast and prevents accidentally exposing sensitive columns like password hashes.',
                'xp_reward' => 35,
                'is_required' => true,
                'sort_order' => 1,
                'test_cases' => [
                    ['label' => 'Selects name and total_xp columns', 'expected_output' => '/select\s+name\s*,\s*total_xp\s+from\s+users/i', 'match_strategy' => 'regex'],
                    ['label' => 'Filters with WHERE total_xp >= 100', 'expected_output' => '/where\s+total_xp\s*>=\s*100/i', 'match_strategy' => 'regex'],
                ],
            ],

            // LEVEL 4 — Laravel MVC & Eloquent
            [
                'lesson_slug' => 'laravel-mvc-routing',
                'slug' => 'laravel-write-named-route',
                'title' => 'Make a Named GET Route in Laravel',
                'type' => ExerciseType::WriteCode,
                'execution_mode' => ExecutionMode::SandboxPending,
                'difficulty' => ExerciseDifficulty::Intermediate,
                'learning_objective' => 'Register a clean named GET route pointing to a controller method.',
                'problem_description' => 'Write a Laravel GET route for `/projects` that calls `[ProjectController::class, \'index\']` and names it `projects.index`.',
                'starter_code' => "<?php\n\n// Define Route::get(...) below:\n",
                'code_language' => 'php',
                'expected_behavior' => 'Registers GET /projects mapped to ProjectController::index with name projects.index.',
                'example_input' => null,
                'example_output' => "Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');",
                'hints' => [
                    'Use Route::get(\'/projects\', [ProjectController::class, \'index\']).',
                    'Chain ->name(\'projects.index\'); at the end.',
                ],
                'explanation' => 'Named routes decouple Blade links from hardcoded URLs—if a URL ever changes, only routes/web.php needs updating.',
                'xp_reward' => 40,
                'is_required' => true,
                'sort_order' => 1,
                'test_cases' => [
                    ['label' => 'Uses Route::get for /projects', 'expected_output' => '/Route::get\s*\(\s*[\'"]\/projects[\'"]\s*,\s*\[\s*ProjectController::class\s*,\s*[\'"]index[\'"]\s*\]\s*\)/', 'match_strategy' => 'regex'],
                    ['label' => 'Assigns route name projects.index', 'expected_output' => '/->name\s*\(\s*[\'"]projects\.index[\'"]\s*\)\s*;/', 'match_strategy' => 'regex'],
                ],
            ],
            [
                'lesson_slug' => 'laravel-eloquent-orm',
                'slug' => 'laravel-debug-n-plus-one',
                'title' => 'Fix the Slow N+1 Eloquent Query',
                'type' => ExerciseType::DebugCode,
                'execution_mode' => ExecutionMode::SandboxPending,
                'difficulty' => ExerciseDifficulty::Intermediate,
                'learning_objective' => 'Eliminate N+1 lazy loading using Eloquent eager loading (->with()).',
                'problem_description' => 'This query triggers an N+1 problem when the view prints `$lesson->module->title`. Update it to eager-load `module`.',
                'starter_code' => "<?php\n\n\$lessons = Lesson::query()\n    ->where('is_published', true)\n    ->get();",
                'code_language' => 'php',
                'expected_behavior' => 'Adds ->with(\'module\') before ->get().',
                'example_input' => null,
                'example_output' => '2 SQL queries instead of N+1 queries',
                'hints' => [
                    'Chain Eloquent\'s eager-loading method right before ->get().',
                    'The method name is with() — pass \'module\' or [\'module\'].',
                ],
                'explanation' => 'Adding ->with(\'module\') loads every related module in a single IN(...) query instead of hitting the database inside a loop.',
                'xp_reward' => 35,
                'is_required' => true,
                'sort_order' => 1,
                'test_cases' => [
                    ['label' => 'Eager loads module relationship with ->with()', 'expected_output' => '/->with\s*\(\s*(\[)?\s*[\'"]module[\'"]/', 'match_strategy' => 'regex'],
                ],
            ],

            // LEVEL 5 — Auth, Policies & Pest Testing
            [
                'lesson_slug' => 'laravel-auth-rest-apis',
                'slug' => 'laravel-debug-policy-strict',
                'title' => 'Harden a Loose Policy Ownership Check',
                'type' => ExerciseType::DebugCode,
                'execution_mode' => ExecutionMode::SandboxPending,
                'difficulty' => ExerciseDifficulty::Intermediate,
                'learning_objective' => 'Use strict equality (===) in authorization policies.',
                'problem_description' => 'Change the loose `==` comparison in this Policy method to strict equality (`===`).',
                'starter_code' => "<?php\n\npublic function view(User \$user, Note \$note): bool\n{\n    return \$note->user_id == \$user->id;\n}",
                'code_language' => 'php',
                'expected_behavior' => 'Compares $note->user_id === $user->id strictly.',
                'example_input' => null,
                'example_output' => 'return $note->user_id === $user->id;',
                'hints' => [
                    'Replace == with === so PHP checks both value and type.',
                ],
                'explanation' => 'Strict equality (===) prevents unexpected type coercion bugs in security-sensitive authorization checks.',
                'xp_reward' => 35,
                'is_required' => true,
                'sort_order' => 1,
                'test_cases' => [
                    ['label' => 'Uses strict === comparison', 'expected_output' => '/\$note->user_id\s*===\s*\$user->id\s*;/', 'match_strategy' => 'regex'],
                ],
            ],
            [
                'lesson_slug' => 'laravel-automated-testing-pest',
                'slug' => 'laravel-write-pest-test',
                'title' => 'Make a Pest Authorization Test',
                'type' => ExerciseType::WriteCode,
                'execution_mode' => ExecutionMode::SandboxPending,
                'difficulty' => ExerciseDifficulty::Intermediate,
                'learning_objective' => 'Write a Pest feature test asserting HTTP 403 Forbidden.',
                'problem_description' => 'Complete this Pest test so it calls `actingAs($learner)->get(\'/admin\')` and asserts `assertForbidden()`.',
                'starter_code' => "<?php\n\ntest('learner cannot access admin', function () {\n    \$learner = User::factory()->create();\n\n    // Add actingAs(...)->get(...)->assertForbidden();\n});",
                'code_language' => 'php',
                'expected_behavior' => 'Acts as $learner, requests /admin, and asserts HTTP 403.',
                'example_input' => null,
                'example_output' => 'PASS learner cannot access admin',
                'hints' => [
                    'Start with $this->actingAs($learner)',
                    'Chain ->get(\'/admin\')->assertForbidden();',
                ],
                'explanation' => 'Automated authorization tests catch accidental middleware removals immediately before code ever reaches production.',
                'xp_reward' => 45,
                'is_required' => true,
                'sort_order' => 1,
                'test_cases' => [
                    ['label' => 'Uses actingAs($learner)', 'expected_output' => 'actingAs($learner)', 'match_strategy' => 'contains_tokens'],
                    ['label' => 'Requests /admin', 'expected_output' => '/->get\s*\(\s*[\'"]\/admin[\'"]\s*\)/', 'match_strategy' => 'regex'],
                    ['label' => 'Asserts 403 Forbidden', 'expected_output' => 'assertForbidden()', 'match_strategy' => 'contains_tokens'],
                ],
            ],

            // LEVEL 6 — Transactions
            [
                'lesson_slug' => 'laravel-project-architecture',
                'slug' => 'laravel-complete-transaction',
                'title' => 'Complete a Concurrency-Safe Stock Transaction',
                'type' => ExerciseType::CompleteCode,
                'execution_mode' => ExecutionMode::SandboxPending,
                'difficulty' => ExerciseDifficulty::Advanced,
                'learning_objective' => 'Combine DB::transaction() with lockForUpdate() to prevent race conditions.',
                'problem_description' => 'Fill in the missing transaction wrapper and row lock so concurrent orders cannot oversell the last item.',
                'starter_code' => "<?php\n\n// Wrap inside DB::transaction(...) and add ->lockForUpdate()\n\$product = Product::query()->whereKey(\$id)->firstOrFail();\n\$product->decrement('stock_quantity', 1);",
                'code_language' => 'php',
                'expected_behavior' => 'Wraps updates in DB::transaction and chains lockForUpdate() before firstOrFail().',
                'example_input' => null,
                'example_output' => 'Zero negative stock under concurrency',
                'hints' => [
                    'Wrap the logic inside DB::transaction(function () use ($id) { ... });',
                    'Add ->lockForUpdate() between whereKey($id) and firstOrFail().',
                ],
                'explanation' => 'DB::transaction() guarantees atomicity while lockForUpdate() serializes concurrent updates to the same product row.',
                'xp_reward' => 50,
                'is_required' => true,
                'sort_order' => 1,
                'test_cases' => [
                    ['label' => 'Uses DB::transaction()', 'expected_output' => 'DB::transaction', 'match_strategy' => 'contains_tokens'],
                    ['label' => 'Uses lockForUpdate()', 'expected_output' => 'lockForUpdate()', 'match_strategy' => 'contains_tokens'],
                ],
            ],

            // LEVEL 7 — Production Security
            [
                'lesson_slug' => 'laravel-queues-caching-deploy',
                'slug' => 'laravel-find-prod-env-bug',
                'title' => 'Find the Dangerous Production .env Line',
                'type' => ExerciseType::FindError,
                'execution_mode' => ExecutionMode::Deterministic,
                'difficulty' => ExerciseDifficulty::Intermediate,
                'learning_objective' => 'Spot unsafe debug settings before deploying to production.',
                'problem_description' => 'Which line number (type just the number: 1, 2, 3, or 4) is a critical security risk on a live production server?',
                'starter_code' => "1: APP_ENV=production\n2: APP_DEBUG=true\n3: DB_CONNECTION=pgsql\n4: DB_SSLMODE=require",
                'code_language' => 'ini',
                'expected_behavior' => 'Identifies APP_DEBUG=true as the production leak risk.',
                'example_input' => null,
                'example_output' => '2',
                'hints' => [
                    'One line causes Laravel to print full stack traces and environment variables to visitors.',
                    'APP_DEBUG must ALWAYS be false in production.',
                ],
                'explanation' => 'Line 2 (APP_DEBUG=true) exposes internal code, file paths, and potentially credentials whenever an error occurs in production.',
                'xp_reward' => 30,
                'is_required' => true,
                'sort_order' => 1,
                'test_cases' => [
                    ['label' => 'Identifies APP_DEBUG=true line', 'expected_output' => '2', 'match_strategy' => 'normalized'],
                ],
            ],

            // LEVEL 8 — Make Code Challenge
            [
                'lesson_slug' => 'laravel-portfolio-interviews',
                'slug' => 'php-challenge-calculate-level',
                'title' => 'Coding Challenge: Calculate Learner Level',
                'type' => ExerciseType::Challenge,
                'execution_mode' => ExecutionMode::SandboxPending,
                'difficulty' => ExerciseDifficulty::Advanced,
                'learning_objective' => 'Write a pure, readable PHP function converting total XP into a level number.',
                'problem_description' => 'Write a PHP function `calculateLevel(int $xp): int` that returns `1` for 0–99 XP, `2` for 100–199 XP, etc. (Hint: use `intdiv($xp, 100) + 1`).',
                'starter_code' => "<?php\n\nfunction calculateLevel(int \$xp): int\n{\n    // Your implementation here\n}\n",
                'code_language' => 'php',
                'expected_behavior' => 'Returns the level calculated from XP using integer division.',
                'example_input' => 'calculateLevel(250)',
                'example_output' => '3',
                'hints' => [
                    'Use intdiv($xp, 100) or floor($xp / 100).',
                    'Don\'t forget to add + 1 so learners start at Level 1 instead of Level 0.',
                ],
                'explanation' => 'Pure functions like return intdiv(max(0, $xp), 100) + 1; are predictable, easy to read, and effortless to unit test.',
                'xp_reward' => 60,
                'is_required' => true,
                'sort_order' => 1,
                'test_cases' => [
                    ['label' => 'Declares calculateLevel function', 'expected_output' => '/function\s+calculateLevel\s*\(/', 'match_strategy' => 'regex'],
                    ['label' => 'Returns division result + 1', 'expected_output' => '/return\s+[^;]*(intdiv|floor)[^;]*\+\s*1\s*;/', 'match_strategy' => 'regex'],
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

    private function seedModuleQuizzes(): void
    {
        $quizDefinitions = [
            [
                'module_slug' => 'php-oop-composer-sql',
                'slug' => 'php-level-3-oop-sql-check',
                'title' => 'Level 3: OOP, Composer & SQL Assessment',
                'description' => 'Check your grasp of classes, $this->, Composer dependencies, and safe SQL querying.',
                'passing' => 75,
                'xp' => 70,
                'questions' => [
                    [
                        'text' => 'Inside a PHP class method, how do you access the current object\'s $xp property?',
                        'options' => ['$this->xp', 'self::xp', 'xp()', 'global $xp'],
                        'correct' => 0,
                        'explanation' => '$this points to the current object instance, so $this->xp reads or updates that object\'s property.',
                    ],
                    [
                        'text' => 'Which file should you commit to Git so teammates install the exact same package versions?',
                        'options' => ['vendor/', 'composer.lock', '.env', 'storage/logs/laravel.log'],
                        'correct' => 1,
                        'explanation' => 'composer.lock pins exact dependency versions. Never commit vendor/ or .env.',
                    ],
                    [
                        'text' => 'Why should you avoid concatenating raw user input directly into a SQL query string?',
                        'options' => ['It makes CSS load slowly', 'It creates a SQL injection vulnerability', 'PostgreSQL ignores WHERE clauses', 'It disables Composer autoloading'],
                        'correct' => 1,
                        'explanation' => 'Raw string concatenation lets attackers inject malicious SQL. Always use prepared statements / parameterized bindings.',
                    ],
                    [
                        'text' => 'What is the purpose of a foreign key constraint in PostgreSQL?',
                        'options' => ['Encrypt user passwords', 'Guarantee a child row references an existing parent row', 'Speed up Vite builds', 'Replace PHP classes'],
                        'correct' => 1,
                        'explanation' => 'Foreign keys enforce referential integrity so orphan records pointing to nonexistent IDs cannot exist.',
                    ],
                ],
            ],
            [
                'module_slug' => 'laravel-mvc-eloquent',
                'slug' => 'laravel-level-4-mvc-eloquent-check',
                'title' => 'Level 4: Laravel MVC & Eloquent Assessment',
                'description' => 'Test your understanding of routing, Blade escaping, mass assignment, and eager loading.',
                'passing' => 75,
                'xp' => 75,
                'questions' => [
                    [
                        'text' => 'Why does Blade\'s {{ $name }} syntax improve security compared to {!! $name !!}?',
                        'options' => ['It compresses images', 'It automatically escapes HTML to prevent XSS attacks', 'It runs faster SQL', 'It caches routes'],
                        'correct' => 1,
                        'explanation' => '{{ }} runs htmlspecialchars() automatically so untrusted scripts cannot execute in the browser.',
                    ],
                    [
                        'text' => 'How do you fix an N+1 query problem when looping over lessons and printing $lesson->module->title?',
                        'options' => ['Add ->with(\'module\') to the Lesson query', 'Remove the foreign key', 'Use SELECT * everywhere', 'Increase PHP memory_limit'],
                        'correct' => 0,
                        'explanation' => 'Eager loading with ->with(\'module\') fetches all needed modules in one bulk query instead of one query per lesson.',
                    ],
                    [
                        'text' => 'Why should role_id and total_xp stay OUT of User::$fillable?',
                        'options' => ['Laravel forbids integer columns in $fillable', 'To prevent mass-assignment privilege escalation attacks', 'They cannot be queried otherwise', 'So Blade can hide them'],
                        'correct' => 1,
                        'explanation' => 'Keeping privileged columns out of $fillable prevents users from tampering with form payloads to make themselves admin.',
                    ],
                    [
                        'text' => 'In Laravel MVC, where should complex business rules (like calculating XP or checking prerequisite cycles) live?',
                        'options' => ['Inside Blade views', 'Inside dedicated Service or Action classes', 'Inside routes/web.php closures', 'Inside .env'],
                        'correct' => 1,
                        'explanation' => 'Thin controllers delegate business logic to Services/Actions so code stays readable, reusable, and easy to unit test.',
                    ],
                ],
            ],
            [
                'module_slug' => 'laravel-auth-apis-testing',
                'slug' => 'laravel-level-5-security-testing-check',
                'title' => 'Level 5: Security, REST APIs & Pest Testing',
                'description' => 'Validate your knowledge of authorization, HTTP status codes, and reliable automated tests.',
                'passing' => 75,
                'xp' => 80,
                'questions' => [
                    [
                        'text' => 'A signed-in learner tries to open /admin and is blocked. Which HTTP status code should Laravel return?',
                        'options' => ['200 OK', '403 Forbidden', '404 Not Found', '500 Server Error'],
                        'correct' => 1,
                        'explanation' => '401 means unauthenticated (not signed in); 403 Forbidden means signed in, but lacking permission.',
                    ],
                    [
                        'text' => 'Why should automated tests use Http::fake() when testing GeminiService?',
                        'options' => ['To make tests fast, deterministic, and independent of live API quotas', 'Because PHP cannot make HTTPS requests', 'To skip assertions', 'To disable CSRF'],
                        'correct' => 0,
                        'explanation' => 'Faking external HTTP calls avoids burning free-tier quotas and lets you test 401, 429, 503, and timeout edge cases reliably.',
                    ],
                    [
                        'text' => 'What prevents an IDOR (Insecure Direct Object Reference) vulnerability?',
                        'options' => ['Checking ownership via a Policy or scoping queries to the signed-in user', 'Hiding buttons in CSS', 'Renaming route URLs', 'Using longer HTML class names'],
                        'correct' => 0,
                        'explanation' => 'Always enforce ownership on the server—never rely on hidden UI links alone.',
                    ],
                    [
                        'text' => 'Which HTTP status code best represents invalid form input sent to a REST API?',
                        'options' => ['201 Created', '302 Found', '422 Unprocessable Content', '503 Service Unavailable'],
                        'correct' => 2,
                        'explanation' => '422 clearly tells API clients that the request was understood but failed validation rules.',
                    ],
                ],
            ],
            [
                'module_slug' => 'laravel-production-skills',
                'slug' => 'laravel-level-7-production-check',
                'title' => 'Level 7–8: Production & Job Readiness Check',
                'description' => 'Confirm you know how to keep live Laravel applications fast, secure, and maintainable.',
                'passing' => 75,
                'xp' => 85,
                'questions' => [
                    [
                        'text' => 'Why should you call config(\'services.gemini.api_key\') instead of env(\'GEMINI_API_KEY\') in your services?',
                        'options' => ['env() returns null once php artisan config:cache is enabled', 'config() translates strings to SQL', 'env() only works on Linux', 'config() skips Composer'],
                        'correct' => 0,
                        'explanation' => 'Once config is cached in production, Laravel stops loading .env on every request, so direct env() calls return null.',
                    ],
                    [
                        'text' => 'What MUST APP_DEBUG be set to on a live public production server?',
                        'options' => ['true', 'false', 'verbose', 'local'],
                        'correct' => 1,
                        'explanation' => 'APP_DEBUG=false hides internal stack traces, file paths, and sensitive environment variables from visitors.',
                    ],
                    [
                        'text' => 'Which combination prevents two concurrent requests from awarding double XP or overselling stock?',
                        'options' => ['DB::transaction() + row locking / unique idempotency key', 'Only JavaScript button disabling', 'Refreshing the browser twice', 'Using larger fonts'],
                        'correct' => 0,
                        'explanation' => 'Enforce atomicity and uniqueness at the database layer—frontend button states alone can always be bypassed.',
                    ],
                    [
                        'text' => 'What makes a junior developer GitHub portfolio stand out most to hiring managers?',
                        'options' => ['10 unfinished tutorial clones', '2 clean, tested, well-documented projects solving real problems', 'One giant commit named "final"', 'Committing .env for convenience'],
                        'correct' => 1,
                        'explanation' => 'Quality, automated tests, clean Git history, and a clear README prove real job readiness.',
                    ],
                ],
            ],
        ];

        foreach ($quizDefinitions as $def) {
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
