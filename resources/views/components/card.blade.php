@props([
    'padded' => true,
    'tone' => 'surface',
])

@php
    $tones = [
        'surface' => 'bg-surface border border-border/70',
        'sage' => 'bg-sage',
        'lilac' => 'bg-lilac',
        'butter' => 'bg-butter',
        'muted' => 'bg-surface-muted',
    ];
@endphp

<div {{ $attributes->merge([
    'class' => 'rounded-[24px] '.($tones[$tone] ?? $tones['surface']).' '.($padded ? 'p-5 sm:p-6' : ''),
]) }}>
    {{ $slot }}
</div>
