<?php

declare(strict_types=1);

namespace App\Services\AI\Routing;

class RetryPolicy
{
    /**
     * @var list<string>
     */
    private const DEFAULT_TRANSIENT_ERRORS = [
        'connection_timeout',
        'http_500',
        'http_502',
        'http_503',
        'http_504',
    ];

    public function clampMaxRetries(int $configured): int
    {
        $hardCap = max(0, min(2, (int) config('ai.routing.max_retries_cap', 2)));

        return max(0, min($hardCap, $configured));
    }

    public function shouldRetry(?string $errorCode, int $attemptsSoFar, int $maxRetries): bool
    {
        if ($errorCode === null || $attemptsSoFar > $maxRetries) {
            return false;
        }

        /** @var list<string> $transientCodes */
        $transientCodes = config('ai.routing.transient_error_codes', self::DEFAULT_TRANSIENT_ERRORS);

        return in_array($errorCode, $transientCodes, true);
    }
}
