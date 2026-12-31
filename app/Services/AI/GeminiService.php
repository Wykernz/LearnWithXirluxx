<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Enums\AiRequestCategory;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\User;
use App\Services\AI\Cache\AiResponseCacheService;
use App\Services\AI\Routing\CategoryDetector;
use App\Services\AI\Telemetry\AiUsageLoggerService;

class GeminiService
{
    public function __construct(
        private readonly AiQuotaService $quotaService,
        private readonly AiPromptBuilder $promptBuilder,
        private readonly AiResponseParser $responseParser,
        private readonly ModelRegistryService $registry,
        private readonly AiOrchestratorService $orchestrator,
        private readonly CategoryDetector $categoryDetector,
        private readonly AiUsageLoggerService $usageLogger,
        private readonly AiResponseCacheService $responseCache,
    ) {}

    /**
     * Send a learner prompt (and optional broken code) through the routed Multi-LLM orchestrator and persist the turn.
     *
     * @return array{
     *     ok: bool,
     *     message: ?AiMessage,
     *     error: ?string,
     *     error_code: ?string
     * }
     */
    public function sendMessage(
        User $user,
        AiConversation $conversation,
        string $userMessage,
        ?string $submittedCode = null,
        bool $isDebugging = false,
        bool $requestNextHint = false,
        ?AiRequestCategory $category = null,
        bool $useParallel = false,
    ): array {
        $resolvedCategory = $category ?? $this->categoryDetector->detect(
            $userMessage,
            $isDebugging,
            filled($submittedCode),
        );

        $defaultTarget = $this->registry->resolveDefaultTarget();
        $quota = $this->quotaService->check($user);

        if (! $quota['allowed']) {
            $this->usageLogger->record(
                user: $user,
                conversation: $conversation,
                provider: $defaultTarget['provider']->value,
                model: $defaultTarget['model_id'],
                category: $resolvedCategory,
                promptTokens: null,
                completionTokens: null,
                latencyMs: null,
                status: $quota['error_code'] ?? 'quota_exceeded',
                errorCode: $quota['error_code'],
            );

            return [
                'ok' => false,
                'message' => null,
                'error' => $quota['reason'],
                'error_code' => $quota['error_code'],
            ];
        }

        $priorConversationTurns = $conversation->messages()->count();
        $nextHintTier = $this->determineHintTier($conversation, $isDebugging, $requestNextHint);

        // Persist the learner's message first so history is never lost on transient API errors.
        AiMessage::query()->create([
            'ai_conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => trim($userMessage),
            'submitted_code' => filled($submittedCode) ? trim($submittedCode) : null,
            'hint_tier' => $nextHintTier,
        ]);

        // Safe shared caching strictly for generic, non-personalized single-turn prompts (never when parallel mode requested).
        $cacheKey = $useParallel ? null : $this->resolveSafeCacheKey(
            user: $user,
            conversation: $conversation,
            category: $resolvedCategory,
            userMessage: $userMessage,
            submittedCode: $submittedCode,
            isDebugging: $isDebugging,
            requestNextHint: $requestNextHint,
            priorConversationTurns: $priorConversationTurns,
        );

        if ($cacheKey !== null) {
            $cached = $this->responseCache->get($cacheKey);
            if ($cached !== null) {
                $assistantMessage = AiMessage::query()->create([
                    'ai_conversation_id' => $conversation->id,
                    'role' => 'assistant',
                    'content' => $cached['content'],
                    'structured_payload' => null,
                    'hint_tier' => $nextHintTier,
                ]);

                $conversation->forceFill([
                    'hint_level' => $nextHintTier,
                    'last_message_at' => now(),
                ])->save();

                $this->usageLogger->record(
                    user: $user,
                    conversation: $conversation,
                    provider: $cached['provider'],
                    model: $cached['model'],
                    category: $resolvedCategory,
                    promptTokens: 0,
                    completionTokens: 0,
                    latencyMs: 0,
                    status: 'success',
                    wasCached: true,
                );

                return [
                    'ok' => true,
                    'message' => $assistantMessage,
                    'error' => null,
                    'error_code' => null,
                ];
            }
        }

        $normalizedPrompt = $this->promptBuilder->buildNormalizedPrompt(
            $user,
            $conversation,
            trim($userMessage),
            $submittedCode,
            $isDebugging,
            $nextHintTier,
        );

        $this->quotaService->hitRateLimit($user);

        $result = $useParallel
            ? $this->orchestrator->completeParallel(
                category: $resolvedCategory,
                systemInstruction: $normalizedPrompt['system_instruction'],
                messages: $normalizedPrompt['messages'],
                options: array_merge($normalizedPrompt['options'], ['expect_json' => false]),
                requestedByCaller: true,
            )
            : $this->orchestrator->complete(
                category: $resolvedCategory,
                systemInstruction: $normalizedPrompt['system_instruction'],
                messages: $normalizedPrompt['messages'],
                options: $normalizedPrompt['options'],
            );

        $isParallelRun = (bool) ($result['is_parallel'] ?? false);

        // Log every parallel model invocation individually, or intermediate failed attempts in single-model mode.
        $attempts = $result['attempts'];
        $finalAttemptIndex = count($attempts) - 1;

        foreach ($attempts as $idx => $attempt) {
            if ($isParallelRun) {
                $this->usageLogger->record(
                    user: $user,
                    conversation: $conversation,
                    provider: $attempt['provider'],
                    model: $attempt['model'],
                    category: $resolvedCategory,
                    promptTokens: $attempt['prompt_tokens'],
                    completionTokens: $attempt['completion_tokens'],
                    latencyMs: $attempt['latency_ms'],
                    status: $attempt['ok'] ? 'success' : $this->mapErrorCodeToLogStatus($attempt['error_code']),
                    errorCode: $attempt['error_code'],
                    quotaRemaining: $attempt['quota_remaining'],
                    wasCached: false,
                    wasFallback: false,
                    isParallel: true,
                );

                continue;
            }

            if ($idx === $finalAttemptIndex && $result['ok']) {
                continue;
            }

            if (! $attempt['ok']) {
                $this->usageLogger->record(
                    user: $user,
                    conversation: $conversation,
                    provider: $attempt['provider'],
                    model: $attempt['model'],
                    category: $resolvedCategory,
                    promptTokens: $attempt['prompt_tokens'],
                    completionTokens: $attempt['completion_tokens'],
                    latencyMs: $attempt['latency_ms'],
                    status: $this->mapErrorCodeToLogStatus($attempt['error_code']),
                    errorCode: $attempt['error_code'],
                    quotaRemaining: $attempt['quota_remaining'],
                    wasFallback: $attempt['is_fallback'],
                );
            }
        }

        if (! $result['ok']) {
            return [
                'ok' => false,
                'message' => null,
                'error' => $result['error_message'] ?? 'The AI Tutor encountered a temporary error. Please try again shortly.',
                'error_code' => $result['error_code'] === 'connection_timeout' ? 'network_error' : $result['error_code'],
            ];
        }

        $activeProvider = $result['provider'] ?? $defaultTarget['provider']->value;
        $activeModel = $result['model'] ?? $defaultTarget['model_id'];

        $parsed = $this->responseParser->parseText(
            $result['content'],
            $isDebugging && ! $isParallelRun,
            $result['prompt_tokens'],
            $result['completion_tokens'],
        );

        if (! $parsed['ok']) {
            if (! $isParallelRun) {
                $this->usageLogger->record(
                    user: $user,
                    conversation: $conversation,
                    provider: $activeProvider,
                    model: $activeModel,
                    category: $resolvedCategory,
                    promptTokens: $parsed['prompt_tokens'],
                    completionTokens: $parsed['completion_tokens'],
                    latencyMs: $result['latency_ms'],
                    status: 'invalid_response',
                    errorCode: $parsed['error_code'],
                    quotaRemaining: $result['quota_remaining'],
                    wasFallback: $result['was_fallback'],
                );
            }

            return [
                'ok' => false,
                'message' => null,
                'error' => 'The AI Tutor could not generate a response for that prompt. Try rephrasing your question.',
                'error_code' => $parsed['error_code'],
            ];
        }

        $assistantMessage = AiMessage::query()->create([
            'ai_conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => $parsed['content'],
            'structured_payload' => $parsed['structured_payload'],
            'hint_tier' => $nextHintTier,
        ]);

        $conversation->forceFill([
            'hint_level' => $nextHintTier,
            'last_message_at' => now(),
        ])->save();

        if ($cacheKey !== null && $parsed['structured_payload'] === null && ! $isParallelRun) {
            $this->responseCache->put($cacheKey, $activeProvider, $activeModel, $parsed['content']);
        }

        if (! $isParallelRun) {
            $this->usageLogger->record(
                user: $user,
                conversation: $conversation,
                provider: $activeProvider,
                model: $activeModel,
                category: $resolvedCategory,
                promptTokens: $parsed['prompt_tokens'],
                completionTokens: $parsed['completion_tokens'],
                latencyMs: $result['latency_ms'],
                status: 'success',
                errorCode: $parsed['error_code'],
                quotaRemaining: $result['quota_remaining'],
                wasCached: false,
                wasFallback: $result['was_fallback'],
            );
        }

        return [
            'ok' => true,
            'message' => $assistantMessage,
            'error' => null,
            'error_code' => null,
        ];
    }

