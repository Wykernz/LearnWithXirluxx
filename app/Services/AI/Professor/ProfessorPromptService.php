<?php

declare(strict_types=1);

namespace App\Services\AI\Professor;

use App\Models\Lesson;
use App\Models\User;

class ProfessorPromptService
{
    public function __construct(
        private readonly LearnerStateSnapshotService $snapshotService,
        private readonly DsaTopicDetector $dsaDetector,
        private readonly AntiSpoilerPolicy $antiSpoilerPolicy,
    ) {}

    public function shouldUseProfessorMode(?Lesson $lesson): bool
    {
        if ($lesson === null) {
            return false;
        }

        $lesson->loadMissing('module.roadmapStage.learningPath');

        return $lesson->module?->roadmapStage?->learningPath?->slug === 'essential-swe-fundamentals';
    }

    /**
     * Build the hydrated internal system prompt for Xirluxx's AI Tutor.
     */
    public function buildSystemPrompt(User $user, ?Lesson $lesson, int $hintTier = 1, string $userPrompt = ''): string
    {
        $hydrated = $this->hydrateMasterPrompt($user, $lesson, $userPrompt);
        $tierDirective = $this->antiSpoilerPolicy->directiveForTier($hintTier);

        return $hydrated."\n\n### ACTIVE HINT DIRECTIVE\n".$tierDirective;
    }

    /**
     * Build a ready-to-paste external AI prompt for ChatGPT, Claude, Gemini, Cursor, Google Antigravity, or Copilot.
     */
    public function buildCopyableTopicPrompt(User $user, Lesson $lesson): string
    {
        $hydrated = $this->hydrateMasterPrompt($user, $lesson, '');

        return $hydrated."\n\n### START SESSION\n"
            ."Please begin teaching **{$lesson->title}** starting with Step 1 (Learning Objectives), Step 2 (Essential Concepts tagged [MUST KNOW] / [SHOULD KNOW] / [ADVANCED]), and Step 3 (WHAT / WHY / HOW / WHEN / WHERE / TRADE-OFFS). "
            .'Wait for my answers before revealing solutions or grading the quiz.';
    }

    private function hydrateMasterPrompt(User $user, ?Lesson $lesson, string $userPrompt): string
    {
        $template = (string) config('ai_prompts.elite_swe_professor', '');
        $state = $this->snapshotService->snapshot($user, $lesson);

        $hydrated = str_replace(
            [
                '{{CURRENT_MODULE}}',
                '{{CURRENT_TOPIC}}',
                '{{COMPLETED_TOPICS}}',
                '{{WEAK_CONCEPTS}}',
                '{{QUIZ_SCORES}}',
            ],
            [
                $state['current_module'],
                $state['current_topic'],
                $state['completed_topics'],
                $state['weak_concepts'],
                $state['quiz_scores'],
            ],
            $template,
        );

        if ($this->dsaDetector->isDsaTopic($lesson, $userPrompt)) {
            $hydrated .= (string) config('ai_prompts.dsa_depth_addon', '');
        }

        return trim($hydrated);
    }
}
