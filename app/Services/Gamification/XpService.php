<?php

declare(strict_types=1);

namespace App\Services\Gamification;

use App\Models\User;
use App\Models\UserXp;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class XpService
{
    public const XP_PER_LEVEL = 100;

    /**
     * Award XP idempotently using a unique ledger key so duplicate submissions never double-reward.
     */
    public function award(
        User $user,
        string $idempotencyKey,
        string $sourceType,
        ?int $sourceId,
        int $points,
        string $description,
    ): ?UserXp {
        if ($points <= 0) {
            return null;
        }

        return DB::transaction(function () use ($user, $idempotencyKey, $sourceType, $sourceId, $points, $description): ?UserXp {
            if (UserXp::query()->where('idempotency_key', $idempotencyKey)->exists()) {
                return null;
            }

            try {
                $entry = UserXp::query()->create([
                    'user_id' => $user->id,
                    'idempotency_key' => $idempotencyKey,
                    'source_type' => $sourceType,
                    'source_id' => $sourceId,
                    'points' => $points,
                    'description' => $description,
                    'awarded_at' => now(),
                ]);
            } catch (QueryException) {
                // Concurrent duplicate key insert: safely treat as already awarded.
                return null;
            }

            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $totalXp = (int) UserXp::query()->where('user_id', $user->id)->sum('points');
            $newLevel = $this->calculateLevel($totalXp);

            $lockedUser->forceFill([
                'total_xp' => $totalXp,
                'current_level' => $newLevel,
            ])->save();

            $user->forceFill([
                'total_xp' => $totalXp,
                'current_level' => $newLevel,
            ]);

            return $entry;
        });
    }

    public function calculateLevel(int $totalXp): int
    {
        return max(1, (int) floor(max(0, $totalXp) / self::XP_PER_LEVEL) + 1);
    }

    /**
     * Return progress details inside the learner's current level.
     *
     * @return array{current_level: int, xp_in_level: int, xp_needed: int, percentage: int}
     */
    public function levelProgress(int $totalXp): array
    {
        $safeXp = max(0, $totalXp);
        $level = $this->calculateLevel($safeXp);
        $xpInLevel = $safeXp % self::XP_PER_LEVEL;

        return [
            'current_level' => $level,
            'xp_in_level' => $xpInLevel,
            'xp_needed' => self::XP_PER_LEVEL,
            'percentage' => (int) round(($xpInLevel / self::XP_PER_LEVEL) * 100),
        ];
    }

    /**
     * Build a 7-day XP activity series in the learner's local timezone for the Dashboard chart.
     *
     * @return list<array{date: string, label: string, points: int, height_pct: int}>
     */
    public function weeklyActivity(User $user): array
    {
        $tz = $user->timezone ?: 'UTC';
        $today = Carbon::now($tz)->startOfDay();
        $startUtc = $today->copy()->subDays(6)->utc();

        $entries = UserXp::query()
            ->where('user_id', $user->id)
            ->where('awarded_at', '>=', $startUtc)
            ->get(['points', 'awarded_at']);

        $totalsByDate = [];
        foreach ($entries as $entry) {
            $localDate = $entry->awarded_at->copy()->setTimezone($tz)->toDateString();
            $totalsByDate[$localDate] = ($totalsByDate[$localDate] ?? 0) + $entry->points;
        }

        $days = [];
        $maxPoints = 0;

        for ($i = 6; $i >= 0; $i--) {
            $day = $today->copy()->subDays($i);
            $dateStr = $day->toDateString();
            $pts = $totalsByDate[$dateStr] ?? 0;
            $maxPoints = max($maxPoints, $pts);

            $days[] = [
                'date' => $dateStr,
                'label' => $day->format('D'),
                'points' => $pts,
                'height_pct' => 0,
            ];
        }

        foreach ($days as &$day) {
            $day['height_pct'] = $maxPoints > 0 ? (int) round(($day['points'] / $maxPoints) * 100) : 0;
        }

        return $days;
    }
}
