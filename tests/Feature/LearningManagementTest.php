<?php

declare(strict_types=1);

use App\Enums\LessonProgressStatus;
use App\Livewire\LessonQuickNotes;
use App\Models\LearningPath;
use App\Models\Lesson;
use App\Models\User;
use App\Models\UserLessonNote;
use App\Models\UserLessonProgress;
use App\Models\UserModuleProgress;
use App\Services\Learning\PrerequisiteService;
use Database\Seeders\LearningPathSeeder;
use Database\Seeders\PhpLaravelCurriculumSeeder;
use Database\Seeders\StarterPathsCurriculumSeeder;
use Livewire\Livewire;

test('learners without an active path are guided to choose one', function (): void {
    $this->seed(LearningPathSeeder::class);
    $learner = User::factory()->create();

    $this->actingAs($learner)
        ->get(route('roadmap.index'))
        ->assertRedirect(route('paths.index'));

    $this->actingAs($learner)
        ->get(route('lessons.index'))
        ->assertRedirect(route('paths.index'));

    $this->actingAs($learner)
        ->get(route('paths.index'))
        ->assertOk()
        ->assertSee('PHP + Laravel')
        ->assertSee('Java + Spring Boot')
        ->assertSee('JavaScript + Next.js')
        ->assertSee('JavaScript + NestJS');
});

test('enrolling in a path displays its 8-stage roadmap and switching preserves prior enrollments', function (): void {
    $this->seed([
        LearningPathSeeder::class,
        PhpLaravelCurriculumSeeder::class,
        StarterPathsCurriculumSeeder::class,
    ]);

    $learner = User::factory()->create();
    $phpPath = LearningPath::query()->where('slug', 'php-laravel')->firstOrFail();
    $javaPath = LearningPath::query()->where('slug', 'java-spring-boot')->firstOrFail();

    $this->actingAs($learner)
        ->post(route('paths.enroll', $phpPath))
        ->assertRedirect(route('roadmap.index'));

    expect($learner->fresh()->activeLearningPath()?->id)->toBe($phpPath->id);

    $this->actingAs($learner)
        ->get(route('roadmap.index'))
        ->assertOk()
        ->assertSee('LEVEL 1 — Absolute Beginner')
        ->assertSee('LEVEL 8 — Job Readiness')
        ->assertSee('How Code Works & Your First PHP Script');

    // Switch to Java path and confirm both enrollments exist with only Java active
    $this->actingAs($learner)
        ->post(route('paths.enroll', $javaPath))
        ->assertRedirect(route('roadmap.index'));

    expect($learner->fresh()->activeLearningPath()?->id)->toBe($javaPath->id)
        ->and($learner->learningPathEnrollments()->count())->toBe(2);
});

test('prerequisites block locked lessons until prior required lessons are completed', function (): void {
    $this->seed([
        LearningPathSeeder::class,
        PhpLaravelCurriculumSeeder::class,
    ]);

    $learner = User::factory()->create();
    $phpPath = LearningPath::query()->where('slug', 'php-laravel')->firstOrFail();
    $lesson1 = Lesson::query()->where('slug', 'php-first-script')->firstOrFail();
    $lesson2 = Lesson::query()->where('slug', 'php-variables-basics')->firstOrFail();

    $this->actingAs($learner)->post(route('paths.enroll', $phpPath));

    // Attempt to open Lesson 2 directly before completing Lesson 1 -> blocked & redirected
    $this->actingAs($learner)
        ->get(route('lessons.show', $lesson2))
        ->assertRedirect(route('roadmap.index'))
        ->assertSessionHas('warning');

    // Attempt to force-complete locked Lesson 2 via POST -> 403 Forbidden
    $this->actingAs($learner)
        ->post(route('lessons.complete', $lesson2))
        ->assertForbidden();

    // Open Lesson 1 -> renders all 12 steps and records InProgress
    $this->actingAs($learner)
        ->get(route('lessons.show', $lesson1))
        ->assertOk()
        ->assertSee('What Is a Computer Program?')
        ->assertSee('Line-by-Line Explanation')
        ->assertSee('Key Takeaways');

    expect(UserLessonProgress::query()
        ->where('user_id', $learner->id)
        ->where('lesson_id', $lesson1->id)
        ->value('status'))->toBe(LessonProgressStatus::InProgress);

    // Complete Lesson 1 -> persists progress, updates module progress, and unlocks Lesson 2
    $this->actingAs($learner)
        ->post(route('lessons.complete', $lesson1))
        ->assertRedirect(route('lessons.show', $lesson2));

    $lesson1Progress = UserLessonProgress::query()
        ->where('user_id', $learner->id)
        ->where('lesson_id', $lesson1->id)
        ->firstOrFail();

    expect($lesson1Progress->status)->toBe(LessonProgressStatus::Completed)
        ->and($lesson1Progress->completed_at)->not->toBeNull();

    $moduleProgress = UserModuleProgress::query()
        ->where('user_id', $learner->id)
        ->where('module_id', $lesson1->module_id)
        ->firstOrFail();

    expect($moduleProgress->completed_lessons_count)->toBe(1)
        ->and($moduleProgress->total_required_lessons_count)->toBe(2)
        ->and($moduleProgress->completion_percentage)->toBe(50);

    // Lesson 2 is now accessible!
    $this->actingAs($learner)
        ->get(route('lessons.show', $lesson2))
        ->assertOk()
        ->assertSee('Variables & Storing Information in PHP');
});

