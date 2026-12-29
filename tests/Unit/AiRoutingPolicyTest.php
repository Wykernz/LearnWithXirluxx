<?php

declare(strict_types=1);

use App\Enums\AiRequestCategory;
use App\Models\AiModel;
use App\Services\AI\Routing\CategoryDetector;
use App\Services\AI\Routing\PaidModelGuard;
use App\Services\AI\Routing\RetryPolicy;
use Tests\TestCase;

uses(TestCase::class);

test('category detector classifies debugging, code review, quiz, evaluation, document, explanation, and chat prompts', function () {
    $detector = new CategoryDetector;

    expect($detector->detect('Why do I get an Undefined variable error?', true, true))
        ->toBe(AiRequestCategory::ComplexDebugging);

    expect($detector->detect('Please review my controller code for clarity', false, true))
        ->toBe(AiRequestCategory::CodeReview);

    expect($detector->detect('Generate a 5 question quiz on SQL joins', false, false))
        ->toBe(AiRequestCategory::QuizGeneration);

    expect($detector->detect('Can you grade my answer about normalization?', false, false))
        ->toBe(AiRequestCategory::AnswerEvaluation);

    expect($detector->detect(str_repeat('Architecture specification paragraph. ', 30), false, false))
        ->toBe(AiRequestCategory::DocumentAnalysis);

    expect($detector->detect('Explain dependency injection with an analogy', false, false))
        ->toBe(AiRequestCategory::ProgrammingExplanation);

    expect($detector->detect('Hello!', false, false))
        ->toBe(AiRequestCategory::SimpleChat);
});

test('paid model guard blocks paid models unless explicitly authorized', function () {
    $guard = new PaidModelGuard;

    $freeModel = new AiModel(['is_paid' => false]);
    $paidModel = new AiModel(['is_paid' => true]);

    expect($guard->isAllowed($freeModel, true, false))->toBeTrue();
    expect($guard->isAllowed($paidModel, true, false))->toBeFalse();
    expect($guard->isAllowed($paidModel, true, true))->toBeTrue();
});

test('retry policy enforces bounded retries only on transient errors', function () {
    $policy = new RetryPolicy;

    expect($policy->clampMaxRetries(99))->toBe(2);
    expect($policy->clampMaxRetries(-5))->toBe(0);

    expect($policy->shouldRetry('http_503', 1, 1))->toBeTrue();
    expect($policy->shouldRetry('http_503', 2, 1))->toBeFalse();
    expect($policy->shouldRetry('provider_quota_exceeded', 1, 2))->toBeFalse();
    expect($policy->shouldRetry('invalid_api_key', 1, 2))->toBeFalse();
});
