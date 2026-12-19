@component('layouts.guest', ['title' => 'Create account'])
    <div class="mx-auto flex max-w-md flex-col justify-center px-4 py-12 sm:px-6">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold tracking-tight text-ink">Create your Xirluxxkodo account</h1>
            <p class="mt-1.5 text-sm text-ink-secondary">Start from zero with structured roadmaps and guided practice.</p>
        </div>

        <x-card>
            <form method="POST" action="{{ route('register') }}" class="space-y-4">
                @csrf

                <x-input
                    label="Full name"
                    name="name"
                    type="text"
                    required
                    autocomplete="name"
                    placeholder="Alex Rivera"
                />

                <x-input
                    label="Email address"
                    name="email"
                    type="email"
                    required
                    autocomplete="email"
                    placeholder="you@example.com"
                />

                <x-select
                    label="Timezone"
                    name="timezone"
                    required
                    hint="Used later to keep your daily learning streak accurate."
                >
                    @foreach ($timezones as $tz)
                        <option value="{{ $tz }}" @selected(old('timezone', 'UTC') === $tz)>{{ $tz }}</option>
                    @endforeach
                </x-select>

                <x-input
                    label="Password"
                    name="password"
                    type="password"
                    required
                    autocomplete="new-password"
                    hint="Minimum 8 characters."
                />

                <x-input
                    label="Confirm password"
                    name="password_confirmation"
                    type="password"
                    required
                    autocomplete="new-password"
                />

                <x-button type="submit" variant="primary" class="w-full">
                    Create account
                </x-button>
            </form>
        </x-card>

        <p class="mt-5 text-center text-sm text-ink-secondary">
            Already have an account?
            <a href="{{ route('login') }}" class="font-medium text-accent hover:underline">Sign in</a>
        </p>
    </div>
@endcomponent
