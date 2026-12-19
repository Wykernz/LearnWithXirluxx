<div class="space-y-2.5">
    <div class="flex items-center justify-between">
        <label for="quick-notes-input" class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
            Quick Notes
        </label>
        @if ($saved)
            <span class="text-xs font-medium text-success">Saved</span>
        @endif
    </div>

    <textarea
        id="quick-notes-input"
        wire:model.live.debounce.400ms="content"
        rows="6"
        placeholder="Jot down questions, key ideas, or reminders for this lesson..."
        class="block w-full rounded-lg border border-border-strong bg-canvas px-3 py-2 text-sm text-ink placeholder:text-ink-muted"
    ></textarea>

    @error('content')
        <p class="text-xs font-medium text-danger">{{ $message }}</p>
    @enderror

    <x-button
        type="button"
        variant="secondary"
        size="sm"
        wire:click="save"
        wire:loading.attr="disabled"
        class="w-full"
    >
        <x-lucide-save class="h-3.5 w-3.5" aria-hidden="true" />
        <span wire:loading.remove wire:target="save">Save note</span>
        <span wire:loading wire:target="save">Saving...</span>
    </x-button>
</div>
