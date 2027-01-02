<?php

declare(strict_types=1);

namespace App\Services\Learning;

use App\Enums\LessonStepType;

class OfficialLessonBuilder
{
    /**
     * Build all 12 structured LessonContent steps for an official-repo roadmap topic.
     *
     * @param  array{
     *     slug: string,
     *     title: string,
     *     source_repo: string,
     *     source_file: string,
     *     core: string,
     *     must_know: string,
     *     should_know: string,
     *     advanced: string,
     *     lang: string,
     *     code: string,
     *     checkpoint: string
     * }  $topic
     * @return list<array{
     *     step_number: int,
     *     step_type: LessonStepType,
     *     heading: string,
     *     content_markdown: string,
     *     code_snippet: ?string,
     *     code_language: ?string,
     *     line_explanations: ?array<int, array<string, string>>,
     *     expected_output: ?string
     * }>
     */
    public function buildTwelveSteps(string $pathName, string $moduleTitle, array $topic): array
    {
        $title = $topic['title'];
        $core = $topic['core'];
        $mustKnow = $topic['must_know'];
        $shouldKnow = $topic['should_know'];
        $advanced = $topic['advanced'];
        $repo = $topic['source_repo'];
        $file = $topic['source_file'];
        $lang = $topic['lang'];
        $code = $topic['code'];
        $checkpoint = $topic['checkpoint'];

        $sourceBadge = "Learned from **{$repo}** (`{$file}`) inside **{$pathName}** → *{$moduleTitle}*.";

        return [
            [
                'step_number' => 1,
                'step_type' => LessonStepType::Concept,
                'heading' => $title,
                'content_markdown' => implode("\n\n", [
                    $core,
                    implode("\n", [
                        '### Learning Priority Tiers',
                        "- **[MUST KNOW]** {$mustKnow}",
                        "- **[SHOULD KNOW]** {$shouldKnow}",
                        "- **[ADVANCED]** {$advanced}",
                    ]),
                    "> {$sourceBadge}",
                ]),
                'code_snippet' => null,
                'code_language' => null,
                'line_explanations' => null,
                'expected_output' => null,
            ],
            [
                'step_number' => 2,
                'step_type' => LessonStepType::WhyItExists,
                'heading' => "Why Engineers Use {$title}",
                'content_markdown' => implode("\n\n", [
                    "In production **{$pathName}** systems, skipping or misunderstanding **{$title}** leads to fragile code, confusing bugs, and expensive rework when real users rely on your app.",
                    "**Core problem solved:** {$core}",
                    "Teams follow the official patterns in `{$repo}` because they have already been battle-tested across thousands of real-world deployments, security reviews, and performance audits.",
                ]),
                'code_snippet' => null,
                'code_language' => null,
                'line_explanations' => null,
                'expected_output' => null,
            ],
            [
                'step_number' => 3,
                'step_type' => LessonStepType::Analogy,
                'heading' => 'Real-World Analogy',
                'content_markdown' => $this->buildAnalogy($repo, $title, $moduleTitle),
                'code_snippet' => null,
                'code_language' => null,
                'line_explanations' => null,
                'expected_output' => null,
            ],
            [
                'step_number' => 4,
                'step_type' => LessonStepType::SimpleExample,
                'heading' => 'Minimal Working Example',
                'content_markdown' => "Start with the smallest realistic snippet for **{$title}** (written in `{$lang}` so you can focus strictly on the core mechanism before adding extra boilerplate):",
                'code_snippet' => $code,
                'code_language' => $lang,
                'line_explanations' => null,
                'expected_output' => null,
            ],
            [
                'step_number' => 5,
                'step_type' => LessonStepType::LineByLine,
                'heading' => 'Line-by-Line Breakdown',
                'content_markdown' => 'Inspect every key line below — focus on **what** it does, **why** it is written that way, and **what breaks** if you remove or change it:',
                'code_snippet' => $code,
                'code_language' => $lang,
                'line_explanations' => $this->buildLineExplanations($code, $lang, $title),
                'expected_output' => null,
            ],
            [
                'step_number' => 6,
                'step_type' => LessonStepType::ExpectedOutput,
                'heading' => 'Expected Output & Runtime Behavior',
                'content_markdown' => "When this pattern runs cleanly in **{$pathName}**, observe how the runtime or architecture behaves:",
                'code_snippet' => null,
                'code_language' => null,
                'line_explanations' => null,
                'expected_output' => $this->buildExpectedOutput($lang, $title, $repo),
            ],
            [
                'step_number' => 7,
                'step_type' => LessonStepType::CommonMistakes,
                'heading' => 'Common Mistakes & How to Fix Them',
                'content_markdown' => implode("\n\n", [
                    "1. **Skipping the core guardrail:** Neglecting *{$mustKnow}* often causes silent failures or hard-to-trace bugs during deployment.",
                    "2. **Overlooking edge cases:** {$shouldKnow}",
                    "3. **Premature complexity:** Jumping straight to *{$advanced}* before verifying the simple baseline works with an automated test.",
                    '**How to recover quickly:** Reproduce the issue with the smallest input possible, read the exact error message or stack trace, and compare your code line by line against Step 4.',
                ]),
                'code_snippet' => null,
                'code_language' => null,
                'line_explanations' => null,
                'expected_output' => null,
            ],
            [
                'step_number' => 8,
                'step_type' => LessonStepType::GuidedPractice,
                'heading' => 'Guided Practice (Progressive Hints)',
                'content_markdown' => implode("\n\n", [
                    "**Task:** Adapt the example from Step 4 for a realistic **Xirluxxkodo** scenario (for example, tracking learner lessons, XP, or study progress) using **{$title}**.",
                    '**Hint 1:** Start by writing down the exact input and expected output before editing any code.',
                    "**Hint 2:** Double-check that your implementation covers the must-know rule: *{$mustKnow}*",
                    '**Hint 3:** Verify one happy-path input **and** one invalid/edge-case input (such as missing data, duplicate request, or unauthorized user).',
                ]),
                'code_snippet' => null,
                'code_language' => null,
                'line_explanations' => null,
                'expected_output' => null,
            ],
            [
                'step_number' => 9,
                'step_type' => LessonStepType::IndependentPractice,
                'heading' => 'Try It Yourself',
                'content_markdown' => implode("\n\n", [
                    "Without looking back at Step 4, implement a tiny standalone snippet demonstrating **{$title}** inside your local **{$pathName}** project or scratch file.",
                    "- Change the names and sample data so it solves **your own** feature (e.g., bookmarks, tasks, products, or quiz scores).\n- Deliberately break one line to observe the error message — then fix it yourself.\n- Explain out loud (or in the Quick Notes panel on the right) why your final code works.",
                ]),
                'code_snippet' => null,
                'code_language' => null,
                'line_explanations' => null,
                'expected_output' => null,
            ],
            [
                'step_number' => 10,
                'step_type' => LessonStepType::KnowledgeCheck,
                'heading' => 'Check Your Understanding & Mastery Rubric',
                'content_markdown' => implode("\n\n", [
                    "**Question 1 (Core Checkpoint):** {$checkpoint}",
                    "**Question 2 (Engineering Reasoning):** What real failure happens in *{$moduleTitle}* if a team ignores **{$title}**?",
                    "**Question 3 (Production Trade-Off):** When would you keep your design simple instead of reaching for *{$advanced}*?",
                    implode("\n", [
                        '### Mastery Grading Rubric',
                        '- **90–100% (Mastered):** You can explain and apply it cleanly from memory — advance to the next lesson.',
                        '- **80–89% (Good):** Solid grasp — do a quick review and advance.',
                        '- **70–79% (Partial):** Re-try Step 8 & Step 9 before moving ahead.',
                        '- **Below 70% (Re-teach):** Ask the **AI Tutor** (right panel) for a simpler analogy before advancing.',
                    ]),
                ]),
                'code_snippet' => null,
                'code_language' => null,
                'line_explanations' => null,
                'expected_output' => null,
            ],
            [
                'step_number' => 11,
                'step_type' => LessonStepType::PracticalApplication,
                'heading' => 'How This Works in Real Production Systems',
                'content_markdown' => implode("\n\n", [
                    "In production **{$pathName}** applications, **{$title}** powers real workflows such as authentication, REST/JSON APIs, dashboards, data validation, and reliable scaling.",
                    "**Advanced production lens:** {$advanced}",
                    "**Source alignment:** This lesson distills practical concepts straight from **`{$repo}`** (`{$file}`) into Xirluxxkodo’s step-by-step learning flow so you never have to guess where to read next.",
                ]),
                'code_snippet' => null,
                'code_language' => null,
                'line_explanations' => null,
                'expected_output' => null,
            ],
            [
                'step_number' => 12,
                'step_type' => LessonStepType::Review,
                'heading' => 'Key Takeaways & Next Step',
                'content_markdown' => implode("\n\n", [
                    'Before clicking **Complete Lesson**, verify you remember these three anchors:',
                    implode("\n", [
                        "- **Core idea:** {$core}",
                        "- **Must know:** {$mustKnow}",
                        "- **Should know:** {$shouldKnow}",
                    ]),
                    'When ready, mark this lesson complete to earn XP and unlock the next required lesson in your roadmap.',
                ]),
                'code_snippet' => null,
                'code_language' => null,
                'line_explanations' => null,
                'expected_output' => null,
            ],
        ];
    }

