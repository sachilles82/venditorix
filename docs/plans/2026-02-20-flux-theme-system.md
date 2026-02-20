# Flux Theme System Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Match the Flux UI theme builder exactly by using per-color-tuned CSS variable mappings from Flux's source, and adding a dynamic "Base" accent option.

**Architecture:** Update `config/themes.php` with exact Flux color values (from `vendor/livewire/flux/stubs/resources/views/flux/accent.blade.php`). Add a special `'base'` accent key that resolves dynamically to the selected base gray's monochrome accent. Update ThemeInjector, Livewire components, and Blade templates to handle this.

**Tech Stack:** Laravel 12, Livewire 4, Flux UI Pro v2, Alpine.js, Tailwind CSS v4

**Design doc:** `docs/plans/2026-02-20-flux-theme-system-design.md`

---

### Task 1: Update config/themes.php with exact Flux color values

**Files:**
- Modify: `config/themes.php`

**Step 1: Replace the entire accents array**

Replace the `accents` array in `config/themes.php` with the exact values from Flux's `accent.blade.php`. Add the `'base'` sentinel entry at the top, followed by 17 chromatic accents.

The `'base'` entry has `null` for light/dark — it's resolved at runtime by ThemeInjector and Alpine. It has a special swatch and label.

```php
'accents' => [
    'base' => [
        'label' => 'Base',
        'swatch' => null,
        'light' => null,
        'dark' => null,
    ],
    'red' => [
        'label' => 'Red',
        'swatch' => '#ef4444',
        'light' => [
            '--color-accent' => 'var(--color-red-500)',
            '--color-accent-content' => 'var(--color-red-600)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
        'dark' => [
            '--color-accent' => 'var(--color-red-500)',
            '--color-accent-content' => 'var(--color-red-400)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
    ],
    'orange' => [
        'label' => 'Orange',
        'swatch' => '#f97316',
        'light' => [
            '--color-accent' => 'var(--color-orange-500)',
            '--color-accent-content' => 'var(--color-orange-600)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
        'dark' => [
            '--color-accent' => 'var(--color-orange-400)',
            '--color-accent-content' => 'var(--color-orange-400)',
            '--color-accent-foreground' => 'var(--color-orange-950)',
        ],
    ],
    'amber' => [
        'label' => 'Amber',
        'swatch' => '#f59e0b',
        'light' => [
            '--color-accent' => 'var(--color-amber-400)',
            '--color-accent-content' => 'var(--color-amber-600)',
            '--color-accent-foreground' => 'var(--color-amber-950)',
        ],
        'dark' => [
            '--color-accent' => 'var(--color-amber-400)',
            '--color-accent-content' => 'var(--color-amber-400)',
            '--color-accent-foreground' => 'var(--color-amber-950)',
        ],
    ],
    'yellow' => [
        'label' => 'Yellow',
        'swatch' => '#eab308',
        'light' => [
            '--color-accent' => 'var(--color-yellow-400)',
            '--color-accent-content' => 'var(--color-yellow-600)',
            '--color-accent-foreground' => 'var(--color-yellow-950)',
        ],
        'dark' => [
            '--color-accent' => 'var(--color-yellow-400)',
            '--color-accent-content' => 'var(--color-yellow-400)',
            '--color-accent-foreground' => 'var(--color-yellow-950)',
        ],
    ],
    'lime' => [
        'label' => 'Lime',
        'swatch' => '#84cc16',
        'light' => [
            '--color-accent' => 'var(--color-lime-400)',
            '--color-accent-content' => 'var(--color-lime-600)',
            '--color-accent-foreground' => 'var(--color-lime-900)',
        ],
        'dark' => [
            '--color-accent' => 'var(--color-lime-400)',
            '--color-accent-content' => 'var(--color-lime-400)',
            '--color-accent-foreground' => 'var(--color-lime-950)',
        ],
    ],
    'green' => [
        'label' => 'Green',
        'swatch' => '#22c55e',
        'light' => [
            '--color-accent' => 'var(--color-green-600)',
            '--color-accent-content' => 'var(--color-green-600)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
        'dark' => [
            '--color-accent' => 'var(--color-green-600)',
            '--color-accent-content' => 'var(--color-green-400)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
    ],
    'emerald' => [
        'label' => 'Emerald',
        'swatch' => '#10b981',
        'light' => [
            '--color-accent' => 'var(--color-emerald-600)',
            '--color-accent-content' => 'var(--color-emerald-600)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
        'dark' => [
            '--color-accent' => 'var(--color-emerald-600)',
            '--color-accent-content' => 'var(--color-emerald-400)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
    ],
    'teal' => [
        'label' => 'Teal',
        'swatch' => '#14b8a6',
        'light' => [
            '--color-accent' => 'var(--color-teal-600)',
            '--color-accent-content' => 'var(--color-teal-600)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
        'dark' => [
            '--color-accent' => 'var(--color-teal-600)',
            '--color-accent-content' => 'var(--color-teal-400)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
    ],
    'cyan' => [
        'label' => 'Cyan',
        'swatch' => '#06b6d4',
        'light' => [
            '--color-accent' => 'var(--color-cyan-600)',
            '--color-accent-content' => 'var(--color-cyan-600)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
        'dark' => [
            '--color-accent' => 'var(--color-cyan-600)',
            '--color-accent-content' => 'var(--color-cyan-400)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
    ],
    'sky' => [
        'label' => 'Sky',
        'swatch' => '#0ea5e9',
        'light' => [
            '--color-accent' => 'var(--color-sky-600)',
            '--color-accent-content' => 'var(--color-sky-600)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
        'dark' => [
            '--color-accent' => 'var(--color-sky-600)',
            '--color-accent-content' => 'var(--color-sky-400)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
    ],
    'blue' => [
        'label' => 'Blue',
        'swatch' => '#3b82f6',
        'light' => [
            '--color-accent' => 'var(--color-blue-500)',
            '--color-accent-content' => 'var(--color-blue-600)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
        'dark' => [
            '--color-accent' => 'var(--color-blue-500)',
            '--color-accent-content' => 'var(--color-blue-400)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
    ],
    'indigo' => [
        'label' => 'Indigo',
        'swatch' => '#6366f1',
        'light' => [
            '--color-accent' => 'var(--color-indigo-500)',
            '--color-accent-content' => 'var(--color-indigo-600)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
        'dark' => [
            '--color-accent' => 'var(--color-indigo-500)',
            '--color-accent-content' => 'var(--color-indigo-300)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
    ],
    'violet' => [
        'label' => 'Violet',
        'swatch' => '#8b5cf6',
        'light' => [
            '--color-accent' => 'var(--color-violet-500)',
            '--color-accent-content' => 'var(--color-violet-600)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
        'dark' => [
            '--color-accent' => 'var(--color-violet-500)',
            '--color-accent-content' => 'var(--color-violet-400)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
    ],
    'purple' => [
        'label' => 'Purple',
        'swatch' => '#a855f7',
        'light' => [
            '--color-accent' => 'var(--color-purple-500)',
            '--color-accent-content' => 'var(--color-purple-600)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
        'dark' => [
            '--color-accent' => 'var(--color-purple-500)',
            '--color-accent-content' => 'var(--color-purple-300)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
    ],
    'fuchsia' => [
        'label' => 'Fuchsia',
        'swatch' => '#d946ef',
        'light' => [
            '--color-accent' => 'var(--color-fuchsia-600)',
            '--color-accent-content' => 'var(--color-fuchsia-600)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
        'dark' => [
            '--color-accent' => 'var(--color-fuchsia-600)',
            '--color-accent-content' => 'var(--color-fuchsia-400)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
    ],
    'pink' => [
        'label' => 'Pink',
        'swatch' => '#ec4899',
        'light' => [
            '--color-accent' => 'var(--color-pink-600)',
            '--color-accent-content' => 'var(--color-pink-600)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
        'dark' => [
            '--color-accent' => 'var(--color-pink-600)',
            '--color-accent-content' => 'var(--color-pink-400)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
    ],
    'rose' => [
        'label' => 'Rose',
        'swatch' => '#f43f5e',
        'light' => [
            '--color-accent' => 'var(--color-rose-500)',
            '--color-accent-content' => 'var(--color-rose-500)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
        'dark' => [
            '--color-accent' => 'var(--color-rose-500)',
            '--color-accent-content' => 'var(--color-rose-400)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
    ],
],
```

