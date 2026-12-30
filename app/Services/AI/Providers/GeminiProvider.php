<?php

declare(strict_types=1);

namespace App\Services\AI\Providers;

use App\Contracts\AiProviderContract;
use App\Enums\AiProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeminiProvider implements AiProviderContract
{
    public function provider(): AiProvider
    {
        return AiProvider::Gemini;
    }

    public function isConfigured(): bool
    {
        return filled($this->apiKey());
    }

    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @param  array{
     *     temperature?: float,
     *     max_output_tokens?: int,
     *     expect_json?: bool,
     *     timeout?: int
     * }  $options
     */
    public function complete(
        string $model,
        string $systemInstruction,
        array $messages,
        array $options = [],
    ): array {
        $startedAt = microtime(true);

        if (! $this->isConfigured()) {
            return $this->errorResult($model, 0, null, 'missing_api_key', 'Gemini API key is not configured.');
        }

        $contents = [];
        foreach ($messages as $message) {
            $contents[] = [
                'role' => $message['role'] === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $message['content']]],
            ];
        }

        $generationConfig = [
            'temperature' => (float) ($options['temperature'] ?? 0.4),
            'maxOutputTokens' => (int) ($options['max_output_tokens'] ?? config('services.gemini.max_output_tokens', config('ai.providers.gemini.max_output_tokens', 1024))),
        ];

        if (! empty($options['expect_json'])) {
            $generationConfig['responseMimeType'] = 'application/json';
        }

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $systemInstruction]],
            ],
            'contents' => $contents,
            'generationConfig' => $generationConfig,
        ];

        $baseUrl = rtrim((string) (config('services.gemini.base_url') ?: config('ai.providers.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta')), '/');
        $timeout = max(5, (int) ($options['timeout'] ?? config('services.gemini.timeout', config('ai.providers.gemini.timeout', 20))));
        $endpoint = "{$baseUrl}/models/{$model}:generateContent";

        try {
            $response = Http::withHeaders([
                'x-goog-api-key' => $this->apiKey(),
                'Content-Type' => 'application/json',
            ])
                ->timeout($timeout)
                ->retry(
                    times: 2,
                    sleepMilliseconds: 250,
                    when: static fn (Throwable $e): bool => $e instanceof ConnectionException,
                    throw: false,
                )
                ->post($endpoint, $payload);
        } catch (ConnectionException $exception) {
            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
            Log::warning('Xirluxxkodo Gemini API network failure', [
                'provider' => AiProvider::Gemini->value,
                'model' => $model,
                'latency_ms' => $latencyMs,
                'exception' => $exception::class,
            ]);

            return $this->errorResult(
                $model,
                $latencyMs,
                null,
                'connection_timeout',
                'Could not reach the AI Tutor right now due to a network timeout. Please try again in a moment—your lesson and built-in hints still work offline.',
            );
        }

        $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

        if ($response->failed()) {
            $status = $response->status();
            [$errorCode, $friendlyMessage] = match (true) {
                in_array($status, [401, 403], true) => [
                    'invalid_api_key',
                    'The AI Tutor API credentials are invalid or unauthorized. Please check GEMINI_API_KEY in your environment.',
                ],
                $status === 429 => [
                    'provider_quota_exceeded',
                    'The Gemini free-tier rate limit was temporarily reached. Please wait a minute before trying again, or use the lesson\'s built-in hints.',
                ],
                in_array($status, [404, 503], true) => [
                    'model_unavailable',
                    'The configured Gemini model is temporarily unavailable. Check GEMINI_MODEL in your environment or try again shortly.',
                ],
                default => [
                    "http_{$status}",
                    'The AI Tutor encountered a temporary service error. Please try again shortly.',
                ],
            };

            Log::warning('Xirluxxkodo Gemini API returned error status', [
                'provider' => AiProvider::Gemini->value,
                'model' => $model,
                'http_status' => $status,
                'error_code' => $errorCode,
                'latency_ms' => $latencyMs,
            ]);

            return $this->errorResult($model, $latencyMs, $status, $errorCode, $friendlyMessage);
        }

        $raw = $response->json();
        if (! is_array($raw)) {
            return $this->errorResult($model, $latencyMs, $response->status(), 'non_json_body', 'Received an unexpected response from the AI service. Please try asking again.');
        }

        $promptTokens = isset($raw['usageMetadata']['promptTokenCount'])
            ? (int) $raw['usageMetadata']['promptTokenCount']
            : null;
        $completionTokens = isset($raw['usageMetadata']['candidatesTokenCount'])
            ? (int) $raw['usageMetadata']['candidatesTokenCount']
            : null;
        $quotaHeader = $response->header('x-ratelimit-remaining-requests');
        $quotaRemaining = is_numeric($quotaHeader) ? max(0, (int) $quotaHeader) : null;

        $text = data_get($raw, 'candidates.0.content.parts.0.text');
        if (! is_string($text) || trim($text) === '') {
            return [
                'ok' => false,
                'provider' => AiProvider::Gemini->value,
                'model' => $model,
                'content' => '',
                'prompt_tokens' => $promptTokens,
                'completion_tokens' => $completionTokens,
                'quota_remaining' => $quotaRemaining,
                'latency_ms' => $latencyMs,
                'http_status' => $response->status(),
                'error_code' => 'empty_response',
                'error_message' => 'The AI Tutor could not generate a response for that prompt. Try rephrasing your question.',
                'raw' => $raw,
            ];
        }

        return [
            'ok' => true,
            'provider' => AiProvider::Gemini->value,
            'model' => $model,
            'content' => trim($text),
            'prompt_tokens' => $promptTokens,
            'completion_tokens' => $completionTokens,
            'quota_remaining' => $quotaRemaining,
            'latency_ms' => $latencyMs,
            'http_status' => $response->status(),
            'error_code' => null,
            'error_message' => null,
            'raw' => $raw,
        ];
    }

    private function apiKey(): string
    {
        return (string) config('services.gemini.api_key', '');
    }

    /**
     * @return array{
     *     ok: false,
     *     provider: string,
     *     model: string,
     *     content: string,
     *     prompt_tokens: null,
     *     completion_tokens: null,
     *     latency_ms: int,
     *     http_status: ?int,
     *     error_code: string,
     *     error_message: string,
     *     raw: null
     * }
     */
    private function errorResult(
        string $model,
        int $latencyMs,
        ?int $httpStatus,
        string $errorCode,
        string $errorMessage,
    ): array {
        return [
            'ok' => false,
            'provider' => AiProvider::Gemini->value,
            'model' => $model,
            'content' => '',
            'prompt_tokens' => null,
            'completion_tokens' => null,
            'quota_remaining' => null,
            'latency_ms' => $latencyMs,
            'http_status' => $httpStatus,
            'error_code' => $errorCode,
            'error_message' => $errorMessage,
            'raw' => null,
        ];
    }
}
