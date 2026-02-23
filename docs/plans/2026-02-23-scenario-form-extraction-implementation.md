# Scenario Form Extraction — Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Extract scenario create/edit/copy/delete from the `Benchmarks\Create` flyout modal into a dedicated full-page Livewire component with its own routes.

**Architecture:** New `ScenarioForm` full-page Livewire component with 3 routes (create/edit/copy). All scenario form properties, methods, computed properties, and Blade markup move from `Create` to `ScenarioForm`. After save, redirect back to benchmark create with `?scenario={id}` query parameter.

**Tech Stack:** Livewire 4, Flux UI Pro, Pest 4, Laravel 12

**Design doc:** `docs/plans/2026-02-23-scenario-form-extraction-design.md`

---

### Task 1: Add routes for ScenarioForm

**Files:**
- Modify: `routes/benchmarks.php`

**Step 1: Add the three new routes**

Add inside the existing `Route::middleware(['auth', 'verified'])` group, BEFORE the `benchmarks/{benchmarkRun}` route (to avoid route conflicts):

```php
use App\Livewire\Benchmarks\ScenarioForm;

// Add these after benchmarks/create and before benchmarks/{benchmarkRun}:
Route::livewire('benchmarks/scenarios/create', ScenarioForm::class)->name('benchmarks.scenarios.create');
Route::livewire('benchmarks/scenarios/{scenario}/edit', ScenarioForm::class)->name('benchmarks.scenarios.edit');
Route::livewire('benchmarks/scenarios/{scenario}/copy', ScenarioForm::class)->name('benchmarks.scenarios.copy');
```

**Step 2: Commit**

```bash
git add routes/benchmarks.php
git commit -m "feat: add routes for ScenarioForm full-page component"
```

---

### Task 2: Create ScenarioForm Livewire component class

**Files:**
- Create: `app/Livewire/Benchmarks/ScenarioForm.php`
- Reference: `app/Livewire/Benchmarks/Create.php` (copy scenario-related code from here)

**Step 1: Create the component class**

Create `app/Livewire/Benchmarks/ScenarioForm.php` with all scenario-related properties, methods, and computed properties extracted from `Create.php`.

Key differences from the code in `Create.php`:
- `mount(?BenchmarkScenario $scenario = null)` determines mode from the route name:
  - Route `benchmarks.scenarios.create` → mode = `'create'`, reset form
  - Route `benchmarks.scenarios.edit` → mode = `'edit'`, load scenario into form, set `editingScenarioId`
  - Route `benchmarks.scenarios.copy` → mode = `'copy'`, load scenario into form, prepend "Kopie von " to name, `editingScenarioId` = null
- `saveScenario()` ends with `$this->redirect(route('benchmarks.create', ['scenario' => $scenario->id]), navigate: true)` instead of modal close
- `deleteScenario()` ends with `$this->redirect(route('benchmarks.create'), navigate: true)` instead of modal close
- No `openCreateScenario()`, `editScenario()`, `copyScenario()` methods — mount handles mode from route
- `render()` returns `view('livewire.benchmarks.scenario-form')`

Properties to include (copy from `Create.php`):
- `scenarioMode` (string, not nullable — always set in mount)
- `editingScenarioId` (?int)
- `scenarioName`, `speechCategory`, `speechType`
- `industryId`, `productId`, `targetAudienceId`
- `formality`, `customerMood`
- `selectedBeliefIds` (array)
- `exampleCount`, `exampleSize`
- `newIndustryName`, `newProductName`, `newProductDescription`
- `newTargetAudienceName`, `newTargetAudienceRole`, `newTargetAudienceAgeGroup`, `newTargetAudienceDescription`
- `newBeliefText`, `newBeliefScope`

Methods to include (copy from `Create.php`):
- `saveScenario()` — with redirect instead of modal close
- `deleteScenario()` — with redirect instead of modal close
- `updatedSpeechCategory()`, `updatedIndustryId()`, `updatedProductId()`
- `toggleBelief()`
- `createIndustry()`, `createProduct()`, `createTargetAudience()`, `createBelief()`

Computed properties to include (copy from `Create.php`):
- `industries()`, `products()`, `targetAudiences()`
- `generalBeliefs()`, `industryBeliefs()`, `productBeliefs()`

Private helpers:
- `loadScenarioIntoForm(int $id)` — same as `Create.php`

No `resetScenarioForm()` needed — mount handles initial state and the component is a full page (no reuse cycle).

**Step 2: Commit**

```bash
git add app/Livewire/Benchmarks/ScenarioForm.php
git commit -m "feat: create ScenarioForm Livewire component class"
```

---

### Task 3: Create ScenarioForm Blade template

**Files:**
- Create: `resources/views/livewire/benchmarks/scenario-form.blade.php`
- Reference: `resources/views/livewire/benchmarks/create.blade.php` lines 184-445 (flyout + modals)

**Step 1: Create the Blade template**

