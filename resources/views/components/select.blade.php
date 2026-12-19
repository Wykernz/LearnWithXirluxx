@props([
    'label',
    'name',
    'id' => null,
    'hint' => null,
    'required' => false,
])

@php
    $fieldId = $id ?? $name;
    $hasError = $errors->has($name);
    $describedBy = collect([
        $hint ? $fieldId.'-hint' : null,
        $hasError ? $fieldId.'-error' : null,
    ])->filter()->implode(' ');
@endphp

<div class="space-y-1.5">
    <label for="{{ $fieldId }}" class="block text-sm font-medium text-ink">
        {{ $label }}
        @if ($required)
            <span class="text-danger" aria-hidden="true">*</span>
        @endif
    </label>

    <select
        id="{{ $fieldId }}"
        name="{{ $name }}"
        @if ($required) required @endif
        @if ($hasError) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge([
            'class' => 'block min-h-11 w-full rounded-lg border bg-surface px-3 py-2 text-base text-ink sm:text-sm transition-colors duration-150 '.($hasError ? 'border-danger' : 'border-border-strong hover:border-ink-muted'),
        ]) }}
    >
        {{ $slot }}
    </select>

    @if ($hint)
        <p id="{{ $fieldId }}-hint" class="text-xs text-ink-muted">{{ $hint }}</p>
    @endif

    @error($name)
        <p id="{{ $fieldId }}-error" class="text-xs font-medium text-danger">{{ $message }}</p>
    @enderror
</div>
