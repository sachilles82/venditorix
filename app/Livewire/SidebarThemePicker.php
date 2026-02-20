<?php

namespace App\Livewire;

use Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;

class SidebarThemePicker extends Component
{
    public ?string $selectedAccent = null;

    public ?string $selectedBase = null;

    public function mount(): void
    {
        $user = Auth::user();
        $this->selectedAccent = $user->theme_accent;
        $this->selectedBase = $user->theme_base;
    }

    public function saveTheme(): void
    {
        $this->validate([
            'selectedAccent' => ['nullable', Rule::in(array_keys(config('themes.accents')))],
            'selectedBase' => ['nullable', Rule::in(array_keys(config('themes.bases')))],
        ]);

        Auth::user()->update([
            'theme_accent' => $this->selectedAccent,
            'theme_base' => $this->selectedBase,
        ]);

        $this->dispatch('theme-updated', accent: $this->selectedAccent, base: $this->selectedBase);

        Flux::modal('theme-picker')->close();
    }

    public function resetTheme(): void
    {
        $this->selectedAccent = null;
        $this->selectedBase = null;

        Auth::user()->update([
            'theme_accent' => null,
            'theme_base' => null,
        ]);

        $this->dispatch('theme-updated', accent: null, base: null);
    }

    public function render(): View
    {
        return view('livewire.sidebar-theme-picker', [
            'accents' => config('themes.accents'),
            'bases' => config('themes.bases'),
            'grayAccents' => config('themes.gray_accents'),
        ]);
    }
}
