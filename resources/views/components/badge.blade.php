@props(['variant' => 'neutral'])

@php
    $styles = [
        'neutral' => 'bg-surface-muted text-ink-secondary',
        'white' => 'bg-surface text-ink',
        'accent' => 'bg-ink text-white dark:text-slate-950',
        'sage' => 'bg-sage text-ink',
        'lilac' => 'bg-lilac text-ink',
        'xp' => 'bg-butter text-ink',
        'success' => 'bg-success-soft text-success',
        'danger' => 'bg-danger-soft text-danger',
    ];
@endphp

<span {{ $attributes->merge([
    'class' => 'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold '.($styles[$variant] ?? $styles['neutral']),
]) }}>
    {{ $slot }}
</span>
