<?php

declare(strict_types=1);

namespace App\Services\AI\Parallel;

use App\Enums\AiProvider;

class ParallelRequestFactory
{
    /**
     * Build a provider-specific HTTP request spec ready for concurrent Http::pool() dispatch.
     *
     * @param  list<array{role: string, content: string}>  $messages
     * @param  array{temperature?: float, max_output_tokens?: int}  $options
     * @return array{url: string, headers: array<string, string>, payload: array<string, mixed>}
     */
    public function build(
        AiProvider $provider,
        string $modelId,
        string $systemInstruction,
        array $messages,
        array $options = [],
    ): array {
        $temperature = (float) ($options['temperature'] ?? 0.4);
        $maxTokens = (int) ($options['max_output_tokens'] ?? config('ai.default_max_output_tokens', 1024));

        if ($provider === AiProvider::Gemini) {
            $baseUrl = rtrim((string) (config('services.gemini.base_url') ?: config('ai.providers.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta')), '/');
            $contents = array_map(static fn (array $m): array => [
                'role' => $m['role'] === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $m['content']]],
            ], $messages);

            return [
                'url' => "{$baseUrl}/models/{$modelId}:generateContent",
                'headers' => [
                    'x-goog-api-key' => (string) config('services.gemini.api_key', ''),
                    'Content-Type' => 'application/json',
                ],
                'payload' => [
                    'systemInstruction' => ['parts' => [['text' => $systemInstruction]]],
                    'contents' => $contents,
                    'generationConfig' => [
                        'temperature' => $temperature,
                        'maxOutputTokens' => $maxTokens,
                    ],
                ],
            ];
        }

        $chatMessages = array_merge(
            [['role' => 'system', 'content' => $systemInstruction]],
            array_map(static fn (array $m): array => [
                'role' => $m['role'] === 'assistant' ? 'assistant' : 'user',
                'content' => $m['content'],
            ], $messages),
        );

        if ($provider === AiProvider::Cloudflare) {
            $accountId = (string) config('ai.providers.cloudflare.account_id', '');
            $baseUrl = rtrim((string) config('ai.providers.cloudflare.base_url', 'https://api.cloudflare.com/client/v4/accounts'), '/');

            return [
                'url' => "{$baseUrl}/{$accountId}/ai/run/{$modelId}",
                'headers' => [
                    'Authorization' => 'Bearer '.(string) config('ai.providers.cloudflare.api_key', ''),
                    'Content-Type' => 'application/json',
                ],
                'payload' => [
                    'messages' => $chatMessages,
                    'temperature' => $temperature,
                    'max_tokens' => $maxTokens,
                ],
            ];
        }

        // OpenAI-compatible providers: OpenRouter, Groq, NVIDIA NIM, Cerebras
        $baseUrl = rtrim((string) config("ai.providers.{$provider->value}.base_url", ''), '/');
        $headers = [
            'Authorization' => 'Bearer '.(string) config("ai.providers.{$provider->value}.api_key", ''),
            'Content-Type' => 'application/json',
        ];

        if ($provider === AiProvider::OpenRouter) {
            $headers['HTTP-Referer'] = (string) config('ai.providers.openrouter.site_url', config('app.url', 'http://localhost'));
            $headers['X-Title'] = (string) config('ai.providers.openrouter.site_name', config('app.name', 'Xirluxxkodo'));
        }

        return [
            'url' => "{$baseUrl}/chat/completions",
            'headers' => $headers,
            'payload' => [
                'model' => $modelId,
                'messages' => $chatMessages,
                'temperature' => $temperature,
                'max_tokens' => $maxTokens,
            ],
        ];
    }
}
