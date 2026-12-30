<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiUsageLog extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'ai_conversation_id',
        'provider',
        'model',
        'request_category',
        'prompt_tokens',
        'completion_tokens',
        'estimated_cost_usd',
        'quota_remaining',
        'latency_ms',
        'was_cached',
        'was_fallback',
        'is_parallel',
        'status',
        'error_code',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'prompt_tokens' => 'integer',
            'completion_tokens' => 'integer',
            'estimated_cost_usd' => 'float',
            'quota_remaining' => 'integer',
            'latency_ms' => 'integer',
            'was_cached' => 'boolean',
            'was_fallback' => 'boolean',
            'is_parallel' => 'boolean',
        ];
    }

    /**
     * @param  Builder<AiUsageLog>  $query
     * @return Builder<AiUsageLog>
     */
    public function scopeSuccessful(Builder $query): Builder
    {
        return $query->where('status', 'success');
    }

    /**
     * @param  Builder<AiUsageLog>  $query
     * @return Builder<AiUsageLog>
     */
    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('status', '!=', 'success');
    }

    /**
     * @param  Builder<AiUsageLog>  $query
     * @return Builder<AiUsageLog>
     */
    public function scopeSince(Builder $query, CarbonInterface $since): Builder
    {
        return $query->where('created_at', '>=', $since);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<AiConversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'ai_conversation_id');
    }
}
