<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ExecutionMode;
use App\Enums\ExerciseDifficulty;
use App\Enums\ExerciseType;
use Database\Factories\ExerciseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exercise extends Model
{
    /** @use HasFactory<ExerciseFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'lesson_id',
        'slug',
        'title',
        'type',
        'execution_mode',
        'difficulty',
        'learning_objective',
        'problem_description',
        'starter_code',
        'code_language',
        'expected_behavior',
        'example_input',
        'example_output',
        'options',
        'hints',
        'explanation',
        'xp_reward',
        'is_required',
        'sort_order',
        'is_published',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ExerciseType::class,
            'execution_mode' => ExecutionMode::class,
            'difficulty' => ExerciseDifficulty::class,
            'options' => 'array',
            'hints' => 'array',
            'xp_reward' => 'integer',
            'is_required' => 'boolean',
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * @return HasMany<ExerciseTestCase, $this>
     */
    public function testCases(): HasMany
    {
        return $this->hasMany(ExerciseTestCase::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<ExerciseAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(ExerciseAttempt::class);
    }
}
