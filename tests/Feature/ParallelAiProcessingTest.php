<?php

declare(strict_types=1);

use App\Enums\AiRequestCategory;
use App\Models\AiConversation;
use App\Models\AiSetting;
use App\Models\AiUsageLog;
use App\Models\User;
use App\Services\AI\GeminiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('parallel execution invokes configured models concurrently and logs usage per model', function () {
    config()->set('services.gemini.api_key', 'test-gemini-key');
    config()->set('ai.providers.openrouter.api_key', 'test-or-key');
    config()->set('ai.providers.groq.api_key', 'test-groq-key');

    AiSetting::query()->create([
        'is_enabled' => true,
        'daily_user_limit' => 20,
        'requests_per_minute' => 10,
        'parallel_enabled' => true,
        'max_parallel_models' => 3,
        'parallel_timeout_seconds' => 15,
    ]);

    Http::fake([
        '*generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Root cause: missing $this-> pointer.']]]]],
            'usageMetadata' => ['promptTokenCount' => 25, 'candidatesTokenCount' => 35],
        ], 200),
        '*openrouter.ai/*' => Http::response([
            'choices' => [['message' => ['content' => 'Solution review: use strict int typing.']]],
            'usage' => ['prompt_tokens' => 30, 'completion_tokens' => 40],
        ], 200),
        '*api.groq.com/*' => Http::response([
            'choices' => [['message' => ['content' => 'Edge case: guard against negative XP.']]],
            'usage' => ['prompt_tokens' => 28, 'completion_tokens' => 32],
        ], 200),
    ]);

    $user = User::factory()->create();
    $conversation = AiConversation::query()->create([
        'user_id' => $user->id,
        'title' => 'Parallel Debug Session',
        'hint_level' => 0,
    ]);

    $result = app(GeminiService::class)->sendMessage(
        user: $user,
        conversation: $conversation,
        userMessage: 'Debug this complex concurrency error in my PHP class.',
        submittedCode: '<?php class A { public function add($x) { $xp += $x; } }',
        isDebugging: true,
        requestNextHint: false,
        category: AiRequestCategory::ComplexDebugging,
        useParallel: true,
    );

    expect($result['ok'])->toBeTrue();
    expect($result['message']?->content)->toContain('3 models analyzed concurrently');
    expect($result['message']?->content)->toContain('Root cause: missing $this-> pointer.');
    expect($result['message']?->content)->toContain('Solution review: use strict int typing.');
    expect($result['message']?->content)->toContain('Edge case: guard against negative XP.');

    $parallelLogs = AiUsageLog::query()->where('is_parallel', true)->get();
    expect($parallelLogs)->toHaveCount(3);
    expect($parallelLogs->pluck('provider')->sort()->values()->all())->toBe(['gemini', 'groq', 'openrouter']);
    expect($parallelLogs->every(fn (AiUsageLog $log): bool => $log->status === 'success'))->toBeTrue();
});

test('parallel execution handles partial timeout failure gracefully and logs both success and failure', function () {
    config()->set('services.gemini.api_key', 'test-gemini-key');
    config()->set('ai.providers.openrouter.api_key', 'test-or-key');
    config()->set('ai.providers.groq.api_key', 'test-groq-key');

    AiSetting::query()->create([
        'is_enabled' => true,
        'daily_user_limit' => 20,
        'requests_per_minute' => 10,
        'parallel_enabled' => true,
        'max_parallel_models' => 3,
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

test('parallel execution stays disabled for simple chat requests even when admin enables parallel mode', function () {
    config()->set('services.gemini.api_key', 'test-gemini-key');
    config()->set('ai.providers.groq.api_key', 'test-groq-key');

    AiSetting::query()->create([
        'is_enabled' => true,
        'daily_user_limit' => 20,
        'requests_per_minute' => 10,
        'parallel_enabled' => true,
        'max_parallel_models' => 2,
        'parallel_timeout_seconds' => 15,
    ]);

    Http::fake([
        '*generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Hi! Ready to help.']]]]],
            'usageMetadata' => ['promptTokenCount' => 10, 'candidatesTokenCount' => 8],
        ], 200),
    ]);

    $user = User::factory()->create();
    $conversation = AiConversation::query()->create([
        'user_id' => $user->id,
        'title' => 'Simple Chat',
        'hint_level' => 0,
    ]);

    $result = app(GeminiService::class)->sendMessage(
        user: $user,
        conversation: $conversation,
        userMessage: 'Hello!',
        useParallel: true,
    );

    expect($result['ok'])->toBeTrue();
    Http::assertSentCount(1);
    expect(AiUsageLog::query()->where('is_parallel', true)->count())->toBe(0);
});