Add a `gray_accents` key with monochrome accent definitions (from Flux `accent.blade.php`):

```php
'gray_accents' => [
    'slate' => [
        'light' => [
            '--color-accent' => 'var(--color-slate-800)',
            '--color-accent-content' => 'var(--color-slate-800)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
        'dark' => [
            '--color-accent' => 'var(--color-white)',
            '--color-accent-content' => 'var(--color-white)',
            '--color-accent-foreground' => 'var(--color-slate-800)',
        ],
    ],
    'gray' => [
        'light' => [
            '--color-accent' => 'var(--color-gray-800)',
            '--color-accent-content' => 'var(--color-gray-800)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
        'dark' => [
            '--color-accent' => 'var(--color-white)',
            '--color-accent-content' => 'var(--color-white)',
            '--color-accent-foreground' => 'var(--color-gray-800)',
        ],
    ],
    'zinc' => [
        'light' => [
            '--color-accent' => 'var(--color-zinc-800)',
            '--color-accent-content' => 'var(--color-zinc-800)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
        'dark' => [
            '--color-accent' => 'var(--color-white)',
            '--color-accent-content' => 'var(--color-white)',
            '--color-accent-foreground' => 'var(--color-zinc-800)',
        ],
    ],
    'neutral' => [
        'light' => [
            '--color-accent' => 'var(--color-neutral-800)',
            '--color-accent-content' => 'var(--color-neutral-800)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
        'dark' => [
            '--color-accent' => 'var(--color-white)',
            '--color-accent-content' => 'var(--color-white)',
            '--color-accent-foreground' => 'var(--color-neutral-800)',
        ],
    ],
    'stone' => [
        'light' => [
            '--color-accent' => 'var(--color-stone-800)',
            '--color-accent-content' => 'var(--color-stone-800)',
            '--color-accent-foreground' => 'var(--color-white)',
        ],
        'dark' => [
            '--color-accent' => 'var(--color-white)',
            '--color-accent-content' => 'var(--color-white)',
            '--color-accent-foreground' => 'var(--color-stone-800)',
        ],
    ],
],
```

