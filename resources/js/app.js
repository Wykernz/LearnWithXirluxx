import './bootstrap';

/**
 * Apply the selected CodeQuest theme ('system', 'light', or 'dark') to <html>.
 * Alpine.js is bundled automatically by Livewire 3 — do not import Alpine here.
 */
window.applyCodeQuestTheme = function applyCodeQuestTheme(theme) {
    const validTheme = ['system', 'light', 'dark'].includes(theme) ? theme : 'system';
    const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    const isDark = validTheme === 'dark' || (validTheme === 'system' && prefersDark);

    document.documentElement.classList.toggle('dark', isDark);
    document.documentElement.dataset.themePreference = validTheme;
    try {
        localStorage.setItem('codequest_theme', validTheme);
    } catch {
        // Ignore storage errors (e.g., strict privacy mode).
    }
};

// Listen for Livewire theme preference updates dispatched from ThemePreferenceToggle.
window.addEventListener('codequest-theme-changed', (event) => {
    const theme = event?.detail?.theme ?? event?.detail?.[0]?.theme ?? 'system';
    window.applyCodeQuestTheme(theme);
});

// Keep 'system' theme reactive if the user switches OS appearance.
if (window.matchMedia) {
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if (document.documentElement.dataset.themePreference === 'system') {
            window.applyCodeQuestTheme('system');
        }
    });
}
