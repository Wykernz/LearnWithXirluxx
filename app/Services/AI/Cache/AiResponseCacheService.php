<?php

declare(strict_types=1);

namespace App\Services\AI\Cache;

use App\Enums\AiRequestCategory;
use Illuminate\Support\Facades\Cache;

class AiResponseCacheService
{
    public function __construct(
        private readonly CacheEligibilityPolicy $eligibilityPolicy,
    ) {}

    public function isEligible(
        AiRequestCategory $category,
        string $userMessage,
        ?string $submittedCode,
        bool $isDebugging,
        bool $requestNextHint,
        int $priorConversationTurns,
        bool $hasExerciseContext,
    ): bool {
        return $this->eligibilityPolicy->isCacheable(
            category: $category,
            userMessage: $userMessage,
            submittedCode: $submittedCode,
            isDebugging: $isDebugging,
            requestNextHint: $requestNextHint,
            priorConversationTurns: $priorConversationTurns,
            hasExerciseContext: $hasExerciseContext,
        );
    }

    /**
     * Build a deterministic, non-personalized shared cache key scoped to curriculum context.
     */
    public function buildKey(
        AiRequestCategory $category,
        string $userMessage,
        ?string $language,
        ?string $framework,
        ?string $lessonSlug,
    ): string {
        $normalizedPrompt = preg_replace('/\s+/', ' ', strtolower(trim($userMessage))) ?? '';

        $fingerprint = json_encode([
            'category' => $category->value,
            'language' => strtolower(trim((string) $language)),
            'framework' => strtolower(trim((string) $framework)),
            'lesson_slug' => strtolower(trim((string) $lessonSlug)),
            'prompt' => $normalizedPrompt,
        ], JSON_THROW_ON_ERROR);

        $prefix = (string) config('ai.cache.key_prefix', 'xirluxx:ai:shared:v1:');

        return $prefix.hash('sha256', $fingerprint);
    }

    /**
     * @return ?array{
     *     provider: string,
     *     model: string,
     *     content: string
     * }
     */
    public function get(string $key): ?array
    {
        $cached = Cache::get($key);
        if (! is_array($cached) || ! is_string($cached['content'] ?? null)) {
            return null;
        }

        return [
            'provider' => (string) ($cached['provider'] ?? 'cache'),
            'model' => (string) ($cached['model'] ?? 'cached'),
            'content' => $cached['content'],
        ];
    }

    public function put(string $key, string $provider, string $model, string $content): void
    {
        $ttl = max(60, (int) config('ai.cache.ttl_seconds', 3600));

        Cache::put($key, [
            'provider' => $provider,
            'model' => $model,
            'content' => $content,
        ], $ttl);
    }
}
