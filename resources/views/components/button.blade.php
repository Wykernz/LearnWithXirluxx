@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
])

@php
    $base = 'inline-flex cursor-pointer items-center justify-center gap-2 rounded-full font-semibold transition-all duration-200 ease-out active:scale-[0.97] disabled:cursor-not-allowed disabled:opacity-60';

    $variants = [
        'primary' => 'bg-ink text-white hover:opacity-90 dark:bg-ink dark:text-slate-950',
        'secondary' => 'bg-surface text-ink border border-border/80 hover:bg-surface-muted',
        'ghost' => 'text-ink-secondary hover:bg-surface-muted hover:text-ink',
        'danger' => 'bg-danger text-white hover:opacity-90 dark:text-slate-950',
    ];

    $sizes = [
        'sm' => 'min-h-9 px-4 py-1.5 text-xs sm:text-sm',
        'md' => 'min-h-11 px-5 py-2 text-sm',
        'lg' => 'min-h-12 px-6 py-2.5 text-sm sm:text-base',
    ];

    $classes = trim($base.' '.($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']));
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
