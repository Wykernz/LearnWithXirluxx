<?php

declare(strict_types=1);

namespace App\Services\AI\Admin;

use App\Enums\AiProvider;
use App\Models\AiModel;
use App\Models\AiRoutingRule;
use App\Models\AiSetting;
use App\Models\AiUsageLog;
use App\Services\AI\ModelRegistryService;
use App\Services\AI\Telemetry\AiAnalyticsService;

class AdminAiDashboardService
{
    public function __construct(
        private readonly ModelRegistryService $registry,
        private readonly AiAnalyticsService $analytics,
    ) {}

    /**
     * Gather all Multi-LLM configuration and analytics data for the Admin AI Dashboard.
     * NEVER returns raw API keys or credentials.
     *
     * @return array<string, mixed>
     */
    public function buildDashboardData(): array
    {
        $summary = $this->analytics->summary(30);

        $providers = [];
        foreach (AiProvider::cases() as $provider) {
            $stats = $summary['by_provider'][$provider->value] ?? [
                'requests' => 0,
                'failures' => 0,
                'tokens' => 0,
                'cost_usd' => 0.0,
                'avg_latency_ms' => 0,
            ];

            $providers[] = [
                'key' => $provider->value,
                'label' => $provider->label(),
                'configured' => $this->registry->driver($provider)->isConfigured(),
                'stats' => $stats,
            ];
        }

        $models = AiModel::query()
            ->orderBy('provider')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $routingRules = AiRoutingRule::query()
            ->with('primaryModel')
            ->orderBy('id')
            ->get();

        $recentLogs = AiUsageLog::query()
            ->with('user:id,name')
            ->latest('id')
            ->limit(25)
            ->get();

        return [
            'settings' => AiSetting::current(),
            'configuredModel' => config('services.gemini.model'),
            'hasApiKey' => $this->registry->driver(AiProvider::Gemini)->isConfigured(),
            'providers' => $providers,
            'models' => $models,
            'routingRules' => $routingRules,
            'analytics' => $summary,
            'recentLogs' => $recentLogs,
        ];
    }
}
