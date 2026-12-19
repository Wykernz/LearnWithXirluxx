<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'learning_path_id',
        'slug',
        'title',
        'difficulty',
        'summary',
        'description_md',
        'learning_objectives',
        'features_md',
        'suggested_schema_md',
        'acceptance_criteria_md',
        'testing_requirements_md',
        'deployment_guide_md',
        'portfolio_template_md',
        'estimated_hours',
        'xp_reward',
        'sort_order',
        'is_published',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'learning_objectives' => 'array',
            'estimated_hours' => 'integer',
            'xp_reward' => 'integer',
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsTo<LearningPath, $this>
     */
    public function learningPath(): BelongsTo
    {
        return $this->belongsTo(LearningPath::class);
    }

    /**
     * @return HasMany<ProjectMilestone, $this>
     */
    public function milestones(): HasMany
    {
        return $this->hasMany(ProjectMilestone::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<ProjectSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(ProjectSubmission::class);
    }
}
