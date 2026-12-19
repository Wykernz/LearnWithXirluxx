<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>{{ isset($title) ? $title.' — '.config('codequest.name') : config('codequest.name') }}</title>

<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|jetbrains-mono:400,500" rel="stylesheet" />

@php
    $serverTheme = auth()->user()?->theme_preference;
    $initialTheme = in_array($serverTheme, config('codequest.themes', ['system', 'light', 'dark']), true)
        ? $serverTheme
        : null;
@endphp

<script>
    (function () {
        var serverTheme = @json($initialTheme);
        var stored = null;
        try {
            stored = localStorage.getItem('codequest_theme');
        } catch (e) {}
        var theme = serverTheme || stored || 'system';
        if (['system', 'light', 'dark'].indexOf(theme) === -1) {
            theme = 'system';
        }
        var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        var isDark = theme === 'dark' || (theme === 'system' && prefersDark);
        document.documentElement.classList.toggle('dark', isDark);
        document.documentElement.dataset.themePreference = theme;
    })();
</script>

@vite(['resources/css/app.css', 'resources/js/app.js'])
@livewireStyles