    private function buildAnalogy(string $repo, string $title, string $moduleTitle): string
    {
        return match (true) {
            str_contains($repo, 'system-design') => "Think of **{$title}** like running a busy city coffee shop chain: one barista handles a quiet morning (a simple monolith), but once lines wrap around the block you add a queue ticket board, pre-made popular drinks (cache), and extra branches (horizontal scaling) so customers stay happy.",
            str_contains($repo, 'react-native') => "Think of **{$title}** like translating one script into two live stage plays (iOS and Android): you write the scene directions once in React, and native stagehands render genuine platform buttons, lists, and animations for each audience.",
            str_contains($repo, 'react.dev') => "Think of **{$title}** like a smart scoreboard: you never repaint each digit by hand with a brush — you update the underlying score data, and React automatically updates only the exact numbers that changed.",
            str_contains($repo, 'next.js') => "Think of **{$title}** like a well-organized restaurant: the kitchen (Server Components) prepares heavy ingredients safely behind closed doors, while the dining table (Client Components) handles only quick interactive touches like ringing the bell or choosing condiments.",
            str_contains($repo, 'expressjs') || str_contains($repo, 'node') => "Think of **{$title}** like an airport security & boarding line: every passenger (HTTP request) passes through ordered checkpoints (middleware) before reaching the gate (route handler) without blocking everyone else in the terminal.",
            str_contains($repo, 'nestjs') => "Think of **{$title}** like a structured corporate building: each department (Module) keeps its own team (Providers), reception desk (Controller), and security badge check (Guard) so new floors can be added without chaos.",
            str_contains($repo, 'AspNetCore') => "Think of **{$title}** like an air-traffic control tower: every incoming flight (HTTP request) follows typed flight plans (DTOs), verified clearances (policies), and disciplined lane assignments (DI lifetimes) so traffic stays fast and safe.",
            str_contains($repo, 'spring-boot') => "Think of **{$title}** like a modular Lego factory: starter kits snap together pre-wired components automatically, while explicit safety gates (SecurityFilterChain & migrations) keep every shipped product predictable.",
            default => "Think of **{$title}** in *{$moduleTitle}* like a clean workshop blueprint: every tool has one clear job, making it easy to build, inspect, and safely change one piece without breaking the entire machine.",
        };
    }

