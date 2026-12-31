<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Enums\AiProvider;
use App\Enums\AiRequestCategory;
use App\Models\AiModel;
use App\Models\AiRoutingRule;
use App\Services\AI\Routing\PaidModelGuard;
use App\Services\AI\Routing\RetryPolicy;

class ModelRouterService
{
    public function __construct(
        private readonly ModelRegistryService $registry,
        private readonly PaidModelGuard $paidModelGuard,
        private readonly RetryPolicy $retryPolicy,
    ) {}

    /**
     * Resolve an ordered, deduplicated list of configured candidate models for a category.
     * Paid models are never silently included unless explicitly authorized.
     *
     * @return array{
     *     category: AiRequestCategory,
     *     max_retries: int,
     *     allow_paid_fallback: bool,
     *     candidates: list<array{
     *         provider: AiProvider,
     *         model_id: string,
     *         is_paid: bool,
     *         is_fallback: bool
     *     }>
     * }
     */
    public function resolvePlan(AiRequestCategory $category): array
    {
        $rule = AiRoutingRule::query()
            ->where('category', $category->value)
            ->where('is_enabled', true)
            ->with('primaryModel')
            ->first();

        $globalAllowPaid = (bool) config('ai.allow_paid_models', false);
        $allowPaidFallback = $rule ? ($rule->allow_paid_fallback || $globalAllowPaid) : $globalAllowPaid;
        $defaultRetries = (int) config('ai.routing.default_max_retries', 0);
        $maxRetries = $this->retryPolicy->clampMaxRetries($rule ? (int) $rule->max_retries : $defaultRetries);

        $orderedModels = [];

        if ($rule) {
            if ($rule->primaryModel instanceof AiModel) {
                $orderedModels[] = ['model' => $rule->primaryModel, 'is_fallback' => false];
            }

            $fallbackIds = array_values(array_filter(
                array_map('intval', $rule->fallback_model_ids ?? []),
                static fn (int $id): bool => $id > 0,
            ));

            if ($fallbackIds !== []) {
                $fallbackMap = AiModel::query()
                    ->whereIn('id', $fallbackIds)
                    ->get()
                    ->keyBy('id');

                foreach ($fallbackIds as $fallbackId) {
                    $fallbackModel = $fallbackMap->get($fallbackId);
                    if ($fallbackModel instanceof AiModel) {
                        $orderedModels[] = ['model' => $fallbackModel, 'is_fallback' => true];
                    }
                }
            }
        }

        $candidates = [];
        $seen = [];

        foreach ($orderedModels as $entry) {
            /** @var AiModel $model */
            $model = $entry['model'];
            $isFallback = (bool) $entry['is_fallback'];

            if (! $model->is_enabled) {
                continue;
            }

            // Never silently switch to a paid model without explicit authorization.
            if (! $this->paidModelGuard->isAllowed($model, $isFallback, $allowPaidFallback)) {
                continue;
            }

            if (! $this->registry->driver($model->provider)->isConfigured()) {
                continue;
            }

            $resolvedModelId = $this->applyGeminiEnvOverride($model);
            $dedupeKey = $model->provider->value.':'.$resolvedModelId;

            if (isset($seen[$dedupeKey])) {
                continue;
            }

            $seen[$dedupeKey] = true;
            $candidates[] = [
                'provider' => $model->provider,
                'model_id' => $resolvedModelId,
                'is_paid' => $model->is_paid,
                'is_fallback' => $isFallback && $candidates !== [],
            ];
        }

        // Fallback to the configured default provider target if no rule candidates are configured.
        if ($candidates === []) {
            $default = $this->registry->resolveDefaultTarget($allowPaidFallback);
            if ($this->registry->driver($default['provider'])->isConfigured()) {
                $candidates[] = [
                    'provider' => $default['provider'],
                    'model_id' => $default['model_id'],
                    'is_paid' => $default['is_paid'],
                    'is_fallback' => false,
                ];
            }
        }

        return [
            'category' => $category,
            'max_retries' => $maxRetries,
            'allow_paid_fallback' => $allowPaidFallback,
            'candidates' => $candidates,
        ];
    }

    /**
     * Resolve one configured, enabled FREE model per provider so all free AIs can run simultaneously.
     * Paid models are strictly excluded.
     *
     * @return list<array{provider: AiProvider, model_id: string, is_paid: bool, is_fallback: bool}>
     */
    public function resolveSimultaneousFreeCandidates(AiRequestCategory $category): array
    {
        $planCandidates = $this->resolvePlan($category)['candidates'];
        $selected = [];
        $seenProviders = [];

        foreach ($planCandidates as $candidate) {
            if ($candidate['is_paid']) {
                continue;
            }

            $providerKey = $candidate['provider']->value;
            if (isset($seenProviders[$providerKey])) {
                continue;
            }

            $seenProviders[$providerKey] = true;
            $selected[] = [
                'provider' => $candidate['provider'],
                'model_id' => $candidate['model_id'],
                'is_paid' => false,
                'is_fallback' => false,
            ];
        }

        $freeModels = $this->registry->enabledModels(allowPaid: false);

        foreach ($this->registry->configuredProviders() as $provider) {
            if (isset($seenProviders[$provider->value])) {
                continue;
            }

            $registered = $freeModels->first(
                static fn (AiModel $model): bool => $model->provider === $provider
            );

            $modelId = $registered !== null
                ? $this->applyGeminiEnvOverride($registered)
                : (string) config("ai.providers.{$provider->value}.default_model", 'gemini-3.5-flash-lite');

            if ($provider === AiProvider::Gemini && filled(config('services.gemini.model'))) {
                $modelId = (string) config('services.gemini.model');
            }

            $seenProviders[$provider->value] = true;
            $selected[] = [
                'provider' => $provider,
                'model_id' => $modelId,
                'is_paid' => false,
                'is_fallback' => false,
            ];
        }

        return $selected;
    }

    private function applyGeminiEnvOverride(AiModel $model): string
    {
        if (
            $model->provider === AiProvider::Gemini
            && ! $model->is_paid
            && $model->model_id === 'gemini-3.5-flash-lite'
            && filled(config('services.gemini.model'))
        ) {
            return (string) config('services.gemini.model');
        }

        return $model->model_id;
    }
}
