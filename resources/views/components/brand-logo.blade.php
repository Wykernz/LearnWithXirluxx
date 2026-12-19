@props(['compact' => false])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 font-bold tracking-tight text-ink']) }}>
    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-ink text-white dark:text-slate-950">
        <svg viewBox="0 0 24 24" class="h-4.5 w-4.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="8 7 3 12 8 17" />
            <polyline points="16 7 21 12 16 17" />
            <line x1="14" y1="4" x2="10" y2="20" />
        </svg>
    </span>
    @unless ($compact)
        <span class="text-base">Xirluxxkodo</span>
    @endunless
</span>
