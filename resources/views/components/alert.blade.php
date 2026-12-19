@props(['variant' => 'info'])

@php
    $styles = [
        'info' => 'border-border bg-surface-muted text-ink',
        'success' => 'border-success/30 bg-success-soft text-success',
        'danger' => 'border-danger/30 bg-danger-soft text-danger',
        'warning' => 'border-xp/30 bg-xp-soft text-xp',
    ];

    $role = $variant === 'danger' ? 'alert' : 'status';
@endphp

<div role="{{ $role }}" {{ $attributes->merge([
    'class' => 'flex items-start gap-2.5 rounded-lg border px-4 py-3 text-sm '.($styles[$variant] ?? $styles['info']),
]) }}>
    @if ($variant === 'success')
        <x-lucide-check-circle-2 class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
    @elseif ($variant === 'danger')
        <x-lucide-alert-circle class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
    @elseif ($variant === 'warning')
        <x-lucide-triangle-alert class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
    @else
        <x-lucide-info class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
    @endif
    <div class="min-w-0 flex-1">{{ $slot }}</div>
</div>
