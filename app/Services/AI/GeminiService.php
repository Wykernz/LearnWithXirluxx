<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\AiUsageLog;
use App\Models\User;

class GeminiService
{
    public function __construct(
        private readonly AiQuotaService $quotaService,
        private readonly AiPromptBuilder $promptBuilder,
        private readonly AiResponseParser $responseParser,
        private readonly ModelRegistryService $registry,
    ) {}

    /**
     * Send a learner prompt (and optional broken code) through the configured AI provider and persist the turn.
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
    ): array {
        $target = $this->registry->resolveDefaultTarget();
        $model = $target['model_id'];
        $quota = $this->quotaService->check($user);

        if (! $quota['allowed']) {
            $this->logUsage($user, $conversation, $model, null, null, null, $quota['error_code'] ?? 'quota_exceeded', $quota['error_code']);

            return [
                'ok' => false,
                'message' => null,
                'error' => $quota['reason'],
                'error_code' => $quota['error_code'],
            ];
        }

        $nextHintTier = $this->determineHintTier($conversation, $isDebugging, $requestNextHint);

        // Persist the learner's message first so history is never lost on transient API errors.
        AiMessage::query()->create([
            'ai_conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => trim($userMessage),
            'submitted_code' => filled($submittedCode) ? trim($submittedCode) : null,
            'hint_tier' => $nextHintTier,
        ]);

        $normalizedPrompt = $this->promptBuilder->buildNormalizedPrompt(
            $user,
            $conversation,
            trim($userMessage),
            $submittedCode,
            $isDebugging,
            $nextHintTier,
        );

        $this->quotaService->hitRateLimit($user);

        $driver = $this->registry->driver($target['provider']);
        $result = $driver->complete(
            model: $model,
            systemInstruction: $normalizedPrompt['system_instruction'],
            messages: $normalizedPrompt['messages'],
            options: $normalizedPrompt['options'],
        );

        if (! $result['ok']) {
            $logStatus = $this->mapErrorCodeToLogStatus($result['error_code']);
            $this->logUsage(
                $user,
                $conversation,
                $model,
                $result['prompt_tokens'],
                $result['completion_tokens'],
                $result['latency_ms'],
                $logStatus,
                $result['error_code'],
            );

            return [
                'ok' => false,
                'message' => null,
                'error' => $result['error_message'] ?? 'The AI Tutor encountered a temporary error. Please try again shortly.',
                'error_code' => $result['error_code'] === 'connection_timeout' ? 'network_error' : $result['error_code'],
            ];
        }

        $parsed = $this->responseParser->parseText(
            $result['content'],
            $isDebugging,
            $result['prompt_tokens'],
            $result['completion_tokens'],
        );

        if (! $parsed['ok']) {
            $this->logUsage(
                $user,
                $conversation,
                $model,
                $parsed['prompt_tokens'],
                $parsed['completion_tokens'],
                $result['latency_ms'],
                'invalid_response',
                $parsed['error_code'],
            );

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

        $this->logUsage(
            $user,
            $conversation,
            $model,
            $parsed['prompt_tokens'],
            $parsed['completion_tokens'],
            $result['latency_ms'],
            'success',
            $parsed['error_code'],
        );

        return [
            'ok' => true,
            'message' => $assistantMessage,
            'error' => null,
            'error_code' => null,
        ];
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

    private function logUsage(
        User $user,
        AiConversation $conversation,
        string $model,
        ?int $promptTokens,
        ?int $completionTokens,
        ?int $latencyMs,
        string $status,
        ?string $errorCode,
    ): void {
        AiUsageLog::query()->create([
            'user_id' => $user->id,
            'ai_conversation_id' => $conversation->id,
            'model' => $model,
            'prompt_tokens' => $promptTokens,
            'completion_tokens' => $completionTokens,
            'latency_ms' => $latencyMs,
            'status' => $status,
            'error_code' => $errorCode,
        ]);
    }
}
