<div class="inline-flex items-center rounded-full bg-surface-muted p-1" role="group" aria-label="Color theme">
    @foreach (['light' => 'Light', 'system' => 'System', 'dark' => 'Dark'] as $value => $label)
        <button
            type="button"
            wire:click="setTheme('{{ $value }}')"
            wire:loading.attr="disabled"
            aria-pressed="{{ $theme === $value ? 'true' : 'false' }}"
            title="Switch to {{ strtolower($label) }} theme"
            class="inline-flex min-h-8 cursor-pointer items-center gap-1 rounded-full px-3 text-xs font-semibold transition-colors duration-150 {{ $theme === $value ? 'bg-ink text-white dark:text-slate-950' : 'text-ink-muted hover:text-ink' }}"
        >
            @if ($value === 'light')
                <x-lucide-sun class="h-3.5 w-3.5" aria-hidden="true" />
            @elseif ($value === 'dark')
                <x-lucide-moon class="h-3.5 w-3.5" aria-hidden="true" />
            @else
                <x-lucide-monitor class="h-3.5 w-3.5" aria-hidden="true" />
            @endif
            <span class="hidden sm:inline">{{ $label }}</span>
            <span class="sr-only sm:hidden">{{ $label }}</span>
        </button>
    @endforeach
</div>
