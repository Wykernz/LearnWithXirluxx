<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\LessonStepType;
use App\Models\Lesson;
use App\Models\LessonContent;
use App\Models\Module;
use Illuminate\Database\Seeder;

class PhpLaravelCurriculumSeeder extends Seeder
{
    public function run(): void
    {
        $level1Module = Module::query()->where('slug', 'php-getting-started')->firstOrFail();
        $level2Module = Module::query()->where('slug', 'php-control-flow')->firstOrFail();

        $lesson1 = $this->upsertLesson(
            $level1Module,
            [
                'slug' => 'php-first-script',
                'title' => 'How Code Works & Your First PHP Script',
                'summary' => 'Understand what a computer program really is and run your very first PHP instruction with zero jargon.',
                'learning_objectives' => [
                    'Explain in plain words what a program and PHP interpreter do',
                    'Write and read a minimal PHP script that displays text',
                    'Recognize why <?php and semicolons matter in PHP',
                ],
                'estimated_minutes' => 15,
                'is_required' => true,
                'sort_order' => 1,
            ],
            [
                [
                    'step_number' => 1,
                    'step_type' => LessonStepType::Concept,
                    'heading' => 'What Is a Computer Program?',
                    'content_markdown' => "A computer is very fast, but it cannot guess what you want. A **program** is simply a written list of exact, step-by-step instructions for the computer to follow from top to bottom.\n\n**PHP** is a programming language designed especially for building websites and web servers. When you give PHP a file of instructions, PHP reads each instruction one by one and produces a result.",
                ],
                [
                    'step_number' => 2,
                    'step_type' => LessonStepType::WhyItExists,
                    'heading' => 'Why Developers Use PHP',
                    'content_markdown' => "Plain HTML pages are static—they show the exact same text to every visitor. Websites like learning platforms, stores, and dashboards need to check who is signed in, read data from a database, and display personalized pages.\n\nPHP exists to run on the server, make decisions, talk to databases, and generate dynamic output before sending the finished page to your browser.",
                ],
                [
                    'step_number' => 3,
                    'step_type' => LessonStepType::Analogy,
                    'heading' => 'Real-World Analogy: A Kitchen Recipe',
                    'content_markdown' => "Think of a **PHP script** like a recipe card and the **PHP engine** like a very literal chef:\n\n- The recipe lists steps in exact order.\n- If you skip a punctuation mark or write an unclear step, the chef stops and asks for clarification (an error message).\n- Once the steps are clear, the chef follows them reliably every single time.",
                ],
                [
                    'step_number' => 4,
                    'step_type' => LessonStepType::SimpleExample,
                    'heading' => 'Your Smallest PHP Script',
                    'content_markdown' => 'Here is the smallest complete PHP program that displays a welcome message:',
                    'code_snippet' => "<?php\n\necho \"Welcome to Xirluxxkodo!\";",
                    'code_language' => 'php',
                ],
                [
                    'step_number' => 5,
                    'step_type' => LessonStepType::LineByLine,
                    'heading' => 'Line-by-Line Explanation',
                    'content_markdown' => 'Read each line carefully—not just what it does, but what happens if you change or remove it:',
                    'code_snippet' => "<?php\n\necho \"Welcome to Xirluxxkodo!\";",
                    'code_language' => 'php',
                    'line_explanations' => [
                        [
                            'line' => 'Line 1: <?php',
                            'what' => 'Tells PHP: "Everything after this tag is PHP code."',
                            'why' => 'PHP files can mix plain text/HTML and code, so PHP needs a clear start marker.',
                            'if_removed' => 'PHP will treat echo "Welcome..." as plain text instead of running it.',
                            'if_changed' => 'A typo like <php causes the code not to execute at all.',
                        ],
                        [
                            'line' => 'Line 3: echo "Welcome to Xirluxxkodo!";',
                            'what' => 'Outputs the text inside the quotes to the screen or browser.',
                            'why' => 'Quotes tell PHP this is literal text (called a string), and the semicolon ; marks the end of the instruction.',
                            'if_removed' => 'The program runs cleanly with zero errors, but displays nothing.',
                            'if_changed' => 'Changing the words inside the quotes changes the exact output shown.',
                        ],
                    ],
                ],
                [
                    'step_number' => 6,
                    'step_type' => LessonStepType::ExpectedOutput,
                    'heading' => 'Expected Output',
                    'content_markdown' => 'When PHP runs the script, it prints the text inside the quotation marks—without showing the quotes or the word `echo`:',
                    'expected_output' => 'Welcome to Xirluxxkodo!',
                ],
                [
                    'step_number' => 7,
                    'step_type' => LessonStepType::CommonMistakes,
                    'heading' => 'Common Beginner Mistakes',
                    'content_markdown' => "1. **Forgetting the semicolon `;`** at the end of a statement → PHP reports a `ParseError: syntax error`.\n2. **Forgetting the closing quote `\"`** → PHP thinks the rest of the file is still part of the text.\n3. **Forgetting `<?php`** at the top of the file → PHP prints your raw code instead of running it.",
                    'code_snippet' => "<?php\n// Mistake: missing semicolon and closing quote\necho \"Hello world",
                    'code_language' => 'php',
                ],
                [
                    'step_number' => 8,
                    'step_type' => LessonStepType::GuidedPractice,
                    'heading' => 'Guided Practice',
                    'content_markdown' => "**Task:** Imagine you want PHP to print two lines: your name and your goal.\n\n**Hint 1:** Start the file with `<?php`.\n**Hint 2:** Use `echo` followed by text in quotes and end every instruction with `;`.\n**Hint 3:** You can include `\\n` inside double quotes to move to a new line in the terminal.",
                ],
                [
                    'step_number' => 9,
                    'step_type' => LessonStepType::IndependentPractice,
                    'heading' => 'Try It Yourself',
                    'content_markdown' => "On paper or in your local PHP terminal (`php -r 'echo \"Hi!\";'`), write a PHP script that prints:\n\n1. `Learning PHP`\n2. `Step by step`\n\nCheck that every line ends with a semicolon and every quote has a matching pair before running it.",
                ],
                [
                    'step_number' => 10,
                    'step_type' => LessonStepType::KnowledgeCheck,
                    'heading' => 'Check Your Understanding',
                    'content_markdown' => "Answer these mentally before clicking **Complete Lesson**:\n\n- Why does a PHP file begin with `<?php`?\n- What happens if you remove the semicolon `;` at the end of an `echo` line?\n- Does `echo` print the quotation marks, or only the text inside them?",
                ],
                [
                    'step_number' => 11,
                    'step_type' => LessonStepType::PracticalApplication,
                    'heading' => 'How This Is Used in Real Laravel Apps',
                    'content_markdown' => 'Every Laravel controller, model, route file, and migration you will build starts with `<?php`. When you view a page in Xirluxxkodo right now, PHP is executing instructions on the server to assemble the HTML sent to your browser.',
                ],
                [
                    'step_number' => 12,
                    'step_type' => LessonStepType::Review,
                    'heading' => 'Key Takeaways',
                    'content_markdown' => "- Programs execute instructions step by step from top to bottom.\n- `<?php` starts PHP mode.\n- `echo \"...\";` outputs text.\n- Every PHP statement ends with a semicolon `;`.\n\nYou are ready to mark this lesson complete and unlock **Lesson 2: Variables & Storing Information in PHP**.",
                ],
            ]
        );

        $lesson2 = $this->upsertLesson(
            $level1Module,
            [
                'slug' => 'php-variables-basics',
                'title' => 'Variables & Storing Information in PHP',
                'summary' => 'Learn how programs remember names, scores, and settings using variables with clear, descriptive names.',
                'learning_objectives' => [
                    'Create and update PHP variables using the $ prefix',
                    'Distinguish between text (strings) and whole numbers (integers)',
                    'Combine variables with text to produce dynamic output',
                ],
                'estimated_minutes' => 18,
                'is_required' => true,
                'sort_order' => 2,
            ],
            [
                [
                    'step_number' => 1,
                    'step_type' => LessonStepType::Concept,
                    'heading' => 'What Is a Variable?',
                    'content_markdown' => 'A **variable** is a named container in memory that holds a piece of data—like a learner\'s name, an XP score, or a lesson title. In PHP, every variable name starts with a dollar sign (`$`), such as `$learnerName` or `$xp`.',
                ],
                [
                    'step_number' => 2,
                    'step_type' => LessonStepType::WhyItExists,
                    'heading' => 'Why Variables Exist',
                    'content_markdown' => 'Without variables, you would have to type the same values over and over and could never adapt to different users. Variables let your code remember information once, reuse it anywhere, and update it when something changes (like earning +50 XP).',
                ],
                [
                    'step_number' => 3,
                    'step_type' => LessonStepType::Analogy,
                    'heading' => 'Real-World Analogy: Labeled Storage Boxes',
                    'content_markdown' => "Imagine moving into a new apartment with clearly labeled boxes:\n\n- A box labeled `learnerName` holds the card `\"Maya\"`.\n- A box labeled `xp` holds the number `50`.\n- Later, you can replace `50` with `100` without renaming the box.",
                ],
                [
                    'step_number' => 4,
                    'step_type' => LessonStepType::SimpleExample,
                    'heading' => 'Creating and Using Variables',
                    'content_markdown' => 'Look at how we store a name and XP score, then display them together:',
                    'code_snippet' => "<?php\n\n\$learnerName = \"Maya\";\n\$xp = 50;\n\necho \$learnerName . \" has \" . \$xp . \" XP.\";",
                    'code_language' => 'php',
                ],
                [
                    'step_number' => 5,
                    'step_type' => LessonStepType::LineByLine,
                    'heading' => 'Line-by-Line Explanation',
                    'content_markdown' => 'Notice how `=` means **assign** (put the value on the right into the box on the left):',
                    'code_snippet' => "<?php\n\n\$learnerName = \"Maya\";\n\$xp = 50;\n\necho \$learnerName . \" has \" . \$xp . \" XP.\";",
                    'code_language' => 'php',
                    'line_explanations' => [
                        [
                            'line' => 'Line 3: $learnerName = "Maya";',
                            'what' => 'Creates a variable named $learnerName and stores the text "Maya" inside it.',
                            'why' => 'Text values (strings) go inside quotes so PHP knows they are text, not commands.',
                            'if_removed' => 'Line 6 triggers an "Undefined variable $learnerName" warning.',
                            'if_changed' => 'Changing "Maya" to "Liam" automatically updates the final output.',
                        ],
                        [
                            'line' => 'Line 4: $xp = 50;',
                            'what' => 'Stores the whole number 50 (an integer) inside $xp.',
                            'why' => 'Numbers do not need quotes so PHP can do math on them later (like $xp + 25).',
                            'if_removed' => 'Line 6 warns that $xp is undefined.',
                            'if_changed' => 'Writing $xp = 125; prints 125 XP instead of 50 XP.',
                        ],
                        [
                            'line' => 'Line 6: echo $learnerName . " has " . $xp . " XP.";',
                            'what' => 'Joins the variables and text pieces together using the dot (.) operator and prints them.',
                            'why' => 'In PHP, the dot (.) glues strings together (concatenation).',
                            'if_removed' => 'The variables are still stored in memory, but nothing is printed.',
                            'if_changed' => 'Removing the spaces inside " has " would glue words together as "Mayahas50XP.".',
                        ],
                    ],
                ],
                [
                    'step_number' => 6,
                    'step_type' => LessonStepType::ExpectedOutput,
                    'heading' => 'Expected Output',
                    'content_markdown' => 'PHP replaces each variable with the value stored inside it:',
                    'expected_output' => 'Maya has 50 XP.',
                ],
                [
                    'step_number' => 7,
                    'step_type' => LessonStepType::CommonMistakes,
                    'heading' => 'Common Beginner Mistakes',
                    'content_markdown' => "1. **Forgetting `\$`** when using a variable (`echo learnerName;`) → PHP looks for a constant instead.\n2. **Case mismatch:** `\$xp` and `\$XP` are **two different variables** in PHP.\n3. **Using `+` to join text** → In PHP, `+` is for math; `.` (dot) is for joining text.",
                    'code_snippet' => "<?php\n\$xp = 50;\n// Mistake: \$XP is capitalized differently from \$xp\necho \$XP;",
                    'code_language' => 'php',
                ],
                [
                    'step_number' => 8,
                    'step_type' => LessonStepType::GuidedPractice,
                    'heading' => 'Guided Practice',
                    'content_markdown' => "**Task:** Store a `\$courseTitle` (`\"PHP + Laravel\"`) and `\$lessonNumber` (`2`), then print `Course: PHP + Laravel (Lesson 2)`.\n\n**Hint 1:** Put quotes around `\"PHP + Laravel\"`, but no quotes around `2`.\n**Hint 2:** Join pieces with `.` and keep spaces inside your quoted strings.",
                ],
                [
                    'step_number' => 9,
                    'step_type' => LessonStepType::IndependentPractice,
                    'heading' => 'Try It Yourself',
                    'content_markdown' => 'Create three variables: `$startingXp = 50`, `$bonusXp = 25`, and `$totalXp = $startingXp + $bonusXp`. Predict what `echo $totalXp;` will print before checking.',
                ],
                [
                    'step_number' => 10,
                    'step_type' => LessonStepType::KnowledgeCheck,
                    'heading' => 'Check Your Understanding',
                    'content_markdown' => "- Are `\$userName` and `\$username` the same variable in PHP?\n- Which operator joins text in PHP: `+` or `.`?\n- Why shouldn't you put quotes around a number you want to add or subtract?",
                ],
                [
                    'step_number' => 11,
                    'step_type' => LessonStepType::PracticalApplication,
                    'heading' => 'How This Is Used in Real Laravel Apps',
                    'content_markdown' => 'In Laravel controllers, variables hold database records like `$user`, `$lesson`, and `$roadmap`. Your Xirluxxkodo Dashboard literally uses `$user->name` and `$user->total_xp` to greet you personally.',
                ],
                [
                    'step_number' => 12,
                    'step_type' => LessonStepType::Review,
                    'heading' => 'Key Takeaways',
                    'content_markdown' => "- Variables start with `$` and are case-sensitive.\n- Use `=` to assign a value.\n- Use quotes for text (strings) and no quotes for numbers.\n- Use `.` to join strings together in PHP.",
                ],
            ]
        );

        $lesson3Optional = $this->upsertLesson(
            $level1Module,
            [
                'slug' => 'php-reading-errors',
                'title' => 'Reading Error Messages Without Panicking',
                'summary' => 'Optional skill booster: learn how to read the 3 parts of any PHP error message to fix bugs fast.',
                'learning_objectives' => [
                    'Locate the error type, message, file name, and line number in a PHP error',
                    'Recognize why syntax errors often point one line after the real typo',
                ],
                'estimated_minutes' => 12,
                'is_required' => false,
                'sort_order' => 3,
            ],
            [
                [
                    'step_number' => 1,
                    'step_type' => LessonStepType::Concept,
                    'heading' => 'Errors Are Clues, Not Failures',
                    'content_markdown' => 'Every senior software engineer sees error messages every day. An error message is PHP\'s way of telling you **what** went wrong, **which file** it happened in, and **which line** to inspect.',
                ],
                [
                    'step_number' => 2,
                    'step_type' => LessonStepType::WhyItExists,
                    'heading' => 'Why PHP Stops and Shows Errors',
                    'content_markdown' => 'If PHP guessed what you meant whenever something was misspelled, your banking app or database could silently corrupt data. Failing fast with a clear message protects your application.',
                ],
                [
                    'step_number' => 3,
                    'step_type' => LessonStepType::Analogy,
                    'heading' => 'Real-World Analogy: GPS Rerouting Alert',
                    'content_markdown' => 'An error message is like a GPS saying *"Road closed at Main St, Exit 4."* It isn\'t scolding you—it is giving you the exact address to look at.',
                ],
                [
                    'step_number' => 4,
                    'step_type' => LessonStepType::SimpleExample,
                    'heading' => 'A Typical PHP Error Message',
                    'content_markdown' => 'Here is a classic error caused by a missing semicolon on line 3:',
                    'code_snippet' => "<?php\n\n\$name = \"Sam\"\necho \$name;",
                    'code_language' => 'php',
                ],
                [
                    'step_number' => 5,
                    'step_type' => LessonStepType::LineByLine,
                    'heading' => 'How to Read the Clue',
                    'content_markdown' => 'Notice the error points to **line 4**, even though the missing `;` is on **line 3**:',
                    'code_snippet' => 'Parse error: syntax error, unexpected token "echo" in script.php on line 4',
                    'code_language' => 'text',
                    'line_explanations' => [
                        [
                            'line' => 'Parse error: syntax error',
                            'what' => 'PHP could not understand the grammar of your code before running it.',
                            'why' => 'Usually a missing semicolon, quote, or bracket.',
                            'if_removed' => 'Not applicable—this is PHP\'s output.',
                            'if_changed' => 'A runtime error (like Undefined variable) happens while the code is running instead.',
                        ],
                        [
                            'line' => 'unexpected token "echo" ... on line 4',
                            'what' => 'PHP reached "echo" on line 4 while still expecting line 3 to finish.',
                            'why' => 'Always check the reported line AND the line immediately above it.',
                            'if_removed' => 'Adding ; to the end of line 3 resolves the error immediately.',
                            'if_changed' => 'Any new statement on line 4 would trigger the same "unexpected" error.',
                        ],
                    ],
                ],
                [
                    'step_number' => 6,
                    'step_type' => LessonStepType::ExpectedOutput,
                    'heading' => 'Fixed Output',
                    'content_markdown' => 'Once you add `;` at the end of line 3, the script prints cleanly:',
                    'expected_output' => 'Sam',
                ],
                [
                    'step_number' => 7,
                    'step_type' => LessonStepType::CommonMistakes,
                    'heading' => 'Common Debugging Traps',
                    'content_markdown' => "- Changing random lines without reading the line number first.\n- Only looking at the exact line reported instead of checking the line right above it.",
                ],
                [
                    'step_number' => 8,
                    'step_type' => LessonStepType::GuidedPractice,
                    'heading' => 'Guided Practice',
                    'content_markdown' => 'If PHP reports `Undefined variable $score in quiz.php on line 9`, which two things should you check first?\n\n**Hint:** Check spelling/capitalization of `$score`, and confirm `$score` was assigned *above* line 9.',
                ],
                [
                    'step_number' => 9,
                    'step_type' => LessonStepType::IndependentPractice,
                    'heading' => 'Try It Yourself',
                    'content_markdown' => 'Read this message and identify the file, line number, and likely fix: `Parse error: syntax error, unexpected end of file in welcome.php on line 12`.',
                ],
                [
                    'step_number' => 10,
                    'step_type' => LessonStepType::KnowledgeCheck,
                    'heading' => 'Check Your Understanding',
                    'content_markdown' => '- Why can a syntax error on line 3 be reported on line 4?\n- What 3 pieces of information does every PHP error give you?',
                ],
                [
                    'step_number' => 11,
                    'step_type' => LessonStepType::PracticalApplication,
                    'heading' => 'In Real Laravel Projects',
                    'content_markdown' => 'Laravel writes detailed error reports to `storage/logs/laravel.log`. Reading the first line of the error (the message and file/line) lets you pinpoint issues in seconds—just like real production debugging.',
                ],
                [
                    'step_number' => 12,
                    'step_type' => LessonStepType::Review,
                    'heading' => 'Key Takeaways',
                    'content_markdown' => "- Always read the error type, message, file, and line number.\n- For syntax errors, inspect the reported line **and the line directly above it**.\n- This lesson is optional—completing or reviewing it never blocks your required path.",
                ],
            ]
        );

        $lesson4 = $this->upsertLesson(
            $level2Module,
            [
                'slug' => 'php-conditionals-if-else',
                'title' => 'Making Decisions with if and else',
                'summary' => 'Teach your program to choose different paths based on conditions—like checking if a learner passed a quiz.',
                'learning_objectives' => [
                    'Write an if / else block using comparison operators (>=, ===)',
                    'Trace which branch executes when a variable changes',
                    'Avoid the classic beginner trap of writing = instead of ===',
                ],
                'estimated_minutes' => 20,
                'is_required' => true,
                'sort_order' => 1,
            ],
            [
                [
                    'step_number' => 1,
                    'step_type' => LessonStepType::Concept,
                    'heading' => 'What Are Conditionals?',
                    'content_markdown' => 'A **conditional** lets your program ask a true-or-false question and run different code depending on the answer. In PHP, the most common conditional is `if` paired with `else`.',
                ],
                [
                    'step_number' => 2,
                    'step_type' => LessonStepType::WhyItExists,
                    'heading' => 'Why Conditionals Exist',
                    'content_markdown' => 'Real software makes decisions constantly: *Is the password correct? Did the learner complete the prerequisite? Is the cart total above \$50?* Without `if` statements, every user would see the exact same outcome.',
                ],
                [
                    'step_number' => 3,
                    'step_type' => LessonStepType::Analogy,
                    'heading' => 'Real-World Analogy: Umbrella Check',
                    'content_markdown' => "**If** it is raining outside, take an umbrella. **Else**, leave the umbrella at home.\n\nOnly one branch runs—never both at the same time.",
                ],
                [
                    'step_number' => 4,
                    'step_type' => LessonStepType::SimpleExample,
                    'heading' => 'Checking a Quiz Score',
                    'content_markdown' => 'Here is a clean `if / else` decision in PHP:',
                    'code_snippet' => "<?php\n\n\$score = 85;\n\nif (\$score >= 70) {\n    echo \"Passed! Next lesson unlocked.\";\n} else {\n    echo \"Keep practicing and try again.\";\n}",
                    'code_language' => 'php',
                ],
                [
                    'step_number' => 5,
                    'step_type' => LessonStepType::LineByLine,
                    'heading' => 'Line-by-Line Explanation',
                    'content_markdown' => 'Follow how PHP evaluates the condition inside parentheses `( ... )`:',
                    'code_snippet' => "<?php\n\n\$score = 85;\n\nif (\$score >= 70) {\n    echo \"Passed! Next lesson unlocked.\";\n} else {\n    echo \"Keep practicing and try again.\";\n}",
                    'code_language' => 'php',
                    'line_explanations' => [
                        [
                            'line' => 'Line 3: $score = 85;',
                            'what' => 'Stores the learner\'s score (85) in $score.',
                            'why' => 'Gives the condition real data to test.',
                            'if_removed' => 'PHP warns that $score is undefined and treats it like 0, sending you to the else branch.',
                            'if_changed' => 'Changing 85 to 60 makes the condition false and runs the else branch instead.',
                        ],
                        [
                            'line' => 'Line 5: if ($score >= 70) {',
                            'what' => 'Checks whether $score is greater than or equal to 70.',
                            'why' => 'Because 85 >= 70 is true, PHP enters the first { ... } block.',
                            'if_removed' => 'Without if, both messages would print unconditionally.',
                            'if_changed' => 'Using > instead of >= would treat an exact score of 70 as failing.',
                        ],
                        [
                            'line' => 'Lines 7–9: } else { ... }',
                            'what' => 'Runs only when the if condition is false.',
                            'why' => 'Gives the learner helpful feedback instead of a blank screen.',
                            'if_removed' => 'Valid PHP! Nothing prints if the score is below 70.',
                            'if_changed' => 'You can add elseif ($score >= 90) above else for more tiers.',
                        ],
                    ],
                ],
                [
                    'step_number' => 6,
                    'step_type' => LessonStepType::ExpectedOutput,
                    'heading' => 'Expected Output',
                    'content_markdown' => 'Because `85 >= 70` is true, only the `if` branch runs:',
                    'expected_output' => 'Passed! Next lesson unlocked.',
                ],
                [
                    'step_number' => 7,
                    'step_type' => LessonStepType::CommonMistakes,
                    'heading' => 'Common Beginner Mistakes',
                    'content_markdown' => "1. **Using `=` instead of `===`** inside `if`: `\$role = \"admin\"` *overwrites* `\$role` instead of comparing it! Always use `===` to compare exact equality.\n2. **Forgetting closing braces `}`** → causes a syntax error.\n3. **Boundary bugs:** confusing `>` (strictly greater) with `>=` (greater than or equal).",
                    'code_snippet' => "<?php\n// DANGEROUS mistake: single = assigns instead of comparing!\nif (\$role = \"admin\") {\n    echo \"Always runs!\";\n}",
                    'code_language' => 'php',
                ],
                [
                    'step_number' => 8,
                    'step_type' => LessonStepType::GuidedPractice,
                    'heading' => 'Guided Practice',
                    'content_markdown' => "**Task:** Check if `\$xp >= 100`. If true, print `\"Level 2 Reached\"`; otherwise print `\"Keep learning\"`.\n\n**Hint:** Remember parentheses around `(\$xp >= 100)` and curly braces `{ ... }` around each branch.",
                ],
                [
                    'step_number' => 9,
                    'step_type' => LessonStepType::IndependentPractice,
                    'heading' => 'Try It Yourself',
                    'content_markdown' => 'What prints when `$isLoggedIn = false;` and you run `if ($isLoggedIn === true) { echo "Dashboard"; } else { echo "Please sign in"; }`?',
                ],
                [
                    'step_number' => 10,
                    'step_type' => LessonStepType::KnowledgeCheck,
                    'heading' => 'Check Your Understanding',
                    'content_markdown' => "- What is the difference between `=` and `===` in PHP?\n- In an `if / else` block, can both branches ever run during the same check?\n- If the passing grade is 70, should you use `> 70` or `>= 70`?",
                ],
                [
                    'step_number' => 11,
                    'step_type' => LessonStepType::PracticalApplication,
                    'heading' => 'How This Is Used in Xirluxxkodo Right Now',
                    'content_markdown' => 'Xirluxxkodo\'s `EnsureUserHasRole` middleware uses an `if` check to verify whether your role is `admin`. If not, it blocks `/admin` with HTTP `403 Forbidden`.',
                ],
                [
                    'step_number' => 12,
                    'step_type' => LessonStepType::Review,
                    'heading' => 'Key Takeaways',
                    'content_markdown' => "- `if (condition) { ... } else { ... }` chooses one path based on true/false logic.\n- Always compare equality with `===`, never `=`.\n- Test boundary values like `69`, `70`, and `71` to catch off-by-one bugs early.",
                ],
            ]
        );

        // Enforce prerequisite progression cleanly (no cycles!)
        $lesson2->prerequisites()->sync([$lesson1->id]);
        $lesson3Optional->prerequisites()->sync([$lesson1->id]);
        $lesson4->prerequisites()->sync([$lesson2->id]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $steps
     */
    private function upsertLesson(Module $module, array $attributes, array $steps): Lesson
    {
        $lesson = Lesson::query()->updateOrCreate(
            ['slug' => $attributes['slug']],
            array_merge($attributes, [
                'module_id' => $module->id,
                'is_published' => true,
            ])
        );

        foreach ($steps as $step) {
            LessonContent::query()->updateOrCreate(
                [
                    'lesson_id' => $lesson->id,
                    'step_number' => $step['step_number'],
                ],
                [
                    'step_type' => $step['step_type'],
                    'heading' => $step['heading'],
                    'content_markdown' => $step['content_markdown'],
                    'code_snippet' => $step['code_snippet'] ?? null,
                    'code_language' => $step['code_language'] ?? null,
                    'line_explanations' => $step['line_explanations'] ?? null,
                    'expected_output' => $step['expected_output'] ?? null,
                ]
            );
        }

        return $lesson;
    }
}
