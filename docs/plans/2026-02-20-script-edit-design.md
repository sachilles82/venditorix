# Script Edit Feature Design

## Summary

Add the ability to edit an existing Script's metadata after creation. A new Livewire component `Edit` with its own route (`scripts/{script}/edit`) allows users to modify all fields except the Leitfaden-Typ (which is fixed after creation). When AI-relevant fields change, the user is prompted whether to regenerate existing stages.

## Requirements

- All Create-form fields are editable except `speechType` / `speechCategory` (read-only after creation)
- Separate route: `GET scripts/{script}/edit` -> `App\Livewire\Scripts\Edit`
- After saving, if AI-relevant fields changed (industry, product, targetAudience, beliefs, formality, customerMood), show a modal asking whether to regenerate stages
- Accessible from Show page (header button) and Index page (dropdown menu on cards)

## Architecture

### Approach: Dedicated Edit Component (Ansatz A)

A standalone `Edit.php` Livewire component, parallel to `Create.php`. Some code duplication (computed properties for dropdowns, inline-create methods) is accepted for clean separation.

### Route

```php
Route::livewire('scripts/{script}/edit', Edit::class)->name('scripts.edit');
```

### Component: `app/Livewire/Scripts/Edit.php`

**Properties** (same as Create, pre-filled from Script):
- `Script $script`
- `string $name`, `string $speechCategory` (read-only), `?string $speechType` (read-only)
- `?int $industryId`, `?int $productId`, `?int $targetAudienceId`
- `string $formality`, `string $customerMood`
- `array $selectedBeliefIds`
- `int $exampleCount`, `string $exampleSize`
- `bool $showRegenerateModal = false`

**mount(Script $script):**
- Authorization: `abort_unless($script->user_id === Auth::id(), 403)`
- Load relations, populate all properties from `$script`

**Computed Properties** (same as Create):
- `industries()`, `products()`, `targetAudiences()`
- `generalBeliefs()`, `industryBeliefs()`, `productBeliefs()`

**Methods:**
- `updatedIndustryId()`, `updatedProductId()`, `updatedSpeechCategory()` — same cascade logic as Create
- `toggleBelief()`, `createBelief()`, `createIndustry()`, `createProduct()`, `createTargetAudience()` — same as Create
- `update()` — validates, saves changes, detects AI-relevant field changes, opens modal or redirects
- `regenerateAndRedirect()` — dispatches regeneration jobs for existing stages, redirects to Show
- `skipRegenerateAndRedirect()` — closes modal, redirects to Show

**AI-relevant change detection:**
Track original values in `mount()` (e.g., `$this->originalIndustryId`, `$this->originalBeliefIds`, etc.) and compare in `update()`.

### View: `resources/views/livewire/scripts/edit.blade.php`

Based on `create.blade.php` with differences:
- Breadcrumbs: `Meine Scripts > [Script-Name] > Bearbeiten`
- Header: "Script bearbeiten", icon `pencil-square`
- Section 2 (Leitfaden): Read-only display as info callout
- Actions: "Abbrechen" -> Show page, "Aenderungen speichern" instead of "Script generieren"
- Additional modal for regeneration prompt

### Navigation Changes

**Show page** (`show.blade.php`):
- Add "Bearbeiten" button in the header area next to the script name

**Index page** (`index.blade.php`):
- Add a dropdown menu (three dots) on each script card with "Bearbeiten" and "Anzeigen" options

## Testing

Feature test: `tests/Feature/Livewire/Scripts/EditTest.php`

- Authorization: Cannot edit another user's script (403)
- Mount: Properties are correctly pre-filled from the script
- Update: Changes are persisted correctly
- Beliefs sync: Beliefs are correctly updated via sync
- Validation: Required fields are validated
- SpeechType immutability: speechType stays unchanged regardless of input
- Regeneration detection: AI-relevant field changes trigger the modal
- Inline create: New industry/product/targetAudience/belief can be created inline
