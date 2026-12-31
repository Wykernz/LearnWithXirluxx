<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LessonProgressStatus;
use App\Enums\MasteryBand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserLessonProgress extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'lesson_id',
        'status',
        'started_at',
        'completed_at',
        'review_count',
        'last_reviewed_at',
        'mastery_score',
        'mastery_band',
        'weak_concepts',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => LessonProgressStatus::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'review_count' => 'integer',
            'last_reviewed_at' => 'datetime',
            'mastery_score' => 'integer',
            'mastery_band' => MasteryBand::class,
            'weak_concepts' => 'array',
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
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function isCompleted(): bool
    {
        return $this->status === LessonProgressStatus::Completed;
    }

    public function isBlockedByMastery(): bool
    {
        return $this->mastery_band !== null && ! $this->mastery_band->canAdvance();
    }
}
