<?php

declare(strict_types=1);

namespace App\Services\AI\Parallel;

use App\Enums\AiProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Throwable;

class ParallelResponseNormalizer
{
    /**
     * Normalize a single Http::pool() response or exception into a uniform telemetry result.
     *
     * @return array{
     *     ok: bool,
     *     provider: string,
     *     model: string,
     *     content: string,
     *     prompt_tokens: ?int,
     *     completion_tokens: ?int,
     *     quota_remaining: ?int,
     *     latency_ms: int,
     *     error_code: ?string,
     *     error_message: ?string
     * }
     */
    public function normalize(
        AiProvider $provider,
        string $modelId,
        Response|Throwable $rawResult,
        int $latencyMs,
    ): array {
        if ($rawResult instanceof Throwable) {
            $errorCode = $rawResult instanceof ConnectionException ? 'connection_timeout' : 'pool_exception';

            return $this->failure($provider, $modelId, $latencyMs, $errorCode, 'Parallel model request timed out or failed.');
        }

        if ($rawResult->failed()) {
            $status = $rawResult->status();
            $errorCode = match (true) {
                in_array($status, [401, 403], true) => 'invalid_api_key',
                $status === 429 => 'provider_quota_exceeded',
                in_array($status, [404, 503], true) => 'model_unavailable',
                default => "http_{$status}",
            };

            return $this->failure($provider, $modelId, $latencyMs, $errorCode, "Provider returned HTTP {$status}.");
        }

        $json = $rawResult->json();
        if (! is_array($json)) {
            return $this->failure($provider, $modelId, $latencyMs, 'non_json_body', 'Unexpected non-JSON provider response.');
        }

        $quotaRemaining = $this->extractQuotaHeader($rawResult);

        if ($provider === AiProvider::Gemini) {
            $content = data_get($json, 'candidates.0.content.parts.0.text');
            $promptTokens = is_numeric(data_get($json, 'usageMetadata.promptTokenCount')) ? (int) data_get($json, 'usageMetadata.promptTokenCount') : null;
            $completionTokens = is_numeric(data_get($json, 'usageMetadata.candidatesTokenCount')) ? (int) data_get($json, 'usageMetadata.candidatesTokenCount') : null;
        } elseif ($provider === AiProvider::Cloudflare) {
            $content = data_get($json, 'result.response') ?? data_get($json, 'result.choices.0.message.content');
            $promptTokens = is_numeric(data_get($json, 'result.usage.prompt_tokens')) ? (int) data_get($json, 'result.usage.prompt_tokens') : null;
            $completionTokens = is_numeric(data_get($json, 'result.usage.completion_tokens')) ? (int) data_get($json, 'result.usage.completion_tokens') : null;
        } else {
            $content = data_get($json, 'choices.0.message.content');
            $promptTokens = is_numeric(data_get($json, 'usage.prompt_tokens')) ? (int) data_get($json, 'usage.prompt_tokens') : null;
            $completionTokens = is_numeric(data_get($json, 'usage.completion_tokens')) ? (int) data_get($json, 'usage.completion_tokens') : null;
        }

        if (! is_string($content) || trim($content) === '') {
            return [
                'ok' => false,
                'provider' => $provider->value,
                'model' => $modelId,
                'content' => '',
                'prompt_tokens' => $promptTokens,
                'completion_tokens' => $completionTokens,
                'quota_remaining' => $quotaRemaining,
                'latency_ms' => $latencyMs,
                'error_code' => 'empty_response',
                'error_message' => 'Parallel model returned an empty response.',
            ];
        }

        return [
            'ok' => true,
            'provider' => $provider->value,
            'model' => $modelId,
            'content' => trim($content),
            'prompt_tokens' => $promptTokens,
            'completion_tokens' => $completionTokens,
            'quota_remaining' => $quotaRemaining,
            'latency_ms' => $latencyMs,
            'error_code' => null,
            'error_message' => null,
        ];
    }

    private function extractQuotaHeader(Response $response): ?int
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
     * @return array{
     *     ok: false,
     *     provider: string,
     *     model: string,
     *     content: string,
     *     prompt_tokens: null,
     *     completion_tokens: null,
     *     quota_remaining: null,
     *     latency_ms: int,
     *     error_code: string,
     *     error_message: string
     * }
     */
    private function failure(AiProvider $provider, string $modelId, int $latencyMs, string $code, string $message): array
    {
        return [
            'ok' => false,
            'provider' => $provider->value,
            'model' => $modelId,
            'content' => '',
            'prompt_tokens' => null,
            'completion_tokens' => null,
            'quota_remaining' => null,
            'latency_ms' => $latencyMs,
            'error_code' => $code,
            'error_message' => $message,
        ];
    }
}