Keep the `bases` array unchanged.

**Step 2: Run existing tests to verify config change doesn't break anything**

Run: `php.bat artisan test --compact --filter="ThemeTest"`

Expected: All tests pass (existing accent keys like 'blue', 'rose' still exist in config).

**Step 3: Commit**

```
git add config/themes.php
git commit -m "feat: update theme config with exact Flux color values"
```

---

### Task 2: Update ThemeInjector to resolve 'base' accent

**Files:**
- Modify: `app/View/Components/ThemeInjector.php`
- Test: `tests/Feature/Settings/ThemeTest.php` (add ThemeInjector tests)

**Step 1: Write the failing tests**

Add to `tests/Feature/Settings/ThemeTest.php`:

```php
test('theme injector resolves base accent to current base gray', function () {
    $user = User::factory()->withTheme('base', 'slate')->create();

    $this->actingAs($user);

    $component = new \App\View\Components\ThemeInjector();

    expect($component->accentVarsLight)->toBe([
        '--color-accent' => 'var(--color-slate-800)',
        '--color-accent-content' => 'var(--color-slate-800)',
        '--color-accent-foreground' => 'var(--color-white)',
    ]);
    expect($component->accentVarsDark)->toBe([
        '--color-accent' => 'var(--color-white)',
        '--color-accent-content' => 'var(--color-white)',
        '--color-accent-foreground' => 'var(--color-slate-800)',
    ]);
});

test('theme injector resolves base accent to zinc when no base selected', function () {
    $user = User::factory()->withTheme('base', null)->create();

    $this->actingAs($user);

    $component = new \App\View\Components\ThemeInjector();

    expect($component->accentVarsLight)->toBe([
        '--color-accent' => 'var(--color-zinc-800)',
        '--color-accent-content' => 'var(--color-zinc-800)',
        '--color-accent-foreground' => 'var(--color-white)',
    ]);
});
```

**Step 2: Run tests to verify they fail**

Run: `php.bat artisan test --compact --filter="theme_injector_resolves"`

Expected: FAIL — `accentVarsLight` is empty because 'base' accent has null light/dark.

**Step 3: Update ThemeInjector**

In `app/View/Components/ThemeInjector.php`, update the constructor:

```php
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
```

**Step 4: Run tests to verify they pass**

Run: `php.bat artisan test --compact --filter="theme_injector_resolves"`

Expected: PASS

