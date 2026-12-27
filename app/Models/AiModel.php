<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AiProvider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AiModel extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'provider',
        'model_id',
        'display_name',
        'is_enabled',
        'is_paid',
        'context_window',
        'input_cost_per_million',
        'output_cost_per_million',
        'capabilities',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'provider' => AiProvider::class,
            'is_enabled' => 'boolean',
            'is_paid' => 'boolean',
            'context_window' => 'integer',
            'input_cost_per_million' => 'float',
            'output_cost_per_million' => 'float',
            'capabilities' => 'array',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @param  Builder<AiModel>  $query
     * @return Builder<AiModel>
     */
    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('is_enabled', true);
    }

    /**
     * @param  Builder<AiModel>  $query
     * @return Builder<AiModel>
     */
    public function scopeFreeOnly(Builder $query): Builder
    {
        return $query->where('is_paid', false);
    }

    /**
     * @param  Builder<AiModel>  $query
     * @return Builder<AiModel>
     */
    public function scopeForProvider(Builder $query, AiProvider|string $provider): Builder
    {
        $value = $provider instanceof AiProvider ? $provider->value : $provider;

        return $query->where('provider', $value);
    }
}
