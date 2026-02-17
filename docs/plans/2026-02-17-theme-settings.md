# Theme Settings Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Users can select an accent color and a base gray color in Settings > Theme, with live preview, DB persistence, and localStorage caching.

**Architecture:** Two nullable columns on `users` table (`theme_accent`, `theme_base`). A `config/themes.php` file defines CSS variable values per color. A Blade component `<x-theme-injector />` outputs `<style>` and `<script>` tags in the layout to apply theme. A Livewire `Settings\Theme` component handles the UI with Alpine.js live preview.

**Tech Stack:** Laravel 12, Livewire 4, Flux UI Pro, Alpine.js, Tailwind CSS v4, Pest 4

---

### Task 1: Create config/themes.php with color definitions

**Files:**
- Create: `config/themes.php`

**Step 1: Create the config file**

```php
<?php

return [
    'accents' => [
        'red' => [
            'label' => 'Red',
            'swatch' => '#ef4444',
            'light' => [
                '--color-accent' => 'var(--color-red-600)',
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
                '--color-accent' => 'var(--color-orange-600)',
                '--color-accent-content' => 'var(--color-orange-600)',
                '--color-accent-foreground' => 'var(--color-white)',
            ],
            'dark' => [
                '--color-accent' => 'var(--color-orange-500)',
                '--color-accent-content' => 'var(--color-orange-400)',
                '--color-accent-foreground' => 'var(--color-white)',
            ],
        ],
        'amber' => [
            'label' => 'Amber',
            'swatch' => '#f59e0b',
            'light' => [
                '--color-accent' => 'var(--color-amber-600)',
                '--color-accent-content' => 'var(--color-amber-600)',
                '--color-accent-foreground' => 'var(--color-white)',
            ],
            'dark' => [
                '--color-accent' => 'var(--color-amber-500)',
                '--color-accent-content' => 'var(--color-amber-400)',
                '--color-accent-foreground' => 'var(--color-white)',
            ],
        ],
        'yellow' => [
            'label' => 'Yellow',
            'swatch' => '#eab308',
            'light' => [
                '--color-accent' => 'var(--color-yellow-600)',
                '--color-accent-content' => 'var(--color-yellow-600)',
                '--color-accent-foreground' => 'var(--color-white)',
            ],
            'dark' => [
                '--color-accent' => 'var(--color-yellow-500)',
                '--color-accent-content' => 'var(--color-yellow-400)',
                '--color-accent-foreground' => 'var(--color-white)',
            ],
        ],
        'lime' => [
            'label' => 'Lime',
            'swatch' => '#84cc16',
            'light' => [
                '--color-accent' => 'var(--color-lime-600)',
                '--color-accent-content' => 'var(--color-lime-600)',
                '--color-accent-foreground' => 'var(--color-white)',
            ],
            'dark' => [
                '--color-accent' => 'var(--color-lime-500)',
                '--color-accent-content' => 'var(--color-lime-400)',
                '--color-accent-foreground' => 'var(--color-white)',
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
                '--color-accent' => 'var(--color-green-500)',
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
                '--color-accent' => 'var(--color-emerald-500)',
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
                '--color-accent' => 'var(--color-teal-500)',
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
                '--color-accent' => 'var(--color-cyan-500)',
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
                '--color-accent' => 'var(--color-sky-500)',
                '--color-accent-content' => 'var(--color-sky-400)',
                '--color-accent-foreground' => 'var(--color-white)',
            ],
        ],
        'blue' => [
            'label' => 'Blue',
            'swatch' => '#3b82f6',
            'light' => [
                '--color-accent' => 'var(--color-blue-600)',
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
                '--color-accent' => 'var(--color-indigo-600)',
                '--color-accent-content' => 'var(--color-indigo-600)',
                '--color-accent-foreground' => 'var(--color-white)',
            ],
            'dark' => [
                '--color-accent' => 'var(--color-indigo-500)',
                '--color-accent-content' => 'var(--color-indigo-400)',
                '--color-accent-foreground' => 'var(--color-white)',
            ],
        ],
        'violet' => [
            'label' => 'Violet',
            'swatch' => '#8b5cf6',
            'light' => [
                '--color-accent' => 'var(--color-violet-600)',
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
                '--color-accent' => 'var(--color-purple-600)',
                '--color-accent-content' => 'var(--color-purple-600)',
                '--color-accent-foreground' => 'var(--color-white)',
            ],
            'dark' => [
                '--color-accent' => 'var(--color-purple-500)',
                '--color-accent-content' => 'var(--color-purple-400)',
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
                '--color-accent' => 'var(--color-fuchsia-500)',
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
                '--color-accent' => 'var(--color-pink-500)',
                '--color-accent-content' => 'var(--color-pink-400)',
                '--color-accent-foreground' => 'var(--color-white)',
            ],
        ],
        'rose' => [
            'label' => 'Rose',
            'swatch' => '#f43f5e',
            'light' => [
                '--color-accent' => 'var(--color-rose-600)',
                '--color-accent-content' => 'var(--color-rose-600)',
                '--color-accent-foreground' => 'var(--color-white)',
            ],
            'dark' => [
                '--color-accent' => 'var(--color-rose-500)',
                '--color-accent-content' => 'var(--color-rose-400)',
                '--color-accent-foreground' => 'var(--color-white)',
            ],
        ],
    ],

    'bases' => [
        'slate' => [
            'label' => 'Slate',
            'swatch' => '#64748b',
        ],
        'gray' => [
            'label' => 'Gray',
            'swatch' => '#6b7280',
        ],
        'zinc' => [
            'label' => 'Zinc',
            'swatch' => '#71717a',
        ],
        'neutral' => [
            'label' => 'Neutral',
            'swatch' => '#737373',
        ],
        'stone' => [
            'label' => 'Stone',
            'swatch' => '#78716c',
        ],
    ],
];
```