test('reviewing a completed lesson increments review count without resetting completion', function (): void {
    $this->seed([
        LearningPathSeeder::class,
        PhpLaravelCurriculumSeeder::class,
    ]);

    $learner = User::factory()->create();
    $lesson1 = Lesson::query()->where('slug', 'php-first-script')->firstOrFail();

    $this->actingAs($learner)->post(route('lessons.complete', $lesson1));

    $originalCompletedAt = UserLessonProgress::query()
        ->where('user_id', $learner->id)
        ->where('lesson_id', $lesson1->id)
        ->firstOrFail()
        ->completed_at;

    // Re-opening and logging a review preserves Completed status and completed_at
    $this->actingAs($learner)->get(route('lessons.show', $lesson1))->assertOk();
    $this->actingAs($learner)
        ->post(route('lessons.review', $lesson1))
        ->assertRedirect(route('lessons.show', $lesson1));

    $progress = UserLessonProgress::query()
        ->where('user_id', $learner->id)
        ->where('lesson_id', $lesson1->id)
        ->firstOrFail();

    expect($progress->status)->toBe(LessonProgressStatus::Completed)
        ->and($progress->review_count)->toBe(1)
        ->and($progress->last_reviewed_at)->not->toBeNull()
        ->and($progress->completed_at->equalTo($originalCompletedAt))->toBeTrue();
});

test('prerequisite service prevents direct and indirect dependency cycles', function (): void {
    $lessonA = Lesson::factory()->create();
    $lessonB = Lesson::factory()->create();
    $lessonC = Lesson::factory()->create();

    $service = app(PrerequisiteService::class);

    // Self-loop is always a cycle
    expect($service->wouldCreateCycle($lessonA, $lessonA))->toBeTrue();

    // Linear chain: B requires A, C requires B
    expect($service->wouldCreateCycle($lessonB, $lessonA))->toBeFalse();
    $lessonB->prerequisites()->attach($lessonA->id);

    expect($service->wouldCreateCycle($lessonC, $lessonB))->toBeFalse();
    $lessonC->prerequisites()->attach($lessonB->id);

    // Adding A requires C would create A -> C -> B -> A cycle
    expect($service->wouldCreateCycle($lessonA, $lessonC))->toBeTrue();
});

test('livewire quick notes are saved privately per user and lesson', function (): void {
    $this->seed([
        LearningPathSeeder::class,
        PhpLaravelCurriculumSeeder::class,
    ]);

    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $lesson = Lesson::query()->where('slug', 'php-first-script')->firstOrFail();

    Livewire::actingAs($alice)
        ->test(LessonQuickNotes::class, ['lesson' => $lesson])
        ->set('content', 'Remember to end every PHP statement with a semicolon.')
        ->call('save')
        ->assertSet('saved', true);

    expect(UserLessonNote::query()
        ->where('user_id', $alice->id)
        ->where('lesson_id', $lesson->id)
        ->value('content'))->toBe('Remember to end every PHP statement with a semicolon.');

    // Bob must NOT see Alice's note
    Livewire::actingAs($bob)
        ->test(LessonQuickNotes::class, ['lesson' => $lesson])
        ->assertSet('content', '');
});

test('curriculum seeders are idempotent and populate all 8 paths cleanly', function (): void {
    $this->seed();
    $this->seed();

    expect(LearningPath::query()->count())->toBe(8);

    LearningPath::query()->withCount('stages')->get()->each(function (LearningPath $path): void {
        $expectedStages = $path->slug === 'essential-swe-fundamentals' ? 6 : 8;
        expect($path->stages_count)->toBe($expectedStages);
    });

    $firstPhpLesson = Lesson::query()->where('slug', 'php-first-script')->withCount('contents')->firstOrFail();
    expect($firstPhpLesson->contents_count)->toBe(12);
});
