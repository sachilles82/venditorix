# Scenario Form Extraction — Design

**Date:** 2026-02-23
**Status:** Approved

## Problem

The `Benchmarks\Create` Livewire component handles both benchmark configuration AND full scenario CRUD via a flyout modal. This makes the component large (~15 scenario-specific properties, ~10 methods, ~250 lines of Blade for the modal) and couples two distinct concerns.

## Decision

Extract scenario create/edit/copy/delete into a dedicated full-page Livewire component with its own routes. Remove the flyout modal from the benchmark create page.

## Routing

New routes in `routes/benchmarks.php`:

```
GET /benchmarks/scenarios/create              → ScenarioForm (mode: create)
GET /benchmarks/scenarios/{scenario}/edit      → ScenarioForm (mode: edit)
GET /benchmarks/scenarios/{scenario}/copy      → ScenarioForm (mode: copy)
```

After save: `redirect()->route('benchmarks.create', ['scenario' => $id])`
After delete: `redirect()->route('benchmarks.create')`

## New Component: `ScenarioForm`

**Class:** `app/Livewire/Benchmarks/ScenarioForm.php`
**Blade:** `resources/views/livewire/benchmarks/scenario-form.blade.php`

### Properties (extracted from Create.php)

- `scenarioMode` (string: create/edit/copy)
- `editingScenarioId` (?int)
- `scenarioName`, `speechCategory`, `speechType`
- `industryId`, `productId`, `targetAudienceId`
- `formality`, `customerMood`
- `selectedBeliefIds` (array)
- `exampleCount`, `exampleSize`
- Inline-create properties: `newIndustryName`, `newProductName`, `newProductDescription`, `newTargetAudienceName`, `newTargetAudienceRole`, `newTargetAudienceAgeGroup`, `newTargetAudienceDescription`, `newBeliefText`

### Methods (extracted from Create.php)

- `mount(?BenchmarkScenario $scenario, ?string $mode)` — determines mode from route
- `saveScenario()` — validate, save, sync beliefs, redirect
- `deleteScenario()` — delete + redirect
- `loadScenarioIntoForm(int $id)` — populate form from DB
- `resetScenarioForm()` — reset all fields
- `toggleBelief(int $id)` — toggle belief selection
- `toggleSize(string $size)` — toggle size (if needed)
- `createIndustry()`, `createProduct()`, `createTargetAudience()`, `createBelief()` — inline creation

### Computed Properties

- `industries`, `products`, `targetAudiences`
- `generalBeliefs`, `industryBeliefs`, `productBeliefs`

### Blade Layout

- Full-page layout with breadcrumbs: `Benchmarks > Neuer Benchmark > Szenario erstellen/bearbeiten`
- Form content = current flyout content, rendered as regular page layout
- Inline-create modals for Industry/Product/TargetAudience/Belief remain as modals
- Delete confirmation modal remains

## Changes to `Benchmarks\Create`

### Removed

- All scenario form properties (scenarioName, speechCategory, speechType, industryId, productId, etc.)
- All scenario form methods (openCreateScenario, editScenario, copyScenario, saveScenario, deleteScenario, loadScenarioIntoForm, resetScenarioForm)
- Inline-create properties and methods
- toggleBelief()
- Computed properties for beliefs, industries, products, target audiences
- Flyout modal, delete confirmation modal, all inline-create modals from Blade

### Kept

- `scenarioId` — for scenario selection
- `selectedModels`, `selectedSizes` — benchmark configuration
- `startBenchmark()` — start benchmark
- Computed: `scenarios` (for selection list only)
- Computed: `availableProviders`

### Blade Changes

- "Neues Szenario" button → `href` to `/benchmarks/scenarios/create` with `wire:navigate`
- "Bearbeiten" button → `href` to edit route with `wire:navigate`
- "Kopieren" button → `href` to copy route with `wire:navigate`
- `mount()` reads `?scenario=` query parameter and sets `scenarioId`

## Testing

- **New:** `tests/Feature/Livewire/Benchmarks/ScenarioFormTest.php`
  - Create scenario + redirect
  - Edit scenario
  - Copy scenario
  - Delete scenario (non-seeded only)
  - Seeded scenarios cannot be deleted
  - Inline creation (industry, product, target audience, belief)
  - Validation rules
- **Updated:** `tests/Feature/Livewire/Benchmarks/CreateTest.php`
  - Remove scenario CRUD tests
  - Add: scenario selection via query parameter
  - Update: buttons link instead of wire:click
