# Sidebar Quick Theme & Appearance Design

## Goal

Add quick-access controls for Light/Dark mode and Theme color selection directly in the sidebar, eliminating the need to navigate to Settings for these common actions.

## Approach: Pure Blade + Alpine.js + New Livewire Component

### Sidebar Layout (Desktop)

Between the `<flux:spacer />` and the bottom utility nav, add a new section:

1. **Appearance Toggle** - Icon-only segmented radio group using `$flux.appearance` (pure Alpine.js, no server round-trip)
2. **Theme Button** - A `flux:sidebar.item` with `icon="swatch"` that triggers a `flux:modal`

### Mobile Layout

In the mobile header dropdown, between user info and Settings:

1. **Appearance Toggle** - Same icon-only segmented radio
2. **Theme Button** - `flux:menu.item` triggering the same modal

### Theme Modal

A `flux:modal name="theme-picker"` placed at layout level (works for both desktop and mobile):

- Contains `@livewire('sidebar-theme-picker')`
- Accent Color section with circle swatches (same UI as settings)
- Base Color section with pill buttons (same UI as settings)
- Save button persists to DB, dispatches `theme-updated`, closes modal
- Reset button clears to defaults

### New Livewire Component: `SidebarThemePicker`

- Extracts save/reset logic from existing `Theme` component
- Same validation rules, same DB columns (`theme_accent`, `theme_base`)
- Shares `config('themes')` data
- Independent from the settings `Theme` component (no changes to it)

### Data Flow

1. User clicks "Theme" sidebar item → opens modal
2. Color selection uses Alpine.js `applyPreview()` for instant preview
3. Save → Livewire persists to DB → dispatches `theme-updated` → localStorage updated → modal closes
4. Reset → clears to defaults → persists → dispatches event

## Files

| File | Change |
|---|---|
| `app/Livewire/SidebarThemePicker.php` | New - save/reset theme logic |
| `resources/views/livewire/sidebar-theme-picker.blade.php` | New - accent + base pickers for modal |
| `resources/views/layouts/app/sidebar.blade.php` | Add toggle, theme button, modal, mobile equivalents |
| `tests/Feature/Livewire/SidebarThemePickerTest.php` | New - feature tests |

No changes to existing `Theme` settings component.
