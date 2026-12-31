<?php

declare(strict_types=1);

use App\Enums\AiRequestCategory;
use App\Models\AiModel;
use App\Models\AiRoutingRule;
use App\Models\AiSetting;
use App\Models\User;
use Database\Seeders\AiModelRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(AiModelRegistrySeeder::class);
});

test('ordinary learners are forbidden from multi-llm model and routing admin endpoints', function () {
    $learner = User::factory()->create();
    $model = AiModel::query()->firstOrFail();
    $rule = AiRoutingRule::query()->firstOrFail();

    $this->actingAs($learner)
        ->put(route('admin.ai-settings.models.update', $model), ['is_enabled' => '0'])
        ->assertForbidden();

    $this->actingAs($learner)
        ->put(route('admin.ai-settings.routing.update', $rule), ['max_retries' => 1])
        ->assertForbidden();
});

test('admin ai dashboard renders all providers, registry, routing rules, and never leaks api keys', function () {
    config()->set('services.gemini.api_key', 'SUPER_SECRET_GEMINI_KEY_12345');
    config()->set('ai.providers.groq.api_key', 'SUPER_SECRET_GROQ_KEY_98765');

    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)
        ->get(route('admin.ai-settings.index'))
        ->assertOk()
        ->assertSee('Multi-LLM AI Governance')
        ->assertSee('Google Gemini')
        ->assertSee('OpenRouter')
        ->assertSee('Groq')
        ->assertSee('Cloudflare Workers AI')
        ->assertSee('NVIDIA NIM')
        ->assertSee('Cerebras')
        ->assertSee('Configured (Hidden)');

    $response->assertDontSee('SUPER_SECRET_GEMINI_KEY_12345');
    $response->assertDontSee('SUPER_SECRET_GROQ_KEY_98765');
});

test('admin can toggle models, update routing chains, and configure parallel processing controls', function () {
    $admin = User::factory()->admin()->create();
    $groqModel = AiModel::query()->where('provider', 'groq')->firstOrFail();
    $geminiModel = AiModel::query()->where('provider', 'gemini')->where('is_paid', false)->firstOrFail();
    $rule = AiRoutingRule::query()->where('category', AiRequestCategory::CodeReview->value)->firstOrFail();

    // Update model enabled & paid flags
    $this->actingAs($admin)
        ->put(route('admin.ai-settings.models.update', $groqModel), [
            'is_enabled' => '0',
            'is_paid' => '1',
        ])
        ->assertRedirect(route('admin.ai-settings.index'));

    $groqModel->refresh();
    expect($groqModel->is_enabled)->toBeFalse()
        ->and($groqModel->is_paid)->toBeTrue();

    // Update routing priority chain
    $this->actingAs($admin)
        ->put(route('admin.ai-settings.routing.update', $rule), [
            'primary_ai_model_id' => $geminiModel->id,
            'fallback_model_ids' => [$groqModel->id],
            'max_retries' => 2,
            'allow_paid_fallback' => '1',
            'is_enabled' => '1',
        ])
        ->assertRedirect(route('admin.ai-settings.index'));

    $rule->refresh();
    expect($rule->primary_ai_model_id)->toBe($geminiModel->id)
        ->and($rule->fallback_model_ids)->toBe([$groqModel->id])
        ->and($rule->max_retries)->toBe(2)
        ->and($rule->allow_paid_fallback)->toBeTrue();

    // Update parallel processing controls & rate limits
    $this->actingAs($admin)
        ->put(route('admin.ai-settings.update'), [
            'is_enabled' => '1',
            'daily_user_limit' => 30,
            'requests_per_minute' => 12,
            'parallel_controls_present' => '1',
            'parallel_enabled' => '1',
            'max_parallel_models' => 3,
            'parallel_timeout_seconds' => 18,
            'allow_paid_fallback' => '0',
        ])
        ->assertRedirect(route('admin.ai-settings.index'));

    $settings = AiSetting::current();
    expect($settings->parallel_enabled)->toBeTrue()
        ->and($settings->max_parallel_models)->toBe(3)
        ->and($settings->parallel_timeout_seconds)->toBe(18)
        ->and($settings->allow_paid_fallback)->toBeFalse()
        ->and($settings->daily_user_limit)->toBe(30)
        ->and($settings->requests_per_minute)->toBe(12);
});