Structure:
```
<div>
    {{-- Breadcrumbs --}}
    Benchmarks > Neuer Benchmark > [Szenario erstellen | Szenario bearbeiten | Szenario kopieren]

    {{-- Page Header --}}
    Icon + heading based on $scenarioMode

    <flux:separator />

    {{-- Main form (wire:submit="saveScenario") --}}
    <form wire:submit="saveScenario" class="space-y-8">
        ... all form sections from the flyout (lines 200-333 of create.blade.php) ...

        {{-- Footer with delete + save + cancel --}}
    </form>

    {{-- Inline create modals (kept as-is from create.blade.php) --}}
    - create-industry modal
    - create-product modal
    - create-target-audience modal
    - create-belief modal
    - delete-scenario-confirm modal
</div>
```

The form sections are the same content that was inside `<flux:modal name="scenario-form">` in the old template, but now rendered as a regular page layout with:
- Breadcrumbs at top
- Page header with icon (use `flux:icon.document-text` or similar)
- `<flux:separator />` between header and form
- Form sections in `<flux:fieldset>` groups for visual consistency
- Footer: Cancel (link back to benchmarks.create), Delete (if editing non-seeded), Save button
- Cancel button: `<flux:button variant="ghost" :href="route('benchmarks.create')" wire:navigate>Abbrechen</flux:button>`

**Step 2: Commit**

```bash
git add resources/views/livewire/benchmarks/scenario-form.blade.php
git commit -m "feat: create ScenarioForm Blade template as full page"
```

---

### Task 4: Write ScenarioForm tests

**Files:**
- Create: `tests/Feature/Livewire/Benchmarks/ScenarioFormTest.php`

**Step 1: Create the test file with `php artisan make:test --pest Livewire/Benchmarks/ScenarioFormTest`**

**Step 2: Write the tests**

Use the same patterns as `tests/Feature/Livewire/Benchmarks/CreateTest.php`. Key tests:

```php
use App\Livewire\Benchmarks\ScenarioForm;
use App\Models\BenchmarkScenario;
use App\Models\Industry;
use App\Models\Belief;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});
```

Tests to write:
1. `it('renders the create page')` — `GET /benchmarks/scenarios/create` returns 200
2. `it('renders the edit page')` — `GET /benchmarks/scenarios/{id}/edit` returns 200, form populated
3. `it('renders the copy page')` — `GET /benchmarks/scenarios/{id}/copy`, name starts with "Kopie von "
4. `it('creates a scenario and redirects to benchmark create')` — fill form, call saveScenario, assert redirect to `benchmarks.create` with `?scenario=` param, assert DB has new scenario
5. `it('updates an existing scenario')` — mount in edit mode, change name, save, assert DB updated
6. `it('copies a scenario as new record')` — mount in copy mode, save, assert DB has 2 scenarios
7. `it('deletes a non-seeded scenario')` — mount edit, call deleteScenario, assert DB empty, redirect
8. `it('cannot delete a seeded scenario')` — create seeded scenario, mount edit, call deleteScenario, assert DB still has it
9. `it('validates required fields')` — call saveScenario with empty form, assertHasErrors
10. `it('creates an industry inline')` — set newIndustryName, call createIndustry, assert DB + industryId set
11. `it('creates a product inline')` — set industryId + newProductName, call createProduct, assert DB
12. `it('creates a target audience inline')` — fill fields, call createTargetAudience, assert DB
13. `it('creates a belief inline')` — set newBeliefText, call createBelief, assert DB + selectedBeliefIds updated
14. `it('toggles belief selection')` — call toggleBelief, assert added/removed from selectedBeliefIds

**Step 3: Run tests to verify they pass**

```bash
php artisan test --compact --filter=ScenarioFormTest
```

**Step 4: Commit**

```bash
git add tests/Feature/Livewire/Benchmarks/ScenarioFormTest.php
git commit -m "test: add ScenarioForm component tests"
```

---

### Task 5: Slim down Create component (remove scenario form code)

**Files:**
- Modify: `app/Livewire/Benchmarks/Create.php`

**Step 1: Add `mount()` to read query parameter**

```php
public function mount(): void
{
    $scenarioId = request()->integer('scenario');
    if ($scenarioId && BenchmarkScenario::where('id', $scenarioId)->exists()) {
        $this->scenarioId = $scenarioId;
    }
}
```

**Step 2: Remove scenario form properties**

Delete these properties:
- `scenarioMode`, `editingScenarioId`
- `scenarioName`, `speechCategory`, `speechType`
- `industryId`, `productId`, `targetAudienceId`
- `formality`, `customerMood`, `selectedBeliefIds`
- `exampleCount`, `exampleSize`
- `newIndustryName`, `newProductName`, `newProductDescription`
- `newTargetAudienceName`, `newTargetAudienceRole`, `newTargetAudienceAgeGroup`, `newTargetAudienceDescription`
- `newBeliefText`, `newBeliefScope`

