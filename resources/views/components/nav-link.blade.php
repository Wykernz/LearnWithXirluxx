@props(['href', 'active' => false])

<a
    href="{{ $href }}"
    @if ($active) aria-current="page" @endif
    {{ $attributes->merge([
        'class' => 'flex min-h-10 items-center gap-2.5 rounded-full px-3.5 py-2 text-sm font-medium transition-all duration-200 ease-out active:scale-[0.98] '.(
            $active
                ? 'bg-ink text-white dark:text-slate-950 font-semibold'
                : 'text-ink-secondary hover:bg-surface-muted hover:text-ink'
        ),
    ]) }}
>
    {{ $slot }}
</a>
