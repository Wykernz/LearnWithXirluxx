<?php

declare(strict_types=1);

use App\Enums\MasteryBand;
use App\Models\Lesson;
use App\Models\User;
use App\Services\Learning\LessonProgressService;
use App\Services\Learning\MasteryGradingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('mastery band rubric maps scores accurately across 90, 80, 70, and below 70 thresholds', function () {
    expect(MasteryBand::fromScore(95))->toBe(MasteryBand::Mastered)
        ->and(MasteryBand::fromScore(90)->canAdvance())->toBeTrue()
        ->and(MasteryBand::fromScore(85))->toBe(MasteryBand::Good)
        ->and(MasteryBand::fromScore(80)->canAdvance())->toBeTrue()
        ->and(MasteryBand::fromScore(75))->toBe(MasteryBand::Partial)
        ->and(MasteryBand::fromScore(75)->canAdvance())->toBeFalse()
        ->and(MasteryBand::fromScore(65))->toBe(MasteryBand::Reteach)
        ->and(MasteryBand::fromScore(65)->requiresReteach())->toBeTrue();
});

test('mastery grading service blocks auto-advancement below 70, tracks weak concepts, and clears them when mastered', function () {
    $user = User::factory()->create();
    $lesson = Lesson::factory()->create(['is_published' => true, 'is_required' => true]);

    $service = app(MasteryGradingService::class);
    $progressService = app(LessonProgressService::class);

    // Below 70%: records weak concepts, does NOT mark completed, blocks advancement.
    $reteach = $service->recordAssessment($user, $lesson, 55, ['Recursion base case', 'Stack overflow']);
    expect($reteach['band'])->toBe(MasteryBand::Reteach)
        ->and($reteach['can_advance'])->toBeFalse()
        ->and($reteach['progress']->isCompleted())->toBeFalse()
        ->and($progressService->requiresMasteryReteach($user, $lesson))->toBeTrue()
        ->and($service->weakConceptsForUser($user))->toBe(['Recursion base case', 'Stack overflow']);

    // Partial (70-79%): still does not auto-advance.
    $partial = $service->recordAssessment($user, $lesson, 74, ['Stack overflow']);
    expect($partial['band'])->toBe(MasteryBand::Partial)
        ->and($partial['can_advance'])->toBeFalse()
        ->and($partial['progress']->isCompleted())->toBeFalse();

    // Mastered (90-100%): completes lesson and clears weak concepts.
    $mastered = $service->recordAssessment($user, $lesson, 94, ['Old weak concept']);
    expect($mastered['band'])->toBe(MasteryBand::Mastered)
        ->and($mastered['can_advance'])->toBeTrue()
        ->and($mastered['progress']->isCompleted())->toBeTrue()
        ->and($mastered['weak_concepts'])->toBe([])
        ->and($progressService->requiresMasteryReteach($user, $lesson))->toBeFalse();
});
