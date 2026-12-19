<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiSetting;
use App\Models\AiUsageLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiSettingsController extends Controller
{
    public function index(): View
    {
        $settings = AiSetting::current();
        $recentLogs = AiUsageLog::query()
            ->with('user')
            ->latest()
            ->limit(20)
            ->get();

        return view('admin.ai-settings', [
            'settings' => $settings,
            'recentLogs' => $recentLogs,
            'configuredModel' => config('services.gemini.model'),
            'hasApiKey' => filled(config('services.gemini.api_key')),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'is_enabled' => ['boolean'],
            'daily_user_limit' => ['required', 'integer', 'min:1', 'max:500'],
            'requests_per_minute' => ['required', 'integer', 'min:1', 'max:60'],
        ]);

        $settings = AiSetting::query()->first() ?? new AiSetting;
        $settings->fill([
            'is_enabled' => $request->boolean('is_enabled'),
            'daily_user_limit' => $validated['daily_user_limit'],
            'requests_per_minute' => $validated['requests_per_minute'],
            'updated_by' => $request->user()->id,
        ])->save();

        return redirect()
            ->route('admin.ai-settings.index')
            ->with('status', 'AI Tutor usage limits and status updated.');
    }
}
