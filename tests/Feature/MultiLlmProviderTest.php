<?php

declare(strict_types=1);

use App\Enums\AiProvider;
use App\Models\AiConversation;
use App\Models\AiModel;
use App\Models\User;
use App\Services\AI\GeminiService;
use App\Services\AI\ModelRegistryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('model registry seeds all 6 providers and enforces free-only guard by default', function () {
    $registry = app(ModelRegistryService::class);

    foreach (AiProvider::cases() as $provider) {
        expect(AiModel::query()->forProvider($provider)->exists())
            ->toBeTrue("Expected at least one seeded model for provider {$provider->value}.");
    }

    // Paid model is excluded by default even if enabled.
    $paidModel = AiModel::query()->where('is_paid', true)->firstOrFail();
    $paidModel->update(['is_enabled' => true]);

    expect($registry->enabledModels(allowPaid: false)->pluck('id'))->not->toContain($paidModel->id);
    expect($registry->enabledModels(allowPaid: true)->pluck('id'))->toContain($paidModel->id);
});

test('all 6 provider drivers normalize successful responses cleanly', function () {
    config()->set('services.gemini.api_key', 'test-gemini-key');
    config()->set('ai.providers.openrouter.api_key', 'test-or-key');
    config()->set('ai.providers.groq.api_key', 'test-groq-key');
    config()->set('ai.providers.cloudflare.api_key', 'test-cf-token');
    config()->set('ai.providers.cloudflare.account_id', 'cf-acct-123');
    config()->set('ai.providers.nvidia_nim.api_key', 'test-nim-key');
    config()->set('ai.providers.cerebras.api_key', 'test-cerebras-key');

    Http::fake([
        '*generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Gemini reply']]]]],
            'usageMetadata' => ['promptTokenCount' => 11, 'candidatesTokenCount' => 22],
        ], 200),
        '*openrouter.ai/*' => Http::response([
            'choices' => [['message' => ['content' => 'OpenRouter reply']]],
            'usage' => ['prompt_tokens' => 12, 'completion_tokens' => 23],
        ], 200),
        '*api.groq.com/*' => Http::response([
            'choices' => [['message' => ['content' => 'Groq reply']]],
            'usage' => ['prompt_tokens' => 13, 'completion_tokens' => 24],
        ], 200),
        '*api.cloudflare.com/*' => Http::response([
            'result' => [
                'response' => 'Cloudflare reply',
                'usage' => ['prompt_tokens' => 14, 'completion_tokens' => 25],
            ],
        ], 200),
        '*integrate.api.nvidia.com/*' => Http::response([
            'choices' => [['message' => ['content' => 'NVIDIA reply']]],
            'usage' => ['prompt_tokens' => 15, 'completion_tokens' => 26],
        ], 200),
        '*api.cerebras.ai/*' => Http::response([
            'choices' => [['message' => ['content' => 'Cerebras reply']]],
            'usage' => ['prompt_tokens' => 16, 'completion_tokens' => 27],
        ], 200),
    ]);

    $registry = app(ModelRegistryService::class);
    $messages = [['role' => 'user', 'content' => 'What is a variable?']];

    $expected = [
        [AiProvider::Gemini, 'gemini-3.5-flash-lite', 'Gemini reply'],
        [AiProvider::OpenRouter, 'meta-llama/llama-3.3-70b-instruct:free', 'OpenRouter reply'],
        [AiProvider::Groq, 'llama-3.3-70b-versatile', 'Groq reply'],
        [AiProvider::Cloudflare, '@cf/meta/llama-3.3-70b-instruct-fp8-fast', 'Cloudflare reply'],
        [AiProvider::NvidiaNim, 'meta/llama-3.1-70b-instruct', 'NVIDIA reply'],
        [AiProvider::Cerebras, 'llama-3.3-70b', 'Cerebras reply'],
    ];

    foreach ($expected as [$provider, $modelId, $expectedText]) {
        $result = $registry->driver($provider)->complete($modelId, 'You are a tutor.', $messages);

        expect($result['ok'])->toBeTrue();
        expect($result['provider'])->toBe($provider->value);
        expect($result['content'])->toBe($expectedText);
        expect($result['prompt_tokens'])->toBeGreaterThan(0);
        expect($result['completion_tokens'])->toBeGreaterThan(0);
    }
});

test('switching default provider via config routes GeminiService without changing controllers', function () {
    config()->set('services.gemini.api_key', '');
    config()->set('ai.default_provider', AiProvider::Groq->value);
    config()->set('ai.providers.groq.api_key', 'test-groq-key');

    Http::fake([
        '*api.groq.com/*' => Http::response([
            'choices' => [['message' => ['content' => 'Groq answered your question cleanly!']]],
            'usage' => ['prompt_tokens' => 20, 'completion_tokens' => 30],
        ], 200),
    ]);

    $user = User::factory()->create();
    $conversation = AiConversation::query()->create([
        'user_id' => $user->id,
        'title' => 'Groq Switch Test',
        'hint_level' => 0,
    ]);

    $result = app(GeminiService::class)->sendMessage(
        user: $user,
        conversation: $conversation,
        userMessage: 'Explain variables simply.',
    );

    expect($result['ok'])->toBeTrue();
    expect($result['message']?->content)->toBe('Groq answered your question cleanly!');
});
