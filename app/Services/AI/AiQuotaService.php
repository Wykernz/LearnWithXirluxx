<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Models\AiSetting;
use App\Models\AiUsageLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\RateLimiter;

class AiQuotaService
{
    public function __construct(
        private readonly ModelRegistryService $registry,
    ) {}

    /**
     * Verify whether the learner can make an AI Tutor request right now.
     *
     * @return array{
     *     allowed: bool,
     *     reason: ?string,
     *     error_code: ?string,
     *     used_today: int,
     *     daily_limit: int,
     *     remaining_today: int
     * }
     */
    public function check(User $user): array
    {
        $settings = AiSetting::current();
        $dailyLimit = max(1, $settings->daily_user_limit);
        $usedToday = $this->usedTodayCount($user);
        $remaining = max(0, $dailyLimit - $usedToday);

        if (! $settings->is_enabled) {
            return [
                'allowed' => false,
                'reason' => 'Xirluxxkodo AI Tutor is currently paused by the administrator. Built-in lesson hints and exercises remain fully available.',
                'error_code' => 'disabled',
                'used_today' => $usedToday,
                'daily_limit' => $dailyLimit,
                'remaining_today' => $remaining,
            ];
        }

        if (! $this->registry->hasAnyConfiguredProvider()) {
            return [
                'allowed' => false,
                'reason' => 'Gemini API key is not configured yet. Add GEMINI_API_KEY (or another supported AI provider key) in your .env file to enable live AI Tutor replies—your lessons, exercises, and built-in hints continue working normally.',
                'error_code' => 'missing_api_key',
                'used_today' => $usedToday,
                'daily_limit' => $dailyLimit,
                'remaining_today' => $remaining,
            ];
        }

        if ($usedToday >= $dailyLimit) {
            return [
                'allowed' => false,
                'reason' => "You have reached your daily AI Tutor limit ({$dailyLimit} requests/day to protect free-tier quotas). Your quota resets tomorrow—meanwhile, try the lesson's built-in progressive hints!",
                'error_code' => 'quota_exceeded',
                'used_today' => $usedToday,
                'daily_limit' => $dailyLimit,
                'remaining_today' => 0,
            ];
        }

        $rpmKey = 'ai-tutor:rpm:user:'.$user->id;
        $maxPerMinute = max(1, $settings->requests_per_minute);

        if (RateLimiter::tooManyAttempts($rpmKey, $maxPerMinute)) {
            $seconds = RateLimiter::availableIn($rpmKey);

            return [
                'allowed' => false,
                'reason' => "You are sending messages too quickly. Please wait {$seconds} seconds before asking again.",
                'error_code' => 'rate_limited',
                'used_today' => $usedToday,
                'daily_limit' => $dailyLimit,
                'remaining_today' => $remaining,
            ];
        }

        return [
            'allowed' => true,
            'reason' => null,
            'error_code' => null,
            'used_today' => $usedToday,
            'daily_limit' => $dailyLimit,
            'remaining_today' => $remaining,
        ];
    }

    public function hitRateLimit(User $user): void
    {
        RateLimiter::hit('ai-tutor:rpm:user:'.$user->id, 60);
    }

    public function usedTodayCount(User $user): int
    {
        $tz = $user->timezone ?: 'UTC';
        $startOfLocalDayUtc = Carbon::now($tz)->startOfDay()->utc();

        return AiUsageLog::query()
            ->where('user_id', $user->id)
            ->where('status', 'success')
            ->where('created_at', '>=', $startOfLocalDayUtc)
            ->count();
    }
}