    /**
     * @return list<array<string, string>>
     */
    private function buildLineExplanations(string $code, string $lang, string $title): array
    {
        $rawLines = preg_split('/\r\n|\r|\n/', trim($code)) ?: [];
        $explanations = [];

        foreach ($rawLines as $index => $rawLine) {
            $trimmed = trim($rawLine);
            if ($trimmed === '' || $trimmed === '<?php' || $trimmed === '{' || $trimmed === '}' || $trimmed === ');') {
                continue;
            }

            $lineLabel = 'Line '.($index + 1).': '.mb_strimwidth($trimmed, 0, 72, '...');

            [$what, $why, $ifRemoved, $ifChanged] = $this->describeLine($trimmed, $lang, $title);

            $explanations[] = [
                'line' => $lineLabel,
                'what' => $what,
                'why' => $why,
                'if_removed' => $ifRemoved,
                'if_changed' => $ifChanged,
            ];

            if (count($explanations) >= 6) {
                break;
            }
        }

        if ($explanations === []) {
            $explanations[] = [
                'line' => 'Core snippet',
                'what' => "Demonstrates the minimal shape of {$title} in {$lang}.",
                'why' => 'Keeping the first example small lets you verify behavior before scaling up.',
                'if_removed' => 'The core behavior demonstrated by this lesson would not execute.',
                'if_changed' => 'Changing inputs, routes, or constraints changes the resulting output or HTTP status.',
            ];
        }

        return $explanations;
    }

