<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Contracts\AiProviderContract;
use App\Enums\AiProvider;
use App\Models\AiModel;
use App\Services\AI\Providers\CerebrasProvider;
use App\Services\AI\Providers\CloudflareWorkersAiProvider;
use App\Services\AI\Providers\GeminiProvider;
use App\Services\AI\Providers\GroqProvider;
use App\Services\AI\Providers\NvidiaNimProvider;
use App\Services\AI\Providers\OpenRouterProvider;
use Illuminate\Support\Collection;

class ModelRegistryService
{
    /**
     * @var array<string, AiProviderContract>
     */
    private array $drivers = [];

    public function __construct(
        GeminiProvider $gemini,
        OpenRouterProvider $openRouter,
        GroqProvider $groq,
        CloudflareWorkersAiProvider $cloudflare,
        NvidiaNimProvider $nvidiaNim,
        CerebrasProvider $cerebras,
    ) {
        $this->drivers = [
            AiProvider::Gemini->value => $gemini,
            AiProvider::OpenRouter->value => $openRouter,
            AiProvider::Groq->value => $groq,
            AiProvider::Cloudflare->value => $cloudflare,
            AiProvider::NvidiaNim->value => $nvidiaNim,
            AiProvider::Cerebras->value => $cerebras,
        ];
    }

    public function driver(AiProvider|string $provider): AiProviderContract
    {
        $key = $provider instanceof AiProvider ? $provider->value : $provider;

        return $this->drivers[$key] ?? $this->drivers[AiProvider::Gemini->value];
    }

    /**
     * @return list<AiProvider>
     */
    public function configuredProviders(): array
    {
        $configured = [];
        foreach (AiProvider::cases() as $provider) {
            if ($this->driver($provider)->isConfigured()) {
                $configured[] = $provider;
            }
        }

        return $configured;
    }

    public function hasAnyConfiguredProvider(): bool
    {
        return $this->configuredProviders() !== [];
    }

    /**
     * Return all enabled models from the registry, respecting the paid-model guard.
     *
     * @return Collection<int, AiModel>
     */
    public function enabledModels(?AiProvider $provider = null, ?bool $allowPaid = null): Collection
    {
        $allowPaid ??= (bool) config('ai.allow_paid_models', false);

        $query = AiModel::query()
            ->enabled()
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($provider !== null) {
            $query->forProvider($provider);
        }

        if (! $allowPaid) {
            $query->freeOnly();
        }

        return $query->get();
    }

    /**
     * Resolve the active default provider and model ID without hardcoding providers in controllers.
     *
     * @return array{provider: AiProvider, model_id: string, is_paid: bool}
     */
    public function resolveDefaultTarget(?bool $allowPaid = null): array
    {
        $defaultProviderValue = (string) config('ai.default_provider', AiProvider::Gemini->value);
        $provider = AiProvider::tryFrom($defaultProviderValue) ?? AiProvider::Gemini;

        // Preserve explicit GEMINI_MODEL override when Gemini is the active default provider.
        if ($provider === AiProvider::Gemini && filled(config('services.gemini.model'))) {
            return [
                'provider' => AiProvider::Gemini,
                'model_id' => (string) config('services.gemini.model'),
                'is_paid' => false,
            ];
        }

        $registered = $this->enabledModels($provider, $allowPaid)->first();
        if ($registered !== null) {
            return [
                'provider' => $registered->provider,
                'model_id' => $registered->model_id,
                'is_paid' => $registered->is_paid,
            ];
        }

        $fallbackModel = (string) config("ai.providers.{$provider->value}.default_model", 'gemini-3.5-flash-lite');

        return [
            'provider' => $provider,
            'model_id' => $fallbackModel,
            'is_paid' => false,
        ];
    }
}