**Step 5: Commit**

```
git add app/View/Components/ThemeInjector.php tests/Feature/Settings/ThemeTest.php
git commit -m "feat: resolve 'base' accent in ThemeInjector"
```

---

### Task 3: Update Livewire components to accept 'base' accent

**Files:**
- Modify: `app/Livewire/Settings/Theme.php`
- Modify: `app/Livewire/SidebarThemePicker.php`
- Test: `tests/Feature/Settings/ThemeTest.php`
- Test: `tests/Feature/Livewire/SidebarThemePickerTest.php`

**Step 1: Write the failing tests**

Add to `tests/Feature/Settings/ThemeTest.php`:

```php
test('user can save base as accent', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(Theme::class)
        ->set('selectedAccent', 'base')
        ->set('selectedBase', 'slate')
        ->call('saveTheme')
        ->assertHasNoErrors()
        ->assertDispatched('theme-updated');

    $user->refresh();

    expect($user->theme_accent)->toBe('base');
    expect($user->theme_base)->toBe('slate');
});
```

Add to `tests/Feature/Livewire/SidebarThemePickerTest.php`:

```php
test('sidebar theme picker can save base as accent', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(SidebarThemePicker::class)
        ->set('selectedAccent', 'base')
        ->set('selectedBase', 'slate')
        ->call('saveTheme')
        ->assertHasNoErrors()
        ->assertDispatched('theme-updated');

    $user->refresh();

    expect($user->theme_accent)->toBe('base');
    expect($user->theme_base)->toBe('slate');
});
```

**Step 2: Run tests to verify they fail**

Run: `php.bat artisan test --compact --filter="can_save_base_as_accent"`

Expected: FAIL — validation rejects 'base' because it's not in the array_keys of accents config.

Wait — actually 'base' IS now in the config since Task 1. These tests should already pass. Run them to confirm.

Run: `php.bat artisan test --compact --filter="can_save_base_as_accent"`

Expected: PASS — 'base' is a valid key in `config('themes.accents')`.

**Step 3: Also add grayAccents to the render methods**

Both components need to pass `grayAccents` to their views for the Alpine.js "Base" accent resolution.

In `app/Livewire/Settings/Theme.php`, update `render()`:

```php
public function render()
{
    return view('livewire.settings.theme', [
        'accents' => config('themes.accents'),
        'bases' => config('themes.bases'),
        'grayAccents' => config('themes.gray_accents'),
    ]);
}
```

In `app/Livewire/SidebarThemePicker.php`, update `render()`:

```php
public function render(): View
{
    return view('livewire.sidebar-theme-picker', [
        'accents' => config('themes.accents'),
        'bases' => config('themes.bases'),
        'grayAccents' => config('themes.gray_accents'),
    ]);
}
```

**Step 4: Run all theme tests**

Run: `php.bat artisan test --compact --filter="ThemeTest"`
Run: `php.bat artisan test --compact --filter="SidebarThemePickerTest"`

Expected: All pass.

**Step 5: Commit**

```
git add app/Livewire/Settings/Theme.php app/Livewire/SidebarThemePicker.php tests/Feature/Settings/ThemeTest.php tests/Feature/Livewire/SidebarThemePickerTest.php
git commit -m "feat: accept 'base' accent and pass grayAccents to views"
```

---

### Task 4: Update Blade templates with "Base" accent button and corrected Alpine.js

**Files:**
- Modify: `resources/views/livewire/settings/theme.blade.php`
- Modify: `resources/views/livewire/sidebar-theme-picker.blade.php`

**Step 1: Update settings theme.blade.php**

In the Alpine `x-data` object, add `grayAccents` and update `applyPreview()`:

```javascript
x-data="{
    accent: @js($selectedAccent),
    base: @js($selectedBase),
    accents: @js($accents),
    bases: @js($bases),
    grayAccents: @js($grayAccents),
    shades: [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950],
    applyPreview() {
        const root = document.documentElement;
        const isDark = root.classList.contains('dark');

        if (this.accent === 'base') {
            const grayKey = this.base || 'zinc';
            const vars = isDark ? this.grayAccents[grayKey].dark : this.grayAccents[grayKey].light;
            Object.entries(vars).forEach(([prop, value]) => root.style.setProperty(prop, value));
        } else if (this.accent && this.accents[this.accent]?.light) {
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
```

