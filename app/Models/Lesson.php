<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\LessonFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lesson extends Model
{
    /** @use HasFactory<LessonFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'module_id',
        'slug',
        'title',
        'summary',
        'learning_objectives',
        'estimated_minutes',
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
            'learning_objectives' => 'array',
            'estimated_minutes' => 'integer',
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
     * @param  Builder<Lesson>  $query
     * @return Builder<Lesson>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * @return BelongsTo<Module, $this>
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    /**
     * @return HasMany<LessonContent, $this>
     */
    public function contents(): HasMany
    {
        return $this->hasMany(LessonContent::class)->orderBy('step_number');
    }

    /**
     * Lessons that must be completed before this lesson unlocks.
     *
     * @return BelongsToMany<Lesson, $this>
     */
    public function prerequisites(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'lesson_prerequisites',
            'lesson_id',
            'prerequisite_lesson_id'
        )->withTimestamps();
    }

    /**
     * Lessons that depend on this lesson being completed first.
     *
     * @return BelongsToMany<Lesson, $this>
     */
    public function unlockedLessons(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'lesson_prerequisites',
            'prerequisite_lesson_id',
            'lesson_id'
        )->withTimestamps();
    }

    /**
     * @return HasMany<UserLessonProgress, $this>
     */
    public function userProgress(): HasMany
    {
        return $this->hasMany(UserLessonProgress::class);
    }

    /**
     * @return HasMany<UserLessonNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(UserLessonNote::class);
    }

    /**
     * @return HasMany<Exercise, $this>
     */
    public function exercises(): HasMany
    {
        return $this->hasMany(Exercise::class)->orderBy('sort_order');
    }
}
