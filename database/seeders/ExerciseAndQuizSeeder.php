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

class ExerciseAndQuizSeeder extends Seeder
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
                'lesson_slug' => 'php-first-script',
                'slug' => 'php-first-script-predict-output',
                'title' => 'Predict the Output of echo',
                'type' => ExerciseType::PredictOutput,
                'execution_mode' => ExecutionMode::Deterministic,
                'difficulty' => ExerciseDifficulty::Beginner,
                'learning_objective' => 'Verify what echo prints without quotation marks or keywords.',
                'problem_description' => 'Read the PHP snippet below and type the exact text that PHP will display when it runs.',
                'starter_code' => "<?php\n\necho \"Hello Xirluxxkodo!\";",
                'code_language' => 'php',
                'expected_behavior' => 'Outputs only the text inside the quotation marks.',
                'example_input' => null,
                'example_output' => 'Hello Xirluxxkodo!',
                'options' => null,
                'hints' => [
                    'Remember that echo does not print the word "echo" itself.',
                    'Quotation marks tell PHP where the text begins and ends—they are not printed.',
                    'Type the exact phrase inside the quotes, including the exclamation mark.',
                ],
                'explanation' => 'echo outputs only the characters inside the quotation marks: Hello Xirluxxkodo!. The <?php tag, echo keyword, quotes, and semicolon are instructions for PHP, not part of the printed text.',
                'xp_reward' => 25,
                'is_required' => true,
                'sort_order' => 1,
                'test_cases' => [
                    ['label' => 'Matches exact displayed output', 'expected_output' => 'Hello Xirluxxkodo!', 'match_strategy' => 'exact', 'is_hidden' => false],
                ],
            ],
            [
                'lesson_slug' => 'php-first-script',
                'slug' => 'php-first-script-complete-code',
                'title' => 'Complete a Valid PHP Echo Statement',
                'type' => ExerciseType::CompleteCode,
                'execution_mode' => ExecutionMode::SandboxPending,
                'difficulty' => ExerciseDifficulty::Beginner,
                'learning_objective' => 'Write a syntactically valid PHP echo statement ending with a semicolon.',
                'problem_description' => 'Write a PHP snippet starting with <?php that uses echo to print Ready to code! (remember the quotes and semicolon).',
                'starter_code' => "<?php\n\n// Write your echo statement below:\n",
                'code_language' => 'php',
                'expected_behavior' => 'Starts with <?php and uses echo to print Ready to code! ending with a semicolon.',
                'example_input' => null,
                'example_output' => 'Ready to code!',
                'options' => null,
                'hints' => [
                    'Make sure <?php appears at the top of your answer.',
                    'Use echo followed by "Ready to code!" (or single quotes).',
                    'End the echo statement with a semicolon (;).',
                ],
                'explanation' => 'A valid PHP script begins with <?php and ends each instruction with a semicolon, e.g. <?php echo "Ready to code!";.',
                'xp_reward' => 30,
                'is_required' => true,
                'sort_order' => 2,
                'test_cases' => [
                    ['label' => 'Includes opening <?php tag', 'expected_output' => '<?php', 'match_strategy' => 'contains_tokens', 'is_hidden' => false],
                    ['label' => 'Uses echo with Ready to code! and semicolon', 'expected_output' => '/echo\s+[\'"]Ready to code![\'"]\s*;/i', 'match_strategy' => 'regex', 'is_hidden' => false],
                ],
            ],
            [
                'lesson_slug' => 'php-variables-basics',
                'slug' => 'php-variables-find-error',
                'title' => 'Spot the Broken Variable Line',
                'type' => ExerciseType::FindError,
                'execution_mode' => ExecutionMode::Deterministic,
                'difficulty' => ExerciseDifficulty::Beginner,
                'learning_objective' => 'Recognize PHP case sensitivity in variable names.',
                'problem_description' => 'Look at the 4 lines below. Which line number (type just the number: 1, 2, 3, or 4) causes an Undefined variable warning?',
                'starter_code' => "1: <?php\n2: \$score = 100;\n3: \$bonus = 20;\n4: echo \$Score + \$bonus;",
                'code_language' => 'php',
                'expected_behavior' => 'Identifies the line where capitalization mismatches the declared variable.',
                'example_input' => null,
                'example_output' => '4',
                'options' => null,
                'hints' => [
                    'Check whether every variable used on line 4 was defined with the exact same capitalization.',
                    'In PHP, $score and $Score are two completely different variable names.',
                ],
                'explanation' => 'Line 4 uses $Score (capital S), while line 2 defined $score (lowercase s). PHP variable names are case-sensitive.',
                'xp_reward' => 25,
                'is_required' => true,
                'sort_order' => 1,
                'test_cases' => [
                    ['label' => 'Identifies the failing line number', 'expected_output' => '4', 'match_strategy' => 'normalized', 'is_hidden' => false],
                ],
            ],
            [
                'lesson_slug' => 'php-variables-basics',
                'slug' => 'php-variables-fill-blank',
                'title' => 'Fill in the String Concatenation Operator',
                'type' => ExerciseType::FillBlank,
                'execution_mode' => ExecutionMode::Deterministic,
                'difficulty' => ExerciseDifficulty::Beginner,
                'learning_objective' => 'Use the PHP dot operator (.) to join strings and variables.',
                'problem_description' => 'Type the single character operator that belongs in the blank (___) to join $name and " is learning PHP": echo $name ___ " is learning PHP";',
                'starter_code' => 'echo $name ___ " is learning PHP";',
                'code_language' => 'php',
                'expected_behavior' => 'Uses PHP string concatenation operator.',
                'example_input' => null,
                'example_output' => '.',
                'options' => null,
                'hints' => [
                    'In JavaScript you use +, but PHP reserves + for math.',
                    'PHP uses a single punctuation mark that looks like a period.',
                ],
                'explanation' => 'PHP uses the dot (.) operator to concatenate (glue together) strings: echo $name . " is learning PHP";.',
                'xp_reward' => 25,
                'is_required' => true,
                'sort_order' => 2,
                'test_cases' => [
                    ['label' => 'Provides PHP concatenation operator', 'expected_output' => '.', 'match_strategy' => 'exact', 'is_hidden' => false],
                ],
            ],
            [
                'lesson_slug' => 'php-conditionals-if-else',
                'slug' => 'php-conditionals-debug-assignment',
                'title' => 'Debug the Accidental Assignment Bug',
                'type' => ExerciseType::DebugCode,
                'execution_mode' => ExecutionMode::SandboxPending,
                'difficulty' => ExerciseDifficulty::Beginner,
                'learning_objective' => 'Replace accidental assignment (=) with strict equality (===) inside an if condition.',
                'problem_description' => 'The code below accidentally overwrites $role instead of comparing it. Fix the condition so it strictly checks whether $role equals "admin".',
                'starter_code' => "<?php\n\nif (\$role = \"admin\") {\n    echo \"Access granted\";\n}",
                'code_language' => 'php',
                'expected_behavior' => 'Uses strict equality (===) inside the if condition without mutating $role.',
                'example_input' => null,
                'example_output' => 'if ($role === "admin")',
                'options' => null,
                'hints' => [
                    'Look closely at the operator between $role and "admin".',
                    'A single = assigns a value. PHP uses === for strict equality comparison.',
                ],
                'explanation' => 'Changing = to === prevents the if statement from overwriting $role and ensures the block runs only when $role is strictly equal to "admin".',
                'xp_reward' => 30,
                'is_required' => true,
                'sort_order' => 1,
                'test_cases' => [
                    ['label' => 'Uses strict equality (===) with $role and "admin"', 'expected_output' => '/if\s*\(\s*\$role\s*===\s*[\'"]admin[\'"]\s*\)/', 'match_strategy' => 'regex', 'is_hidden' => false],
                ],
            ],
            [
                'lesson_slug' => 'php-conditionals-if-else',
                'slug' => 'php-conditionals-boundary-mcq',
                'title' => 'Boundary Condition Check',
                'type' => ExerciseType::Mcq,
                'execution_mode' => ExecutionMode::Deterministic,
                'difficulty' => ExerciseDifficulty::Beginner,
                'learning_objective' => 'Choose the correct comparison operator for an inclusive passing threshold.',
                'problem_description' => 'Learners pass a quiz if their score is 70 or higher. Which condition correctly handles an exact score of 70?',
                'starter_code' => null,
                'code_language' => 'php',
                'expected_behavior' => 'Selects the inclusive greater-than-or-equal condition.',
                'example_input' => null,
                'example_output' => null,
                'options' => [
                    'a' => 'if ($score > 70)',
                    'b' => 'if ($score >= 70)',
                    'c' => 'if ($score = 70)',
                    'd' => 'if ($score < 70)',
                ],
                'hints' => [
                    'Test the edge case: what happens when $score is exactly 70?',
                    '> 70 is false when $score is 70; >= 70 includes 70.',
                ],
                'explanation' => 'if ($score >= 70) evaluates to true for 70, 71, 85, and 100. Using > 70 would wrongly fail someone who scored exactly 70.',
                'xp_reward' => 25,
                'is_required' => true,
                'sort_order' => 2,
                'test_cases' => [
                    ['label' => 'Selects inclusive >= condition', 'expected_output' => 'b', 'match_strategy' => 'normalized', 'is_hidden' => false],
                ],
            ],
            [
                'lesson_slug' => 'java-first-program',
                'slug' => 'java-first-program-mcq',
                'title' => 'Identify the Java Entry Point',
                'type' => ExerciseType::Mcq,
                'execution_mode' => ExecutionMode::Deterministic,
                'difficulty' => ExerciseDifficulty::Beginner,
                'learning_objective' => 'Recognize the required main method signature in Java.',
                'problem_description' => 'Which method name does the JVM look for when starting a standalone Java program?',
                'starter_code' => null,
                'code_language' => 'java',
                'expected_behavior' => 'Identifies main as the JVM entry point.',
                'example_input' => null,
                'example_output' => null,
                'options' => [
                    'a' => 'start()',
                    'b' => 'run()',
                    'c' => 'main(String[] args)',
                    'd' => 'boot()',
                ],
                'hints' => [
                    'Look back at Line 2 of your first Java class.',
                ],
                'explanation' => 'The JVM always starts executing a Java application at public static void main(String[] args).',
                'xp_reward' => 25,
                'is_required' => true,
                'sort_order' => 1,
                'test_cases' => [
                    ['label' => 'Identifies main method', 'expected_output' => 'c', 'match_strategy' => 'normalized', 'is_hidden' => false],
                ],
            ],
            [
                'lesson_slug' => 'js-next-html-first-page',
                'slug' => 'js-next-layers-mcq',
                'title' => 'Match the Three Web Layers',
                'type' => ExerciseType::Mcq,
                'execution_mode' => ExecutionMode::Deterministic,
                'difficulty' => ExerciseDifficulty::Beginner,
                'learning_objective' => 'Distinguish HTML, CSS, and JavaScript responsibilities.',
                'problem_description' => 'Which layer is responsible for making a web page respond interactively when a user clicks a button?',
                'starter_code' => null,
                'code_language' => 'javascript',
                'expected_behavior' => 'Identifies JavaScript as the behavior layer.',
                'example_input' => null,
                'example_output' => null,
                'options' => [
                    'a' => 'HTML',
                    'b' => 'CSS',
                    'c' => 'JavaScript',
                    'd' => 'SQL',
                ],
                'hints' => [
                    'HTML is structure, CSS is visual styling—which one handles behavior?',
                ],
                'explanation' => 'JavaScript powers interactivity and dynamic behavior in the browser, forming the foundation for React and Next.js.',
                'xp_reward' => 25,
                'is_required' => true,
                'sort_order' => 1,
                'test_cases' => [
                    ['label' => 'Selects JavaScript', 'expected_output' => 'c', 'match_strategy' => 'normalized', 'is_hidden' => false],
                ],
            ],
            [
                'lesson_slug' => 'js-nest-variables-node',
                'slug' => 'js-nest-const-let-mcq',
                'title' => 'Choose Between const and let',
                'type' => ExerciseType::Mcq,
                'execution_mode' => ExecutionMode::Deterministic,
                'difficulty' => ExerciseDifficulty::Beginner,
                'learning_objective' => 'Select const for unchanging values and let for counters that change.',
                'problem_description' => 'You want to store a counter `completedLessons` that starts at 0 and increases every time a user finishes a lesson. Which keyword should you use?',
                'starter_code' => null,
                'code_language' => 'javascript',
                'expected_behavior' => 'Selects let for a variable that will be reassigned.',
                'example_input' => null,
                'example_output' => null,
                'options' => [
                    'a' => 'const',
                    'b' => 'let',
                    'c' => 'static',
                    'd' => 'fixed',
                ],
                'hints' => [
                    'Trying to reassign a const variable throws a TypeError.',
                ],
                'explanation' => 'Use let when a variable will be reassigned over time, and const when the binding should stay constant.',
                'xp_reward' => 25,
                'is_required' => true,
                'sort_order' => 1,
                'test_cases' => [
                    ['label' => 'Selects let', 'expected_output' => 'b', 'match_strategy' => 'normalized', 'is_hidden' => false],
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

            foreach ($testCases as $index => $case) {
                ExerciseTestCase::query()->create([
                    'exercise_id' => $exercise->id,
                    'label' => $case['label'],
                    'input_data' => $case['input_data'] ?? null,
                    'expected_output' => $case['expected_output'],
                    'match_strategy' => $case['match_strategy'],
                    'is_hidden' => $case['is_hidden'] ?? false,
                    'sort_order' => $index + 1,
                ]);
            }
        }
    }

    private function seedQuizzes(): void
    {
        $phpLevel1Module = Module::query()->where('slug', 'php-getting-started')->first();

        if (! $phpLevel1Module) {
            return;
        }

        $quiz = Quiz::query()->updateOrCreate(
            ['slug' => 'php-level-1-fundamentals-check'],
            [
                'module_id' => $phpLevel1Module->id,
                'title' => 'Level 1 PHP Fundamentals Assessment',
                'description' => 'Verify your understanding of PHP scripts, variables, string concatenation, and error messages before moving deeper.',
                'passing_score_percentage' => 75,
                'xp_reward' => 60,
                'is_published' => true,
            ]
        );

        $questions = [
            [
                'question_text' => 'What happens if you omit the opening <?php tag at the top of a PHP file?',
                'code_snippet' => null,
                'code_language' => null,
                'options' => [
                    'PHP automatically guesses where your code starts.',
                    'PHP outputs your code as plain text instead of executing it.',
                    'Your database is automatically reset.',
                    'PHP converts the file into JavaScript.',
                ],
                'correct_option_index' => 1,
                'explanation' => 'Without <?php, PHP does not enter code-execution mode and treats the file contents as plain text.',
            ],
            [
                'question_text' => 'What does the following PHP snippet print?',
                'code_snippet' => "<?php\n\$name = \"Maya\";\n\$level = 2;\necho \$name . \" - Lvl \" . \$level;",
                'code_language' => 'php',
                'options' => [
                    '$name - Lvl $level',
                    'Maya - Lvl 2',
                    'Maya2',
                    'Syntax error because of the dot operator',
                ],
                'correct_option_index' => 1,
                'explanation' => 'PHP replaces $name with "Maya" and $level with 2, joining all parts with the dot (.) operator.',
            ],
            [
                'question_text' => 'Which pair represents TWO DIFFERENT variables in PHP?',
                'code_snippet' => null,
                'code_language' => null,
                'options' => [
                    '$xp and $xp',
                    '$totalScore and $TotalScore',
                    'Both pairs are identical in PHP',
                    'Variables cannot contain capital letters in PHP',
                ],
                'correct_option_index' => 1,
                'explanation' => 'PHP variable names are strictly case-sensitive, so $totalScore and $TotalScore are completely separate variables.',
            ],
            [
                'question_text' => 'PHP reports: "Parse error: syntax error, unexpected token echo on line 5". Where should you look first?',
                'code_snippet' => null,
                'code_language' => null,
                'options' => [
                    'Only line 1 of the file',
                    'Line 5 and line 4 directly above it (for example, a missing semicolon on line 4)',
                    'Delete the echo statement permanently',
                    'Reinstall PHP',
                ],
                'correct_option_index' => 1,
                'explanation' => 'Syntax errors often show up on the next token PHP reads, so always inspect both the reported line and the line immediately above it.',
            ],
        ];

        $quiz->questions()->delete();

        foreach ($questions as $index => $q) {
            QuizQuestion::query()->create([
                'quiz_id' => $quiz->id,
                'question_text' => $q['question_text'],
                'code_snippet' => $q['code_snippet'],
                'code_language' => $q['code_language'],
                'options' => $q['options'],
                'correct_option_index' => $q['correct_option_index'],
                'explanation' => $q['explanation'],
                'sort_order' => $index + 1,
            ]);
        }
    }
}
