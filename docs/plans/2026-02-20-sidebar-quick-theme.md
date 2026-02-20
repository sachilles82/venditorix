# Sidebar Quick Theme & Appearance Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Add quick-access Appearance toggle (Light/Dark/System) and Theme color picker modal directly in the sidebar, so users don't need to visit Settings.

**Architecture:** Icon-only segmented radio for appearance (pure Alpine.js via `$flux.appearance`), plus a new `SidebarThemePicker` Livewire component rendered inside a `flux:modal`. Both controls appear in desktop sidebar and mobile header dropdown.

**Tech Stack:** Livewire 4, Flux UI Pro 2, Alpine.js, Pest 4

**Design doc:** `docs/plans/2026-02-20-sidebar-quick-theme-design.md`

---

### Task 1: Create SidebarThemePicker Livewire Component (TDD)

**Files:**
- Test: `tests/Feature/Livewire/SidebarThemePickerTest.php`
- Create: `app/Livewire/SidebarThemePicker.php`
- Create: `resources/views/livewire/sidebar-theme-picker.blade.php`

**Step 1: Create test file**

Run: `php artisan make:test Livewire/SidebarThemePickerTest --pest --no-interaction`

Then replace the contents with:

```php
<?php

use App\Livewire\SidebarThemePicker;
use App\Models\User;
use Livewire\Livewire;

test('sidebar theme picker loads current user theme', function () {
    $user = User::factory()->withTheme('rose', 'stone')->create();

    $this->actingAs($user);

    Livewire::test(SidebarThemePicker::class)
        ->assertSet('selectedAccent', 'rose')
        ->assertSet('selectedBase', 'stone');
});

test('sidebar theme picker can save theme preferences', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(SidebarThemePicker::class)
        ->set('selectedAccent', 'blue')
        ->set('selectedBase', 'slate')
        ->call('saveTheme')
        ->assertHasNoErrors()
        ->assertDispatched('theme-updated');

    $user->refresh();

    expect($user->theme_accent)->toBe('blue');
    expect($user->theme_base)->toBe('slate');
});

test('sidebar theme picker can reset theme to default', function () {
    $user = User::factory()->withTheme('blue', 'slate')->create();

    $this->actingAs($user);

    Livewire::test(SidebarThemePicker::class)
        ->call('resetTheme')
        ->assertDispatched('theme-updated');

    $user->refresh();

    expect($user->theme_accent)->toBeNull();
    expect($user->theme_base)->toBeNull();
});

test('sidebar theme picker rejects invalid accent color', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(SidebarThemePicker::class)
        ->set('selectedAccent', 'neon-rainbow')
        ->call('saveTheme')
        ->assertHasErrors(['selectedAccent']);
});

test('sidebar theme picker rejects invalid base color', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(SidebarThemePicker::class)
        ->set('selectedBase', 'neon-rainbow')
        ->call('saveTheme')
        ->assertHasErrors(['selectedBase']);
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter=SidebarThemePicker`

Expected: FAIL (class not found)

**Step 3: Create the Livewire component class**

Create `app/Livewire/SidebarThemePicker.php`:

```php
<?php

namespace App\Livewire;

use Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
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

    public function render()
    {
        return view('livewire.sidebar-theme-picker', [
            'accents' => config('themes.accents'),
            'bases' => config('themes.bases'),
        ]);
    }
}
```

**Step 4: Create a minimal Blade view**

Create `resources/views/livewire/sidebar-theme-picker.blade.php` with a minimal placeholder:

```blade
<div>
    <p>Theme Picker</p>
</div>
```

**Step 5: Run tests to verify they pass**

Run: `php artisan test --compact --filter=SidebarThemePicker`

Expected: All 5 tests PASS

**Step 6: Run pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 7: Commit**

```bash
git add app/Livewire/SidebarThemePicker.php resources/views/livewire/sidebar-theme-picker.blade.php tests/Feature/Livewire/SidebarThemePickerTest.php
git commit -m "feat: add SidebarThemePicker Livewire component with tests"
```

---

### Task 2: Build the Theme Picker Modal View

**Files:**
- Modify: `resources/views/livewire/sidebar-theme-picker.blade.php`

**Reference:** The accent/base color UI comes from `resources/views/livewire/settings/theme.blade.php`. We replicate the swatch circles and base color pills, but without the `x-settings.layout` wrapper. The Alpine.js `applyPreview()` and `@theme-updated.window` localStorage logic stays identical.

**Step 1: Replace the minimal view with the full theme picker**

Replace `resources/views/livewire/sidebar-theme-picker.blade.php` with:

```blade
<div
    x-data="{
        accent: @js($selectedAccent),
        base: @js($selectedBase),
        accents: @js($accents),
        bases: @js($bases),
        shades: [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950],
        applyPreview() {
            const root = document.documentElement;
            if (this.accent && this.accents[this.accent]) {
                const isDark = document.documentElement.classList.contains('dark');
                const vars = isDark ? this.accents[this.accent].dark : this.accents[this.accent].light;
                Object.entries(vars).forEach(([prop, value]) => root.style.setProperty(prop, value));
            } else {
                root.style.removeProperty('--color-accent');
                root.style.removeProperty('--color-accent-content');
                root.style.removeProperty('--color-accent-foreground');
            }
            if (this.base && this.base !== 'zinc') {
                this.shades.forEach(shade => {
                    root.style.setProperty('--color-zinc-' + shade, 'var(--color-' + this.base + '-' + shade + ')');
                });
            } else {
                this.shades.forEach(shade => root.style.removeProperty('--color-zinc-' + shade));
            }
        },
        selectAccent(key) {
            this.accent = key;
            $wire.set('selectedAccent', key);
            this.applyPreview();
        },
        selectBase(key) {
            this.base = key;
            $wire.set('selectedBase', key);
            this.applyPreview();
        }
    }"
    x-init="applyPreview()"
    @theme-updated.window="
        const detail = $event.detail;
        localStorage.setItem('venditorix-theme', JSON.stringify({
            accent: detail.accent && accents[detail.accent] ? accents[detail.accent][document.documentElement.classList.contains('dark') ? 'dark' : 'light'] : null,
            base: detail.base && detail.base !== 'zinc' ? Object.fromEntries(shades.map(s => ['--color-zinc-' + s, 'var(--color-' + detail.base + '-' + s + ')'])) : null,
        }));
    "
    class="space-y-6"
>
    <div>
        <flux:heading size="lg">{{ __('Theme') }}</flux:heading>
        <flux:text class="mt-2">{{ __('Customize accent and base colors') }}</flux:text>
    </div>

    {{-- Accent Color --}}
    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <flux:heading size="sm">{{ __('Accent Color') }}</flux:heading>
            <flux:badge size="sm" color="zinc" x-show="accent" x-cloak>
                <span
                    class="inline-block size-2.5 rounded-full"
                    :style="accent ? 'background-color: ' + accents[accent]?.swatch : ''"
                ></span>
                <span x-text="accents[accent]?.label"></span>
            </flux:badge>
        </div>

        <div class="flex flex-wrap gap-2.5">
            @foreach($accents as $key => $accent)
                <flux:tooltip content="{{ $accent['label'] }}" position="top">
                    <button
                        type="button"
                        x-on:click="selectAccent('{{ $key }}')"
                        class="relative size-8 cursor-pointer rounded-full shadow-sm ring-1 ring-black/10 transition-all duration-150 hover:scale-110 hover:shadow-md focus:outline-none dark:ring-white/15"
                        :class="accent === '{{ $key }}' ? 'ring-2 ring-offset-2 ring-zinc-900 dark:ring-white dark:ring-offset-zinc-900' : ''"
                        style="background-color: {{ $accent['swatch'] }}"
                    >
                        <span
                            class="absolute inset-0 flex items-center justify-center transition-all duration-150"
                            :class="accent === '{{ $key }}' ? 'opacity-100 scale-100' : 'opacity-0 scale-75'"
                        >
                            <svg class="size-3.5 text-white drop-shadow" viewBox="0 0 16 16" fill="none">
                                <path d="M4 8.5L6.5 11L12 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </span>
                    </button>
                </flux:tooltip>
            @endforeach
        </div>
    </div>

    {{-- Base Color --}}
    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <flux:heading size="sm">{{ __('Base Color') }}</flux:heading>
            <flux:badge size="sm" color="zinc" x-show="base" x-cloak>
                <span
                    class="inline-block size-2.5 rounded-full"
                    :style="base ? 'background-color: ' + bases[base]?.swatch : ''"
                ></span>
                <span x-text="bases[base]?.label"></span>
            </flux:badge>
        </div>

        <div class="flex flex-wrap gap-2">
            @foreach($bases as $key => $baseColor)
                <button
                    type="button"
                    x-on:click="selectBase('{{ $key }}')"
                    class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 transition-all duration-150 focus:outline-none"
                    :class="base === '{{ $key }}'
                        ? 'border-zinc-900 bg-zinc-100 dark:border-white dark:bg-zinc-700/50'
                        : 'border-zinc-200 hover:border-zinc-400 dark:border-zinc-700 dark:hover:border-zinc-500'"
                >
                    <span class="size-5 rounded-full ring-1 ring-black/10 dark:ring-white/15" style="background-color: {{ $baseColor['swatch'] }}"></span>
                    <span
                        class="text-sm font-medium"
                        :class="base === '{{ $key }}'
                            ? 'text-zinc-900 dark:text-white'
                            : 'text-zinc-600 dark:text-zinc-400'"
                    >{{ $baseColor['label'] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- Live Preview --}}
    <div class="flex flex-wrap items-center gap-2 rounded-lg border border-dashed border-zinc-200 p-3 dark:border-zinc-700">
        <span class="relative flex size-2">
            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
            <span class="relative inline-flex size-2 rounded-full bg-emerald-500"></span>
        </span>
        <flux:text size="sm" class="mr-2 font-medium uppercase tracking-wide">{{ __('Preview') }}</flux:text>
        <flux:button variant="primary" size="sm" disabled>{{ __('Primary') }}</flux:button>
        <flux:badge color="accent">{{ __('Badge') }}</flux:badge>
    </div>

    {{-- Actions --}}
    <div class="flex items-center gap-3">
        <flux:button variant="primary" wire:click="saveTheme">{{ __('Save') }}</flux:button>
        <flux:button variant="ghost" wire:click="resetTheme">{{ __('Reset') }}</flux:button>
    </div>
</div>
```

