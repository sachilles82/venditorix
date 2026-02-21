# Scenario Filter Fix & Cost Charts — Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Fix the scenarioFilter bug, make the scenario filter affect both benchmark tabs, and add cost visualizations to the scripts index.

**Architecture:** Fix union-type property, lift scenario filter above tabs and pass to Charts child component via reactive prop, add computed properties for cost data on Scripts\Index.

**Tech Stack:** Livewire 4, Flux UI Pro v2, Pest 4

---

### Task 1: Fix scenarioFilter union-type bug

**Files:**
- Modify: `app/Livewire/Benchmarks/Index.php:27`
- Test: `tests/Feature/Livewire/Benchmarks/IndexTest.php`

**Step 1: Write failing test**

Add to `IndexTest.php`:

```php
it('filters by scenario using string value from dropdown', function () {
    $scenario = BenchmarkScenario::factory()->create();
    $run = BenchmarkRun::factory()->for($scenario, 'scenario')->create();

    Livewire::test(Index::class)
        ->set('scenarioFilter', (string) $scenario->id)
        ->assertViewHas('runs', fn ($runs) => $runs->contains($run));
});
```

**Step 2: Run test**

Run: `php.bat artisan test --compact --filter="filters by scenario using string value"`
Expected: PASS (current union type accepts strings too, but documents expected behavior)

**Step 3: Fix the property type**

In `app/Livewire/Benchmarks/Index.php` line 27, change:

```php
// Before:
public int|string $scenarioFilter = '';

// After:
public string $scenarioFilter = '';
```

**Step 4: Run all Index tests**

Run: `php.bat artisan test --compact --filter="IndexTest"`
Expected: All pass.

**Step 5: Run Pint + Commit**

```bash
php.bat vendor/bin/pint --dirty --format agent
git add app/Livewire/Benchmarks/Index.php tests/Feature/Livewire/Benchmarks/IndexTest.php
git commit -m "fix: change scenarioFilter from union type to string"
```

---

### Task 2: Move scenario filter above tabs

**Files:**
- Modify: `resources/views/livewire/benchmarks/index.blade.php`

**Step 1: Move the scenario filter dropdown**

In `index.blade.php`, move the scenario filter `<flux:select>` from inside the "Läufe" tab filters section (currently at lines 66-73) to between the `<flux:tabs>` block and the tab content. Place it right after the closing `</flux:tabs>` tag, inside a wrapper div.

The filter bar should contain only the scenario filter (status and perPage stay in the runs tab):

```blade
{{-- Tabs --}}
<flux:tabs wire:model="tab" class="mt-6">
    <flux:tab name="runs" icon="table-cells">{{ __('Läufe') }}</flux:tab>
    <flux:tab name="charts" icon="chart-bar">{{ __('Charts') }}</flux:tab>
</flux:tabs>

{{-- Global Scenario Filter --}}
<div class="mt-4 flex items-end justify-end">
    <div class="w-52">
        <flux:select wire:model.live="scenarioFilter" size="sm" placeholder="{{ __('Alle Szenarien') }}">
            <flux:select.option value="">{{ __('Alle Szenarien') }}</flux:select.option>
            @foreach($this->scenarios as $scenario)
                <flux:select.option value="{{ $scenario->id }}">{{ $scenario->name }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>
</div>
```

Remove the scenario filter from the runs tab filter bar (keep only status + perPage there).

**Step 2: Run tests**

Run: `php.bat artisan test --compact --filter="IndexTest"`
Expected: All pass.

**Step 3: Commit**

```bash
git add resources/views/livewire/benchmarks/index.blade.php
git commit -m "feat: move scenario filter above tabs for global filtering"
```

---

### Task 3: Pass scenario filter to Charts component

**Files:**
- Modify: `app/Livewire/Benchmarks/Charts.php`
- Modify: `resources/views/livewire/benchmarks/index.blade.php:133`
- Test: `tests/Feature/Livewire/Benchmarks/ChartsTest.php`

**Step 1: Write failing test**

Add to `ChartsTest.php`:

```php
it('filters chart data by scenario', function () {
    $scenarioA = BenchmarkScenario::factory()->create();
    $scenarioB = BenchmarkScenario::factory()->create();

    $runA = BenchmarkRun::factory()->completed()->for($scenarioA, 'scenario')->create();
    BenchmarkResult::factory()->completed()->for($runA, 'run')->create([
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-6',
        'total_cost' => 0.01,
    ]);

    $runB = BenchmarkRun::factory()->completed()->for($scenarioB, 'scenario')->create();
    BenchmarkResult::factory()->completed()->for($runB, 'run')->create([
        'ai_provider' => 'openai',
        'ai_model' => 'gpt-4o',
        'total_cost' => 0.02,
    ]);

    $component = Livewire::test(Charts::class, ['scenarioFilter' => (string) $scenarioA->id]);

    $chartData = $component->get('chartData');
    expect($chartData)->toHaveCount(1);
    expect($chartData[0]['provider'])->toBe('anthropic');
});
```

Add missing imports at top of test file if not present: `BenchmarkScenario`, `BenchmarkResult`.

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="filters chart data by scenario"`
Expected: FAIL (Charts doesn't accept scenarioFilter yet)

**Step 3: Add scenarioFilter property to Charts component**

In `app/Livewire/Benchmarks/Charts.php`, add property and update query:

```php
// Add property (after $selectedRunId):
public string $scenarioFilter = '';