Base colors work by remapping `--color-zinc-50` through `--color-zinc-950` to the chosen gray's values. Since these use Tailwind CSS variable references (`var(--color-{gray}-{shade})`), the override is applied at runtime via the theme injector (Task 5). We don't store the 11 shades in config because they follow a predictable pattern: `--color-zinc-{N}: var(--color-{base}-{N})` for each shade.

**Step 2: Commit**

```bash
git add config/themes.php
git commit -m "feat: add theme color definitions config"
```

---

### Task 2: Add theme columns to users table

**Files:**
- Create: `database/migrations/YYYY_MM_DD_HHMMSS_add_theme_columns_to_users_table.php`
- Modify: `app/Models/User.php:23-27` (add to `$fillable`)
- Modify: `database/factories/UserFactory.php:26-35` (add theme defaults)

**Step 1: Create migration**

Run: `php artisan make:migration add_theme_columns_to_users_table --table=users --no-interaction`

Then edit the generated migration:

```php
public function up(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->string('theme_accent')->nullable()->after('two_factor_confirmed_at');
        $table->string('theme_base')->nullable()->after('theme_accent');
    });
}

public function down(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->dropColumn(['theme_accent', 'theme_base']);
    });
}
```

**Step 2: Run migration**

Run: `php artisan migrate --no-interaction`
Expected: Migration runs successfully.

**Step 3: Update User model fillable**

In `app/Models/User.php`, add `'theme_accent'` and `'theme_base'` to the `$fillable` array:

```php
protected $fillable = [
    'name',
    'email',
    'password',
    'theme_accent',
    'theme_base',
];
```

**Step 4: Update UserFactory defaults**

In `database/factories/UserFactory.php`, add to `definition()`:

```php
'theme_accent' => null,
'theme_base' => null,
```

Add a new state method:

```php
public function withTheme(string $accent = 'blue', string $base = 'zinc'): static
{
    return $this->state(fn (array $attributes) => [
        'theme_accent' => $accent,
        'theme_base' => $base,
    ]);
}
```

**Step 5: Commit**

```bash
git add database/migrations/*add_theme_columns* app/Models/User.php database/factories/UserFactory.php
git commit -m "feat: add theme_accent and theme_base columns to users"
```

---

### Task 3: Create theme-injector Blade component

This component outputs a `<style>` tag with the user's theme CSS variables plus a `<script>` tag for localStorage caching.

**Files:**
- Create: `app/View/Components/ThemeInjector.php`
- Create: `resources/views/components/theme-injector.blade.php`
- Modify: `resources/views/layouts/app.blade.php` (include the component)

**Step 1: Create the component class**

Run: `php artisan make:component ThemeInjector --no-interaction`

Then replace the generated class with:

```php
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

        if ($this->accentKey) {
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
```

**Step 2: Create the Blade view**

`resources/views/components/theme-injector.blade.php`:

