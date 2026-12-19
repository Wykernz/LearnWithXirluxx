<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiSetting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'is_enabled',
        'daily_user_limit',
        'requests_per_minute',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'daily_user_limit' => 'integer',
            'requests_per_minute' => 'integer',
        ];
    }

    public static function current(): self
    {
        return self::query()->first() ?? new self([
            'is_enabled' => (bool) config('services.gemini.enabled', true),
            'daily_user_limit' => (int) config('services.gemini.daily_user_limit', 15),
            'requests_per_minute' => 5,
        ]);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