Update the `@theme-updated.window` handler to also handle 'base':

```javascript
@theme-updated.window="
    const detail = $event.detail;
    let accentVars = null;
    if (detail.accent === 'base') {
        const grayKey = detail.base || 'zinc';
        accentVars = grayAccents[grayKey][document.documentElement.classList.contains('dark') ? 'dark' : 'light'];
    } else if (detail.accent && accents[detail.accent]?.light) {
        accentVars = accents[detail.accent][document.documentElement.classList.contains('dark') ? 'dark' : 'light'];
    }
    localStorage.setItem('venditorix-theme', JSON.stringify({
        accent: accentVars,
        base: detail.base && detail.base !== 'zinc' ? Object.fromEntries(shades.map(s => ['--color-zinc-' + s, 'var(--color-' + detail.base + '-' + s + ')'])) : null,
    }));
"
```

Add a "Base" button before the `@foreach($accents ...)` loop. Skip the 'base' key inside the foreach. The "Base" button uses a special white/dark style:

```blade
{{-- Base accent option --}}
<flux:tooltip content="{{ __('Base') }}" position="top">
    <button
        type="button"
        x-on:click="selectAccent('base')"
        class="relative size-8 cursor-pointer rounded-full shadow-sm ring-1 ring-black/10 transition-all duration-150 hover:scale-110 hover:shadow-md focus:outline-none dark:ring-white/15 bg-white dark:bg-zinc-800"
        :class="accent === 'base' ? 'ring-2 ring-offset-2 ring-zinc-900 dark:ring-white dark:ring-offset-zinc-900' : ''"
    >
        <span
            class="absolute inset-0 flex items-center justify-center transition-all duration-150"
            :class="accent === 'base' ? 'opacity-100 scale-100' : 'opacity-0 scale-75'"
        >
            <svg class="size-3.5 text-zinc-900 dark:text-white drop-shadow" viewBox="0 0 16 16" fill="none">
                <path d="M4 8.5L6.5 11L12 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </span>
    </button>
</flux:tooltip>
```

In the accent loop, skip the 'base' entry:

```blade
@foreach($accents as $key => $accent)
    @if($key === 'base') @continue @endif
    {{-- existing button code --}}
@endforeach
```

Also update the accent badge display to handle 'base':

```blade
<flux:badge size="sm" color="zinc" x-show="accent" x-cloak>
    <span
        class="inline-block size-2.5 rounded-full"
        :style="accent === 'base'
            ? 'background-color: ' + (bases[base]?.swatch || '#71717a')
            : (accent && accents[accent]?.swatch ? 'background-color: ' + accents[accent].swatch : '')"
    ></span>
    <span x-text="accent === 'base' ? 'Base' : accents[accent]?.label"></span>
</flux:badge>
```

**Step 2: Apply the same changes to sidebar-theme-picker.blade.php**

Mirror the Alpine changes: add `grayAccents`, update `applyPreview()`, update `@theme-updated.window`, add "Base" button, add `@continue` for 'base' in loop, update badge.

**Step 3: Run all theme tests**

Run: `php.bat artisan test --compact --filter="ThemeTest"`
Run: `php.bat artisan test --compact --filter="SidebarThemePickerTest"`

Expected: All pass.

**Step 4: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```
git add resources/views/livewire/settings/theme.blade.php resources/views/livewire/sidebar-theme-picker.blade.php
git commit -m "feat: add Base accent option and exact Flux color values to theme UI"
```

---

### Task 5: Final verification

**Step 1: Run full test suite for theme-related tests**

Run: `php.bat artisan test --compact --filter="ThemeTest"`
Run: `php.bat artisan test --compact --filter="SidebarThemePickerTest"`

Expected: All pass.

**Step 2: Manual verification checklist**

- [ ] Open settings/theme page — "Base" button appears first in accent row as white/dark circle
- [ ] Select "Base" accent + "Slate" base — monochrome slate look applied
- [ ] Select "Base" accent + change base to "Stone" — accent dynamically adapts to stone
- [ ] Select "Amber" accent — button shows amber-400 background (not amber-600 like before)
- [ ] Switch to dark mode — warm colors (amber, yellow, lime) show dark foreground text
- [ ] Save and reload — theme persists via localStorage and server-side render
- [ ] Open sidebar theme picker — same behavior as settings page
