@component('layouts.guest', ['title' => 'Choose a new password'])
    <div class="mx-auto flex max-w-md flex-col justify-center px-4 py-12 sm:px-6">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold tracking-tight text-ink">Choose a new password</h1>
            <p class="mt-1.5 text-sm text-ink-secondary">Create a strong password you have not used elsewhere.</p>
        </div>

        <x-card>
            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf

                <input type="hidden" name="token" value="{{ $token }}" />

                <x-input
                    label="Email address"
                    name="email"
                    type="email"
                    :value="$email"
                    required
                    autocomplete="email"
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

                <x-button type="submit" variant="primary" class="w-full">
                    Reset password
                </x-button>
            </form>
        </x-card>
    </div>
@endcomponent
