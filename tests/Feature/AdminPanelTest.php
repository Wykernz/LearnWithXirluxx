<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\AiSetting;
use App\Models\LearningPath;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Project;
use App\Models\ProjectSubmission;
use App\Models\User;
use Database\Seeders\LearningPathSeeder;
use Database\Seeders\PhpLaravelCurriculumSeeder;
use Database\Seeders\ProjectAndJobReadinessSeeder;
use Database\Seeders\RoleSeeder;

test('ordinary learners are forbidden from every admin section', function (): void {
    $learner = User::factory()->create();

    $this->actingAs($learner)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($learner)->get(route('admin.paths.index'))->assertForbidden();
    $this->actingAs($learner)->get(route('admin.lessons.index'))->assertForbidden();
    $this->actingAs($learner)->get(route('admin.submissions.index'))->assertForbidden();
    $this->actingAs($learner)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($learner)->get(route('admin.ai-settings.index'))->assertForbidden();
    $this->actingAs($learner)->put(route('admin.ai-settings.update'), [
        'daily_user_limit' => 50,
        'requests_per_minute' => 10,
    ])->assertForbidden();
});

test('admin can create a new learning path with 8 stages and toggle publish status', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.paths.store'), [
            'name' => 'Python + FastAPI',
            'language' => 'Python',
            'framework' => 'FastAPI',
            'tagline' => 'Build fast async Python APIs.',
            'description' => 'Structured Python backend roadmap from absolute beginner to job-ready.',
            'estimated_weeks' => 16,
            'sort_order' => 5,
            'is_published' => '1',
        ])
        ->assertRedirect(route('admin.paths.index'));

    $path = LearningPath::query()->where('slug', 'python-fastapi')->withCount('stages')->firstOrFail();

    expect($path->stages_count)->toBe(8)
        ->and($path->is_published)->toBeTrue();

    $this->actingAs($admin)
        ->post(route('admin.paths.toggle-publish', $path))
        ->assertRedirect(route('admin.paths.index'));

    expect($path->fresh()->is_published)->toBeFalse();
});

test('admin can create lessons and circular prerequisites are blocked', function (): void {
    $this->seed([
        LearningPathSeeder::class,
        PhpLaravelCurriculumSeeder::class,
    ]);

    $admin = User::factory()->admin()->create();
    $module = Module::query()->where('slug', 'php-control-flow')->firstOrFail();
    $lesson1 = Lesson::query()->where('slug', 'php-first-script')->firstOrFail();
    $lesson2 = Lesson::query()->where('slug', 'php-variables-basics')->firstOrFail();

    // Create new lesson via Admin Panel
    $this->actingAs($admin)
        ->post(route('admin.lessons.store'), [
            'module_id' => $module->id,
            'title' => 'Loops in PHP',
            'summary' => 'Repeat tasks cleanly using foreach and for loops.',
            'estimated_minutes' => 20,
            'concept_markdown' => 'A loop repeats a block of instructions automatically.',
            'prerequisite_lesson_id' => $lesson2->id,
            'is_required' => '1',
            'is_published' => '1',
        ])
        ->assertRedirect(route('admin.lessons.index'));

    expect(Lesson::query()->where('title', 'Loops in PHP')->exists())->toBeTrue();

    // Attempt circular prerequisite: Lesson 2 already requires Lesson 1, so Lesson 1 CANNOT require Lesson 2!
    $this->actingAs($admin)
        ->post(route('admin.lessons.prerequisites.store', $lesson1), [
            'prerequisite_lesson_id' => $lesson2->id,
        ])
        ->assertSessionHasErrors('prerequisite_lesson_id');
});

test('admin can review project submissions, manage ai settings, and cannot demote the sole admin', function (): void {
    $this->seed([
        RoleSeeder::class,
        LearningPathSeeder::class,
        ProjectAndJobReadinessSeeder::class,
    ]);

    $admin = User::factory()->admin()->create();
    $learner = User::factory()->create();
    $project = Project::query()->where('slug', 'php-contact-manager')->firstOrFail();

    $submission = ProjectSubmission::query()->create([
        'user_id' => $learner->id,
        'project_id' => $project->id,
        'repository_url' => 'https://github.com/learner/contact-manager',
        'summary_md' => 'Completed CRUD contact manager with tests.',
        'readme_verified' => true,
        'tests_included' => true,
        'status' => 'submitted',
        'submitted_at' => now(),
    ]);

    // Approve submission
    $this->actingAs($admin)
        ->post(route('admin.submissions.review', $submission), [
            'status' => 'approved',
            'reviewer_notes' => 'Clean Policy checks and passing tests.',
        ])
        ->assertRedirect(route('admin.submissions.index'));

    expect($submission->fresh()->status)->toBe('approved')
        ->and($submission->fresh()->reviewer_notes)->toContain('Clean Policy checks');

    // Update AI limits
    $this->actingAs($admin)
        ->put(route('admin.ai-settings.update'), [
            'is_enabled' => '0',
            'daily_user_limit' => 25,
            'requests_per_minute' => 8,
        ])
        ->assertRedirect(route('admin.ai-settings.index'));

    $settings = AiSetting::current();
    expect($settings->is_enabled)->toBeFalse()
        ->and($settings->daily_user_limit)->toBe(25)
        ->and($settings->requests_per_minute)->toBe(8);

    // Protect against demoting the sole admin
    $this->actingAs($admin)
        ->put(route('admin.users.role', $admin), [
            'role_slug' => UserRole::Learner->value,
        ])
        ->assertSessionHasErrors('role_slug');

    expect($admin->fresh()->isAdmin())->toBeTrue();
});
