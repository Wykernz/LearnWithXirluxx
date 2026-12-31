<?php

declare(strict_types=1);

use App\Models\Lesson;
use App\Models\User;
use App\Services\AI\Professor\AntiSpoilerPolicy;
use App\Services\AI\Professor\DsaTopicDetector;
use App\Services\AI\Professor\ProfessorPromptService;
use Database\Seeders\SweFundamentalsRoadmapSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('anti-spoiler policy blocks full solutions on tiers 1 and 2 and allows walkthrough on tier 3', function () {
    $policy = new AntiSpoilerPolicy;

    expect($policy->directiveForTier(1))->toContain('Do NOT reveal the final exercise solution');
    expect($policy->directiveForTier(2))->toContain('do NOT paste the complete final answer yet');
    expect($policy->directiveForTier(3))->toContain('Provide the step-by-step explanation');
});

test('dsa topic detector enables dsa depth only for algorithm and data structure topics', function () {
    $detector = new DsaTopicDetector;

    $dsaLesson = new Lesson(['slug' => 'swe-m2-big-o-notation', 'title' => 'Big O Notation', 'summary' => 'Asymptotic analysis']);
    $gitLesson = new Lesson(['slug' => 'swe-m11-git-fundamentals', 'title' => 'Git Fundamentals', 'summary' => 'Commits and branches']);

    expect($detector->isDsaTopic($dsaLesson))->toBeTrue();
    expect($detector->isDsaTopic($gitLesson))->toBeFalse();
    expect($detector->isDsaTopic($gitLesson, 'Explain binary search complexity'))->toBeTrue();
});

test('professor prompt service hydrates all placeholders without leaking PII and appends DSA depth when needed', function () {
    $this->seed(SweFundamentalsRoadmapSeeder::class);

    $user = User::factory()->create([
        'name' => 'Secret Student Name',
        'email' => 'private-student@example.test',
    ]);

    $dsaTopic = Lesson::query()->where('slug', 'swe-m2-big-o-notation')->firstOrFail();
    $service = app(ProfessorPromptService::class);

    $prompt = $service->buildSystemPrompt($user, $dsaTopic, 1);

    expect($prompt)
        ->toContain('Module 2: Data Structures and Algorithms')
        ->toContain('Big O Notation')
        ->toContain('[MUST KNOW]')
        ->toContain('10-Question Knowledge Quiz')
        ->toContain('DEDICATED DSA DEPTH PROTOCOL')
        ->toContain('Big Omega')
        ->toContain('Do NOT reveal the final exercise solution')
        ->not->toContain('Secret Student Name')
        ->not->toContain('private-student@example.test')
        ->not->toContain('{{CURRENT_MODULE}}')
        ->not->toContain('{{CURRENT_TOPIC}}')
        ->not->toContain('{{COMPLETED_TOPICS}}')
        ->not->toContain('{{WEAK_CONCEPTS}}')
        ->not->toContain('{{QUIZ_SCORES}}');
});
