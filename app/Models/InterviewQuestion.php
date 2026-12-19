<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InterviewQuestion extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'job_readiness_domain_id',
        'learning_path_id',
        'category',
        'difficulty',
        'question',
        'ideal_answer_guide',
        'follow_up_tip',
        'sort_order',
        'is_published',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<JobReadinessDomain, $this>
     */
    public function domain(): BelongsTo
    {
        return $this->belongsTo(JobReadinessDomain::class, 'job_readiness_domain_id');
    }

    /**
     * @return BelongsTo<LearningPath, $this>
     */
    public function learningPath(): BelongsTo
    {
        return $this->belongsTo(LearningPath::class);
    }
}
