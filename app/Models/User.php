<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Only safe profile fields are mass-assignable.
     * Privileged columns (role_id, total_xp, current_level) must be updated explicitly.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'timezone',
        'theme_preference',
        'leaderboard_opt_in',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'total_xp' => 'integer',
            'current_level' => 'integer',
            'leaderboard_opt_in' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function hasRole(UserRole $role): bool
    {
        return $this->role?->slug === $role->value;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(UserRole::Admin);
    }

    public function isLearner(): bool
    {
        return $this->hasRole(UserRole::Learner);
    }

    /**
     * @return HasMany<UserLearningPath, $this>
     */
    public function learningPathEnrollments(): HasMany
    {
        return $this->hasMany(UserLearningPath::class);
    }

    /**
     * @return HasMany<UserLessonProgress, $this>
     */
    public function lessonProgress(): HasMany
    {
        return $this->hasMany(UserLessonProgress::class);
    }

    /**
     * @return HasMany<UserModuleProgress, $this>
     */
    public function moduleProgress(): HasMany
    {
        return $this->hasMany(UserModuleProgress::class);
    }

    /**
     * @return HasMany<UserLessonNote, $this>
     */
    public function lessonNotes(): HasMany
    {
        return $this->hasMany(UserLessonNote::class);
    }

    /**
     * @return HasMany<ExerciseAttempt, $this>
     */
    public function exerciseAttempts(): HasMany
    {
        return $this->hasMany(ExerciseAttempt::class);
    }

    /**
     * @return HasMany<QuizAttempt, $this>
     */
    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    /**
     * @return HasMany<UserXp, $this>
     */
    public function xpLedger(): HasMany
    {
        return $this->hasMany(UserXp::class);
    }

    /**
     * @return HasOne<UserStreak, $this>
     */
    public function streak(): HasOne
    {
        return $this->hasOne(UserStreak::class);
    }

    /**
     * @return HasMany<UserAchievement, $this>
     */
    public function userAchievements(): HasMany
    {
        return $this->hasMany(UserAchievement::class);
    }

    /**
     * @return HasMany<UserMission, $this>
     */
    public function userMissions(): HasMany
    {
        return $this->hasMany(UserMission::class);
    }

    /**
     * @return HasMany<AiConversation, $this>
     */
    public function aiConversations(): HasMany
    {
        return $this->hasMany(AiConversation::class);
    }

    public function activeLearningPath(): ?LearningPath
    {
        return $this->learningPathEnrollments()
            ->where('is_active', true)
            ->with('learningPath')
            ->first()
            ?->learningPath;
    }
}
