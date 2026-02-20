# Flux UI Theme System — Design

**Date**: 2026-02-20
**Goal**: Match the Flux UI theme builder (fluxui.dev/themes) exactly, using per-color-tuned CSS variable mappings from Flux's own source.

## Context

The current `config/themes.php` uses a uniform shade pattern (light=600/600/white, dark=500/400/white) for all accent colors. The actual Flux source (`vendor/livewire/flux/stubs/resources/views/flux/accent.blade.php`) uses per-color tuning with different shades, including dark-on-bright foregrounds for warm colors (amber, yellow, lime, orange).

The Flux theme builder also has a "Base" accent option (monochrome) that uses the selected base gray as the accent color.

## Changes

### 1. Config: `config/themes.php`

Update the `accents` array with three groups:

**Special `'base'` key** — sentinel value with `null` light/dark arrays. Alpine resolves this dynamically to the selected base gray's monochrome accent.

**5 gray accents** (slate, gray, zinc, neutral, stone) — monochrome patterns:
- Light: `accent=<gray>-800, content=<gray>-800, foreground=white`
- Dark: `accent=white, content=white, foreground=<gray>-800`

**17 chromatic accents** — exact values from Flux `accent.blade.php`:

| Color | Light accent | Light content | Light fg | Dark accent | Dark content | Dark fg |
|-------|-------------|---------------|----------|-------------|--------------|---------|
| red | red-500 | red-600 | white | red-500 | red-400 | white |
| orange | orange-500 | orange-600 | white | orange-400 | orange-400 | orange-950 |
| amber | amber-400 | amber-600 | amber-950 | amber-400 | amber-400 | amber-950 |
| yellow | yellow-400 | yellow-600 | yellow-950 | yellow-400 | yellow-400 | yellow-950 |
| lime | lime-400 | lime-600 | lime-900 | lime-400 | lime-400 | lime-950 |
| green | green-600 | green-600 | white | green-600 | green-400 | white |
| emerald | emerald-600 | emerald-600 | white | emerald-600 | emerald-400 | white |
| teal | teal-600 | teal-600 | white | teal-600 | teal-400 | white |
| cyan | cyan-600 | cyan-600 | white | cyan-600 | cyan-400 | white |
| sky | sky-600 | sky-600 | white | sky-600 | sky-400 | white |
| blue | blue-500 | blue-600 | white | blue-500 | blue-400 | white |
| indigo | indigo-500 | indigo-600 | white | indigo-500 | indigo-300 | white |
| violet | violet-500 | violet-600 | white | violet-500 | violet-400 | white |
| purple | purple-500 | purple-600 | white | purple-500 | purple-300 | white |
| fuchsia | fuchsia-600 | fuchsia-600 | white | fuchsia-600 | fuchsia-400 | white |
| pink | pink-600 | pink-600 | white | pink-600 | pink-400 | white |
| rose | rose-500 | rose-500 | white | rose-500 | rose-400 | white |

The `bases` array stays the same (slate, gray, zinc, neutral, stone).

### 2. Livewire Components

`Settings\Theme` and `SidebarThemePicker`:
- Add `'base'` to the list of valid `selectedAccent` values in validation
- Pass `grayAccents` (the 5 gray accent definitions) to the view alongside `accents` and `bases`

### 3. Blade / Alpine.js

Both `theme.blade.php` and `sidebar-theme-picker.blade.php`:
- Add `grayAccents` object to Alpine data
- Update `applyPreview()`: when `accent === 'base'`, resolve to `grayAccents[base || 'zinc']`
- Render "Base" as the first accent button (white/black circle matching Flux UI appearance)
- Update `theme-updated` localStorage handler for the `'base'` case

### 4. Theme Injector

`ThemeInjector.php`:
- When `accentKey === 'base'`, resolve to the gray accent matching `baseKey` (default: zinc)
- Generate the correct CSS variables server-side for initial page load

### 5. No Migration Needed

`theme_accent` column already stores nullable strings. `'base'` is just another value.

### 6. Defaults / `app.css`

No changes to `app.css`. The existing neutral-800/white default remains the CSS fallback for when no theme is set (matching the "Base" accent + Neutral base).

## Scope Exclusions

- No "linked/unlinked" toggle between accent and base (Flux builder has this but it adds complexity with little value for user-facing settings)
- No changes to the base color mechanism (zinc remapping already works correctly)
