<?php

declare(strict_types=1);

namespace App\Services\AI\Providers;

use App\Contracts\AiProviderContract;
use App\Enums\AiProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class CloudflareWorkersAiProvider implements AiProviderContract
{
    public function provider(): AiProvider
    {
        return AiProvider::Cloudflare;
    }

    public function isConfigured(): bool
    {
        return filled(config('ai.providers.cloudflare.api_key'))
            && filled(config('ai.providers.cloudflare.account_id'));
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
            return $this->errorResult($model, 0, null, 'missing_api_key', 'Cloudflare Workers AI credentials are not configured.');
        }

        $chatMessages = [
            ['role' => 'system', 'content' => $systemInstruction],
        ];

        foreach ($messages as $message) {
            $chatMessages[] = [
                'role' => $message['role'] === 'assistant' ? 'assistant' : 'user',
                'content' => $message['content'],
            ];
        }

        $accountId = (string) config('ai.providers.cloudflare.account_id');
        $baseUrl = rtrim((string) config('ai.providers.cloudflare.base_url', 'https://api.cloudflare.com/client/v4/accounts'), '/');
        $endpoint = "{$baseUrl}/{$accountId}/ai/run/{$model}";
        $timeout = max(5, (int) ($options['timeout'] ?? config('ai.providers.cloudflare.timeout', 25)));

        $payload = [
            'messages' => $chatMessages,
            'max_tokens' => (int) ($options['max_output_tokens'] ?? config('ai.providers.cloudflare.max_output_tokens', 1024)),
            'temperature' => (float) ($options['temperature'] ?? 0.4),
        ];

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer '.(string) config('ai.providers.cloudflare.api_key'),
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
            Log::warning('Xirluxxkodo Cloudflare Workers AI network failure', [
                'provider' => AiProvider::Cloudflare->value,
                'model' => $model,
                'latency_ms' => $latencyMs,
                'exception' => $exception::class,
            ]);

            return $this->errorResult($model, $latencyMs, null, 'connection_timeout', 'Cloudflare Workers AI request timed out.');
        }

        $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

        if ($response->failed()) {
            $status = $response->status();
            $errorCode = match (true) {
                in_array($status, [401, 403], true) => 'invalid_api_key',
                $status === 429 => 'provider_quota_exceeded',
                in_array($status, [404, 503], true) => 'model_unavailable',
                default => "http_{$status}",
            };

            Log::warning('Xirluxxkodo Cloudflare Workers AI HTTP error', [
                'provider' => AiProvider::Cloudflare->value,
                'model' => $model,
                'http_status' => $status,
                'error_code' => $errorCode,
                'latency_ms' => $latencyMs,
            ]);

            return $this->errorResult($model, $latencyMs, $status, $errorCode, 'Cloudflare Workers AI returned an error.');
        }

        $raw = $response->json();
        if (! is_array($raw)) {
            return $this->errorResult($model, $latencyMs, $response->status(), 'non_json_body', 'Unexpected non-JSON response from Cloudflare Workers AI.');
        }

        $content = data_get($raw, 'result.response') ?? data_get($raw, 'result.choices.0.message.content');
        $promptTokens = is_numeric(data_get($raw, 'result.usage.prompt_tokens'))
            ? (int) data_get($raw, 'result.usage.prompt_tokens')
            : null;
        $completionTokens = is_numeric(data_get($raw, 'result.usage.completion_tokens'))
            ? (int) data_get($raw, 'result.usage.completion_tokens')
            : null;
        $quotaHeader = $response->header('x-ratelimit-remaining-requests');
        $quotaRemaining = is_numeric($quotaHeader) ? max(0, (int) $quotaHeader) : null;

        if (! is_string($content) || trim($content) === '') {
            return [
                'ok' => false,
                'provider' => AiProvider::Cloudflare->value,
                'model' => $model,
                'content' => '',
                'prompt_tokens' => $promptTokens,
                'completion_tokens' => $completionTokens,
                'quota_remaining' => $quotaRemaining,
                'latency_ms' => $latencyMs,
                'http_status' => $response->status(),
                'error_code' => 'empty_response',
                'error_message' => 'Cloudflare Workers AI returned an empty response.',
                'raw' => $raw,
            ];
        }

        return [
            'ok' => true,
            'provider' => AiProvider::Cloudflare->value,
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
            'provider' => AiProvider::Cloudflare->value,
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
