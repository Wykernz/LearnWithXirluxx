<?php

declare(strict_types=1);

use App\Models\AiConversation;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\AI\GeminiService;
use App\Services\Learning\MasteryGradingService;
use Database\Seeders\SweFundamentalsRoadmapSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(SweFundamentalsRoadmapSeeder::class);
});

test('ai tutor on swe module 1 injects real learner state, excludes PII, and enforces hints-first', function () {
    config()->set('services.gemini.api_key', 'test-gemini-key');
    config()->set('ai.cache.enabled', false);

    $user = User::factory()->create([
        'name' => 'Private Learner',
        'email' => 'secret-learner@example.test',
    ]);

    $topic1 = Lesson::query()->where('slug', 'swe-m1-variables-and-data-types')->firstOrFail();
    $topic2 = Lesson::query()->where('slug', 'swe-m1-operators-and-expressions')->firstOrFail();

    $mastery = app(MasteryGradingService::class);
    $mastery->recordAssessment($user, $topic1, 92, []);
    $mastery->recordAssessment($user, $topic2, 60, ['Operator precedence']);

    $quiz = Quiz::query()->where('slug', 'swe-m1-programming-fundamentals-mastery-check')->firstOrFail();
    QuizAttempt::query()->create([
        'user_id' => $user->id,
        'quiz_id' => $quiz->id,
        'answers' => [],
        'score' => 2,
        'total_questions' => 3,
        'percentage' => 67,
        'passed' => false,
        'completed_at' => now(),
    ]);

    Http::fake([
        '*generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Great question! Here is a gentle hint first.']]]]],
            'usageMetadata' => ['promptTokenCount' => 45, 'candidatesTokenCount' => 20],
        ], 200),
    ]);

    $conversation = AiConversation::query()->create([
        'user_id' => $user->id,
        'lesson_id' => $topic2->id,
        'title' => 'SWE Module 1 Coaching',
        'hint_level' => 0,
    ]);

    $result = app(GeminiService::class)->sendMessage($user, $conversation, 'Help me understand operators.');
    expect($result['ok'])->toBeTrue();

    Http::assertSent(function (HttpClientRequest $request): bool {
        $systemText = (string) data_get($request->data(), 'systemInstruction.parts.0.text', '');

        return str_contains($systemText, 'Elite Software Engineering Professor')
            && str_contains($systemText, 'Module 1: Programming Fundamentals')
            && str_contains($systemText, 'Variables and Data Types')
            && str_contains($systemText, 'Operator precedence')
            && str_contains($systemText, '67%')
            && str_contains($systemText, 'HINT TIER 1 (ANTI-SPOILER)')
            && ! str_contains($systemText, 'Private Learner')
            && ! str_contains($systemText, 'secret-learner@example.test');
    });
});

test('topic page renders copy topic prompt button and json prompt endpoint enforces auth and prerequisites', function () {
    $user = User::factory()->create();
    $topic1 = Lesson::query()->where('slug', 'swe-m1-variables-and-data-types')->firstOrFail();
    $topic2 = Lesson::query()->where('slug', 'swe-m1-operators-and-expressions')->firstOrFail();

    // Guest redirected
    $this->get(route('lessons.prompt', $topic1))->assertRedirect(route('login'));

    // Unlocked topic page shows Copy Topic Prompt button
    $this->actingAs($user)
        ->get(route('lessons.show', $topic1))
        ->assertOk()
        ->assertSee('Copy Topic Prompt');

    // Authorized JSON prompt endpoint succeeds for unlocked topic
    $this->actingAs($user)
        ->getJson(route('lessons.prompt', $topic1))
        ->assertOk()
        ->assertJsonPath('topic', 'Variables and Data Types')
        ->assertJsonPath('professor_mode', true);

    // Locked topic returns 403 Forbidden
    $this->actingAs($user)
        ->getJson(route('lessons.prompt', $topic2))
        ->assertForbidden();
});
