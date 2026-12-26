<?php

declare(strict_types=1);

use App\Livewire\PracticeLab;
use App\Models\Exercise;
use App\Models\LearningPath;
use App\Models\Lesson;
use App\Models\Project;
use App\Models\Quiz;
use App\Models\User;
use App\Models\UserLearningPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('javascript nextjs roadmap has published 12-step lessons across all 8 levels', function () {
    $path = LearningPath::query()
        ->where('slug', 'javascript-nextjs')
        ->with(['stages.modules.lessons.contents'])
        ->firstOrFail();

    expect($path->stages)->toHaveCount(8);

    foreach ($path->stages as $stage) {
        $publishedLessons = $stage->modules
            ->flatMap(fn ($module) => $module->lessons)
            ->filter(fn (Lesson $lesson): bool => $lesson->is_published);

        expect($publishedLessons->count())
            ->toBeGreaterThanOrEqual(1, "Next.js Stage {$stage->stage_number} should have at least one published lesson.");
    }

    $slugs = [
        'js-next-html-first-page',
        'js-next-functions-arrays-dom',
        'js-next-async-await-typescript',
        'js-next-react-components-hooks',
        'js-next-app-router-server-components',
        'js-next-route-handlers-validation',
        'js-next-testing-performance-deploy',
        'js-next-portfolio-interviews',
    ];

    foreach ($slugs as $slug) {
        $lesson = Lesson::query()->where('slug', $slug)->withCount('contents')->first();
        expect($lesson)->not->toBeNull();
        expect($lesson->contents_count)->toBe(12);
    }
});

test('nextjs roadmap includes quizzes, deterministic exercises, practice lab support, and portfolio project', function () {
    $path = LearningPath::query()->where('slug', 'javascript-nextjs')->firstOrFail();
    $user = User::factory()->create();

    UserLearningPath::query()->create([
        'user_id' => $user->id,
        'learning_path_id' => $path->id,
        'is_active' => true,
        'started_at' => now(),
    ]);

    expect(Quiz::query()->where('slug', 'nextjs-react-typescript-check')->exists())->toBeTrue();
    expect(Quiz::query()->where('slug', 'nextjs-app-router-production-check')->exists())->toBeTrue();

    $project = Project::query()
        ->where('slug', 'nextjs-interactive-task-board')
        ->withCount('milestones')
        ->first();

    expect($project)->not->toBeNull();
    expect($project->milestones_count)->toBe(4);

    // Practice Lab loads Next.js quiz questions and validates Next.js exercises deterministically.
    $component = Livewire::actingAs($user)
        ->test(PracticeLab::class, ['initialMode' => 'quiz']);

    expect($component->get('quizQuestionIds'))->toHaveCount(5);

    $debugExercise = Exercise::query()->where('slug', 'js-next-debug-client-hook')->firstOrFail();

    $component
        ->call('switchMode', 'debugging')
        ->set('activeExerciseId', $debugExercise->id)
        ->set('submittedAnswer', "'use client';\nexport function Counter() { return <button onClick={() => setCount(c => c + 1)} />; }")
        ->call('checkPracticeExercise')
        ->assertHasNoErrors()
        ->assertSet('latestPassed', true);
});
