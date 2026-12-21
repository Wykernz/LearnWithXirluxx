<?php

declare(strict_types=1);

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

class ThemePreferenceToggle extends Component
{
    public string $theme = 'system';

    public function mount(): void
    {
        $this->theme = Auth::user()?->theme_preference ?? 'system';
    }

    public function setTheme(string $theme): void
    {
        $allowedThemes = config('codequest.themes', ['system', 'light', 'dark']);

        if (! in_array($theme, $allowedThemes, true)) {
            return;
        }

        $this->theme = $theme;

        $user = Auth::user();
        if ($user) {
            $user->forceFill(['theme_preference' => $theme])->save();
        }

        $this->dispatch('codequest-theme-changed', theme: $theme);
    }

    public function render(): View
    {
        return view('livewire.theme-preference-toggle');
    }
}
