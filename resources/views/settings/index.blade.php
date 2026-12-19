@component('layouts.app', ['title' => 'Settings', 'heading' => 'Account Settings'])
    <div class="grid gap-6 lg:grid-cols-2">
        <x-card class="space-y-5">
            <div>
                <h2 class="text-base font-semibold text-ink">Profile &amp; Learning Preferences</h2>
                <p class="mt-1 text-sm text-ink-secondary">Update your display name, streak timezone, appearance, and leaderboard privacy.</p>
            </div>

            <form method="POST" action="{{ route('settings.profile') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <x-input
                    label="Full name"
                    name="name"
                    type="text"
                    :value="$user->name"
                    required
                    autocomplete="name"
                />

                <div class="space-y-1.5">
                    <span class="block text-sm font-medium text-ink">Email address</span>
                    <p class="flex min-h-11 items-center rounded-lg border border-border bg-surface-muted px-3.5 text-sm text-ink-secondary">
                        {{ $user->email }}
                    </p>
                </div>

                <x-select label="Timezone" name="timezone" required>
                    @foreach ($timezones as $tz)
                        <option value="{{ $tz }}" @selected(old('timezone', $user->timezone) === $tz)>{{ $tz }}</option>
                    @endforeach
                </x-select>

                <x-select label="Default theme" name="theme_preference" required>
                    @foreach ($themes as $theme)
                        <option value="{{ $theme }}" @selected(old('theme_preference', $user->theme_preference) === $theme)>
                            {{ ucfirst($theme) }}
                        </option>
                    @endforeach
                </x-select>

                <label class="flex min-h-10 cursor-pointer items-start gap-2.5 rounded-lg border border-border bg-surface-muted p-3 text-sm text-ink">
                    <input
                        type="checkbox"
                        name="leaderboard_opt_in"
                        value="1"
                        @checked(old('leaderboard_opt_in', $user->leaderboard_opt_in))
                        class="mt-0.5 h-4 w-4 rounded border-border-strong accent-teal-600"
                    />
                    <span>
                        <span class="block font-medium">Appear on optional leaderboard</span>
                        <span class="block text-xs text-ink-secondary">Disabled by default so learning stays personal unless you choose otherwise.</span>
                    </span>
                </label>

                <x-button type="submit" variant="primary">Save preferences</x-button>
            </form>
        </x-card>

        <x-card class="space-y-5">
            <div>
                <h2 class="text-base font-semibold text-ink">Change Password</h2>
                <p class="mt-1 text-sm text-ink-secondary">Updating your password also regenerates your active session securely.</p>
            </div>

            <form method="POST" action="{{ route('settings.password') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <x-input
                    label="Current password"
                    name="current_password"
                    type="password"
                    required
                    autocomplete="current-password"
                />

                <x-input
                    label="New password"
                    name="password"
                    type="password"
                    required
                    autocomplete="new-password"
                    hint="Minimum 8 characters."
                />

                <x-input
                    label="Confirm new password"
                    name="password_confirmation"
                    type="password"
                    required
                    autocomplete="new-password"
                />

                <x-button type="submit" variant="secondary">Update password</x-button>
            </form>

            <div class="border-t border-border pt-4 text-xs text-ink-muted">
                <p>Account role: <span class="font-medium text-ink">{{ $user->role?->name ?? 'Learner' }}</span></p>
            </div>
        </x-card>
    </div>
@endcomponent