```blade
@if($accentKey || $baseKey)
<style id="theme-vars">
    :root {
        @foreach($accentVarsLight as $prop => $value)
        {{ $prop }}: {{ $value }};
        @endforeach
        @if($baseKey && $baseKey !== 'zinc')
        @foreach(range(50, 950) as $shade)
        @if(in_array($shade, [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950]))
        --color-zinc-{{ $shade }}: var(--color-{{ $baseKey }}-{{ $shade }});
        @endif
        @endforeach
        @endif
    }
    .dark {
        @foreach($accentVarsDark as $prop => $value)
        {{ $prop }}: {{ $value }};
        @endforeach
    }
</style>
@endif
<script>
    (function() {
        var theme = localStorage.getItem('venditorix-theme');
        if (!theme) return;
        try {
            var t = JSON.parse(theme);
            if (t.accent) Object.entries(t.accent).forEach(function(e) { document.documentElement.style.setProperty(e[0], e[1]); });
            if (t.base) Object.entries(t.base).forEach(function(e) { document.documentElement.style.setProperty(e[0], e[1]); });
        } catch(e) {}
    })();
</script>
```

**Step 3: Include in layout**

Modify `resources/views/layouts/app.blade.php`:

```blade
<x-theme-injector />
<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main>
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
```

**Step 4: Commit**

```bash
git add app/View/Components/ThemeInjector.php resources/views/components/theme-injector.blade.php resources/views/layouts/app.blade.php
git commit -m "feat: add theme injector component for CSS variable overrides"
```

---

### Task 4: Write the failing test for Theme settings

**Files:**
- Create: `tests/Feature/Settings/ThemeTest.php`

**Step 1: Create the test file**

Run: `php artisan make:test Settings/ThemeTest --pest --no-interaction`

Then replace content with:

```php
<?php

use App\Livewire\Settings\Theme;
use App\Models\User;
use Livewire\Livewire;

test('theme settings page is displayed', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/settings/theme')->assertOk();
});

test('theme page shows accent and base color options', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/settings/theme')
        ->assertSee('Accent')
        ->assertSee('Base');
});

test('user can save theme preferences', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(Theme::class)
        ->set('selectedAccent', 'blue')
        ->set('selectedBase', 'slate')
        ->call('saveTheme')
        ->assertHasNoErrors()
        ->assertDispatched('theme-updated');

    $user->refresh();

    expect($user->theme_accent)->toBe('blue');
    expect($user->theme_base)->toBe('slate');
});

test('user can reset theme to default', function () {
    $user = User::factory()->withTheme('blue', 'slate')->create();

    $this->actingAs($user);

    Livewire::test(Theme::class)
        ->call('resetTheme')
        ->assertDispatched('theme-updated');

    $user->refresh();

    expect($user->theme_accent)->toBeNull();
    expect($user->theme_base)->toBeNull();
});

test('theme rejects invalid accent color', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(Theme::class)
        ->set('selectedAccent', 'neon-rainbow')
        ->call('saveTheme')
        ->assertHasErrors(['selectedAccent']);
});

test('theme rejects invalid base color', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(Theme::class)
        ->set('selectedBase', 'neon-rainbow')
        ->call('saveTheme')
        ->assertHasErrors(['selectedBase']);
});

test('theme page loads current user theme', function () {
    $user = User::factory()->withTheme('rose', 'stone')->create();

    $this->actingAs($user);

    Livewire::test(Theme::class)
        ->assertSet('selectedAccent', 'rose')
        ->assertSet('selectedBase', 'stone');
});

test('unauthenticated users cannot access theme settings', function () {
    $this->get('/settings/theme')->assertRedirect('/login');
});
```

**Step 2: Run the tests to verify they fail**

