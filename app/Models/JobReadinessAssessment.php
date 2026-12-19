<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobReadinessAssessment extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'learning_path_id',
        'domain_scores',
        'overall_score',
        'is_job_ready',
        'skill_gaps',
        'github_checklist',
        'assessed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'domain_scores' => 'array',
            'overall_score' => 'integer',
            'is_job_ready' => 'boolean',
            'skill_gaps' => 'array',
            'github_checklist' => 'array',
            'assessed_at' => 'datetime',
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
     * @return BelongsTo<LearningPath, $this>
     */
    public function learningPath(): BelongsTo
    {
        return $this->belongsTo(LearningPath::class);
    }
}
