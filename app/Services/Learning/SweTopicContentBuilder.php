<?php

declare(strict_types=1);

namespace App\Services\Learning;

use App\Enums\LessonStepType;

class SweTopicContentBuilder
{
    /**
     * Build structured LessonContent step arrays for an Essential SWE Fundamentals topic.
     * Includes MUST KNOW / SHOULD KNOW / ADVANCED tiers, the 6 Core Questions,
     * practical examples (PHP, JS, Laravel, React, PostgreSQL where appropriate), and a checkpoint.
     *
     * @param  array{
     *     title: string,
     *     core: string,
     *     must_know?: string,
     *     should_know?: string,
     *     advanced?: string,
     *     system?: string,
     *     tradeoffs?: string,
     *     code?: string,
     *     lang?: string,
     *     checkpoint?: string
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
    public function buildSteps(string $moduleTitle, array $topic): array
    {
        $title = $topic['title'];
        $core = $topic['core'];
        $mustKnow = $topic['must_know'] ?? "Core mechanics and everyday usage of {$title}: {$core}";
        $shouldKnow = $topic['should_know'] ?? "Common edge cases, clean patterns, and debugging techniques when applying {$title} inside {$moduleTitle}.";
        $advanced = $topic['advanced'] ?? "Production scaling, failure modes, and architectural trade-offs for {$title} in high-traffic systems.";
        $system = $topic['system'] ?? 'Authentication, e-commerce checkouts, inventory ledgers, booking reservations, REST APIs, and internal management systems';
        $tradeoffs = $topic['tradeoffs'] ?? 'Balances clarity, maintainability, latency, memory footprint, and operational complexity depending on project scale.';
        $code = $topic['code'] ?? $this->defaultExampleCode($moduleTitle, $title);
        $lang = $topic['lang'] ?? $this->defaultLanguage($moduleTitle);
        $checkpoint = $topic['checkpoint'] ?? "In 2–3 sentences, explain **WHAT** {$title} does, **WHY** engineers rely on it in production, and one **TRADE-OFF** to watch for.";

        $priorityMarkdown = implode("\n", [
            '- **[MUST KNOW]** '.$mustKnow,
            '- **[SHOULD KNOW]** '.$shouldKnow,
            '- **[ADVANCED]** '.$advanced,
        ]);

        $sixQuestionsMarkdown = implode("\n\n", [
            "**1. WHAT is it?**\n{$core}",
            "**2. WHY do engineers need it?**\nWithout a solid grasp of {$title}, production codebases accumulate hidden bugs, tight coupling, and costly rework.",
            "**3. HOW does it work?**\nBreak {$title} into explicit inputs, state transitions, invariants, and verifiable outputs before writing code.",
            "**4. WHEN to use vs. avoid it?**\nUse {$title} whenever its core guarantee solves a real constraint; avoid premature complexity when a simpler direct approach suffices.",
            "**5. WHERE is it used in real systems?**\n{$system}.",
            "**6. TRADE-OFFS:**\n{$tradeoffs}",
        ]);

        $rubricMarkdown = implode("\n", [
            '- **90–100% (Mastered):** Excellent understanding — advance to the next topic.',
            '- **80–89% (Good):** Solid understanding — brief review, ready to advance.',
            '- **70–79% (Partial):** Additional focused practice required before mastering.',
            '- **Below 70% (Re-teach):** Weak concepts are tracked and must be re-taught before auto-advancing.',
        ]);

        return [
            [
                'step_number' => 1,
                'step_type' => LessonStepType::Concept,
                'heading' => "Priority Tiers & Core Idea — {$title}",
                'content_markdown' => $priorityMarkdown,
                'code_snippet' => null,
                'code_language' => null,
                'line_explanations' => null,
                'expected_output' => null,
            ],
            [
                'step_number' => 2,
                'step_type' => LessonStepType::WhyItExists,
                'heading' => '6 Core Engineering Questions (WHAT / WHY / HOW / WHEN / WHERE / TRADE-OFFS)',
                'content_markdown' => $sixQuestionsMarkdown,
                'code_snippet' => null,
                'code_language' => null,
                'line_explanations' => null,
                'expected_output' => null,
            ],
            [
                'step_number' => 3,
                'step_type' => LessonStepType::SimpleExample,
                'heading' => 'Practical Engineering Example',
                'content_markdown' => "Examine how **{$title}** appears in real-world engineering code (PHP, JavaScript, Laravel, React, or PostgreSQL):",
                'code_snippet' => $code,
                'code_language' => $lang,
                'line_explanations' => null,
                'expected_output' => null,
            ],
            [
                'step_number' => 4,
                'step_type' => LessonStepType::KnowledgeCheck,
                'heading' => 'Topic Checkpoint & Mastery Rubric',
                'content_markdown' => "**Checkpoint Task:** {$checkpoint}\n\n**Mastery Grading Rubric:**\n{$rubricMarkdown}",
                'code_snippet' => null,
                'code_language' => null,
                'line_explanations' => null,
                'expected_output' => null,
            ],
        ];
    }

    private function defaultLanguage(string $moduleTitle): string
    {
        $lower = strtolower($moduleTitle);

        return match (true) {
            str_contains($lower, 'database') => 'sql',
            str_contains($lower, 'version control') || str_contains($lower, 'operating system') || str_contains($lower, 'devops') => 'bash',
            str_contains($lower, 'data structure') || str_contains($lower, 'networking') || str_contains($lower, 'ai-assisted') => 'javascript',
            default => 'php',
        };
    }

    private function defaultExampleCode(string $moduleTitle, string $title): string
    {
        $lang = $this->defaultLanguage($moduleTitle);

        return match ($lang) {
            'sql' => "-- Practical PostgreSQL example for: {$title}\nEXPLAIN ANALYZE\nSELECT id, status, total_cents\nFROM orders\nWHERE user_id = 42 AND status = 'paid'\nORDER BY created_at DESC\nLIMIT 20;",
            'bash' => "# Practical engineering workflow for: {$title}\ngit status --short\nphp artisan test --compact",
            'javascript' => "// Practical JavaScript / React example for: {$title}\nexport function processItems(items) {\n  return items.filter((item) => item.active).map((item) => item.id);\n}",
            default => "<?php\n\n// Practical PHP / Laravel example for: {$title}\nfinal class ExampleService\n{\n    public function execute(string \$input): string\n    {\n        return trim(\$input);\n    }\n}",
        };
    }
}
