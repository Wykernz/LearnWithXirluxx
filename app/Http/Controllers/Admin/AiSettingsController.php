<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAiModelRequest;
use App\Http\Requests\Admin\UpdateAiRoutingRuleRequest;
use App\Http\Requests\Admin\UpdateAiSettingsRequest;
use App\Models\AiModel;
use App\Models\AiRoutingRule;
use App\Models\AiSetting;
use App\Services\AI\Admin\AdminAiDashboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AiSettingsController extends Controller
{
    public function index(AdminAiDashboardService $dashboardService): View
    {
        return view('admin.ai-settings', $dashboardService->buildDashboardData());
    }

    public function update(UpdateAiSettingsRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $settings = AiSetting::query()->first() ?? new AiSetting;

        $payload = [
            'is_enabled' => $request->boolean('is_enabled'),
            'daily_user_limit' => (int) $validated['daily_user_limit'],
            'requests_per_minute' => (int) $validated['requests_per_minute'],
            'updated_by' => $request->user()->id,
        ];

        // Preserve existing unlimited, parallel & paid-fallback flags when omitted (keeps legacy forms/tests backward-compatible).
        if ($request->has('parallel_controls_present') || $request->has('unlimited_mode')) {
            $payload['unlimited_mode'] = $request->boolean('unlimited_mode');
        }
        if ($request->has('parallel_controls_present') || $request->has('parallel_enabled')) {
            $payload['parallel_enabled'] = $request->boolean('parallel_enabled');
        }
        if (array_key_exists('max_parallel_models', $validated) && $validated['max_parallel_models'] !== null) {
            $payload['max_parallel_models'] = (int) $validated['max_parallel_models'];
        }
        if (array_key_exists('parallel_timeout_seconds', $validated) && $validated['parallel_timeout_seconds'] !== null) {
            $payload['parallel_timeout_seconds'] = (int) $validated['parallel_timeout_seconds'];
        }
        if ($request->has('parallel_controls_present') || $request->has('allow_paid_fallback')) {
            $payload['allow_paid_fallback'] = $request->boolean('allow_paid_fallback');
        }

        $settings->fill($payload)->save();

        return redirect()
            ->route('admin.ai-settings.index')
            ->with('status', 'AI Tutor usage limits and Multi-LLM settings updated.');
    }

    public function updateModel(UpdateAiModelRequest $request, AiModel $aiModel): RedirectResponse
    {
        $validated = $request->validated();

        $aiModel->fill([
            'is_enabled' => $request->boolean('is_enabled'),
            'is_paid' => $request->boolean('is_paid'),
            'input_cost_per_million' => array_key_exists('input_cost_per_million', $validated) && $validated['input_cost_per_million'] !== null
                ? (float) $validated['input_cost_per_million']
                : $aiModel->input_cost_per_million,
            'output_cost_per_million' => array_key_exists('output_cost_per_million', $validated) && $validated['output_cost_per_million'] !== null
                ? (float) $validated['output_cost_per_million']
                : $aiModel->output_cost_per_million,
        ])->save();

        return redirect()
            ->route('admin.ai-settings.index')
            ->with('status', "Updated model \"{$aiModel->display_name}\".");
    }

    public function updateRoutingRule(UpdateAiRoutingRuleRequest $request, AiRoutingRule $rule): RedirectResponse
    {
        $validated = $request->validated();

        $fallbackIds = array_values(array_unique(array_filter(
            array_map('intval', $validated['fallback_model_ids'] ?? []),
            static fn (int $id): bool => $id > 0,
        )));

        $rule->fill([
            'primary_ai_model_id' => isset($validated['primary_ai_model_id']) ? (int) $validated['primary_ai_model_id'] : null,
            'fallback_model_ids' => $fallbackIds,
            'allow_paid_fallback' => $request->boolean('allow_paid_fallback'),
            'max_retries' => isset($validated['max_retries']) ? (int) $validated['max_retries'] : 0,
            'is_enabled' => $request->has('is_enabled') ? $request->boolean('is_enabled') : true,
        ])->save();

        return redirect()
            ->route('admin.ai-settings.index')
            ->with('status', "Updated routing rule for {$rule->category->label()}.");
    }
}
