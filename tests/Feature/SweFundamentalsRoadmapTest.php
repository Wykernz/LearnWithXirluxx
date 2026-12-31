<?php

declare(strict_types=1);

use App\Models\LearningPath;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\User;
use Database\Seeders\LearningPathSeeder;
use Database\Seeders\PhpLaravelCurriculumSeeder;
use Database\Seeders\SweFundamentalsRoadmapSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('essential swe fundamentals roadmap seeds exactly 6 levels, 15 modules, 155 topics, and 15 module quizzes idempotently', function () {
    $this->seed([
        LearningPathSeeder::class,
        PhpLaravelCurriculumSeeder::class,
        SweFundamentalsRoadmapSeeder::class,
    ]);

    // Running seeder twice must stay idempotent.
    $this->seed(SweFundamentalsRoadmapSeeder::class);

    $path = LearningPath::query()
        ->where('slug', 'essential-swe-fundamentals')
        ->with(['stages.modules.lessons.contents'])
        ->firstOrFail();

    expect($path->stages)->toHaveCount(6);

    $modules = $path->stages->flatMap(fn ($stage) => $stage->modules);
    expect($modules)->toHaveCount(15);

    $lessons = $modules->flatMap(fn ($module) => $module->lessons);
    expect($lessons)->toHaveCount(155);

    // Every topic includes priority tiers and 6 core questions.
    $firstTopic = Lesson::query()
        ->where('slug', 'swe-m1-variables-and-data-types')
        ->with('contents')
        ->firstOrFail();

    $combinedContent = $firstTopic->contents->pluck('content_markdown')->implode("\n");
    expect($combinedContent)
        ->toContain('[MUST KNOW]')
        ->toContain('[SHOULD KNOW]')
        ->toContain('[ADVANCED]')
        ->toContain('WHAT is it?')
        ->toContain('WHY do engineers need it?')
        ->toContain('TRADE-OFFS');

    $moduleIds = $modules->pluck('id');
    expect(Quiz::query()->whereIn('module_id', $moduleIds)->count())->toBe(15);

    // Existing PHP + Laravel roadmap remains intact and unaffected.
    expect(LearningPath::query()->where('slug', 'php-laravel')->exists())->toBeTrue();
    expect(Lesson::query()->where('slug', 'php-first-script')->exists())->toBeTrue();
});

test('learners can enroll and view the 6-level swe fundamentals roadmap and topic page without lazy-loading errors', function () {
    $this->seed(SweFundamentalsRoadmapSeeder::class);

    $learner = User::factory()->create();
    $path = LearningPath::query()->where('slug', 'essential-swe-fundamentals')->firstOrFail();
    $firstTopic = Lesson::query()->where('slug', 'swe-m1-variables-and-data-types')->firstOrFail();

    $this->actingAs($learner)
        ->post(route('paths.enroll', $path))
        ->assertRedirect(route('roadmap.index'));

    $this->actingAs($learner)
        ->get(route('roadmap.index'))
        ->assertOk()
        ->assertSee('6-Stage Structured Roadmap')
        ->assertSee('LEVEL 1: Foundations')
        ->assertSee('LEVEL 6: Real-World Engineering')
        ->assertSee('Module 15: Software Project Development');

    $this->actingAs($learner)
        ->get(route('lessons.show', $firstTopic))
        ->assertOk()
        ->assertSee('Variables and Data Types')
        ->assertSee('[MUST KNOW]')
        ->assertSee('6 Core Engineering Questions');
});