**Step 3: Remove scenario form methods**

Delete these methods:
- `openCreateScenario()`, `editScenario()`, `copyScenario()`
- `saveScenario()`, `deleteScenario()`
- `updatedSpeechCategory()`, `updatedIndustryId()`, `updatedProductId()`
- `toggleBelief()`
- `createIndustry()`, `createProduct()`, `createTargetAudience()`, `createBelief()`
- `loadScenarioIntoForm()`, `resetScenarioForm()`

**Step 4: Remove scenario-related computed properties**

Delete these computed properties:
- `industries()`, `products()`, `targetAudiences()`
- `generalBeliefs()`, `industryBeliefs()`, `productBeliefs()`

**Step 5: Clean up unused imports**

Remove imports that are no longer used:
- `BeliefScope`, `CustomerMood`, `Formality`, `SpeechType`
- `Belief`, `BenchmarkScenario` (keep if still used in mount/scenarios), `Industry`, `Product`, `TargetAudience`
- `Illuminate\Validation\Rule`

Keep: `BenchmarkScenario` (used in `scenarios()` computed and `mount()`), and all benchmark-related imports.

**Step 6: Commit**

```bash
git add app/Livewire/Benchmarks/Create.php
git commit -m "refactor: remove scenario form code from Benchmarks\Create"
```

---

### Task 6: Update Create Blade template (remove modals, change buttons to links)

**Files:**
- Modify: `resources/views/livewire/benchmarks/create.blade.php`

**Step 1: Change "Neues Szenario" button (line 29)**

From:
```blade
<flux:button size="sm" variant="primary" icon="plus" wire:click="openCreateScenario">
    {{ __('Neues Szenario') }}
</flux:button>
```

To:
```blade
<flux:button size="sm" variant="primary" icon="plus" :href="route('benchmarks.scenarios.create')" wire:navigate>
    {{ __('Neues Szenario') }}
</flux:button>
```

**Step 2: Change "Bearbeiten" button (line 66-72)**

From:
```blade
<flux:button size="xs" variant="ghost" icon="pencil-square" wire:click.stop="editScenario({{ $scenario->id }})">
    {{ __('Bearbeiten') }}
</flux:button>
```

To:
```blade
<flux:button size="xs" variant="ghost" icon="pencil-square" :href="route('benchmarks.scenarios.edit', $scenario)" wire:navigate>
    {{ __('Bearbeiten') }}
</flux:button>
```

**Step 3: Change "Kopieren" button (line 74-80)**

From:
```blade
<flux:button size="xs" variant="ghost" icon="document-duplicate" wire:click.stop="copyScenario({{ $scenario->id }})">
    {{ __('Kopieren') }}
</flux:button>
```

To:
```blade
<flux:button size="xs" variant="ghost" icon="document-duplicate" :href="route('benchmarks.scenarios.copy', $scenario)" wire:navigate>
    {{ __('Kopieren') }}
</flux:button>
```

**Step 4: Remove all modals (lines 183-445)**

Delete the following modal blocks entirely:
- `<flux:modal name="scenario-form" ...>` (the flyout, lines 184-358)
- `<flux:modal name="delete-scenario-confirm" ...>` (lines 361-376)
- `<flux:modal name="create-industry" ...>` (lines 379-391)
- `<flux:modal name="create-product" ...>` (lines 393-406)
- `<flux:modal name="create-target-audience" ...>` (lines 408-431)
- `<flux:modal name="create-belief" ...>` (lines 433-445)

**Step 5: Commit**

```bash
git add resources/views/livewire/benchmarks/create.blade.php
git commit -m "refactor: replace scenario modal with route links in Create blade"
```

---

### Task 7: Update CreateTest

**Files:**
- Modify: `tests/Feature/Livewire/Benchmarks/CreateTest.php`

**Step 1: Add test for query parameter scenario selection**

```php
it('pre-selects scenario from query parameter', function () {
    Livewire::withQueryParams(['scenario' => $this->scenario->id])
        ->test(Create::class)
        ->assertSet('scenarioId', $this->scenario->id);
});

it('ignores invalid scenario query parameter', function () {
    Livewire::withQueryParams(['scenario' => 99999])
        ->test(Create::class)
        ->assertSet('scenarioId', null);
});
```

**Step 2: Run all benchmark tests**

```bash
php artisan test --compact --filter=Benchmarks
```

**Step 3: Commit**

```bash
git add tests/Feature/Livewire/Benchmarks/CreateTest.php
git commit -m "test: add query parameter scenario selection tests for Create"
```

---

### Task 8: Run Pint and full test suite

**Step 1: Run Pint to fix formatting**

```bash
vendor/bin/pint --dirty --format agent
```

**Step 2: Run full test suite**

```bash
php artisan test --compact
```

**Step 3: Fix any failures, then commit**

```bash
git add -A
git commit -m "chore: lint and verify scenario form extraction"
```
