<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AiRequestCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiRoutingRule extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'category',
        'primary_ai_model_id',
        'fallback_model_ids',
        'allow_paid_fallback',
        'max_retries',
        'is_enabled',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => AiRequestCategory::class,
            'fallback_model_ids' => 'array',
            'allow_paid_fallback' => 'boolean',
            'max_retries' => 'integer',
            'is_enabled' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<AiModel, $this>
     */
    public function primaryModel(): BelongsTo
    {
        return $this->belongsTo(AiModel::class, 'primary_ai_model_id');
    }
}
