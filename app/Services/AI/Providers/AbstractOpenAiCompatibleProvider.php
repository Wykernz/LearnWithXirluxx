<?php

declare(strict_types=1);

namespace App\Services\AI\Providers;

use App\Contracts\AiProviderContract;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

abstract class AbstractOpenAiCompatibleProvider implements AiProviderContract
{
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
        $providerKey = $this->provider()->value;
        $startedAt = microtime(true);

        if (! $this->isConfigured()) {
            return $this->errorResult($model, 0, null, 'missing_api_key', "{$this->provider()->label()} API key is not configured.");
        }

        $chatMessages = [
            ['role' => 'system', 'content' => $systemInstruction],
        ];

        foreach ($messages as $message) {
            $role = $message['role'] === 'assistant' ? 'assistant' : 'user';
            $chatMessages[] = [
                'role' => $role,
                'content' => $message['content'],
            ];
        }

        $payload = [
            'model' => $model,
            'messages' => $chatMessages,
            'temperature' => (float) ($options['temperature'] ?? 0.4),
            'max_tokens' => (int) ($options['max_output_tokens'] ?? $this->defaultMaxOutputTokens()),
        ];

        if (! empty($options['expect_json'])) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $endpoint = rtrim($this->baseUrl(), '/').'/chat/completions';
        $timeout = max(5, (int) ($options['timeout'] ?? $this->defaultTimeout()));

        try {
            $response = Http::withHeaders($this->buildHeaders())
                ->timeout($timeout)
                ->retry(
                    times: 2,
                    sleepMilliseconds: 250,
                    when: static fn (Throwable $e): bool => $e instanceof ConnectionException,
                    throw: false,
                )
                ->post($endpoint, $payload);
        } catch (ConnectionException $exception) {
            $latencyMs = $this->elapsedMs($startedAt);
            Log::warning('Xirluxxkodo AI provider network failure', [
                'provider' => $providerKey,
                'model' => $model,
                'latency_ms' => $latencyMs,
                'exception' => $exception::class,
            ]);

            return $this->errorResult(
                $model,
                $latencyMs,
                null,
                'connection_timeout',
                'Could not reach the AI provider due to a network timeout.',
            );
        }

        $latencyMs = $this->elapsedMs($startedAt);

        if ($response->failed()) {
            $status = $response->status();
            [$errorCode, $errorMessage] = $this->mapHttpFailure($status);

            Log::warning('Xirluxxkodo AI provider returned HTTP error', [
                'provider' => $providerKey,
                'model' => $model,
                'http_status' => $status,
                'error_code' => $errorCode,
                'latency_ms' => $latencyMs,
            ]);

            return $this->errorResult($model, $latencyMs, $status, $errorCode, $errorMessage);
        }

        $raw = $response->json();
        if (! is_array($raw)) {
            return $this->errorResult($model, $latencyMs, $response->status(), 'non_json_body', 'Unexpected non-JSON response from AI provider.');
        }

        $content = data_get($raw, 'choices.0.message.content');
        $promptTokens = is_numeric(data_get($raw, 'usage.prompt_tokens'))
            ? (int) data_get($raw, 'usage.prompt_tokens')
            : null;
        $completionTokens = is_numeric(data_get($raw, 'usage.completion_tokens'))
            ? (int) data_get($raw, 'usage.completion_tokens')
            : null;
        $quotaRemaining = $this->extractQuotaRemaining($response);

        if (! is_string($content) || trim($content) === '') {
            return [
                'ok' => false,
                'provider' => $providerKey,
                'model' => $model,
                'content' => '',
                'prompt_tokens' => $promptTokens,
                'completion_tokens' => $completionTokens,
                'quota_remaining' => $quotaRemaining,
                'latency_ms' => $latencyMs,
                'http_status' => $response->status(),
                'error_code' => 'empty_response',
                'error_message' => 'AI provider returned an empty response.',
                'raw' => $raw,
            ];
        }

        return [
            'ok' => true,
            'provider' => $providerKey,
            'model' => $model,
            'content' => trim($content),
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

    protected function extractQuotaRemaining(Response $response): ?int
    {
        foreach (['x-ratelimit-remaining-requests', 'ratelimit-remaining', 'x-ratelimit-remaining'] as $header) {
            $value = $response->header($header);
            if (is_numeric($value)) {
                return max(0, (int) $value);
            }
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    protected function buildHeaders(): array
    {
        return array_merge([
            'Authorization' => 'Bearer '.$this->apiKey(),
            'Content-Type' => 'application/json',
        ], $this->extraHeaders());
    }

    /**
     * @return array<string, string>
     */
    protected function extraHeaders(): array
    {
        return [];
    }

    protected function apiKey(): string
    {
        return (string) config("ai.providers.{$this->provider()->value}.api_key", '');
    }

    protected function baseUrl(): string
    {
        return (string) config("ai.providers.{$this->provider()->value}.base_url", '');
    }

    protected function defaultTimeout(): int
    {
        return (int) config("ai.providers.{$this->provider()->value}.timeout", (int) config('ai.default_timeout_seconds', 20));
    }

    protected function defaultMaxOutputTokens(): int
    {
        return (int) config("ai.providers.{$this->provider()->value}.max_output_tokens", (int) config('ai.default_max_output_tokens', 1024));
    }

    /**
     * @return array{string, string}
     */
    protected function mapHttpFailure(int $status): array
    {
        return match (true) {
            in_array($status, [401, 403], true) => [
                'invalid_api_key',
                "{$this->provider()->label()} API credentials are invalid or unauthorized.",
            ],
            $status === 429 => [
                'provider_quota_exceeded',
                "{$this->provider()->label()} rate limit or quota was temporarily reached.",
            ],
            in_array($status, [404, 503], true) => [
                'model_unavailable',
                "{$this->provider()->label()} model is temporarily unavailable.",
            ],
            default => [
                "http_{$status}",
                "{$this->provider()->label()} returned a temporary service error.",
            ],
        };
    }

    protected function elapsedMs(float $startedAt): int
    {
        return (int) round((microtime(true) - $startedAt) * 1000);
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
    protected function errorResult(
        string $model,
        int $latencyMs,
        ?int $httpStatus,
        string $errorCode,
        string $errorMessage,
    ): array {
        return [
            'ok' => false,
            'provider' => $this->provider()->value,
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
