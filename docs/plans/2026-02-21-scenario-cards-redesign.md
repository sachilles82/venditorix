# Scenario Cards Redesign — Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Remove scenario cards from the benchmark index and redesign scenario selection on the create page as Flux radio cards with custom content.

**Architecture:** Two-part change — strip the Index page down to only show recent runs, and replace the Create page's accordion-based radio cards with flat `flux:radio.group variant="cards" :indicator="false"` cards showing badges directly.

**Tech Stack:** Livewire 4, Flux UI Pro v2, Pest 4

---

### Task 1: Update Index tests — remove scenario-related tests

**Files:**
- Modify: `tests/Feature/Livewire/Benchmarks/IndexTest.php`

**Step 1: Update test file**

Remove the three scenario-related tests (`displays benchmark scenarios`, `can delete a non-seeded scenario`, `cannot delete a seeded scenario`). Remove the `BenchmarkScenario` import. Keep `renders the benchmarks index page` and `displays recent benchmark runs`.

```php
<?php

use App\Livewire\Benchmarks\Index;
use App\Models\BenchmarkRun;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('renders the benchmarks index page', function () {
    $this->get(route('benchmarks.index'))->assertOk();
});

it('displays recent benchmark runs', function () {
    $run = BenchmarkRun::factory()->create();

    Livewire::test(Index::class)
        ->assertSee($run->scenario->name);
});
```

**Step 2: Run tests to verify they still pass**

Run: `php.bat artisan test --compact --filter="IndexTest"`
Expected: 2 tests pass.

**Step 3: Commit**

```bash
git add tests/Feature/Livewire/Benchmarks/IndexTest.php
git commit -m "test: remove scenario-related tests from index"
```

---

### Task 2: Strip scenarios from Index component

**Files:**
- Modify: `app/Livewire/Benchmarks/Index.php`
- Modify: `resources/views/livewire/benchmarks/index.blade.php`

**Step 1: Simplify `Index.php`**

Remove `scenarios()` computed property, `deleteScenario()` method, and unused imports (`BenchmarkScenario`, `Collection`).

```php
<?php

namespace App\Livewire\Benchmarks;

use App\Models\BenchmarkRun;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Index extends Component
{
    #[Computed]
    public function recentRuns(): Collection
    {
        return BenchmarkRun::with(['scenario', 'results'])
            ->latest()
            ->limit(20)
            ->get();
    }

    public function render(): View
    {
        return view('livewire.benchmarks.index');
    }
}
```

**Step 2: Remove scenarios section from view**

Remove lines 23–74 (the separator, the "Szenarien" heading block, the empty state, and the scenario cards grid). Also remove the separator after the scenarios section. The view should go directly from the page header to "Letzte Benchmark-Läufe".

The resulting view: Page Header → separator → "Letzte Benchmark-Läufe" heading → runs list/empty state.

**Step 3: Run tests**

Run: `php.bat artisan test --compact --filter="IndexTest"`
Expected: 2 tests pass.

**Step 4: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```bash
git add app/Livewire/Benchmarks/Index.php resources/views/livewire/benchmarks/index.blade.php
git commit -m "feat: remove scenarios section from benchmark index"
```

---

### Task 3: Redesign scenario selection on Create page

**Files:**
- Modify: `resources/views/livewire/benchmarks/create.blade.php` (lines 27–64)

**Step 1: Replace the scenario radio group**

Replace the current `flux:radio.group` block (lines 28–61) with the new flat radio card layout:

```blade
<flux:radio.group wire:model.live="scenarioId" variant="cards" :indicator="false" class="flex-col">
    @foreach($this->scenarios as $scenario)
        <flux:radio :value="$scenario->id">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <flux:heading size="sm">{{ $scenario->name }}</flux:heading>
                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                        <flux:badge size="sm" color="zinc">{{ $scenario->industry->name }}</flux:badge>
                        @if($scenario->product)
                            <flux:badge size="sm" color="zinc">{{ $scenario->product->name }}</flux:badge>
                        @endif
                        <flux:badge size="sm" color="zinc">{{ $scenario->formality->label() }}</flux:badge>
                        <flux:badge size="sm" color="zinc">{{ $scenario->customer_mood->label() }}</flux:badge>
                    </div>
                </div>
                @if($scenarioId == $scenario->id)
                    <flux:badge color="green" size="sm" class="shrink-0">{{ __('Ausgewählt') }}</flux:badge>
                @endif
            </div>
        </flux:radio>
    @endforeach
</flux:radio.group>
```

Keep the `@error('scenarioId')` line after the radio group.

**Step 2: Run Create tests**

Run: `php.bat artisan test --compact --filter="CreateTest"`
Expected: All 4 tests pass (no PHP changes were made).

**Step 3: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 4: Commit**

```bash
git add resources/views/livewire/benchmarks/create.blade.php
git commit -m "feat: redesign scenario selection as flat radio cards with badges"
```

---

### Task 4: Add test for scenario display on Create page

**Files:**
- Modify: `tests/Feature/Livewire/Benchmarks/CreateTest.php`

**Step 1: Add test that scenarios are visible**

Add a test that verifies scenario names and industry badges are rendered in the Create component:

```php
it('displays scenarios with industry badges', function () {
    Livewire::test(Create::class)
        ->assertSee($this->scenario->name)
        ->assertSee($this->scenario->industry->name);
});
```

**Step 2: Run tests**

Run: `php.bat artisan test --compact --filter="CreateTest"`
Expected: All 5 tests pass.

**Step 3: Commit**

```bash
git add tests/Feature/Livewire/Benchmarks/CreateTest.php
git commit -m "test: add scenario display test for create page"
```

---

### Task 5: Final verification

**Step 1: Run full benchmark test suite**

Run: `php.bat artisan test --compact --filter="Benchmark"`
Expected: All benchmark tests pass.

**Step 2: Run Pint on all changed files**

Run: `php.bat vendor/bin/pint --dirty --format agent`
