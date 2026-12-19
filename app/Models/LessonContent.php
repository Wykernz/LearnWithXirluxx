<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LessonStepType;
use Database\Factories\LessonContentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonContent extends Model
{
    /** @use HasFactory<LessonContentFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'lesson_id',
        'step_number',
        'step_type',
        'heading',
        'content_markdown',
        'code_snippet',
        'code_language',
        'line_explanations',
        'expected_output',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'step_number' => 'integer',
            'step_type' => LessonStepType::class,
            'line_explanations' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
