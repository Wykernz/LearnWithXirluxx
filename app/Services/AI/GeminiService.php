<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\AiUsageLog;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeminiService
{
    public function __construct(
        private readonly AiQuotaService $quotaService,
        private readonly AiPromptBuilder $promptBuilder,
        private readonly AiResponseParser $responseParser,
    ) {}

    /**
     * Send a learner prompt (and optional broken code) to Google Gemini and persist the turn.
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
        $model = (string) config('services.gemini.model', 'gemini-2.5-flash');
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

        $payload = $this->promptBuilder->buildPayload(
            $user,
            $conversation,
            trim($userMessage),
            $submittedCode,
            $isDebugging,
            $nextHintTier,
        );

        $this->quotaService->hitRateLimit($user);

        $startedAt = microtime(true);

        try {
            $response = $this->callGeminiApi($model, $payload);
        } catch (ConnectionException $exception) {
            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
            $this->logUsage($user, $conversation, $model, null, null, $latencyMs, 'network_error', 'connection_timeout');
            Log::warning('Xirluxxkodo Gemini API network failure', [
                'model' => $model,
                'latency_ms' => $latencyMs,
                'exception' => $exception::class,
            ]);

            return [
                'ok' => false,
                'message' => null,
                'error' => 'Could not reach the AI Tutor right now due to a network timeout. Please try again in a moment—your lesson and built-in hints still work offline.',
                'error_code' => 'network_error',
            ];
        }

        $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

        if ($response->failed()) {
            return $this->handleFailedHttpResponse($user, $conversation, $model, $response, $latencyMs);
        }

        $raw = $response->json();
        if (! is_array($raw)) {
            $this->logUsage($user, $conversation, $model, null, null, $latencyMs, 'invalid_response', 'non_json_body');

            return [
                'ok' => false,
                'message' => null,
                'error' => 'Received an unexpected response from the AI service. Please try asking again.',
                'error_code' => 'invalid_response',
            ];
        }

        $parsed = $this->responseParser->parse($raw, $isDebugging);

        if (! $parsed['ok']) {
            $this->logUsage($user, $conversation, $model, $parsed['prompt_tokens'], $parsed['completion_tokens'], $latencyMs, 'invalid_response', $parsed['error_code']);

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
            $latencyMs,
            'success',
            $parsed['error_code']
        );

        return [
            'ok' => true,
            'message' => $assistantMessage,
            'error' => null,
            'error_code' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     *
     * @throws ConnectionException
     */
    private function callGeminiApi(string $model, array $payload): Response
    {
        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $apiKey = (string) config('services.gemini.api_key');
        $timeout = max(5, (int) config('services.gemini.timeout', 20));
        $endpoint = "{$baseUrl}/models/{$model}:generateContent";

        return Http::withHeaders([
            'x-goog-api-key' => $apiKey,
            'Content-Type' => 'application/json',
        ])
            ->timeout($timeout)
            ->retry(
                times: 2,
                sleepMilliseconds: 250,
                when: static fn (Throwable $e): bool => $e instanceof ConnectionException,
                throw: false
            )
            ->post($endpoint, $payload);
    }

    /**
     * @return array{ok: false, message: null, error: string, error_code: string}
     */
    private function handleFailedHttpResponse(
        User $user,
        AiConversation $conversation,
        string $model,
        Response $response,
        int $latencyMs,
    ): array {
        $status = $response->status();

        [$logStatus, $errorCode, $friendlyMessage] = match (true) {
            in_array($status, [401, 403], true) => [
                'invalid_key',
                'invalid_api_key',
                'The AI Tutor API credentials are invalid or unauthorized. Please check GEMINI_API_KEY in your environment.',
            ],
            $status === 429 => [
                'quota_exceeded',
                'provider_quota_exceeded',
                'The Gemini free-tier rate limit was temporarily reached. Please wait a minute before trying again, or use the lesson\'s built-in hints.',
            ],
            in_array($status, [404, 503], true) => [
                'model_unavailable',
                'model_unavailable',
                'The configured Gemini model is temporarily unavailable. Check GEMINI_MODEL in your environment or try again shortly.',
            ],
            default => [
                'invalid_response',
                "http_{$status}",
                'The AI Tutor encountered a temporary service error. Please try again shortly.',
            ],
        };

        $this->logUsage($user, $conversation, $model, null, null, $latencyMs, $logStatus, $errorCode);

        // Log metadata only — never log API keys or raw learner credentials.
        Log::warning('Xirluxxkodo Gemini API returned error status', [
            'model' => $model,
            'http_status' => $status,
            'error_code' => $errorCode,
            'latency_ms' => $latencyMs,
        ]);

        return [
            'ok' => false,
            'message' => null,
            'error' => $friendlyMessage,
            'error_code' => $errorCode,
        ];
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
