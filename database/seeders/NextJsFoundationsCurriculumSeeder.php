<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\LessonStepType;
use App\Models\Lesson;
use App\Models\LessonContent;
use App\Models\Module;
use Illuminate\Database\Seeder;

class NextJsFoundationsCurriculumSeeder extends Seeder
{
    public function run(): void
    {
        $starterLesson = Lesson::query()->where('slug', 'js-next-html-first-page')->first();

        $modules = [
            2 => Module::query()->where('slug', 'js-fundamentals-dom')->firstOrFail(),
            3 => Module::query()->where('slug', 'js-async-typescript')->firstOrFail(),
            4 => Module::query()->where('slug', 'react-components-hooks')->firstOrFail(),
        ];

        $lessons = [
            // LEVEL 2 — JavaScript Fundamentals, DOM & ES6+
            [
                'stage' => 2,
                'slug' => 'js-next-functions-arrays-dom',
                'title' => 'ES6+ Functions, Arrays & DOM Events',
                'summary' => 'Use arrow functions, array map/filter, and DOM event listeners to make web pages respond to user clicks.',
                'objectives' => [
                    'Write arrow functions and transform arrays with map() and filter()',
                    'Attach a click event listener to a DOM element safely',
                    'Avoid mutating original arrays unintentionally',
                ],
                'minutes' => 20,
                'sort_order' => 1,
                'concept' => 'Modern JavaScript (ES6+) gives you **arrow functions** (`=>`), **`const`/`let`**, and array helpers like **`.filter()`** and **`.map()`** so you can transform data cleanly and update the browser **DOM** when users interact.',
                'why' => 'React and Next.js components are built almost entirely from arrow functions, `.map()` lists, and event handlers. Mastering them now makes React feel natural.',
                'analogy' => 'Think of `.filter()` as a coffee strainer that keeps only matching items, and `.map()` as an assembly line that reshapes each item into a new form without breaking the original.',
                'code' => "const scores = [40, 85, 92, 60];\nconst passed = scores.filter((score) => score >= 75);\nconst labels = passed.map((score) => `Passed: \${score}%`);\n\nconsole.log(labels);",
                'language' => 'javascript',
                'lines' => [
                    ['line' => 'const scores = [40, 85, 92, 60];', 'what' => 'Declares an array of numeric scores.', 'why' => 'const prevents accidentally reassigning scores to another value.', 'if_removed' => 'Line 2 throws ReferenceError: scores is not defined.', 'if_changed' => 'Adding 100 includes it in the passed array.'],
                    ['line' => 'const passed = scores.filter((score) => score >= 75);', 'what' => 'Creates a new array keeping only scores of 75 or higher.', 'why' => 'filter() never mutates the original scores array.', 'if_removed' => 'labels has no filtered data to map.', 'if_changed' => 'Changing >= 75 to > 90 keeps only [92].'],
                    ['line' => 'const labels = passed.map((score) => `Passed: ${score}%`);', 'what' => 'Turns each passing number into a readable badge string.', 'why' => 'React uses this exact .map() pattern to render lists of UI cards.', 'if_removed' => 'console.log(labels) throws ReferenceError.', 'if_changed' => 'Using regular quotes instead of backticks prints ${score} literally.'],
                ],
                'output' => '["Passed: 85%", "Passed: 92%"]',
                'mistakes' => "- Forgetting `return` when using curly braces `{ }` in an arrow function.\n- Using `==` instead of strict `===` for comparisons.\n- Selecting a DOM element before checking it is not `null`.",
                'guided' => 'Change the threshold in `.filter()` from `75` to `60` and predict how many strings `labels` will contain.',
                'independent' => 'Write a `.map()` expression that converts `["html", "css", "js"]` to uppercase strings.',
                'check' => "- Does `.filter()` modify the original array or return a new one?\n- When do you need an explicit `return` inside an arrow function?",
                'practical' => 'Every list of lessons, products, or notifications in a Next.js page uses `.filter()` and `.map()`.',
                'review' => "- Prefer `const` by default and `let` only when reassigning.\n- Use `.filter()` and `.map()` to transform arrays immutably.\n- Always use strict `===` comparisons.",
            ],

            // LEVEL 3 — Asynchronous JavaScript & TypeScript
            [
                'stage' => 3,
                'slug' => 'js-next-async-await-typescript',
                'title' => 'Async/Await, Fetch & TypeScript Interfaces',
                'summary' => 'Fetch JSON data asynchronously without freezing the UI and catch type mismatches before runtime with TypeScript.',
                'objectives' => [
                    'Write an async function using await and try/catch error handling',
                    'Check response.ok before parsing JSON from fetch()',
                    'Define a TypeScript interface describing API response shapes',
                ],
                'minutes' => 24,
                'sort_order' => 1,
                'concept' => '**`async`/`await`** lets JavaScript wait for network requests cleanly without blocking clicks or animations. **TypeScript** adds static types (`interface`, `type`) so typos and wrong data shapes are caught in your editor before users ever see a crash.',
                'why' => 'Real web apps talk to APIs and databases constantly. Untyped JavaScript lets `undefined` slip through silently until production.',
                'analogy' => 'Think of `async`/`await` like ordering at a cafe with a buzzer: you keep chatting while the barista makes your drink, and handle the cup when it buzzes. TypeScript is the order checklist verifying you got a cup, not a fork.',
                'code' => "interface LessonSummary {\n  id: number;\n  title: string;\n}\n\nasync function loadLesson(url: string): Promise<LessonSummary> {\n  const response = await fetch(url);\n  if (!response.ok) {\n    throw new Error(`HTTP \${response.status}`);\n  }\n  return (await response.json()) as LessonSummary;\n}",
                'language' => 'typescript',
                'lines' => [
                    ['line' => 'interface LessonSummary { id: number; title: string; }', 'what' => 'Describes the exact fields expected from the API.', 'why' => 'Gives autocomplete and flags typos like lesson.titel immediately.', 'if_removed' => 'TypeScript cannot verify what properties the returned object has.', 'if_changed' => 'Adding isPublished: boolean requires every object of this type to include it.'],
                    ['line' => 'const response = await fetch(url);', 'what' => 'Pauses this async function until the HTTP response headers arrive.', 'why' => 'Keeps the browser responsive while waiting on the network.', 'if_removed' => 'response is undefined and the function cannot read data.', 'if_changed' => 'Forgetting await returns a Promise instead of a Response object.'],
                    ['line' => 'if (!response.ok) { throw new Error(...); }', 'what' => 'Explicitly catches 404 or 500 server responses.', 'why' => 'fetch() only rejects on network failure—not HTTP 404 or 500!', 'if_removed' => 'A 500 error page could be passed into response.json() and crash mysteriously.', 'if_changed' => 'Always wrap callers in try/catch to show friendly error states.'],
                ],
                'output' => 'Promise resolving to { id: 1, title: "How HTML, CSS & JavaScript Work Together" }',
                'mistakes' => "- Forgetting `await` before `fetch()` or `response.json()`.\n- Assuming `fetch()` automatically throws on HTTP `404` or `500`.\n- Using `any` everywhere in TypeScript, which disables type safety.",
                'guided' => 'Add an optional `estimatedMinutes?: number;` property to `LessonSummary`.',
                'independent' => 'Write a TypeScript `interface UserProfile` with `id: number`, `name: string`, and `isVerified: boolean`.',
                'check' => "- Why must you check `if (!response.ok)` after `await fetch(url)`?\n- What happens if you omit `await` before `response.json()`?",
                'practical' => 'Next.js Server Components and Route Handlers use `async`/`await` and TypeScript interfaces on almost every page.',
                'review' => "- Always check `response.ok` when using `fetch()`.\n- Wrap async network calls in `try/catch`.\n- Model API payloads with clear TypeScript interfaces instead of `any`.",
            ],

            // LEVEL 4 — React Fundamentals, State & Hooks
            [
                'stage' => 4,
                'slug' => 'js-next-react-components-hooks',
                'title' => 'React Components, Props & useState Hook',
                'summary' => 'Build reusable, type-safe React UI components that re-render automatically when state changes.',
                'objectives' => [
                    'Pass typed props into a reusable React component',
                    'Manage interactive UI state with useState()',
                    'Update state immutably without mutating existing variables directly',
                ],
                'minutes' => 24,
                'sort_order' => 1,
                'concept' => 'A **React component** is a function that receives **props** (read-only inputs) and returns JSX. When a component needs memory that changes over time—like a counter or search input—it uses the **`useState`** hook.',
                'why' => 'Instead of manually hunting DOM elements with `document.querySelector`, React re-renders only what changed whenever state updates.',
                'analogy' => 'Props are like arguments passed to a recipe; `useState` is the sticky note on the fridge that triggers a fresh plate whenever you update the number on it.',
                'code' => "'use client';\n\nimport { useState } from 'react';\n\ninterface CounterProps {\n  label: string;\n}\n\nexport function StreakCounter({ label }: CounterProps) {\n  const [days, setDays] = useState<number>(1);\n\n  return (\n    <button type=\"button\" onClick={() => setDays((prev) => prev + 1)}>\n      {label}: {days} days\n    </button>\n  );\n}",
                'language' => 'tsx',
                'lines' => [
                    ['line' => "'use client';", 'what' => 'Marks this component as a Client Component in Next.js App Router.', 'why' => 'Interactive hooks like useState and onClick run in the browser.', 'if_removed' => 'Next.js throws a build error because Server Components cannot call useState.', 'if_changed' => 'Keep static display components as Server Components without this directive.'],
                    ['line' => 'const [days, setDays] = useState<number>(1);', 'what' => 'Creates state initialized to 1 and a setter function setDays.', 'why' => 'Calling setDays tells React to re-render the component with the new value.', 'if_removed' => 'days is undefined and clicks cannot update the UI.', 'if_changed' => 'Mutating days++ directly will NOT re-render the screen.'],
                    ['line' => 'onClick={() => setDays((prev) => prev + 1)}', 'what' => 'Uses the functional updater to safely increment from the latest state.', 'why' => 'Prevents stale state bugs when users click rapidly.', 'if_removed' => 'Clicking the button does nothing.', 'if_changed' => 'Passing setDays(days + 1) directly without an arrow function would run immediately on render!'],
                ],
                'output' => 'Button displays "Streak: 1 days" -> clicking updates to "Streak: 2 days"',
                'mistakes' => "- Calling `onClick={setDays(days + 1)}` instead of passing a function `() => setDays(...)` (causes an infinite render loop!).\n- Forgetting `'use client';` at the top of a Next.js component that uses `useState`.\n- Mutating props or state arrays in place with `.push()` instead of creating a new array `[...items, newItem]`.",
                'guided' => 'Add a Reset button that sets `days` back to `0` using `onClick={() => setDays(0)}`.',
                'independent' => 'Create a `ToggleBadge` component with `useState(false)` that switches between `"Draft"` and `"Published"`.',
                'check' => "- What is the difference between props and state in React?\n- Why does `onClick={handleClick()}` cause a bug compared to `onClick={handleClick}`?",
                'practical' => 'Every interactive filter, modal, form, and quiz in Next.js relies on small focused Client Components with `useState`.',
                'review' => "- Props flow down and are read-only; state is local and updated via setters.\n- Use functional updaters `(prev) => prev + 1` when the next state depends on the previous value.\n- Add `'use client';` only to components that need browser interactivity.",
            ],
        ];

        $previousLesson = $starterLesson;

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
