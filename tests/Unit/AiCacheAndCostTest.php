<?php

declare(strict_types=1);

use App\Enums\AiProvider;
use App\Enums\AiRequestCategory;
use App\Models\AiModel;
use App\Services\AI\Cache\CacheEligibilityPolicy;
use App\Services\AI\Telemetry\CostEstimatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('cache eligibility policy allows generic explanations and strictly blocks personalized requests', function () {
    $policy = new CacheEligibilityPolicy;

    // Generic reusable explanation: cacheable.
    expect($policy->isCacheable(
        category: AiRequestCategory::ProgrammingExplanation,
        userMessage: 'Explain what a primary key is in SQL.',
        submittedCode: null,
        isDebugging: false,
        requestNextHint: false,
        priorConversationTurns: 0,
        hasExerciseContext: false,
    ))->toBeTrue();

    // Submitted code: NEVER cacheable.
    expect($policy->isCacheable(
        category: AiRequestCategory::ProgrammingExplanation,
        userMessage: 'Explain this code',
        submittedCode: '<?php echo $x;',
        isDebugging: false,
        requestNextHint: false,
        priorConversationTurns: 0,
        hasExerciseContext: false,
    ))->toBeFalse();

    // Personalized progress / evaluation prompt: NEVER cacheable.
    expect($policy->isCacheable(
        category: AiRequestCategory::ProgrammingExplanation,
        userMessage: 'Check my progress and grade my answer on loops',
        submittedCode: null,
        isDebugging: false,
        requestNextHint: false,
        priorConversationTurns: 0,
        hasExerciseContext: false,
    ))->toBeFalse();

    // Answer evaluation category: NEVER cacheable.
    expect($policy->isCacheable(
        category: AiRequestCategory::AnswerEvaluation,
        userMessage: 'Is this answer correct?',
        submittedCode: null,
        isDebugging: false,
        requestNextHint: false,
        priorConversationTurns: 0,
        hasExerciseContext: false,
    ))->toBeFalse();

    // Multi-turn history: NEVER cacheable.
    expect($policy->isCacheable(
        category: AiRequestCategory::ProgrammingExplanation,
        userMessage: 'Explain what a primary key is in SQL.',
        submittedCode: null,
        isDebugging: false,
        requestNextHint: false,
        priorConversationTurns: 2,
        hasExerciseContext: false,
    ))->toBeFalse();
});

test('cost estimator returns zero for free models and computes accurate USD cost for paid models', function () {
    AiModel::query()->create([
        'provider' => AiProvider::Gemini->value,
        'model_id' => 'gemini-3.5-flash-lite',
        'display_name' => 'Free Gemini',
        'is_enabled' => true,
        'is_paid' => false,
        'input_cost_per_million' => 0.0,
        'output_cost_per_million' => 0.0,
    ]);

    AiModel::query()->create([
        'provider' => AiProvider::Gemini->value,
        'model_id' => 'gemini-2.5-pro',
        'display_name' => 'Paid Gemini',
        'is_enabled' => true,
        'is_paid' => true,
        'input_cost_per_million' => 2.0,
        'output_cost_per_million' => 10.0,
    ]);

    $estimator = new CostEstimatorService;

    expect($estimator->estimateUsd('gemini', 'gemini-3.5-flash-lite', 5000, 2000))->toBe(0.0);
    // 100k input @ $2/M = $0.20, 50k output @ $10/M = $0.50 => $0.70
    expect($estimator->estimateUsd('gemini', 'gemini-2.5-pro', 100_000, 50_000))->toBe(0.7);
});