**Step 2: Run existing tests to verify nothing broke**

Run: `php artisan test --compact --filter=SidebarThemePicker`

Expected: All 5 tests PASS

**Step 3: Commit**

```bash
git add resources/views/livewire/sidebar-theme-picker.blade.php
git commit -m "feat: build theme picker modal view with accent and base color selection"
```

---

### Task 3: Add Appearance Toggle & Theme Button to Desktop Sidebar

**Files:**
- Modify: `resources/views/layouts/app/sidebar.blade.php`

**Step 1: Add appearance toggle, theme sidebar item, and modal to the sidebar**

In `resources/views/layouts/app/sidebar.blade.php`, find the `<flux:spacer />` line (line 22) and add the new section AFTER it and BEFORE the existing bottom `<flux:sidebar.nav>` (line 24):

Insert between `<flux:spacer />` and the bottom `<flux:sidebar.nav>`:

```blade
            <flux:sidebar.nav>
                <div class="px-3 py-1">
                    <flux:radio.group x-data variant="segmented" size="sm" x-model="$flux.appearance">
                        <flux:radio value="light" icon="sun" />
                        <flux:radio value="dark" icon="moon" />
                        <flux:radio value="system" icon="computer-desktop" />
                    </flux:radio.group>
                </div>

                <flux:modal.trigger name="theme-picker">
                    <flux:sidebar.item icon="swatch" tooltip="Theme">
                        {{ __('Theme') }}
                    </flux:sidebar.item>
                </flux:modal.trigger>
            </flux:sidebar.nav>
```

Then, just before the closing `</flux:sidebar>` tag (before the mobile header section), add the modal:

```blade
            <flux:modal name="theme-picker" class="md:w-96">
                @livewire('sidebar-theme-picker')
            </flux:modal>
```

**Step 2: Verify the page renders without errors**

Run: `php artisan test --compact --filter=ThemeTest`

Expected: All existing theme tests PASS

**Step 3: Commit**

```bash
git add resources/views/layouts/app/sidebar.blade.php
git commit -m "feat: add appearance toggle and theme button to desktop sidebar"
```

---

### Task 4: Add Appearance Toggle & Theme Button to Mobile Header

**Files:**
- Modify: `resources/views/layouts/app/sidebar.blade.php`

**Step 1: Add appearance and theme controls to mobile dropdown**

In the mobile `<flux:header>` section, find the `<flux:menu.separator />` after the user info block (around line 66 in original). Add the following AFTER that separator and BEFORE the Settings `<flux:menu.radio.group>`:

```blade
                    <flux:menu.radio.group>
                        <div class="px-1 py-1.5">
                            <flux:radio.group x-data variant="segmented" size="sm" x-model="$flux.appearance">
                                <flux:radio value="light" icon="sun" />
                                <flux:radio value="dark" icon="moon" />
                                <flux:radio value="system" icon="computer-desktop" />
                            </flux:radio.group>
                        </div>
                        <flux:modal.trigger name="theme-picker">
                            <flux:menu.item icon="swatch">
                                {{ __('Theme') }}
                            </flux:menu.item>
                        </flux:modal.trigger>
                    </flux:menu.radio.group>

                    <flux:menu.separator />
```

**Step 2: Run all related tests**

Run: `php artisan test --compact --filter=ThemeTest`

Expected: PASS

**Step 3: Run pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 4: Commit**

```bash
git add resources/views/layouts/app/sidebar.blade.php
git commit -m "feat: add appearance toggle and theme button to mobile header"
```

---

### Task 5: Final Verification

**Step 1: Run the full test suite for theme-related tests**

Run: `php artisan test --compact --filter=Theme`

Expected: All tests PASS (both `ThemeTest` and `SidebarThemePickerTest`)

**Step 2: Run pint on all changed files**

Run: `vendor/bin/pint --dirty --format agent`

**Step 3: Verify the sidebar renders correctly**

Open the app in browser and verify:
- Desktop sidebar shows the appearance segmented toggle (icon-only) and "Theme" sidebar item
- Clicking "Theme" opens a modal with accent/base color pickers
- Selecting colors shows live preview
- Save persists and closes modal
- Reset clears to defaults
- Mobile dropdown shows the same controls
- Appearance toggle works on both desktop and mobile

**Step 4: Final commit if any pint fixes**

```bash
git add -A
git commit -m "style: apply pint formatting"
```
