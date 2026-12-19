@props([
    'href' => null,
    'label' => 'Open',
    'size' => 'md',
])

@php
    $dimensions = $size === 'sm' ? 'h-9 w-9' : 'h-11 w-11';
    $classes = "group inline-flex {$dimensions} shrink-0 cursor-pointer items-center justify-center rounded-full bg-surface text-ink transition-all duration-200 ease-out hover:scale-105 hover:shadow-sm active:scale-95 [&>svg]:transition-transform [&>svg]:duration-200 hover:[&>svg]:translate-x-0.5";
@endphp

@if ($href)
    <a href="{{ $href }}" aria-label="{{ $label }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="button" aria-label="{{ $label }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
