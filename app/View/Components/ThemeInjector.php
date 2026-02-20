<?php

namespace App\View\Components;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;
use Illuminate\View\View;

class ThemeInjector extends Component
{
    public ?string $accentKey;

    public ?string $baseKey;

    /** @var array<string, string> */
    public array $accentVarsLight = [];

    /** @var array<string, string> */
    public array $accentVarsDark = [];

    public function __construct()
    {
        $user = Auth::user();

        $this->accentKey = $user?->theme_accent;
        $this->baseKey = $user?->theme_base;

        if ($this->accentKey === 'base') {
            $grayKey = $this->baseKey ?? 'zinc';
            $grayAccent = config("themes.gray_accents.{$grayKey}");
            if ($grayAccent) {
                $this->accentVarsLight = $grayAccent['light'];
                $this->accentVarsDark = $grayAccent['dark'];
            }
        } elseif ($this->accentKey) {
            $accent = config("themes.accents.{$this->accentKey}");
            if ($accent) {
                $this->accentVarsLight = $accent['light'];
                $this->accentVarsDark = $accent['dark'];
            }
        }
    }

    public function shouldRender(): bool
    {
        return $this->accentKey !== null || $this->baseKey !== null;
    }

    public function render(): View
    {
        return view('components.theme-injector');
    }
}
