<div class="space-y-3 border-t border-border pt-4">
    <input type="hidden" name="parallel_controls_present" value="1" />
    <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Unlimited Chat &amp; Simultaneous Free AIs</p>

    <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-border bg-canvas p-3 text-sm text-ink">
        <input
            type="checkbox"
            name="unlimited_mode"
            value="1"
            @checked(old('unlimited_mode', $settings->unlimited_mode))
            class="h-4 w-4 rounded accent-teal-600"
        />
        <span>Unlimited Chat Mode (disable daily &amp; per-minute learner limits)</span>
    </label>

    <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-border bg-canvas p-3 text-sm text-ink">
        <input
            type="checkbox"
            name="parallel_enabled"
            value="1"
            @checked(old('parallel_enabled', $settings->parallel_enabled))
            class="h-4 w-4 rounded accent-teal-600"
        />
        <span>Use multiple free AIs simultaneously across all chat categories</span>
    </label>

    <div class="grid gap-3 sm:grid-cols-2">
        <x-input
            label="Max Parallel Free Models (2–6)"
            name="max_parallel_models"
            type="number"
            :value="$settings->max_parallel_models"
            required
        />
        <x-input
            label="Parallel Timeout (Seconds)"
            name="parallel_timeout_seconds"
            type="number"
            :value="$settings->parallel_timeout_seconds"
            required
        />
    </div>

    <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-border bg-canvas p-3 text-sm text-ink">
        <input
            type="checkbox"
            name="allow_paid_fallback"
            value="1"
            @checked(old('allow_paid_fallback', $settings->allow_paid_fallback))
            class="h-4 w-4 rounded accent-teal-600"
        />
        <span>Authorize paid-tier models globally as fallback (off by default)</span>
    </label>
</div>
