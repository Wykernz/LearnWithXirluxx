<?php

declare(strict_types=1);

use App\Enums\AiProvider;
use App\Enums\AiRequestCategory;
use App\Models\AiConversation;
use App\Models\AiUsageLog;
use App\Models\User;
use App\Services\AI\GeminiService;
use App\Services\AI\Telemetry\AiAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    Cache::flush();
});

test('usage telemetry persists provider, category, quota header, fallback flag, and analytics summary', function () {
    config()->set('services.gemini.api_key', 'test-gemini-key');
    config()->set('ai.providers.openrouter.api_key', 'test-or-key');

    Http::fake([
        '*generativelanguage.googleapis.com/*' => Http::response(['error' => 'quota'], 429),
        '*openrouter.ai/*' => Http::response([
            'choices' => [['message' => ['content' => 'A foreign key links a child row to a parent row.']]],
            'usage' => ['prompt_tokens' => 40, 'completion_tokens' => 60],
        ], 200, ['x-ratelimit-remaining-requests' => '98']),
    ]);

    $user = User::factory()->create();
    $conversation = AiConversation::query()->create([
        'user_id' => $user->id,
        'title' => 'Telemetry Test',
        'hint_level' => 0,
    ]);

    $result = app(GeminiService::class)->sendMessage(
        user: $user,
        conversation: $conversation,
        userMessage: 'Explain foreign keys in PostgreSQL.',
    );

    expect($result['ok'])->toBeTrue();

    $successLog = AiUsageLog::query()->where('status', 'success')->latest('id')->first();
    expect($successLog)->not->toBeNull();
    expect($successLog->provider)->toBe(AiProvider::OpenRouter->value);
    expect($successLog->request_category)->toBe(AiRequestCategory::ProgrammingExplanation->value);
    expect($successLog->prompt_tokens)->toBe(40);
    expect($successLog->completion_tokens)->toBe(60);
    expect($successLog->quota_remaining)->toBe(98);
    expect($successLog->was_fallback)->toBeTrue();
    expect($successLog->was_cached)->toBeFalse();

    $summary = app(AiAnalyticsService::class)->summary(30);
    expect($summary['total_requests'])->toBe(2);
    expect($summary['successful_requests'])->toBe(1);
    expect($summary['failed_requests'])->toBe(1);
    expect($summary['fallback_requests'])->toBe(1);
    expect($summary['total_prompt_tokens'])->toBe(40);
    expect($summary['total_completion_tokens'])->toBe(60);
    expect($summary['by_provider'])->toHaveKeys([AiProvider::Gemini->value, AiProvider::OpenRouter->value]);
});

test('generic non-personalized explanations use shared cache while personalized requests bypass cache', function () {
    config()->set('services.gemini.api_key', 'test-gemini-key');
    config()->set('ai.cache.enabled', true);

    Http::fake([
        '*generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Variables store labeled values in memory.']]]]],
            'usageMetadata' => ['promptTokenCount' => 15, 'candidatesTokenCount' => 25],
        ], 200),
    ]);

    $studentA = User::factory()->create();
    $studentB = User::factory()->create();

    $convA = AiConversation::query()->create(['user_id' => $studentA->id, 'title' => 'A', 'hint_level' => 0]);
    $convB = AiConversation::query()->create(['user_id' => $studentB->id, 'title' => 'B', 'hint_level' => 0]);

    // Student A asks a generic explanation -> hits Gemini once and populates shared cache.
    $resA = app(GeminiService::class)->sendMessage($studentA, $convA, 'Explain what a variable is.');
    expect($resA['ok'])->toBeTrue();

    // Student B asks the exact same generic question -> served from cache without calling Gemini again.
    $resB = app(GeminiService::class)->sendMessage($studentB, $convB, 'Explain what a variable is.');
    expect($resB['ok'])->toBeTrue();
    expect($resB['message']?->content)->toBe('Variables store labeled values in memory.');

    Http::assertSentCount(1);

    $cachedLog = AiUsageLog::query()->where('user_id', $studentB->id)->latest('id')->first();
    expect($cachedLog?->was_cached)->toBeTrue();
    expect($cachedLog?->latency_ms)->toBe(0);

    // Personalized code debugging request MUST bypass shared cache even if identical text.
    $convC = AiConversation::query()->create(['user_id' => $studentA->id, 'title' => 'Debug A', 'hint_level' => 0]);
    $convD = AiConversation::query()->create(['user_id' => $studentB->id, 'title' => 'Debug B', 'hint_level' => 0]);

    app(GeminiService::class)->sendMessage($studentA, $convC, 'Explain what a variable is.', '$x = ;', true);
    app(GeminiService::class)->sendMessage($studentB, $convD, 'Explain what a variable is.', '$x = ;', true);

    // 1 initial generic call + 2 uncached debugging calls = 3 total HTTP calls.
    Http::assertSentCount(3);
});
