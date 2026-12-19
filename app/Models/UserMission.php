<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserMission extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'daily_mission_id',
        'mission_date',
        'progress_count',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mission_date' => 'date',
            'progress_count' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<DailyMission, $this>
     */
    public function dailyMission(): BelongsTo
    {
        return $this->belongsTo(DailyMission::class);
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }
}
