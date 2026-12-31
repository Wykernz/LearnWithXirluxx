<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Enums\AiRequestCategory;
use App\Services\AI\Parallel\ParallelAiService;
use App\Services\AI\Parallel\ParallelEligibilityPolicy;
use App\Services\AI\Routing\RetryPolicy;
use Illuminate\Support\Facades\Log;

class AiOrchestratorService
{
    public function __construct(
        private readonly ModelRouterService $router,
        private readonly ModelRegistryService $registry,
        private readonly RetryPolicy $retryPolicy,
        private readonly ParallelEligibilityPolicy $parallelPolicy,
        private readonly ParallelAiService $parallelService,
    ) {}

    /**
     * Execute concurrent multi-model analysis when eligible; otherwise fall back cleanly to standard routed execution.
     *
     * @param  list<array{role: string, content: string}>  $messages
     * @param  array{
     *     temperature?: float,
     *     max_output_tokens?: int,
     *     expect_json?: bool,
     *     timeout?: int
     * }  $options
     * @return array<string, mixed>
     */
    public function completeParallel(
        AiRequestCategory $category,
        string $systemInstruction,
        array $messages,
        array $options = [],
        bool $requestedByCaller = true,
    ): array {
        $plan = $this->router->resolvePlan($category);
        $candidates = $plan['candidates'];

        if (! $this->parallelPolicy->shouldUseParallel($category, $requestedByCaller, count($candidates))) {
            $single = $this->complete($category, $systemInstruction, $messages, $options);
            $single['is_parallel'] = false;

            return $single;
        }

        return $this->parallelService->execute(
            category: $category,
            candidates: $candidates,
            systemInstruction: $systemInstruction,
            messages: $messages,
            options: $options,
        );
    }

    /**
     * Execute a routed AI completion with bounded retries and automatic provider fallback.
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
     *     category: string,
     *     provider: ?string,
     *     model: ?string,
     *     content: string,
     *     prompt_tokens: ?int,
     *     completion_tokens: ?int,
     *     quota_remaining: ?int,
     *     latency_ms: int,
     *     was_fallback: bool,
     *     error_code: ?string,
     *     error_message: ?string,
     *     attempts: list<array{
     *         provider: string,
     *         model: string,
     *         ok: bool,
     *         prompt_tokens: ?int,
     *         completion_tokens: ?int,
     *         quota_remaining: ?int,
     *         latency_ms: int,
     *         error_code: ?string,
     *         is_fallback: bool
     *     }>
     * }
     */
    public function complete(
        AiRequestCategory $category,
        string $systemInstruction,
        array $messages,
        array $options = [],
    ): array {
        $plan = $this->router->resolvePlan($category);
        $candidates = $plan['candidates'];
        $maxRetries = $plan['max_retries'];

        if ($candidates === []) {
            return [
                'ok' => false,
                'category' => $category->value,
                'provider' => null,
                'model' => null,
                'content' => '',
                'prompt_tokens' => null,
                'completion_tokens' => null,
                'quota_remaining' => null,
                'latency_ms' => 0,
                'was_fallback' => false,
                'error_code' => 'missing_api_key',
                'error_message' => 'No configured AI provider is available for this request.',
                'attempts' => [],
            ];
        }

        $attempts = [];
        $lastResult = null;
        $hasPriorFailure = false;

        foreach ($candidates as $index => $candidate) {
            $driver = $this->registry->driver($candidate['provider']);
            $isFallback = $index > 0 || $hasPriorFailure || $candidate['is_fallback'];
            $attemptNumber = 0;

            while ($attemptNumber <= $maxRetries) {
                $attemptNumber++;

                $result = $driver->complete(
                    model: $candidate['model_id'],
                    systemInstruction: $systemInstruction,
                    messages: $messages,
                    options: $options,
                );

                $attempts[] = [
                    'provider' => $result['provider'],
                    'model' => $result['model'],
                    'ok' => $result['ok'],
                    'prompt_tokens' => $result['prompt_tokens'],
                    'completion_tokens' => $result['completion_tokens'],
                    'quota_remaining' => $result['quota_remaining'] ?? null,
                    'latency_ms' => $result['latency_ms'],
                    'error_code' => $result['error_code'],
                    'is_fallback' => $isFallback,
                ];

                if ($result['ok']) {
                    return [
                        'ok' => true,
                        'category' => $category->value,
                        'provider' => $result['provider'],
                        'model' => $result['model'],
                        'content' => $result['content'],
                        'prompt_tokens' => $result['prompt_tokens'],
                        'completion_tokens' => $result['completion_tokens'],
                        'quota_remaining' => $result['quota_remaining'] ?? null,
                        'latency_ms' => $result['latency_ms'],
                        'was_fallback' => $isFallback,
                        'error_code' => null,
                        'error_message' => null,
                        'attempts' => $attempts,
                    ];
                }

                $lastResult = $result;
                $hasPriorFailure = true;

                // Only retry on transient network/5xx errors within bounded limit; otherwise fall back immediately.
                if (! $this->retryPolicy->shouldRetry($result['error_code'], $attemptNumber, $maxRetries)) {
                    break;
                }
            }

            Log::info('Xirluxxkodo AI orchestrator falling back to next candidate', [
                'category' => $category->value,
                'failed_provider' => $candidate['provider']->value,
                'failed_model' => $candidate['model_id'],
                'error_code' => $lastResult['error_code'] ?? 'unknown',
            ]);
        }

        return [
            'ok' => false,
            'category' => $category->value,
            'provider' => $lastResult['provider'] ?? null,
            'model' => $lastResult['model'] ?? null,
            'content' => '',
            'prompt_tokens' => $lastResult['prompt_tokens'] ?? null,
            'completion_tokens' => $lastResult['completion_tokens'] ?? null,
            'quota_remaining' => $lastResult['quota_remaining'] ?? null,
            'latency_ms' => $lastResult['latency_ms'] ?? 0,
            'was_fallback' => count($candidates) > 1,
            'error_code' => $lastResult['error_code'] ?? 'provider_failed',
            'error_message' => $lastResult['error_message'] ?? 'All configured AI providers are temporarily unavailable.',
            'attempts' => $attempts,
        ];
    }
}
