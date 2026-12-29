<?php

declare(strict_types=1);

use App\Enums\AiProvider;
use App\Enums\AiRequestCategory;
use App\Models\AiConversation;
use App\Models\AiModel;
use App\Models\AiRoutingRule;
use App\Models\User;
use App\Services\AI\AiOrchestratorService;
use App\Services\AI\GeminiService;
use App\Services\AI\ModelRouterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('model router resolves distinct primary models per request category', function () {
    config()->set('services.gemini.api_key', 'test-gemini-key');
    config()->set('ai.providers.openrouter.api_key', 'test-or-key');
    config()->set('ai.providers.groq.api_key', 'test-groq-key');
    config()->set('ai.providers.nvidia_nim.api_key', 'test-nim-key');
    config()->set('ai.providers.cerebras.api_key', 'test-cerebras-key');
    config()->set('ai.providers.cloudflare.api_key', 'test-cf-token');
    config()->set('ai.providers.cloudflare.account_id', 'cf-acct-123');

    $router = app(ModelRouterService::class);

    $codeReviewPlan = $router->resolvePlan(AiRequestCategory::CodeReview);
    expect($codeReviewPlan['candidates'][0]['provider'])->toBe(AiProvider::OpenRouter);
    expect($codeReviewPlan['candidates'][0]['model_id'])->toBe('qwen/qwen-2.5-coder-32b-instruct:free');

    $quizPlan = $router->resolvePlan(AiRequestCategory::QuizGeneration);
    expect($quizPlan['candidates'][0]['provider'])->toBe(AiProvider::Groq);
    expect($quizPlan['candidates'][0]['model_id'])->toBe('llama-3.1-8b-instant');

    $docPlan = $router->resolvePlan(AiRequestCategory::DocumentAnalysis);
    expect($docPlan['candidates'][0]['provider'])->toBe(AiProvider::Gemini);
});

test('orchestrator falls back cleanly from Gemini to OpenRouter to Groq when earlier providers fail', function () {
    config()->set('services.gemini.api_key', 'test-gemini-key');
    config()->set('ai.providers.openrouter.api_key', 'test-or-key');
    config()->set('ai.providers.groq.api_key', 'test-groq-key');

    Http::fake([
        '*generativelanguage.googleapis.com/*' => Http::response(['error' => 'quota'], 429),
        '*openrouter.ai/*' => Http::response(['error' => 'unavailable'], 503),
        '*api.groq.com/*' => Http::response([
            'choices' => [['message' => ['content' => 'Fallback Groq explanation succeeded!']]],
            'usage' => ['prompt_tokens' => 18, 'completion_tokens' => 24],
        ], 200),
    ]);

    $result = app(AiOrchestratorService::class)->complete(
        category: AiRequestCategory::ProgrammingExplanation,
        systemInstruction: 'You are a helpful coding instructor.',
        messages: [['role' => 'user', 'content' => 'Explain recursion simply.']],
    );

    expect($result['ok'])->toBeTrue();
    expect($result['provider'])->toBe(AiProvider::Groq->value);
    expect($result['was_fallback'])->toBeTrue();
    expect($result['content'])->toBe('Fallback Groq explanation succeeded!');
    expect(count($result['attempts']))->toBeGreaterThanOrEqual(3);
});

test('paid models are never used silently in fallback unless explicitly authorized', function () {
    config()->set('services.gemini.api_key', 'test-gemini-key');
    config()->set('ai.providers.openrouter.api_key', '');
    config()->set('ai.providers.groq.api_key', '');
    config()->set('ai.allow_paid_models', false);

    $paidGemini = AiModel::query()->where('is_paid', true)->firstOrFail();
    $paidGemini->update(['is_enabled' => true]);

    $rule = AiRoutingRule::query()
        ->where('category', AiRequestCategory::ComplexDebugging->value)
        ->firstOrFail();

    $rule->update([
        'fallback_model_ids' => [$paidGemini->id],
        'allow_paid_fallback' => false,
    ]);

    $router = app(ModelRouterService::class);
    $blockedPlan = $router->resolvePlan(AiRequestCategory::ComplexDebugging);
    expect(collect($blockedPlan['candidates'])->pluck('is_paid'))->not->toContain(true);

    // Explicitly authorizing paid fallback enables the paid candidate.
    $rule->update(['allow_paid_fallback' => true]);
    $authorizedPlan = $router->resolvePlan(AiRequestCategory::ComplexDebugging);
    expect(collect($authorizedPlan['candidates'])->pluck('is_paid'))->toContain(true);
});

test('GeminiService preserves exact response format when automatic fallback handles a request', function () {
    config()->set('services.gemini.api_key', 'test-gemini-key');
    config()->set('ai.providers.openrouter.api_key', 'test-or-key');

    Http::fake([
        '*generativelanguage.googleapis.com/*' => Http::response(['error' => 'rate limited'], 429),
        '*openrouter.ai/*' => Http::response([
            'choices' => [['message' => ['content' => 'A variable is like a labeled storage box.']]],
            'usage' => ['prompt_tokens' => 14, 'completion_tokens' => 12],
        ], 200),
    ]);

    $user = User::factory()->create();
    $conversation = AiConversation::query()->create([
        'user_id' => $user->id,
        'title' => 'Fallback Format Test',
        'hint_level' => 0,
    ]);

    $response = app(GeminiService::class)->sendMessage(
        user: $user,
        conversation: $conversation,
        userMessage: 'Explain variables with an analogy.',
    );

    expect($response['ok'])->toBeTrue();
    expect($response['error'])->toBeNull();
    expect($response['message']?->content)->toBe('A variable is like a labeled storage box.');
});
