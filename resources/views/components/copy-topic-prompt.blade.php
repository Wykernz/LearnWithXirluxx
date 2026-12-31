@props([
    'prompt',
    'topicTitle' => 'this topic',
])

<div
    x-data="{
        copied: false,
        showPreview: false,
        promptText: @js($prompt),
        async copyPrompt() {
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(this.promptText);
                } else {
                    const ta = document.createElement('textarea');
                    ta.value = this.promptText;
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    ta.remove();
                }
                this.copied = true;
                setTimeout(() => this.copied = false, 2800);
            } catch (e) {
                this.showPreview = true;
            }
        }
    }"
    class="inline-flex flex-col gap-2"
>
    <div class="flex flex-wrap items-center gap-2">
        <button
            type="button"
            x-on:click="copyPrompt"
            class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-full border border-border/80 bg-surface px-4 py-1.5 text-xs font-semibold text-ink transition-all duration-200 hover:bg-surface-muted active:scale-[0.97] min-h-9"
        >
            <x-lucide-copy x-show="!copied" class="h-3.5 w-3.5 text-accent" aria-hidden="true" />
            <x-lucide-check x-show="copied" x-cloak class="h-3.5 w-3.5 text-success" aria-hidden="true" />
            <span x-text="copied ? 'Copied Topic Prompt!' : 'Copy Topic Prompt'">Copy Topic Prompt</span>
        </button>

        <button
            type="button"
            x-on:click="showPreview = !showPreview"
            class="cursor-pointer text-[11px] font-medium text-ink-muted underline-offset-2 hover:text-ink hover:underline"
        >
            <span x-text="showPreview ? 'Hide preview' : 'Preview prompt'">Preview prompt</span>
        </button>
    </div>

    <p x-show="copied" x-cloak class="text-[11px] font-medium text-success">
        Copied for ChatGPT, Claude, Gemini, Cursor, Google Antigravity, or GitHub Copilot!
    </p>

    <div x-show="showPreview" x-cloak class="rounded-xl border border-border bg-canvas p-3">
        <p class="mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
            Hydrated Prompt — {{ $topicTitle }}
        </p>
        <textarea
            readonly
            rows="6"
            class="block w-full rounded-lg border border-border-strong bg-slate-950 p-2.5 font-mono text-[11px] text-slate-100"
            x-text="promptText"
        ></textarea>
    </div>
</div>
