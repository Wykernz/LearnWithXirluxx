@component('layouts.guest', ['title' => 'Sign in'])
    <div class="mx-auto flex max-w-md flex-col justify-center px-4 py-12 sm:px-6">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold tracking-tight text-ink">Welcome back</h1>
            <p class="mt-1.5 text-sm text-ink-secondary">Sign in to continue your software development journey.</p>
        </div>

        @if (session('status'))
            <x-alert variant="success" class="mb-4">{{ session('status') }}</x-alert>
        @endif

        <x-card>
            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf

                <x-input
                    label="Email address"
                    name="email"
                    type="email"
                    required
                    autocomplete="email"
                    placeholder="you@example.com"
                />

                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="password" class="block text-sm font-medium text-ink">
                            Password <span class="text-danger" aria-hidden="true">*</span>
                        </label>
                        <a href="{{ route('password.request') }}" class="text-xs font-medium text-accent hover:underline">
                            Forgot password?
                        </a>
                    </div>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif
                        class="block min-h-11 w-full rounded-lg border bg-surface px-3.5 py-2 text-base text-ink sm:text-sm {{ $errors->has('password') ? 'border-danger' : 'border-border-strong hover:border-ink-muted' }}"
                    />
                    @error('password')
                        <p id="password-error" class="text-xs font-medium text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex min-h-9 cursor-pointer items-center gap-2 text-sm text-ink-secondary">
                    <input
                        type="checkbox"
                        name="remember"
                        value="1"
                        @checked(old('remember'))
                        class="h-4 w-4 rounded border-border-strong accent-teal-600"
                    />
                    <span>Keep me signed in on this device</span>
                </label>

                <x-button type="submit" variant="primary" class="w-full">
                    Sign in
                </x-button>
            </form>
        </x-card>

        <p class="mt-5 text-center text-sm text-ink-secondary">
            New to Xirluxxkodo?
            <a href="{{ route('register') }}" class="font-medium text-accent hover:underline">Create an account</a>
        </p>
    </div>
@endcomponent
