<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head-assets', ['title' => $code.' — '.$heading])
</head>
<body class="bg-canvas text-ink antialiased">
    <main class="mx-auto flex min-h-screen max-w-lg flex-col items-center justify-center px-4 text-center">
        <x-badge variant="neutral" class="mb-4 font-mono">HTTP {{ $code }}</x-badge>
        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">{{ $heading }}</h1>
        <p class="mt-3 text-sm leading-relaxed text-ink-secondary">{{ $message }}</p>

        <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
            @auth
                <x-button variant="primary" size="sm" :href="route('dashboard')">Back to Dashboard</x-button>
            @else
                <x-button variant="primary" size="sm" :href="route('home')">Back to Home</x-button>
            @endauth
        </div>
    </main>
</body>
</html>
