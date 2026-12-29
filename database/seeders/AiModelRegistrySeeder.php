<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AiProvider;
use App\Enums\AiRequestCategory;
use App\Models\AiModel;
use App\Models\AiRoutingRule;
use Illuminate\Database\Seeder;

class AiModelRegistrySeeder extends Seeder
{
    public function run(): void
    {
        $models = [
            // Google Gemini
            [
                'provider' => AiProvider::Gemini->value,
                'model_id' => 'gemini-3.5-flash-lite',
                'display_name' => 'Gemini 3.5 Flash-Lite (Free Tier)',
                'is_enabled' => true,
                'is_paid' => false,
                'context_window' => 1048576,
                'input_cost_per_million' => 0.0000,
                'output_cost_per_million' => 0.0000,
                'capabilities' => ['teaching', 'chat', 'quiz', 'long_context', 'json'],
                'sort_order' => 1,
            ],
            [
                'provider' => AiProvider::Gemini->value,
                'model_id' => 'gemini-2.5-pro',
                'display_name' => 'Gemini 2.5 Pro (Paid Reasoning)',
                'is_enabled' => false,
                'is_paid' => true,
                'context_window' => 1048576,
                'input_cost_per_million' => 1.2500,
                'output_cost_per_million' => 10.0000,
                'capabilities' => ['teaching', 'debugging', 'code_review', 'long_context', 'json'],
                'sort_order' => 2,
            ],

            // OpenRouter
            [
                'provider' => AiProvider::OpenRouter->value,
                'model_id' => 'meta-llama/llama-3.3-70b-instruct:free',
                'display_name' => 'OpenRouter — Llama 3.3 70B Instruct (Free)',
                'is_enabled' => true,
                'is_paid' => false,
                'context_window' => 131072,
                'input_cost_per_million' => 0.0000,
                'output_cost_per_million' => 0.0000,
                'capabilities' => ['teaching', 'debugging', 'code_review', 'evaluation'],
                'sort_order' => 3,
            ],
            [
                'provider' => AiProvider::OpenRouter->value,
                'model_id' => 'qwen/qwen-2.5-coder-32b-instruct:free',
                'display_name' => 'OpenRouter — Qwen 2.5 Coder 32B (Free)',
                'is_enabled' => true,
                'is_paid' => false,
                'context_window' => 32768,
                'input_cost_per_million' => 0.0000,
                'output_cost_per_million' => 0.0000,
                'capabilities' => ['debugging', 'code_review'],
                'sort_order' => 4,
            ],

            // Groq
            [
                'provider' => AiProvider::Groq->value,
                'model_id' => 'llama-3.3-70b-versatile',
                'display_name' => 'Groq — Llama 3.3 70B Versatile',
                'is_enabled' => true,
                'is_paid' => false,
                'context_window' => 131072,
                'input_cost_per_million' => 0.0000,
                'output_cost_per_million' => 0.0000,
                'capabilities' => ['teaching', 'debugging', 'evaluation', 'chat'],
                'sort_order' => 5,
            ],
            [
                'provider' => AiProvider::Groq->value,
                'model_id' => 'llama-3.1-8b-instant',
                'display_name' => 'Groq — Llama 3.1 8B Instant',
                'is_enabled' => true,
                'is_paid' => false,
                'context_window' => 131072,
                'input_cost_per_million' => 0.0000,
                'output_cost_per_million' => 0.0000,
                'capabilities' => ['chat', 'quiz'],
                'sort_order' => 6,
            ],

            // Cloudflare Workers AI
            [
                'provider' => AiProvider::Cloudflare->value,
                'model_id' => '@cf/meta/llama-3.3-70b-instruct-fp8-fast',
                'display_name' => 'Cloudflare — Llama 3.3 70B FP8 Fast',
                'is_enabled' => true,
                'is_paid' => false,
                'context_window' => 24000,
                'input_cost_per_million' => 0.0000,
                'output_cost_per_million' => 0.0000,
                'capabilities' => ['teaching', 'chat', 'quiz'],
                'sort_order' => 7,
            ],

            // NVIDIA NIM
            [
                'provider' => AiProvider::NvidiaNim->value,
                'model_id' => 'meta/llama-3.1-70b-instruct',
                'display_name' => 'NVIDIA NIM — Llama 3.1 70B Instruct',
                'is_enabled' => true,
                'is_paid' => false,
                'context_window' => 131072,
                'input_cost_per_million' => 0.0000,
                'output_cost_per_million' => 0.0000,
                'capabilities' => ['teaching', 'debugging', 'code_review'],
                'sort_order' => 8,
            ],

            // Cerebras
            [
                'provider' => AiProvider::Cerebras->value,
                'model_id' => 'llama-3.3-70b',
                'display_name' => 'Cerebras — Llama 3.3 70B',
                'is_enabled' => true,
                'is_paid' => false,
                'context_window' => 131072,
                'input_cost_per_million' => 0.0000,
                'output_cost_per_million' => 0.0000,
                'capabilities' => ['chat', 'quiz', 'teaching'],
                'sort_order' => 9,
            ],
        ];

        foreach ($models as $model) {
            AiModel::query()->updateOrCreate(
                [
                    'provider' => $model['provider'],
                    'model_id' => $model['model_id'],
                ],
                $model,
            );
        }

        $this->seedDefaultRoutingRules();
    }

