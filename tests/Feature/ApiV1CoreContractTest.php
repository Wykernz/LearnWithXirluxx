<?php

declare(strict_types=1);

use App\Models\Lesson;
use App\Models\ServiceAuditLog;
use App\Models\User;
use Database\Seeders\SweFundamentalsRoadmapSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config()->set('codequest_api.jwt_secret', 'test-jwt-secret-key-for-unit-tests-only');
    config()->set('codequest_api.webhook_secret', 'test-webhook-secret-for-unit-tests-only');
});

test('api v1 health echoes correlation id and auth token issues valid HS256 bearer jwt', function () {
    $this->getJson('/api/v1/health', ['X-Correlation-Id' => 'corr-test-123'])
        ->assertOk()
        ->assertHeader('X-Correlation-Id', 'corr-test-123')
        ->assertJsonPath('status', 'ok');

    $user = User::factory()->create(['password' => bcrypt('Secret123!')]);

    $login = $this->postJson('/api/v1/auth/token', [
        'email' => $user->email,
        'password' => 'Secret123!',
    ])->assertOk()
        ->assertJsonPath('data.token_type', 'Bearer');

    $token = (string) $login->json('data.token');

    $this->getJson('/api/v1/auth/me', ['Authorization' => "Bearer {$token}"])
        ->assertOk()
        ->assertJsonPath('data.email', $user->email);

    // Invalid JWT returns RFC 9457 ProblemDetails 401
    $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer invalid.jwt.token'])
        ->assertStatus(401)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('status', 401);
});

test('api v1 exposes paginated paths, swe roadmap, and lesson details cleanly', function () {
    $this->seed(SweFundamentalsRoadmapSeeder::class);

    $this->getJson('/api/v1/paths?per_page=10')
        ->assertOk()
        ->assertJsonPath('meta.pagination.per_page', 10)
        ->assertJsonPath('data.0.slug', 'essential-swe-fundamentals');

    $this->getJson('/api/v1/roadmaps/essential-swe-fundamentals')
        ->assertOk()
        ->assertJsonCount(6, 'data.stages');

    $this->getJson('/api/v1/lessons/swe-m1-variables-and-data-types')
        ->assertOk()
        ->assertJsonPath('data.title', 'Variables and Data Types');
});

test('internal progress webhook enforces HMAC signature and idempotency key without double-awarding XP', function () {
    $this->seed(SweFundamentalsRoadmapSeeder::class);
    $user = User::factory()->create();
    $lesson = Lesson::query()->where('slug', 'swe-m1-variables-and-data-types')->firstOrFail();

    $payload = json_encode([
        'event_type' => 'review.completed',
        'user_id' => $user->id,
        'source_service' => 'dotnet',
        'source_type' => 'spaced_repetition_card',
        'source_id' => 99,
        'lesson_id' => $lesson->id,
        'xp_points' => 25,
        'mastery_score' => 92,
        'weak_concepts' => [],
    ], JSON_THROW_ON_ERROR);

    $secret = 'test-webhook-secret-for-unit-tests-only';
    $goodSig = 'sha256='.hash_hmac('sha256', $payload, $secret);

    // Bad signature rejected with 403 ProblemDetails
    $this->call('POST', '/api/v1/internal/progress-events', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_CODEQUEST_SIGNATURE' => 'sha256=bad',
        'HTTP_X_IDEMPOTENCY_KEY' => 'sm2:test:1',
    ], $payload)->assertStatus(403);

    // First valid signed delivery awards 25 review XP (plus lesson completion XP from mastery 92) and logs audit event
    $first = $this->call('POST', '/api/v1/internal/progress-events', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_CODEQUEST_SIGNATURE' => $goodSig,
        'HTTP_X_IDEMPOTENCY_KEY' => 'sm2:test:1',
    ], $payload)
        ->assertOk()
        ->assertJsonPath('data.duplicate', false)
        ->assertJsonPath('data.xp_awarded', 25);

    $firstTotalXp = (int) $first->json('data.total_xp');
    expect($firstTotalXp)->toBeGreaterThanOrEqual(25);

    // Duplicate replay with same X-Idempotency-Key MUST NOT double-award XP
    $this->call('POST', '/api/v1/internal/progress-events', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_CODEQUEST_SIGNATURE' => $goodSig,
        'HTTP_X_IDEMPOTENCY_KEY' => 'sm2:test:1',
    ], $payload)
        ->assertOk()
        ->assertJsonPath('data.duplicate', true)
        ->assertJsonPath('data.xp_awarded', 0)
        ->assertJsonPath('data.total_xp', $firstTotalXp);

    expect(ServiceAuditLog::query()->where('service_name', 'dotnet')->count())->toBe(1);
});
