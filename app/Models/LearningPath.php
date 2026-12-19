<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\LearningPathFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class LearningPath extends Model
{
    /** @use HasFactory<LearningPathFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'name',
        'language',
        'framework',
        'tagline',
        'description',
        'icon',
        'estimated_weeks',
        'sort_order',
        'is_published',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estimated_weeks' => 'integer',
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @param  Builder<LearningPath>  $query
     * @return Builder<LearningPath>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderBy('sort_order');
    }

    /**
     * @return HasMany<RoadmapStage, $this>
     */
    public function stages(): HasMany
    {
        return $this->hasMany(RoadmapStage::class)->orderBy('sort_order');
    }

    /**
     * @return HasManyThrough<Module, RoadmapStage, $this>
     */
    public function modules(): HasManyThrough
    {
        return $this->hasManyThrough(Module::class, RoadmapStage::class);
    }

    /**
     * @return HasMany<UserLearningPath, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(UserLearningPath::class);
    }
}
