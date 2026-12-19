@component('layouts.admin', ['title' => 'Users & Roles'])
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-ink">Users &amp; Role Management</h1>
        <p class="mt-1 text-sm text-ink-secondary">Inspect learner progress and manage role-based access control safely.</p>
    </div>

    <x-card :padded="false">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-border bg-surface-muted text-xs uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th class="px-5 py-3 font-medium">User</th>
                        <th class="px-5 py-3 font-medium">Progress</th>
                        <th class="px-5 py-3 font-medium">Current Role</th>
                        <th class="px-5 py-3 font-medium">Update Role</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach ($users as $account)
                        <tr>
                            <td class="px-5 py-3">
                                <p class="font-medium text-ink">{{ $account->name }}</p>
                                <p class="text-xs text-ink-muted">{{ $account->email }}</p>
                            </td>
                            <td class="px-5 py-3 text-xs text-ink-secondary">
                                <span class="font-mono font-semibold text-ink">{{ number_format($account->total_xp) }} XP</span>
                                &bull; Lvl {{ $account->current_level }}
                                &bull; {{ $account->completed_lessons_count }} lessons
                            </td>
                            <td class="px-5 py-3">
                                <x-badge :variant="$account->isAdmin() ? 'accent' : 'neutral'">
                                    {{ $account->role?->name ?? 'Unassigned' }}
                                </x-badge>
                            </td>
                            <td class="px-5 py-3">
                                <form method="POST" action="{{ route('admin.users.role', $account) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PUT')
                                    <select name="role_slug" aria-label="Role for {{ $account->name }}" class="min-h-9 rounded-lg border border-border-strong bg-surface px-2.5 text-xs text-ink">
                                        @foreach ($roles as $role)
                                            <option value="{{ $role->slug }}" @selected($account->role_id === $role->id)>{{ $role->name }}</option>
                                        @endforeach
                                    </select>
                                    <x-button type="submit" variant="secondary" size="sm">Update</x-button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>
@endcomponent
