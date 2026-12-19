<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Achievement extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'title',
        'description',
        'icon',
        'badge_variant',
        'criteria_type',
        'criteria_target',
        'xp_bonus',
        'sort_order',
        'is_published',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'criteria_target' => 'integer',
            'xp_bonus' => 'integer',
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return HasMany<UserAchievement, $this>
     */
    public function unlocks(): HasMany
    {
        return $this->hasMany(UserAchievement::class);
    }
}
