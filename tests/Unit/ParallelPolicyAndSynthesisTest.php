<?php

declare(strict_types=1);

use App\Enums\AiRequestCategory;
use App\Enums\ParallelAnalysisRole;
use App\Models\AiSetting;
use App\Services\AI\Parallel\ParallelEligibilityPolicy;
use App\Services\AI\Parallel\ParallelSynthesisService;
use Tests\TestCase;

uses(TestCase::class);

test('parallel eligibility policy supports all chat categories and up to 6 simultaneous free models when enabled', function () {
    $policy = new ParallelEligibilityPolicy;

    $disabled = new AiSetting(['parallel_enabled' => false, 'max_parallel_models' => 2, 'parallel_timeout_seconds' => 20]);
    $enabled = new AiSetting(['parallel_enabled' => true, 'max_parallel_models' => 6, 'parallel_timeout_seconds' => 15]);

    expect($policy->shouldUseParallel(AiRequestCategory::ComplexDebugging, true, 3, $disabled))->toBeFalse();
    expect($policy->shouldUseParallel(AiRequestCategory::ComplexDebugging, false, 3, $enabled))->toBeFalse();
    expect($policy->shouldUseParallel(AiRequestCategory::SimpleChat, true, 3, $enabled))->toBeTrue();
    expect($policy->shouldUseParallel(AiRequestCategory::ProgrammingExplanation, true, 4, $enabled))->toBeTrue();
    expect($policy->shouldUseParallel(AiRequestCategory::ComplexDebugging, true, 1, $enabled))->toBeFalse();
    expect($policy->shouldUseParallel(AiRequestCategory::ComplexDebugging, true, 2, $enabled))->toBeTrue();

    expect($policy->resolveMaxModels($enabled))->toBe(6);
    expect($policy->resolveTimeoutSeconds($enabled))->toBe(15);
});

test('parallel synthesis labels each provider cleanly and handles partial completion', function () {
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
    expect($full)->toContain('Google Gemini — Root Cause & Error Analysis');
    expect($full)->toContain('OpenRouter — Solution & Architecture Review');

    $partial = $synthesis->synthesize([
        [
            'role' => ParallelAnalysisRole::ErrorAnalysis,
            'provider' => 'groq',
            'model' => 'llama-3.3-70b-versatile',
            'content' => 'Only survivor output.',
        ],
    ], 4);

    expect($partial)->toContain('Groq — Root Cause & Error Analysis');
    expect($partial)->toContain('1 of 4 models responding within the timeout');
});
