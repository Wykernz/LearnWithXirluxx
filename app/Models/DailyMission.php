<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyMission extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'title',
        'description',
        'action_type',
        'target_count',
        'xp_reward',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_count' => 'integer',
            'xp_reward' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<UserMission, $this>
     */
    public function userMissions(): HasMany
    {
        return $this->hasMany(UserMission::class);
    }
}
