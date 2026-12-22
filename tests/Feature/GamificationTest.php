<?php

declare(strict_types=1);

use App\Livewire\ExerciseRunner;
use App\Models\Achievement;
use App\Models\Exercise;
use App\Models\Lesson;
use App\Models\User;
use App\Models\UserAchievement;
use App\Models\UserXp;
use App\Services\Gamification\StreakService;
use App\Services\Gamification\XpService;
use Carbon\Carbon;
use Database\Seeders\ExerciseAndQuizSeeder;
use Database\Seeders\GamificationSeeder;
use Database\Seeders\LearningPathSeeder;
use Database\Seeders\PhpLaravelCurriculumSeeder;
use Livewire\Livewire;

test('completing a lesson awards XP once, starts streak, completes mission, and unlocks First Lesson badge', function (): void {
    $this->seed([
        LearningPathSeeder::class,
        PhpLaravelCurriculumSeeder::class,
        GamificationSeeder::class,
    ]);

    $learner = User::factory()->create();
    $lesson1 = Lesson::query()->where('slug', 'php-first-script')->firstOrFail();

    // Complete Lesson 1:
    // +50 XP (lesson) + 40 XP (complete-one-lesson daily mission) + 25 XP (First Lesson achievement bonus) = 115 XP => Level 2!
    $this->actingAs($learner)->post(route('lessons.complete', $lesson1));

    $learner->refresh();
    expect($learner->total_xp)->toBe(115)
        ->and($learner->current_level)->toBe(2)
        ->and($learner->streak->current_streak)->toBe(1)
        ->and($learner->streak->longest_streak)->toBe(1);

    $firstLessonBadge = Achievement::query()->where('slug', 'first-lesson')->firstOrFail();
    expect(UserAchievement::query()
        ->where('user_id', $learner->id)
        ->where('achievement_id', $firstLessonBadge->id)
        ->exists())->toBeTrue();

    // Re-submitting completion for the exact same lesson MUST NOT award duplicate XP
    $this->actingAs($learner)->post(route('lessons.complete', $lesson1));

    $learner->refresh();
    expect($learner->total_xp)->toBe(115)
        ->and(UserXp::query()->where('user_id', $learner->id)->where('source_type', 'lesson_completed')->count())->toBe(1);
});

test('solving the same exercise twice never awards duplicate XP', function (): void {
    $this->seed([
        LearningPathSeeder::class,
        PhpLaravelCurriculumSeeder::class,
        ExerciseAndQuizSeeder::class,
        GamificationSeeder::class,
    ]);

    $learner = User::factory()->create();
    $exercise = Exercise::query()->where('slug', 'php-first-script-predict-output')->firstOrFail();

    Livewire::actingAs($learner)
        ->test(ExerciseRunner::class, ['exercise' => $exercise])
        ->set('submittedAnswer', 'Hello Xirluxxkodo!')
        ->call('submit')
        ->assertSet('hasPassed', true);

    $xpAfterFirstPass = $learner->fresh()->total_xp;
    expect($xpAfterFirstPass)->toBe(50); // 25 exercise + 25 First Coding Challenge bonus

    // Submit the exact same correct answer again -> total XP must stay identical
    Livewire::actingAs($learner)
        ->test(ExerciseRunner::class, ['exercise' => $exercise])
        ->set('submittedAnswer', 'Hello Xirluxxkodo!')
        ->call('submit');

    expect($learner->fresh()->total_xp)->toBe($xpAfterFirstPass)
        ->and(UserXp::query()->where('user_id', $learner->id)->where('source_type', 'exercise_passed')->count())->toBe(1);
});

test('streak service handles same day, consecutive days, and missed days accurately in user timezone', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Manila']);
    $streaks = app(StreakService::class);

    // Day 1
    $s1 = $streaks->recordActivity($user, Carbon::parse('2026-12-10 09:00:00', 'Asia/Manila'));
    expect($s1->current_streak)->toBe(1)->and($s1->longest_streak)->toBe(1);

    // Same day later -> no double increment
    $s1Again = $streaks->recordActivity($user, Carbon::parse('2026-12-10 22:30:00', 'Asia/Manila'));
    expect($s1Again->current_streak)->toBe(1)->and($s1Again->longest_streak)->toBe(1);

    // Day 2 -> increments to 2
    $s2 = $streaks->recordActivity($user, Carbon::parse('2026-12-11 08:00:00', 'Asia/Manila'));
    expect($s2->current_streak)->toBe(2)->and($s2->longest_streak)->toBe(2);

    // Day 3 -> increments to 3
    $s3 = $streaks->recordActivity($user, Carbon::parse('2026-12-12 08:00:00', 'Asia/Manila'));
    expect($s3->current_streak)->toBe(3)->and($s3->longest_streak)->toBe(3);

    // Skip Day 4, return Day 5 -> resets current_streak to 1, preserves longest_streak = 3
    $s5 = $streaks->recordActivity($user, Carbon::parse('2026-12-14 08:00:00', 'Asia/Manila'));
    expect($s5->current_streak)->toBe(1)->and($s5->longest_streak)->toBe(3);
});

test('optional leaderboard only displays users who opted in', function (): void {
    $this->seed(GamificationSeeder::class);

    $optedIn = User::factory()->create([
        'name' => 'Public Learner',
        'leaderboard_opt_in' => true,
    ]);
    $privateUser = User::factory()->create([
        'name' => 'Private Learner',
        'leaderboard_opt_in' => false,
    ]);

    app(XpService::class)->award($optedIn, 'test:public', 'lesson_completed', 1, 150, 'Test XP');
    app(XpService::class)->award($privateUser, 'test:private', 'lesson_completed', 2, 300, 'Test XP');

    $this->actingAs($optedIn)
        ->get(route('achievements.index'))
        ->assertOk()
        ->assertSee('Public Learner')
        ->assertDontSee('Private Learner');
});
