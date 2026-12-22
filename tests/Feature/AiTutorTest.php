<?php

declare(strict_types=1);

use App\Jobs\GeneratePracticeExerciseJob;
use App\Livewire\AiTutorChat;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\AiSetting;
use App\Models\AiUsageLog;
use App\Models\Lesson;
use App\Models\User;
use Database\Seeders\LearningPathSeeder;
use Database\Seeders\PhpLaravelCurriculumSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function (): void {
    config()->set('services.gemini.enabled', true);
    config()->set('services.gemini.api_key', 'test-gemini-key-never-logged');
    config()->set('services.gemini.model', 'gemini-2.5-flash');
    config()->set('services.gemini.daily_user_limit', 15);
});

test('ai tutor page renders gracefully even when gemini api key is missing', function (): void {
    config()->set('services.gemini.api_key', '');
    $learner = User::factory()->create();

    $this->actingAs($learner)
        ->get(route('ai.index'))
        ->assertOk()
        ->assertSee('Xirluxxkodo AI Tutor')
        ->assertSee('Gemini API key is not configured yet');
});

test('successful structured debugging response persists conversation, tokens, and excludes user PII', function (): void {
    $this->seed([
        LearningPathSeeder::class,
        PhpLaravelCurriculumSeeder::class,
    ]);

    $learner = User::factory()->create([
        'name' => 'Secret Fullname',
        'email' => 'private-pii@example.com',
    ]);
    $lesson = Lesson::query()->where('slug', 'php-variables-basics')->firstOrFail();

    $debugJson = json_encode([
        'problem_identified' => 'Variable name capitalization mismatch ($Score vs $score).',
        'error_explanation' => 'PHP treats $score and $Score as two different variables.',
        'why_it_happens' => 'Variable names in PHP are case-sensitive.',
        'hint' => 'Compare the first letter of the variable on line 2 and line 4.',
        'suggested_correction' => 'Match the capitalization used when you created the variable.',
        'corrected_code' => '',
        'line_by_line_explanation' => '',
        'how_to_avoid' => 'Use consistent camelCase naming and read undefined-variable notices carefully.',
    ], JSON_THROW_ON_ERROR);

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [[
                'content' => [
                    'parts' => [['text' => $debugJson]],
                ],
            ]],
            'usageMetadata' => [
                'promptTokenCount' => 140,
                'candidatesTokenCount' => 85,
            ],
        ], 200),
    ]);

    Livewire::actingAs($learner)
        ->test(AiTutorChat::class, ['initialLesson' => $lesson])
        ->set('prompt', 'Why do I get Undefined variable $Score?')
        ->set('debugMode', true)
        ->set('submittedCode', "<?php\n\$score = 10;\necho \$Score;")
        ->call('send')
        ->assertSet('errorBanner', null)
        ->assertSee('Variable name capitalization mismatch');

    // Verify outbound HTTP request sent key in header and ZERO user PII in payload
    Http::assertSent(function (Request $request): bool {
        $body = $request->body();

        return $request->hasHeader('x-goog-api-key', 'test-gemini-key-never-logged')
            && ! str_contains($body, 'private-pii@example.com')
            && ! str_contains($body, 'Secret Fullname')
            && str_contains($body, 'Variables & Storing Information in PHP');
    });

    $conversation = AiConversation::query()->where('user_id', $learner->id)->firstOrFail();
    expect($conversation->hint_level)->toBe(1)
        ->and($conversation->lesson_id)->toBe($lesson->id);

    $assistantMsg = AiMessage::query()
        ->where('ai_conversation_id', $conversation->id)
        ->where('role', 'assistant')
        ->firstOrFail();

    expect($assistantMsg->structured_payload)->toBeArray()
        ->and($assistantMsg->structured_payload['hint'])->toContain('Compare the first letter');

    $usage = AiUsageLog::query()->where('user_id', $learner->id)->firstOrFail();
    expect($usage->status)->toBe('success')
        ->and($usage->prompt_tokens)->toBe(140)
        ->and($usage->completion_tokens)->toBe(85);
});