// In buildChartData(), after the selectedRunId filter, add:
if ($this->scenarioFilter) {
    $query->whereHas('run', fn ($q) => $q->where('benchmark_scenario_id', $this->scenarioFilter));
}

// In availableRuns(), add scenario filter:
public function availableRuns(): Collection
{
    return BenchmarkRun::with('scenario')
        ->where('status', BenchmarkRunStatus::Completed)
        ->when($this->scenarioFilter, fn ($query) => $query->where('benchmark_scenario_id', $this->scenarioFilter))
        ->latest()
        ->get();
}
```

The `whereHas('run', ...)` works because `BenchmarkResult` belongs to `BenchmarkRun` via the `run` relationship, and `BenchmarkRun` has `benchmark_scenario_id`.

Also add `updatedScenarioFilter()`:

```php
public function updatedScenarioFilter(): void
{
    $this->selectedRunId = '';
    $this->loadChartData();
}
```

**Step 4: Update view to pass prop**

In `index.blade.php`, change line 133:

```blade
<livewire:benchmarks.charts :scenario-filter="$scenarioFilter" />
```

**Step 5: Run tests**

Run: `php.bat artisan test --compact --filter="ChartsTest"`
Expected: All pass.

**Step 6: Run Pint + Commit**

```bash
php.bat vendor/bin/pint --dirty --format agent
git add app/Livewire/Benchmarks/Charts.php resources/views/livewire/benchmarks/index.blade.php tests/Feature/Livewire/Benchmarks/ChartsTest.php
git commit -m "feat: pass scenario filter to charts component"
```

---

### Task 4: Add cost visualizations to Scripts Index

**Files:**
- Modify: `app/Livewire/Scripts/Index.php`
- Modify: `resources/views/livewire/scripts/index.blade.php`

**Step 1: Add computed properties to Scripts\Index**

In `app/Livewire/Scripts/Index.php`, add two computed properties:

```php
use App\Models\ScriptStage;
use Illuminate\Support\Collection;
use Illuminate\View\View;

#[Computed]
public function totalCost(): float
{
    return (float) ScriptStage::query()
        ->whereHas('script', fn ($q) => $q->where('user_id', Auth::id()))
        ->sum('total_cost');
}

/** @return array<int, array{model: string, cost: float}> */
#[Computed]
public function costPerModel(): array
{
    return ScriptStage::query()
        ->whereHas('script', fn ($q) => $q->where('user_id', Auth::id()))
        ->where('total_cost', '>', 0)
        ->selectRaw('ai_provider, ai_model, SUM(total_cost) as cost')
        ->groupBy('ai_provider', 'ai_model')
        ->get()
        ->map(fn ($row) => [
            'model' => config("ai.providers.{$row->ai_provider}.models.{$row->ai_model}.label", $row->ai_model),
            'cost' => round((float) $row->cost, 4),
        ])
        ->sortByDesc('cost')
        ->values()
        ->all();
}
```

Also add return type hints to existing methods:

```php
public function scripts(): Collection { ... }
public function render(): View { ... }
```

**Step 2: Add cost cards to the view**

In `resources/views/livewire/scripts/index.blade.php`, add the cost cards grid between the separator (line 24) and the `@if($this->scripts->isEmpty())` check (line 26). Only show when scripts exist:

```blade
@if($this->scripts->isNotEmpty())
    <div class="mb-6 grid grid-cols-3 gap-4">
        {{-- Total Cost --}}
        <flux:card>
            <flux:text>{{ __('Gesamtkosten') }}</flux:text>
            <flux:heading size="xl" class="mt-2 tabular-nums">${{ number_format($this->totalCost, 2) }}</flux:heading>
        </flux:card>

        {{-- Cost per Model Chart --}}
        <flux:card class="col-span-2 !p-4">
            <flux:heading size="sm" class="mb-2">{{ __('Kosten pro Modell') }}</flux:heading>
            @if(count($this->costPerModel) > 0)
                <flux:chart wire:model="costPerModel" class="aspect-[3/1]">
                    <flux:chart.svg>
                        <flux:chart.bar field="cost" class="text-emerald-500 dark:text-emerald-400" radius="0" width="85%" />
                        <flux:chart.axis axis="x" field="model" scale="categorical">
                            <flux:chart.axis.tick />
                            <flux:chart.axis.line />
                        </flux:chart.axis>
                        <flux:chart.axis axis="y" tick-prefix="$" :format="['maximumFractionDigits' => 4]">
                            <flux:chart.axis.grid />
                            <flux:chart.axis.tick />
                        </flux:chart.axis>
                    </flux:chart.svg>
                    <flux:chart.tooltip>
                        <flux:chart.tooltip.heading field="model" />
                        <flux:chart.tooltip.value field="cost" label="{{ __('Kosten') }}" prefix="$" :format="['maximumFractionDigits' => 4]" />
                    </flux:chart.tooltip>
                </flux:chart>
            @else
                <flux:text class="mt-2 text-zinc-400">{{ __('Noch keine Kostendaten.') }}</flux:text>
            @endif
        </flux:card>
    </div>
@endif
```

**Step 3: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 4: Commit**

```bash
git add app/Livewire/Scripts/Index.php resources/views/livewire/scripts/index.blade.php
git commit -m "feat: add cost visualizations to scripts index page"
```

---

### Task 5: Final verification

**Step 1: Run all benchmark and script tests**

Run: `php.bat artisan test --compact --filter="Benchmark"`
Run: `php.bat artisan test --compact --filter="Script"`
Expected: All pass.

**Step 2: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`
