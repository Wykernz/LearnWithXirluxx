<?php

declare(strict_types=1);

use App\Enums\AiRequestCategory;
use App\Enums\ParallelAnalysisRole;
use App\Models\AiSetting;
use App\Services\AI\Parallel\ParallelEligibilityPolicy;
use App\Services\AI\Parallel\ParallelSynthesisService;
use Tests\TestCase;

uses(TestCase::class);

test('parallel eligibility policy stays disabled by default and blocks simple chat', function () {
    $policy = new ParallelEligibilityPolicy;

    $disabled = new AiSetting(['parallel_enabled' => false, 'max_parallel_models' => 2, 'parallel_timeout_seconds' => 20]);
    $enabled = new AiSetting(['parallel_enabled' => true, 'max_parallel_models' => 3, 'parallel_timeout_seconds' => 15]);

    expect($policy->shouldUseParallel(AiRequestCategory::ComplexDebugging, true, 3, $disabled))->toBeFalse();
    expect($policy->shouldUseParallel(AiRequestCategory::ComplexDebugging, false, 3, $enabled))->toBeFalse();
    expect($policy->shouldUseParallel(AiRequestCategory::SimpleChat, true, 3, $enabled))->toBeFalse();
    expect($policy->shouldUseParallel(AiRequestCategory::ComplexDebugging, true, 1, $enabled))->toBeFalse();
    expect($policy->shouldUseParallel(AiRequestCategory::ComplexDebugging, true, 2, $enabled))->toBeTrue();

    expect($policy->resolveMaxModels($enabled))->toBe(3);
    expect($policy->resolveTimeoutSeconds($enabled))->toBe(15);
});

test('parallel synthesis combines multiple specialist roles and handles partial completion cleanly', function () {
    $synthesis = new ParallelSynthesisService;

    $full = $synthesis->synthesize([
        [
            'role' => ParallelAnalysisRole::ErrorAnalysis,
            'provider' => 'gemini',
            'model' => 'gemini-3.5-flash-lite',
            'content' => 'Missing semicolon on line 4.',
        ],
        [
            'role' => ParallelAnalysisRole::SolutionReview,
            'provider' => 'openrouter',
            'model' => 'qwen/qwen-2.5-coder-32b-instruct:free',
            'content' => 'Extract validation into a Form Request.',
        ],
    ], 2);

    expect($full)->toContain('2 models analyzed concurrently');
    expect($full)->toContain('Root Cause & Error Analysis');
    expect($full)->toContain('Solution & Architecture Review');

    $partial = $synthesis->synthesize([
        [
            'role' => ParallelAnalysisRole::ErrorAnalysis,
            'provider' => 'gemini',
            'model' => 'gemini-3.5-flash-lite',
            'content' => 'Only survivor output.',
        ],
    ], 3);

    expect($partial)->toContain('1 of 3 models responding within the timeout');
});