    private function seedDefaultRoutingRules(): void
    {
        $byKey = AiModel::query()
            ->get()
            ->keyBy(fn (AiModel $m): string => $m->provider->value.':'.$m->model_id);

        $idFor = static fn (string $key): ?int => $byKey->get($key)?->id;

        $rules = [
            AiRequestCategory::ProgrammingExplanation->value => [
                'primary' => 'gemini:gemini-3.5-flash-lite',
                'fallbacks' => ['openrouter:meta-llama/llama-3.3-70b-instruct:free', 'groq:llama-3.3-70b-versatile'],
            ],
            AiRequestCategory::ComplexDebugging->value => [
                'primary' => 'gemini:gemini-3.5-flash-lite',
                'fallbacks' => ['openrouter:qwen/qwen-2.5-coder-32b-instruct:free', 'groq:llama-3.3-70b-versatile'],
            ],
            AiRequestCategory::CodeReview->value => [
                'primary' => 'openrouter:qwen/qwen-2.5-coder-32b-instruct:free',
                'fallbacks' => ['gemini:gemini-3.5-flash-lite', 'nvidia_nim:meta/llama-3.1-70b-instruct'],
            ],
            AiRequestCategory::QuizGeneration->value => [
                'primary' => 'groq:llama-3.1-8b-instant',
                'fallbacks' => ['gemini:gemini-3.5-flash-lite', 'cerebras:llama-3.3-70b'],
            ],
            AiRequestCategory::AnswerEvaluation->value => [
                'primary' => 'gemini:gemini-3.5-flash-lite',
                'fallbacks' => ['openrouter:meta-llama/llama-3.3-70b-instruct:free', 'groq:llama-3.3-70b-versatile'],
            ],
            AiRequestCategory::DocumentAnalysis->value => [
                'primary' => 'gemini:gemini-3.5-flash-lite',
                'fallbacks' => ['openrouter:meta-llama/llama-3.3-70b-instruct:free', 'groq:llama-3.3-70b-versatile'],
            ],
            AiRequestCategory::SimpleChat->value => [
                'primary' => 'gemini:gemini-3.5-flash-lite',
                'fallbacks' => ['groq:llama-3.1-8b-instant', 'cloudflare:@cf/meta/llama-3.3-70b-instruct-fp8-fast'],
            ],
        ];

        foreach ($rules as $category => $definition) {
            $fallbackIds = array_values(array_filter(
                array_map($idFor, $definition['fallbacks']),
                static fn (?int $id): bool => $id !== null,
            ));

            AiRoutingRule::query()->updateOrCreate(
                ['category' => $category],
                [
                    'primary_ai_model_id' => $idFor($definition['primary']),
                    'fallback_model_ids' => $fallbackIds,
                    'allow_paid_fallback' => false,
                    'max_retries' => 0,
                    'is_enabled' => true,
                ],
            );
        }
    }
}
