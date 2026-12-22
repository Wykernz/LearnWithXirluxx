<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\LessonStepType;
use App\Models\Lesson;
use App\Models\LessonContent;
use App\Models\Module;
use Illuminate\Database\Seeder;

class StarterPathsCurriculumSeeder extends Seeder
{
    public function run(): void
    {
        $starters = [
            [
                'module_slug' => 'java-getting-started',
                'slug' => 'java-first-program',
                'title' => 'Your First Java Program & How the JVM Runs It',
                'summary' => 'Write your first Java class and understand how Java compiles and prints output safely.',
                'objectives' => [
                    'Understand why Java code lives inside a class and a main method',
                    'Print text to the console with System.out.println',
                    'Spot missing semicolons and mismatched braces',
                ],
                'minutes' => 15,
                'language' => 'java',
                'code' => "public class Welcome {\n    public static void main(String[] args) {\n        System.out.println(\"Welcome to Java on Xirluxxkodo!\");\n    }\n}",
                'output' => 'Welcome to Java on Xirluxxkodo!',
                'concept' => 'Java is a strongly-typed language where every piece of code is organized inside a **class**. When you run a Java program, Java looks for the `main` method as the starting door.',
                'why' => 'Java checks your types before your program even runs, catching many bugs early—making it a favorite for banking, enterprise, and Spring Boot backend systems.',
                'analogy' => 'Think of a `class` as a labeled folder and `main` as the sticky note on top that says "Start reading here."',
                'lines' => [
                    [
                        'line' => 'Line 1: public class Welcome {',
                        'what' => 'Declares a class named Welcome.',
                        'why' => 'In Java, the file name (Welcome.java) matches the public class name.',
                        'if_removed' => 'Java refuses to compile because methods cannot exist outside a class.',
                        'if_changed' => 'Renaming Welcome requires renaming the file to match.',
                    ],
                    [
                        'line' => 'Line 2: public static void main(String[] args) {',
                        'what' => 'Defines the exact entry point where Java starts running.',
                        'why' => 'The JVM always searches for this exact signature to begin execution.',
                        'if_removed' => 'The class compiles, but Java cannot run it directly.',
                        'if_changed' => 'Changing main to start causes a "Main method not found" error.',
                    ],
                    [
                        'line' => 'Line 3: System.out.println("Welcome to Java on Xirluxxkodo!");',
                        'what' => 'Prints the message and moves to a new line.',
                        'why' => 'println stands for "print line".',
                        'if_removed' => 'The program runs and finishes with no output.',
                        'if_changed' => 'Changing the text inside quotes changes what appears on screen.',
                    ],
                ],
                'mistakes' => "- Forgetting the semicolon `;` at the end of `System.out.println(...)`.\n- Typing `system` with a lowercase `s`—Java is case-sensitive (`System` must be capitalized).",
                'practical' => 'Every Spring Boot application begins in a `main` method that boots the Spring container and starts your web server.',
            ],
            [
                'module_slug' => 'web-html-css-js-start',
                'slug' => 'js-next-html-first-page',
                'title' => 'How HTML, CSS & JavaScript Work Together',
                'summary' => 'Understand the three building blocks of the web and write your very first interactive HTML + JavaScript snippet.',
                'objectives' => [
                    'Distinguish the roles of HTML (structure), CSS (style), and JavaScript (behavior)',
                    'Read a minimal HTML document with a script tag',
                    'Log output to the browser console using console.log',
                ],
                'minutes' => 15,
                'language' => 'html',
                'code' => "<h1>Welcome to Xirluxxkodo</h1>\n<script>\n  const learner = \"Alex\";\n  console.log(\"Hello, \" + learner + \"!\");\n</script>",
                'output' => 'Hello, Alex!',
                'concept' => 'Every web page you open in a browser is built from three layers: **HTML** defines the content and structure, **CSS** controls colors and layout, and **JavaScript** makes the page interactive.',
                'why' => 'Before learning React or Next.js, you need to understand the browser foundation they generate underneath.',
                'analogy' => 'Think of a house: **HTML** is the walls and rooms, **CSS** is the paint and furniture, and **JavaScript** is the electricity and light switches.',
                'lines' => [
                    [
                        'line' => 'Line 1: <h1>Welcome to Xirluxxkodo</h1>',
                        'what' => 'Displays a top-level heading on the web page.',
                        'why' => 'Semantic headings help both readers and screen readers understand page structure.',
                        'if_removed' => 'The page has no visible heading, though the script still runs.',
                        'if_changed' => 'Using <p> instead renders normal paragraph text instead of a large heading.',
                    ],
                    [
                        'line' => 'Line 3: const learner = "Alex";',
                        'what' => 'Creates a constant variable holding the string "Alex".',
                        'why' => 'Modern JavaScript prefers const when a variable does not need to be reassigned.',
                        'if_removed' => 'Line 4 throws ReferenceError: learner is not defined.',
                        'if_changed' => 'Changing "Alex" updates the greeting printed to the console.',
                    ],
                    [
                        'line' => 'Line 4: console.log("Hello, " + learner + "!");',
                        'what' => 'Prints the combined greeting in the browser developer console.',
                        'why' => 'Developers use console.log constantly to inspect values while building apps.',
                        'if_removed' => 'Nothing is logged to the developer console.',
                        'if_changed' => 'Replacing + with a template literal `Hello, ${learner}!` produces the same result.',
                    ],
                ],
                'mistakes' => "- Forgetting a closing tag like `</h1>` or `</script>`.\n- Confusing `const` (cannot be reassigned) with `let` (can be reassigned).",
                'practical' => 'React and Next.js components are JavaScript/TypeScript functions that return HTML-like markup (JSX) styled with CSS.',
            ],
            [
                'module_slug' => 'node-web-js-start',
                'slug' => 'js-nest-variables-node',
                'title' => 'Running JavaScript on the Server with Node.js',
                'summary' => 'Learn what Node.js is and run your first server-side JavaScript script outside the browser.',
                'objectives' => [
                    'Explain the difference between browser JavaScript and Node.js',
                    'Declare variables with const and let',
                    'Run a Node.js script and read terminal output',
                ],
                'minutes' => 15,
                'language' => 'javascript',
                'code' => "const framework = \"NestJS\";\nlet completedLessons = 1;\n\nconsole.log(`Learning \${framework} — Lesson \${completedLessons}`);",
                'output' => 'Learning NestJS — Lesson 1',
                'concept' => '**Node.js** lets you run JavaScript directly on a server or your laptop terminal instead of inside a web browser. NestJS is a backend framework built on top of Node.js and TypeScript.',
                'why' => 'Running JavaScript on the server lets you read databases, enforce security rules, and build REST APIs using one language across backend and frontend.',
                'analogy' => 'If browser JavaScript is a chef cooking at a food truck window, **Node.js** is the full commercial kitchen in the back.',
                'lines' => [
                    [
                        'line' => 'Line 1: const framework = "NestJS";',
                        'what' => 'Stores "NestJS" in a variable that will not be reassigned.',
                        'why' => 'Using const prevents accidental overwrites.',
                        'if_removed' => 'Line 4 throws ReferenceError: framework is not defined.',
                        'if_changed' => 'Trying to reassign framework = "Other" throws a TypeError.',
                    ],
                    [
                        'line' => 'Line 2: let completedLessons = 1;',
                        'what' => 'Stores the number 1 in a variable that can change later.',
                        'why' => 'Use let when you expect a counter or value to grow over time.',
                        'if_removed' => 'Line 4 fails because completedLessons does not exist.',
                        'if_changed' => 'Changing 1 to 2 prints "Lesson 2".',
                    ],
                    [
                        'line' => 'Line 4: console.log(`Learning ${framework} — Lesson ${completedLessons}`);',
                        'what' => 'Uses backticks (`) to insert variables cleanly into a sentence and prints it.',
                        'why' => 'Template literals are easier to read than chaining many + signs.',
                        'if_removed' => 'The script runs silently with no output.',
                        'if_changed' => 'Using regular quotes ("...") instead of backticks prints ${framework} literally.',
                    ],
                ],
                'mistakes' => "- Using regular quotes `\"...\"` instead of backticks `` `...` `` with `\${variable}`.\n- Trying to reassign a `const` variable.",
                'practical' => 'NestJS services and controllers run inside Node.js and rely on `const`, `let`, and TypeScript types on every single file.',
            ],
        ];

        foreach ($starters as $item) {
            $module = Module::query()->where('slug', $item['module_slug'])->first();

            if (! $module) {
                continue;
            }

            $lesson = Lesson::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'module_id' => $module->id,
                    'title' => $item['title'],
                    'summary' => $item['summary'],
                    'learning_objectives' => $item['objectives'],
                    'estimated_minutes' => $item['minutes'],
                    'is_required' => true,
                    'sort_order' => 1,
                    'is_published' => true,
                ]
            );

