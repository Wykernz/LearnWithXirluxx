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
        'unlimited_mode',
        'parallel_enabled',
        'max_parallel_models',
        'parallel_timeout_seconds',
        'allow_paid_fallback',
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
            'unlimited_mode' => 'boolean',
            'parallel_enabled' => 'boolean',
            'max_parallel_models' => 'integer',
            'parallel_timeout_seconds' => 'integer',
            'allow_paid_fallback' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return self::query()->first() ?? new self([
            'is_enabled' => (bool) config('services.gemini.enabled', true),
            'daily_user_limit' => (int) config('services.gemini.daily_user_limit', 15),
            'requests_per_minute' => 5,
            'unlimited_mode' => (bool) config('ai.unlimited_chat', true),
            'parallel_enabled' => (bool) config('ai.parallel.enabled', true),
            'max_parallel_models' => (int) config('ai.parallel.max_models', 6),
            'parallel_timeout_seconds' => (int) config('ai.parallel.timeout_seconds', 20),
            'allow_paid_fallback' => (bool) config('ai.allow_paid_models', false),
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