    private function resolveSafeCacheKey(
        User $user,
        AiConversation $conversation,
        AiRequestCategory $category,
        string $userMessage,
        ?string $submittedCode,
        bool $isDebugging,
        bool $requestNextHint,
        int $priorConversationTurns,
    ): ?string {
        $eligible = $this->responseCache->isEligible(
            category: $category,
            userMessage: $userMessage,
            submittedCode: $submittedCode,
            isDebugging: $isDebugging,
            requestNextHint: $requestNextHint,
            priorConversationTurns: $priorConversationTurns,
            hasExerciseContext: $conversation->exercise_id !== null,
        );

        if (! $eligible) {
            return null;
        }

        $conversation->loadMissing('lesson.module.roadmapStage.learningPath');
        $activePath = $conversation->lesson?->module?->roadmapStage?->learningPath ?? $user->activeLearningPath();

        return $this->responseCache->buildKey(
            category: $category,
            userMessage: $userMessage,
            language: $activePath?->language,
            framework: $activePath?->framework,
            lessonSlug: $conversation->lesson?->slug,
        );
    }

    private function mapErrorCodeToLogStatus(?string $errorCode): string
    {
        return match ($errorCode) {
            'connection_timeout' => 'network_error',
            'invalid_api_key' => 'invalid_key',
            'provider_quota_exceeded' => 'quota_exceeded',
            'model_unavailable' => 'model_unavailable',
            default => 'invalid_response',
        };
    }

    private function determineHintTier(AiConversation $conversation, bool $isDebugging, bool $requestNextHint): int
    {
        if ($requestNextHint) {
            return min(3, $conversation->hint_level + 1);
        }

        if ($isDebugging) {
            return max(1, min(3, $conversation->hint_level + 1));
        }

        return max(1, $conversation->hint_level);
    }
}