            $steps = [
                [1, LessonStepType::Concept, 'Concept Explained Simply', $item['concept'], null, null, null, null],
                [2, LessonStepType::WhyItExists, 'Why It Exists', $item['why'], null, null, null, null],
                [3, LessonStepType::Analogy, 'Real-World Analogy', $item['analogy'], null, null, null, null],
                [4, LessonStepType::SimpleExample, 'Simple Working Example', 'Study this minimal example carefully:', $item['code'], $item['language'], null, null],
                [5, LessonStepType::LineByLine, 'Line-by-Line Breakdown', 'Inspect what every line does and what happens if you change it:', $item['code'], $item['language'], $item['lines'], null],
                [6, LessonStepType::ExpectedOutput, 'Expected Output', 'Running the example produces:', null, null, null, $item['output']],
                [7, LessonStepType::CommonMistakes, 'Common Beginner Mistakes', $item['mistakes'], null, null, null, null],
                [8, LessonStepType::GuidedPractice, 'Guided Practice', 'Try modifying the message inside the quotes to print your own name. Keep all punctuation and matching brackets intact.', null, null, null, null],
                [9, LessonStepType::IndependentPractice, 'Try It Yourself', 'Without looking back at Step 4, write the example from memory on paper or in your local editor, then compare line by line.', null, null, null, null],
                [10, LessonStepType::KnowledgeCheck, 'Check Your Understanding', 'Can you explain in one sentence what each line in Step 4 does and what breaks if you remove it?', null, null, null, null],
                [11, LessonStepType::PracticalApplication, 'How This Is Used in Real Apps', $item['practical'], null, null, null, null],
                [12, LessonStepType::Review, 'Summary & Next Steps', 'You have completed your first structured 12-step lesson on this path. Mark it complete to record your progress—and come back anytime in Review Mode.', null, null, null, null],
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
        }
    }
}
