<?php

declare(strict_types=1);

namespace App\Services\Gamification;

use App\Models\User;
use App\Models\UserStreak;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class StreakService
{
    /**
     * Record a learning day in the learner's configured timezone.
     * - Same day: preserves current streak
     * - Consecutive day: increments current streak
     * - Missed one or more days: resets current streak to 1 while preserving longest_streak
     */
    public function recordActivity(User $user, ?CarbonInterface $now = null): UserStreak
    {
        $tz = $user->timezone ?: 'UTC';
        $today = ($now ? Carbon::instance($now) : Carbon::now())->setTimezone($tz)->startOfDay();
        $todayStr = $today->toDateString();

        return DB::transaction(function () use ($user, $today, $todayStr): UserStreak {
            $streak = UserStreak::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (! $streak) {
                return UserStreak::query()->create([
                    'user_id' => $user->id,
                    'current_streak' => 1,
                    'longest_streak' => 1,
                    'last_activity_date' => $todayStr,
                ]);
            }

            if ($streak->last_activity_date === null) {
                $streak->fill([
                    'current_streak' => 1,
                    'longest_streak' => max(1, $streak->longest_streak),
                    'last_activity_date' => $todayStr,
                ])->save();

                return $streak;
            }

            $lastDate = Carbon::parse($streak->last_activity_date->toDateString(), $today->getTimezone())->startOfDay();
            $diffDays = (int) $lastDate->diffInDays($today, false);

            if ($diffDays <= 0) {
                return $streak;
            }

            $newCurrent = $diffDays === 1 ? $streak->current_streak + 1 : 1;
            $newLongest = max($streak->longest_streak, $newCurrent);

            $streak->fill([
                'current_streak' => $newCurrent,
                'longest_streak' => $newLongest,
                'last_activity_date' => $todayStr,
            ])->save();

            return $streak;
        });
    }
}
