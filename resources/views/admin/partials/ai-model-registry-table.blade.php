<x-card :padded="false">
    <div class="border-b border-border px-5 py-4">
        <h2 class="text-base font-semibold text-ink">Model Registry</h2>
        <p class="text-xs text-ink-secondary">Enable/disable models and classify free vs. paid tiers without editing code.</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-border bg-surface-muted uppercase tracking-wider text-ink-muted">
                <tr>
                    <th class="px-5 py-3 font-medium">Provider</th>
                    <th class="px-5 py-3 font-medium">Model</th>
                    <th class="px-5 py-3 font-medium">Enabled</th>
                    <th class="px-5 py-3 font-medium">Paid Tier</th>
                    <th class="px-5 py-3 font-medium text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @foreach ($models as $model)
                    <tr>
                        <form method="POST" action="{{ route('admin.ai-settings.models.update', $model) }}">
                            @csrf
                            @method('PUT')
                            <td class="px-5 py-3">
                                <x-badge variant="neutral">{{ $model->provider->label() }}</x-badge>
                            </td>
                            <td class="px-5 py-3">
                                <p class="font-medium text-ink">{{ $model->display_name }}</p>
                                <p class="font-mono text-[11px] text-ink-muted">{{ $model->model_id }}</p>
                            </td>
                            <td class="px-5 py-3">
                                <input
                                    type="checkbox"
                                    name="is_enabled"
                                    value="1"
                                    aria-label="Enable {{ $model->display_name }}"
                                    @checked($model->is_enabled)
                                    class="h-4 w-4 rounded accent-teal-600"
                                />
                            </td>
                            <td class="px-5 py-3">
                                <input
                                    type="checkbox"
                                    name="is_paid"
                                    value="1"
                                    aria-label="Mark {{ $model->display_name }} as paid"
                                    @checked($model->is_paid)
                                    class="h-4 w-4 rounded accent-teal-600"
                                />
                            </td>
                            <td class="px-5 py-3 text-right">
                                <x-button type="submit" variant="secondary" size="sm">Save</x-button>
                            </td>
                        </form>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-card>
