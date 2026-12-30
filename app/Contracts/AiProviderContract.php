<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\AiProvider;

interface AiProviderContract
{
    public function provider(): AiProvider;

    public function isConfigured(): bool;

    /**
     * Send a normalized chat request to the underlying LLM provider.
     *
     * @param  list<array{role: string, content: string}>  $messages
     * @param  array{
     *     temperature?: float,
     *     max_output_tokens?: int,
     *     expect_json?: bool,
     *     timeout?: int
     * }  $options
     * @return array{
     *     ok: bool,
     *     provider: string,
     *     model: string,
     *     content: string,
     *     prompt_tokens: ?int,
     *     completion_tokens: ?int,
     *     quota_remaining: ?int,
     *     latency_ms: int,
     *     http_status: ?int,
     *     error_code: ?string,
     *     error_message: ?string,
     *     raw: ?array<string, mixed>
     * }
     */
    public function complete(
        string $model,
        string $systemInstruction,
        array $messages,
        array $options = [],
    ): array;
}
