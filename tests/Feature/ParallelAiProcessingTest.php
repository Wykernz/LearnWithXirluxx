<?php

declare(strict_types=1);

use App\Enums\AiRequestCategory;
use App\Models\AiConversation;
use App\Models\AiModel;
use App\Models\AiSetting;
use App\Models\AiUsageLog;
use App\Models\User;
use App\Services\AI\AiQuotaService;
use App\Services\AI\GeminiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('unlimited chat mode bypasses daily and per-minute quota limits completely', function () {
    config()->set('services.gemini.api_key', 'test-gemini-key');

    AiSetting::query()->create([
        'is_enabled' => true,
        'daily_user_limit' => 1,
        'requests_per_minute' => 1,
        'unlimited_mode' => true,
        'parallel_enabled' => true,
        'max_parallel_models' => 6,
        'parallel_timeout_seconds' => 15,
    ]);

    $user = User::factory()->create();

    // Seed far more successful logs than daily_user_limit
    for ($i = 0; $i < 5; $i++) {
        AiUsageLog::query()->create([
            'user_id' => $user->id,
            'model' => 'gemini-3.5-flash-lite',
            'status' => 'success',
        ]);
    }

    $quota = app(AiQuotaService::class);
    $check = $quota->check($user);

    expect($check['allowed'])->toBeTrue()
        ->and($check['unlimited'])->toBeTrue()
        ->and($check['remaining_today'])->toBeNull();

    $quota->hitRateLimit($user);
    $quota->hitRateLimit($user);

    expect($quota->check($user)['allowed'])->toBeTrue();
});

test('simultaneous free AI mode runs 4 configured free providers concurrently across simple chat and excludes paid models', function () {
    config()->set('services.gemini.api_key', 'test-gemini-key');
    config()->set('ai.providers.openrouter.api_key', 'test-or-key');
    config()->set('ai.providers.groq.api_key', 'test-groq-key');
    config()->set('ai.providers.cerebras.api_key', 'test-cerebras-key');

    // Enable a paid model to confirm simultaneous free mode NEVER invokes it.
    AiModel::query()->where('is_paid', true)->update(['is_enabled' => true]);

    AiSetting::query()->create([
        'is_enabled' => true,
        'daily_user_limit' => 1,
        'requests_per_minute' => 1,
        'unlimited_mode' => true,
        'parallel_enabled' => true,
        'max_parallel_models' => 6,
        'parallel_timeout_seconds' => 15,
    ]);

    Http::fake([
        '*generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Gemini free insight.']]]]],
            'usageMetadata' => ['promptTokenCount' => 10, 'candidatesTokenCount' => 12],
        ], 200),
        '*openrouter.ai/*' => Http::response([
            'choices' => [['message' => ['content' => 'OpenRouter free insight.']]],
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 12],
        ], 200),
        '*api.groq.com/*' => Http::response([
            'choices' => [['message' => ['content' => 'Groq free insight.']]],
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 12],
        ], 200),
        '*api.cerebras.ai/*' => Http::response([
            'choices' => [['message' => ['content' => 'Cerebras free insight.']]],
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 12],
        ], 200),
    ]);

    $user = User::factory()->create();
    $conversation = AiConversation::query()->create([
        'user_id' => $user->id,
        'title' => '4 Free AIs Session',
        'hint_level' => 0,
    ]);

    $result = app(GeminiService::class)->sendMessage(
        user: $user,
        conversation: $conversation,
        userMessage: 'Hello! What is a variable?',
        useParallel: true,
    );

    expect($result['ok'])->toBeTrue();
    expect($result['message']?->content)
        ->toContain('4 models analyzed concurrently')
        ->toContain('Google Gemini')
        ->toContain('OpenRouter')
        ->toContain('Groq')
        ->toContain('Cerebras');

    $parallelLogs = AiUsageLog::query()->where('is_parallel', true)->get();
    expect($parallelLogs)->toHaveCount(4);
    expect($parallelLogs->pluck('provider')->sort()->values()->all())
        ->toBe(['cerebras', 'gemini', 'groq', 'openrouter']);
    expect($parallelLogs->pluck('model'))->not->toContain('gemini-2.5-pro');
});

test('parallel execution handles partial timeout failure gracefully and logs both success and failure', function () {
    config()->set('services.gemini.api_key', 'test-gemini-key');
    config()->set('ai.providers.openrouter.api_key', 'test-or-key');
    config()->set('ai.providers.groq.api_key', 'test-groq-key');

    AiSetting::query()->create([
        'is_enabled' => true,
        'daily_user_limit' => 20,
        'requests_per_minute' => 10,
        'unlimited_mode' => true,
        'parallel_enabled' => true,
        'max_parallel_models' => 6,
        'parallel_timeout_seconds' => 10,
    ]);

    Http::fake([
        '*generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Gemini root cause analysis.']]]]],
            'usageMetadata' => ['promptTokenCount' => 20, 'candidatesTokenCount' => 30],
        ], 200),
        '*openrouter.ai/*' => fn () => throw new ConnectionException('OpenRouter timed out'),
        '*api.groq.com/*' => Http::response([
            'choices' => [['message' => ['content' => 'Groq edge case review.']]],
            'usage' => ['prompt_tokens' => 22, 'completion_tokens' => 28],
        ], 200),
    ]);

    $user = User::factory()->create();
    $conversation = AiConversation::query()->create([
        'user_id' => $user->id,
        'title' => 'Partial Timeout Session',
        'hint_level' => 0,
    ]);

    $result = app(GeminiService::class)->sendMessage(
        user: $user,
        conversation: $conversation,
        userMessage: 'Debug this race condition.',
        submittedCode: '$stock--;',
        isDebugging: true,
        requestNextHint: false,
        category: AiRequestCategory::ComplexDebugging,
        useParallel: true,
    );

    expect($result['ok'])->toBeTrue();
    expect($result['message']?->content)->toContain('2 of 3 models responded within timeout');
    expect($result['message']?->content)->toContain('Gemini root cause analysis.');
    expect($result['message']?->content)->toContain('Groq edge case review.');

    expect(AiUsageLog::query()->where('is_parallel', true)->count())->toBe(3);
    expect(AiUsageLog::query()->where('is_parallel', true)->where('status', 'success')->count())->toBe(2);
    expect(AiUsageLog::query()->where('is_parallel', true)->where('status', 'network_error')->count())->toBe(1);
});