test('gemini service handles 401 invalid key, 429 quota, 503 unavailable, timeout, empty, and malformed json safely', function (): void {
    AiSetting::query()->create([
        'is_enabled' => true,
        'daily_user_limit' => 20,
        'requests_per_minute' => 20,
    ]);

    $learner = User::factory()->create();

    Http::fakeSequence('generativelanguage.googleapis.com/*')
        ->push(['error' => ['message' => 'API key invalid']], 401)
        ->push(['error' => ['message' => 'Quota exceeded']], 429)
        ->push(['error' => ['message' => 'Overloaded']], 503)
        ->pushFailedConnection('Connection timed out')
        ->pushFailedConnection('Connection timed out')
        ->push(['candidates' => []], 200)
        ->push([
            'candidates' => [[
                'content' => ['parts' => [['text' => 'Check your semicolon on line 3.']]],
            ]],
        ], 200);

    // 1. Invalid API key (401)
    Livewire::actingAs($learner)
        ->test(AiTutorChat::class)
        ->set('prompt', 'Help me')
        ->call('send')
        ->assertSee('invalid or unauthorized');

    // 2. Provider quota exceeded (429)
    Livewire::actingAs($learner)
        ->test(AiTutorChat::class)
        ->set('prompt', 'Help me again')
        ->call('send')
        ->assertSee('free-tier rate limit');

    // 3. Model unavailable (503)
    Livewire::actingAs($learner)
        ->test(AiTutorChat::class)
        ->set('prompt', 'Still stuck')
        ->call('send')
        ->assertSee('temporarily unavailable');

    // 4. Network timeout (ConnectionException after retry)
    Livewire::actingAs($learner)
        ->test(AiTutorChat::class)
        ->set('prompt', 'Network test')
        ->call('send')
        ->assertSee('network timeout');

    // 5. Empty candidate response
    Livewire::actingAs($learner)
        ->test(AiTutorChat::class)
        ->set('prompt', 'Empty test')
        ->call('send')
        ->assertSee('could not generate a response');

    // 6. Malformed JSON in debug mode -> degrades gracefully to readable text without crashing
    Livewire::actingAs($learner)
        ->test(AiTutorChat::class)
        ->set('prompt', 'Fix my code')
        ->set('debugMode', true)
        ->set('submittedCode', '<?php echo "hi"')
        ->call('send')
        ->assertSet('errorBanner', null)
        ->assertSee('Check your semicolon on line 3.');

    expect(AiUsageLog::query()->where('user_id', $learner->id)->where('status', 'invalid_key')->exists())->toBeTrue()
        ->and(AiUsageLog::query()->where('user_id', $learner->id)->where('status', 'quota_exceeded')->exists())->toBeTrue()
        ->and(AiUsageLog::query()->where('user_id', $learner->id)->where('status', 'model_unavailable')->exists())->toBeTrue()
        ->and(AiUsageLog::query()->where('user_id', $learner->id)->where('status', 'network_error')->exists())->toBeTrue()
        ->and(AiUsageLog::query()->where('user_id', $learner->id)->where('status', 'invalid_response')->exists())->toBeTrue()
        ->and(AiUsageLog::query()->where('user_id', $learner->id)->where('error_code', 'malformed_json_fallback')->exists())->toBeTrue();
});

test('daily per-user quota limit blocks requests once exhausted', function (): void {
    AiSetting::query()->create([
        'is_enabled' => true,
        'daily_user_limit' => 1,
        'requests_per_minute' => 5,
    ]);

    $learner = User::factory()->create();

    AiUsageLog::query()->create([
        'user_id' => $learner->id,
        'model' => 'gemini-2.5-flash',
        'status' => 'success',
    ]);

    Http::fake();

    Livewire::actingAs($learner)
        ->test(AiTutorChat::class)
        ->set('prompt', 'Another question')
        ->call('send')
        ->assertSee('reached your daily AI Tutor limit');

    Http::assertNothingSent();
});

test('users cannot open another users ai conversation', function (): void {
    $alice = User::factory()->create();
    $bob = User::factory()->create();

    $aliceConversation = AiConversation::query()->create([
        'user_id' => $alice->id,
        'title' => 'Alice Private Thread',
        'hint_level' => 1,
        'last_message_at' => now(),
    ]);

    Livewire::actingAs($bob)
        ->test(AiTutorChat::class)
        ->call('selectConversation', $aliceConversation->id)
        ->assertNotFound();
});

test('queued practice exercise job appends generated practice to conversation', function (): void {
    $learner = User::factory()->create();
    $conversation = AiConversation::query()->create([
        'user_id' => $learner->id,
        'title' => 'Practice Thread',
        'hint_level' => 0,
        'last_message_at' => now(),
    ]);

    Http::fake([
        '*' => Http::response([
            'candidates' => [[
                'content' => [
                    'parts' => [['text' => 'Practice: Create $city = "Tokyo"; and print Welcome to Tokyo!']],
                ],
            ]],
        ], 200),
    ]);

    GeneratePracticeExerciseJob::dispatchSync($learner->id, $conversation->id);

    expect(AiMessage::query()
        ->where('ai_conversation_id', $conversation->id)
        ->where('role', 'assistant')
        ->where('content', 'like', '%Tokyo%')
        ->exists())->toBeTrue();
});
