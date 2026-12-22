<?php

declare(strict_types=1);

use App\Livewire\AiTutorChat;
use App\Models\Lesson;
use App\Models\LessonContent;
use App\Models\User;
use Database\Seeders\LearningPathSeeder;
use Database\Seeders\PhpLaravelCurriculumSeeder;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

test('markdown rendering strips raw html scripts in lessons and ai responses to prevent xss', function (): void {
    $this->seed([
        LearningPathSeeder::class,
        PhpLaravelCurriculumSeeder::class,
    ]);

    $learner = User::factory()->create();
    $lesson = Lesson::query()->where('slug', 'php-first-script')->firstOrFail();

    LessonContent::query()
        ->where('lesson_id', $lesson->id)
        ->where('step_number', 1)
        ->update(['content_markdown' => 'Safe text <script>alert("xss")</script> and [bad](javascript:alert(1))']);

    $this->actingAs($learner)
        ->get(route('lessons.show', $lesson))
        ->assertOk()
        ->assertSee('Safe text')
        ->assertDontSee('<script>alert("xss")</script>', false)
        ->assertDontSee('javascript:alert(1)', false);

    // Also verify XSS-stripping on AI Tutor Markdown responses
    config()->set('services.gemini.enabled', true);
    config()->set('services.gemini.api_key', 'test-key');

    Http::fake([
        '*' => Http::response([
            'candidates' => [[
                'content' => [
                    'parts' => [['text' => 'Helpful tip <script>window.pwn=1</script>']],
                ],
            ]],
        ], 200),
    ]);

    Livewire::actingAs($learner)
        ->test(AiTutorChat::class)
        ->set('prompt', 'Explain echo')
        ->call('send')
        ->assertSee('Helpful tip')
        ->assertDontSee('<script>window.pwn=1</script>', false);
});

test('custom 404 and 403 error pages render cleanly without leaking internal stack traces', function (): void {
    $learner = User::factory()->create();

    $this->actingAs($learner)
        ->get('/this-route-does-not-exist-codequest')
        ->assertNotFound()
        ->assertSee('Page Not Found')
        ->assertDontSee('Symfony\\Component');

    $this->actingAs($learner)
        ->get(route('admin.dashboard'))
        ->assertForbidden()
        ->assertSee('Access Restricted')
        ->assertDontSee('EnsureUserHasRole.php');
});

test('login rate limiter returns 429 after repeated failed attempts', function (): void {
    $email = 'ratelimit-test@example.com';

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'email' => $email,
            'password' => 'wrong-password',
        ])->assertRedirect();
    }

    $this->post('/login', [
        'email' => $email,
        'password' => 'wrong-password',
    ])->assertStatus(429);
});
