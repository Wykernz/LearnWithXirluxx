@component('layouts.guest', ['title' => 'Reset password'])
    <div class="mx-auto flex max-w-md flex-col justify-center px-4 py-12 sm:px-6">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold tracking-tight text-ink">Forgot your password?</h1>
            <p class="mt-1.5 text-sm text-ink-secondary">Enter your email address and we will send you a password reset link.</p>
        </div>

        @if (session('status'))
            <x-alert variant="success" class="mb-4">{{ session('status') }}</x-alert>
        @endif

        <x-card>
            <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                @csrf

                <x-input
                    label="Email address"
                    name="email"
                    type="email"
                    required
                    autocomplete="email"
                    placeholder="you@example.com"
                />

                <x-button type="submit" variant="primary" class="w-full">
                    Send reset link
                </x-button>
            </form>
        </x-card>

        <p class="mt-5 text-center text-sm text-ink-secondary">
            <a href="{{ route('login') }}" class="font-medium text-accent hover:underline">Back to sign in</a>
        </p>
    </div>
@endcomponent