Run: `php artisan test --compact --filter=ThemeTest`
Expected: FAIL (Theme class and route don't exist yet)

**Step 3: Commit**

```bash
git add tests/Feature/Settings/ThemeTest.php
git commit -m "test: add failing tests for theme settings"
```

---

### Task 5: Create Theme Livewire component

**Files:**
- Create: `app/Livewire/Settings/Theme.php`
- Create: `resources/views/livewire/settings/theme.blade.php`

**Step 1: Create Livewire component**

Run: `php artisan make:livewire Settings/Theme --no-interaction`

Then replace `app/Livewire/Settings/Theme.php`:

```php
<?php

namespace App\Livewire\Settings;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Theme extends Component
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
        return view('livewire.settings.theme', [
            'accents' => config('themes.accents'),
            'bases' => config('themes.bases'),
        ]);
    }
}
```

**Step 2: Create the Blade view**

Use the `fluxui-development` and `tailwindcss-development` skills for this step.

`resources/views/livewire/settings/theme.blade.php`:

```blade
<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading class="sr-only">{{ __('Theme Settings') }}</flux:heading>

    <x-settings.layout :heading="__('Theme')" :subheading="__('Customize the accent and base colors of your application')">
        <div
            class="my-6 w-full space-y-8"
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
        >
            {{-- Accent Color --}}
            <div>
                <flux:heading size="sm">{{ __('Accent Color') }}</flux:heading>
                <flux:subheading size="sm" class="mb-3">{{ __('Choose the primary color for buttons and interactive elements') }}</flux:subheading>

                <div class="flex flex-wrap gap-2">
                    @foreach($accents as $key => $accent)
                        <button
                            type="button"
                            x-on:click="selectAccent('{{ $key }}')"
                            class="size-8 rounded-full border-2 transition-all hover:scale-110"
                            :class="accent === '{{ $key }}' ? 'border-zinc-900 dark:border-white ring-2 ring-offset-2 ring-zinc-900 dark:ring-white' : 'border-transparent'"
                            style="background-color: {{ $accent['swatch'] }}"
                            title="{{ $accent['label'] }}"
                        ></button>
                    @endforeach
                </div>

                <flux:text class="mt-2" variant="subtle">
                    {{ __('Selected:') }}
                    <span x-text="accent ? accents[accent]?.label : '{{ __('Default') }}'"></span>
                </flux:text>
            </div>

            {{-- Base Color --}}
            <div>
                <flux:heading size="sm">{{ __('Base Color') }}</flux:heading>
                <flux:subheading size="sm" class="mb-3">{{ __('Choose the gray tone for text, backgrounds and borders') }}</flux:subheading>

                <div class="flex flex-wrap gap-2">
                    @foreach($bases as $key => $baseColor)
                        <button
                            type="button"
                            x-on:click="selectBase('{{ $key }}')"
                            class="size-8 rounded-full border-2 transition-all hover:scale-110"
                            :class="base === '{{ $key }}' ? 'border-zinc-900 dark:border-white ring-2 ring-offset-2 ring-zinc-900 dark:ring-white' : 'border-transparent'"
                            style="background-color: {{ $baseColor['swatch'] }}"
                            title="{{ $baseColor['label'] }}"
                        ></button>
                    @endforeach
                </div>

                <flux:text class="mt-2" variant="subtle">
                    {{ __('Selected:') }}
                    <span x-text="base ? bases[base]?.label : '{{ __('Default') }}'"></span>
                </flux:text>
            </div>

            {{-- Actions --}}
            <div class="flex items-center gap-4">
                <flux:button variant="primary" wire:click="saveTheme">{{ __('Save') }}</flux:button>
                <flux:button variant="ghost" wire:click="resetTheme">{{ __('Reset to Default') }}</flux:button>

                <x-action-message class="me-3" on="theme-updated">
                    {{ __('Saved.') }}
                </x-action-message>
            </div>
        </div>
    </x-settings.layout>
</section>
```

**Step 3: Commit**

```bash
git add app/Livewire/Settings/Theme.php resources/views/livewire/settings/theme.blade.php
git commit -m "feat: add Theme Livewire component with live preview"
```

---

### Task 6: Add route and navigation

**Files:**
- Modify: `routes/settings.php:16-18` (add theme route)
- Modify: `resources/views/components/settings/layout.blade.php:9` (add navlist item)

**Step 1: Add route**

In `routes/settings.php`, add the import at top:

```php
use App\Livewire\Settings\Theme;
```

Add route inside the `['auth', 'verified']` middleware group (after the appearance route):

```php
Route::livewire('settings/theme', Theme::class)->name('theme.edit');
```

**Step 2: Add navlist item**

In `resources/views/components/settings/layout.blade.php`, add after the Appearance navlist item:

```blade
<flux:navlist.item :href="route('theme.edit')" wire:navigate>{{ __('Theme') }}</flux:navlist.item>
```

**Step 3: Run the tests**

Run: `php artisan test --compact --filter=ThemeTest`
Expected: All 8 tests PASS

**Step 4: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```bash
git add routes/settings.php resources/views/components/settings/layout.blade.php
git commit -m "feat: add theme settings route and navigation"
```

---

### Task 7: Final verification

**Step 1: Run all tests**

Run: `php artisan test --compact`
Expected: All tests pass, no regressions.

**Step 2: Run Pint on all changed files**

Run: `vendor/bin/pint --dirty --format agent`

**Step 3: Manual browser check**

Visit: `{app-url}/settings/theme` (use `get-absolute-url` tool)

Verify:
- Color circles render for accent and base
- Clicking a color changes the accent/foreground instantly
- Clicking Save persists the theme
- Reloading the page keeps the theme
- Reset to Default clears both selections

**Step 4: Final commit if any fixes needed**
