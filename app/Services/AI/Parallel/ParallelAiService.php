<?php

declare(strict_types=1);

namespace App\Services\AI\Parallel;

use App\Enums\AiProvider;
use App\Enums\AiRequestCategory;
use App\Enums\ParallelAnalysisRole;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ParallelAiService
{
    public function __construct(
        private readonly ParallelEligibilityPolicy $policy,
        private readonly ParallelRequestFactory $requestFactory,
        private readonly ParallelResponseNormalizer $normalizer,
        private readonly ParallelSynthesisService $synthesis,
    ) {}

    /**
     * Dispatch 2-3 configured models concurrently via Http::pool() and synthesize their findings.
     *
     * @param  list<array{provider: AiProvider, model_id: string, is_paid: bool, is_fallback: bool}>  $candidates
     * @param  list<array{role: string, content: string}>  $messages
     * @param  array{temperature?: float, max_output_tokens?: int}  $options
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
     *     is_parallel: bool,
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
     *         is_fallback: bool,
     *         is_parallel: bool
     *     }>
     * }
     */
    public function execute(
        AiRequestCategory $category,
        array $candidates,
        string $systemInstruction,
        array $messages,
        array $options = [],
    ): array {
        $maxModels = $this->policy->resolveMaxModels();
        $timeout = $this->policy->resolveTimeoutSeconds();
        $selected = array_slice($candidates, 0, $maxModels);
        $roles = ParallelAnalysisRole::cases();

        $jobs = [];
        foreach ($selected as $idx => $candidate) {
            $role = $roles[$idx] ?? ParallelAnalysisRole::EdgeCases;
            $roleInstruction = $systemInstruction."\n\nPARALLEL SPECIALIST ROLE ({$role->label()}):\n{$role->instruction()}";
            $spec = $this->requestFactory->build(
                provider: $candidate['provider'],
                modelId: $candidate['model_id'],
                systemInstruction: $roleInstruction,
                messages: $messages,
                options: $options,
            );

            $jobs["slot_{$idx}"] = [
                'provider' => $candidate['provider'],
                'model_id' => $candidate['model_id'],
                'role' => $role,
                'spec' => $spec,
            ];
        }

        $startedAt = microtime(true);

        /** @var array<string, Response|Throwable> $responses */
        $responses = Http::pool(function (Pool $pool) use ($jobs, $timeout): void {
            foreach ($jobs as $slotKey => $job) {
                $pool->as($slotKey)
                    ->withHeaders($job['spec']['headers'])
                    ->timeout($timeout)
                    ->post($job['spec']['url'], $job['spec']['payload']);
            }
        });

        $totalLatencyMs = (int) round((microtime(true) - $startedAt) * 1000);

        $attempts = [];
        $successfulAnalyses = [];
        $totalPromptTokens = 0;
        $totalCompletionTokens = 0;
        $hasTokenData = false;
        $primarySucceededProvider = null;
        $primarySucceededModel = null;
        $firstQuota = null;

        foreach ($jobs as $slotKey => $job) {
            $raw = $responses[$slotKey] ?? new \RuntimeException('Missing pooled response.');
            $normalized = $this->normalizer->normalize($job['provider'], $job['model_id'], $raw, $totalLatencyMs);

            $attempts[] = [
                'provider' => $normalized['provider'],
                'model' => $normalized['model'],
                'ok' => $normalized['ok'],
                'prompt_tokens' => $normalized['prompt_tokens'],
                'completion_tokens' => $normalized['completion_tokens'],
                'quota_remaining' => $normalized['quota_remaining'],
                'latency_ms' => $normalized['latency_ms'],
                'error_code' => $normalized['error_code'],
                'is_fallback' => false,
                'is_parallel' => true,
            ];

            if ($normalized['ok']) {
                $primarySucceededProvider ??= $normalized['provider'];
                $primarySucceededModel ??= $normalized['model'];
                $firstQuota ??= $normalized['quota_remaining'];

                if ($normalized['prompt_tokens'] !== null || $normalized['completion_tokens'] !== null) {
                    $hasTokenData = true;
                    $totalPromptTokens += $normalized['prompt_tokens'] ?? 0;
                    $totalCompletionTokens += $normalized['completion_tokens'] ?? 0;
                }

                $successfulAnalyses[] = [
                    'role' => $job['role'],
                    'provider' => $normalized['provider'],
                    'model' => $normalized['model'],
                    'content' => $normalized['content'],
                ];
            } else {
                Log::warning('Xirluxxkodo parallel AI model slot failed', [
                    'category' => $category->value,
                    'provider' => $normalized['provider'],
                    'model' => $normalized['model'],
                    'error_code' => $normalized['error_code'],
                ]);
            }
        }

        if ($successfulAnalyses === []) {
            return [
                'ok' => false,
                'category' => $category->value,
                'provider' => $attempts[0]['provider'] ?? null,
                'model' => $attempts[0]['model'] ?? null,
                'content' => '',
                'prompt_tokens' => null,
                'completion_tokens' => null,
                'quota_remaining' => null,
                'latency_ms' => $totalLatencyMs,
                'was_fallback' => false,
                'is_parallel' => true,
                'error_code' => $attempts[0]['error_code'] ?? 'parallel_all_failed',
                'error_message' => 'All parallel AI models failed or timed out. Please try again in standard mode.',
                'attempts' => $attempts,
            ];
        }

        return [
            'ok' => true,
            'category' => $category->value,
            'provider' => $primarySucceededProvider,
            'model' => $primarySucceededModel,
            'content' => $this->synthesis->synthesize($successfulAnalyses, count($jobs)),
            'prompt_tokens' => $hasTokenData ? $totalPromptTokens : null,
            'completion_tokens' => $hasTokenData ? $totalCompletionTokens : null,
            'quota_remaining' => $firstQuota,
            'latency_ms' => $totalLatencyMs,
            'was_fallback' => false,
            'is_parallel' => true,
            'error_code' => null,
            'error_message' => null,
            'attempts' => $attempts,
        ];
    }
}