    /**
     * @return array{0: string, 1: string, 2: string, 3: string}
     */
    private function describeLine(string $line, string $lang, string $title): array
    {
        if (str_starts_with($line, '//') || str_starts_with($line, '--') || str_starts_with($line, '#')) {
            return [
                'Adds a human-readable comment explaining intent.',
                'Clarifies context for future teammates and learners without changing runtime execution.',
                'Runtime behavior stays identical, though intent becomes less obvious.',
                'Updating comments accurately keeps docs aligned with the code.',
            ];
        }

        if (str_starts_with($line, 'import ') || str_starts_with($line, 'use ')) {
            return [
                'Imports the required class, hook, or module needed for this snippet.',
                'Makes dependencies explicit at the top of the file so readers know what external tools are used.',
                'The code fails with an undefined symbol/reference error.',
                'Importing the wrong namespace or module path breaks compilation or autoloading.',
            ];
        }

        if (preg_match('/^(return|echo|Console\.WriteLine|console\.log)/i', $line) === 1) {
            return [
                'Produces the output or return value from this operation.',
                'Exposes a clear, verifiable result so callers and users see what happened.',
                'No value or output is emitted, making the step appear silent or incomplete.',
                'Changing the expression changes the exact output, payload, or rendered UI.',
            ];
        }

        if (preg_match('/^(SELECT|BEGIN|COMMIT|CREATE|EXPLAIN|INSERT|UPDATE|DELETE)\b/i', $line) === 1) {
            return [
                "Executes a relational database step as part of {$title}.",
                'Delegating filtering, locking, and constraints to PostgreSQL keeps data fast and consistent.',
                'The query either fails to execute or loses its transactional/index guarantee.',
                'Modifying WHERE clauses, indexes, or column lists directly affects accuracy and query speed.',
            ];
        }

        if (preg_match('/(->|=>|MapGet|MapPost|@Get|@Post|@Module|@Injectable|Route::|app\.(get|use|set|disable))/i', $line) === 1) {
            return [
                "Configures the framework wiring, route, or dependency contract for {$title}.",
                "Keeps {$lang} architecture explicit, readable, and easy to test in isolation.",
                'That route, middleware, or binding is never registered and requests will miss or fail.',
                'Adjusting the path, order, or handler signature alters how incoming requests are processed.',
            ];
        }

        return [
            "Implements a core step of {$title} using clean {$lang} syntax.",
            'Expresses the rule concisely so teammates can scan, review, and maintain it safely.',
            'The snippet loses part of its required state, safety guard, or output.',
            'Altering values, types, or conditions changes the runtime result — test both normal and edge inputs.',
        ];
    }

    private function buildExpectedOutput(string $lang, string $title, string $repo): string
    {
        return match ($lang) {
            'sql' => "PostgreSQL query executes cleanly with parameterized/indexed plan.\nVerify rows returned or transaction COMMIT succeeds without constraint violations.",
            'bash' => "Exit code: 0 (success)\nCommand completes cleanly — verify expected artifacts/health status before continuing.",
            'yaml', 'json' => "Configuration parses with zero syntax errors.\nValues bind cleanly when the application starts under the target environment.",
            'text' => "Architecture/workflow trace for: {$title}\nConfirm clear request flow, single source of truth, and failure/edge-case handling (aligned with {$repo}).",
            default => "Runs cleanly without syntax, type, or runtime errors.\n{$title} produces the expected UI, JSON response, or state transition.",
        };
    }
}
