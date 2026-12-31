<x-card :padded="false">
    <div class="border-b border-border px-5 py-4">
        <h2 class="text-base font-semibold text-ink">Category Routing &amp; Fallback Priority Chains</h2>
        <p class="text-xs text-ink-secondary">Assign primary and fallback models per request category. Paid fallback stays blocked unless explicitly checked.</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-border bg-surface-muted uppercase tracking-wider text-ink-muted">
                <tr>
                    <th class="px-5 py-3 font-medium">Category</th>
                    <th class="px-5 py-3 font-medium">Primary Model</th>
                    <th class="px-5 py-3 font-medium">Fallback 1 &amp; 2</th>
                    <th class="px-5 py-3 font-medium">Retries</th>
                    <th class="px-5 py-3 font-medium">Allow Paid</th>
                    <th class="px-5 py-3 font-medium text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @foreach ($routingRules as $rule)
                    @php
                        $fb1 = $rule->fallback_model_ids[0] ?? null;
                        $fb2 = $rule->fallback_model_ids[1] ?? null;
                    @endphp
                    <tr>
                        <form method="POST" action="{{ route('admin.ai-settings.routing.update', $rule) }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="is_enabled" value="1" />
                            <td class="px-5 py-3 align-top">
                                <p class="font-semibold text-ink">{{ $rule->category->label() }}</p>
                                <p class="mt-0.5 max-w-[200px] text-[11px] text-ink-muted">{{ $rule->category->description() }}</p>
                            </td>
                            <td class="px-5 py-3 align-top">
                                <select
                                    name="primary_ai_model_id"
                                    aria-label="Primary model for {{ $rule->category->label() }}"
                                    class="min-h-9 w-full min-w-[170px] rounded-lg border border-border-strong bg-canvas px-2 py-1 text-xs text-ink"
                                >
                                    <option value="">Default target</option>
                                    @foreach ($models as $m)
                                        <option value="{{ $m->id }}" @selected($rule->primary_ai_model_id === $m->id)>
                                            {{ $m->provider->label() }}: {{ $m->model_id }}{{ $m->is_paid ? ' ($)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="space-y-1.5 px-5 py-3 align-top">
                                <select
                                    name="fallback_model_ids[]"
                                    aria-label="Fallback 1 for {{ $rule->category->label() }}"
                                    class="min-h-9 w-full min-w-[170px] rounded-lg border border-border-strong bg-canvas px-2 py-1 text-xs text-ink"
                                >
                                    <option value="">None</option>
                                    @foreach ($models as $m)
                                        <option value="{{ $m->id }}" @selected($fb1 === $m->id)>
                                            {{ $m->provider->label() }}: {{ $m->model_id }}{{ $m->is_paid ? ' ($)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <select
                                    name="fallback_model_ids[]"
                                    aria-label="Fallback 2 for {{ $rule->category->label() }}"
                                    class="min-h-9 w-full min-w-[170px] rounded-lg border border-border-strong bg-canvas px-2 py-1 text-xs text-ink"
                                >
                                    <option value="">None</option>
                                    @foreach ($models as $m)
                                        <option value="{{ $m->id }}" @selected($fb2 === $m->id)>
                                            {{ $m->provider->label() }}: {{ $m->model_id }}{{ $m->is_paid ? ' ($)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-5 py-3 align-top">
                                <input
                                    type="number"
                                    name="max_retries"
                                    min="0"
                                    max="2"
                                    value="{{ $rule->max_retries }}"
                                    aria-label="Max retries for {{ $rule->category->label() }}"
                                    class="min-h-9 w-16 rounded-lg border border-border-strong bg-canvas px-2 py-1 text-xs text-ink"
                                />
                            </td>
                            <td class="px-5 py-3 align-top">
                                <input
                                    type="checkbox"
                                    name="allow_paid_fallback"
                                    value="1"
                                    aria-label="Allow paid fallback for {{ $rule->category->label() }}"
                                    @checked($rule->allow_paid_fallback)
                                    class="h-4 w-4 rounded accent-teal-600"
                                />
                            </td>
                            <td class="px-5 py-3 text-right align-top">
                                <x-button type="submit" variant="secondary" size="sm">Save</x-button>
                            </td>
                        </form>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-card>
