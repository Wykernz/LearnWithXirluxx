<?php

declare(strict_types=1);

use App\Models\JobReadinessAssessment;
use App\Models\LearningPath;
use App\Models\Lesson;
use App\Models\Project;
use App\Models\ProjectSubmission;
use App\Models\User;
use App\Models\UserMilestoneProgress;
use App\Services\Projects\JobReadinessService;
use Database\Seeders\LearningPathSeeder;
use Database\Seeders\PhpLaravelCurriculumSeeder;
use Database\Seeders\ProjectAndJobReadinessSeeder;

test('learners can browse path projects, toggle milestones, and submit validated repositories', function (): void {
    $this->seed([
        LearningPathSeeder::class,
        ProjectAndJobReadinessSeeder::class,
    ]);

    $learner = User::factory()->create();
    $phpPath = LearningPath::query()->where('slug', 'php-laravel')->firstOrFail();
    $project = Project::query()->where('slug', 'php-contact-manager')->with('milestones')->firstOrFail();
    $milestone = $project->milestones->first();

    $this->actingAs($learner)->post(route('paths.enroll', $phpPath));

    $this->actingAs($learner)
        ->get(route('projects.index'))
        ->assertOk()
        ->assertSee('Personal Contact & Note Manager')
        ->assertSee('Complete Inventory Management System');

    // Toggle milestone ON
    $this->actingAs($learner)
        ->post(route('projects.milestones.toggle', [$project, $milestone]))
        ->assertRedirect(route('projects.show', $project));

    expect(UserMilestoneProgress::query()->where('user_id', $learner->id)->where('project_milestone_id', $milestone->id)->exists())->toBeTrue();

    // Reject javascript: XSS URL on submission
    $this->actingAs($learner)
        ->post(route('projects.submit', $project), [
            'repository_url' => 'javascript:alert(1)',
            'summary_md' => 'Attempted malicious URL.',
        ])
        ->assertSessionHasErrors('repository_url');

    // Valid project submission persists and awards XP once
    $this->actingAs($learner)
        ->post(route('projects.submit', $project), [
            'repository_url' => 'https://github.com/alex/contact-manager',
            'live_url' => 'https://contacts.example.com',
            'summary_md' => 'Built a policy-protected Laravel CRUD app with Pest feature tests and clean PostgreSQL migrations.',
            'readme_verified' => '1',
            'tests_included' => '1',
        ])
        ->assertRedirect(route('projects.show', $project));

    $submission = ProjectSubmission::query()->where('user_id', $learner->id)->where('project_id', $project->id)->firstOrFail();
    expect($submission->repository_url)->toBe('https://github.com/alex/contact-manager')
        ->and($submission->tests_included)->toBeTrue()
        ->and($submission->readme_verified)->toBeTrue()
        ->and($learner->fresh()->total_xp)->toBe(150);
});

test('job readiness never labels a learner job-ready from completing lessons alone and records honest skill gaps', function (): void {
    $this->seed([
        LearningPathSeeder::class,
        PhpLaravelCurriculumSeeder::class,
        ProjectAndJobReadinessSeeder::class,
    ]);

    $learner = User::factory()->create();
    $lesson1 = Lesson::query()->where('slug', 'php-first-script')->firstOrFail();

    $this->actingAs($learner)->post(route('lessons.complete', $lesson1));

    $evaluation = app(JobReadinessService::class)->evaluate($learner);

    expect($evaluation['is_job_ready'])->toBeFalse()
        ->and($evaluation['domain_scores'])->toHaveCount(12)
        ->and($evaluation['skill_gaps'])->not->toBeEmpty();

    // Submitting GitHub checklist & assessment persists snapshot and renders Job Readiness page
    $this->actingAs($learner)
        ->post(route('job-readiness.assess'), [
            'github' => [
                'clean_commits' => '1',
                'readme_docs' => '1',
            ],
        ])
        ->assertRedirect(route('job-readiness.index'));

    $assessment = JobReadinessAssessment::query()->where('user_id', $learner->id)->firstOrFail();
    expect($assessment->is_job_ready)->toBeFalse()
        ->and($assessment->github_checklist['clean_commits'])->toBeTrue();

    $this->actingAs($learner)
        ->get(route('job-readiness.index', ['category' => 'database']))
        ->assertOk()
        ->assertSee('12 Junior Developer Competency Domains')
        ->assertSee('N+1 query problem');
});
