# Benchmark Table Optimization Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Reorder benchmark table columns (Szenario | Modelle | Größen | Kosten | Status | Datum) and add a sortable total cost column.

**Architecture:** Add `withSum('results', 'total_cost')` to the existing Eloquent query in the Livewire component, reorder columns in the Blade view, and enable sorting by cost. No migrations or model changes.

**Tech Stack:** Livewire 4, Flux UI Pro, Pest 4

---

### Task 1: Write the Livewire component test

**Files:**
- Create: `tests/Feature/Livewire/Benchmarks/IndexTest.php`

**Step 1: Create the test file**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan make:test --pest Livewire/Benchmarks/IndexTest`

**Step 2: Write failing tests**

Replace the generated test file content with:

```php
<?php

use App\Enums\BenchmarkRunStatus;
use App\Livewire\Benchmarks\Index;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use Livewire\Livewire;

it('displays benchmark runs with total cost', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    BenchmarkResult::factory()->completed()->for($run, 'run')->create(['total_cost' => 0.015000]);
    BenchmarkResult::factory()->completed()->for($run, 'run')->create(['total_cost' => 0.025000]);

    Livewire::test(Index::class)
        ->assertSee('$0.04');
});

it('shows $0.00 when run has no completed results', function () {
    BenchmarkRun::factory()->completed()->create();

    Livewire::test(Index::class)
        ->assertSee('$0.00');
});

it('sorts by total cost ascending', function () {
    $cheapRun = BenchmarkRun::factory()->completed()->create();
    BenchmarkResult::factory()->completed()->for($cheapRun, 'run')->create(['total_cost' => 0.010000]);

    $expensiveRun = BenchmarkRun::factory()->completed()->create();
    BenchmarkResult::factory()->completed()->for($expensiveRun, 'run')->create(['total_cost' => 0.050000]);

    Livewire::test(Index::class)
        ->call('sort', 'results_sum_total_cost')
        ->assertSeeInOrder(['$0.01', '$0.05']);
});

it('sorts by total cost descending', function () {
    $cheapRun = BenchmarkRun::factory()->completed()->create();
    BenchmarkResult::factory()->completed()->for($cheapRun, 'run')->create(['total_cost' => 0.010000]);

    $expensiveRun = BenchmarkRun::factory()->completed()->create();
    BenchmarkResult::factory()->completed()->for($expensiveRun, 'run')->create(['total_cost' => 0.050000]);

    Livewire::test(Index::class)
        ->call('sort', 'results_sum_total_cost')
        ->call('sort', 'results_sum_total_cost')
        ->assertSeeInOrder(['$0.05', '$0.01']);
});

it('displays columns in correct order', function () {
    $run = BenchmarkRun::factory()->completed()->create();
    BenchmarkResult::factory()->completed()->for($run, 'run')->create(['total_cost' => 0.010000]);

    Livewire::test(Index::class)
        ->assertSeeInOrder([
            __('Szenario'),
            __('Modelle'),
            __('Größen'),
            __('Kosten'),
            __('Status'),
            __('Datum'),
        ]);
});
```

**Step 3: Run tests to verify they fail**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter=IndexTest`

Expected: Tests fail because `$0.04` and `Kosten` column are not rendered yet.

**Step 4: Commit**

```bash
git add tests/Feature/Livewire/Benchmarks/IndexTest.php
git commit -m "test: add benchmark index table tests for cost column and column order"
```

---

### Task 2: Add `withSum` to the Livewire component query

**Files:**
- Modify: `app/Livewire/Benchmarks/Index.php:73-90`

**Step 1: Add `withSum` to the query**

In the `runs()` computed property (line 73-90), add `->withSum('results', 'total_cost')` after `->withCount('results')` on line 75:

```php
return BenchmarkRun::query()
    ->with('scenario')
    ->withCount('results')
    ->withSum('results', 'total_cost')
    // ... rest stays the same
```

**Step 2: Run tests**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter=IndexTest`

Expected: Cost display tests may pass now, sort tests still fail.

**Step 3: Commit**

```bash
git add app/Livewire/Benchmarks/Index.php
git commit -m "feat: add withSum for total cost aggregation in benchmark index"
```

---

### Task 3: Reorder columns and add cost column in the Blade view

**Files:**
- Modify: `resources/views/livewire/benchmarks/index.blade.php:64-97`

**Step 1: Reorder table headers (lines 64-70)**

Replace the `<flux:table.columns>` block with:

```blade
<flux:table.columns>
    <flux:table.column sortable :sorted="$sortBy === 'scenario'" :direction="$sortDirection" wire:click="sort('scenario')">{{ __('Szenario') }}</flux:table.column>
    <flux:table.column sortable :sorted="$sortBy === 'results_count'" :direction="$sortDirection" wire:click="sort('results_count')">{{ __('Modelle') }}</flux:table.column>
    <flux:table.column>{{ __('Größen') }}</flux:table.column>
    <flux:table.column sortable :sorted="$sortBy === 'results_sum_total_cost'" :direction="$sortDirection" wire:click="sort('results_sum_total_cost')">{{ __('Kosten') }}</flux:table.column>
    <flux:table.column sortable :sorted="$sortBy === 'status'" :direction="$sortDirection" wire:click="sort('status')">{{ __('Status') }}</flux:table.column>
    <flux:table.column sortable :sorted="$sortBy === 'created_at'" :direction="$sortDirection" wire:click="sort('created_at')">{{ __('Datum') }}</flux:table.column>
</flux:table.columns>
```

**Step 2: Reorder table cells (lines 74-88)**

Replace the `<flux:table.row>` cells with:

```blade
<flux:table.row :key="$run->id" class="cursor-pointer" x-on:click="Livewire.navigate('{{ route('benchmarks.show', $run) }}')">
    <flux:table.cell variant="strong">{{ $run->scenario->name }}</flux:table.cell>
    <flux:table.cell>{{ $run->results_count }}</flux:table.cell>
    <flux:table.cell>
        <div class="flex gap-1">
            @foreach($run->selected_sizes ?? [] as $size)
                <flux:badge color="zinc" size="sm" inset="top bottom">{{ strtoupper(mb_substr($size, 0, 1)) }}</flux:badge>
            @endforeach
        </div>
    </flux:table.cell>
    <flux:table.cell class="whitespace-nowrap">${{ number_format($run->results_sum_total_cost ?? 0, 2) }}</flux:table.cell>
    <flux:table.cell>
        <flux:badge :color="$run->status->color()" size="sm" inset="top bottom">{{ $run->status->label() }}</flux:badge>
    </flux:table.cell>
    <flux:table.cell class="whitespace-nowrap">{{ $run->created_at->format('d.m.Y H:i') }}</flux:table.cell>
</flux:table.row>
```

**Step 3: Update empty state colspan (line 91)**

Change `colspan="5"` to `colspan="6"`.

**Step 4: Run tests**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter=IndexTest`

Expected: All tests pass.

**Step 5: Run Pint**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat vendor/bin/pint --dirty --format agent`

**Step 6: Commit**

```bash
git add resources/views/livewire/benchmarks/index.blade.php
git commit -m "feat: reorder benchmark table columns and add total cost display"
```

---

### Task 4: Final verification

**Step 1: Run all benchmark-related tests**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter=Benchmark`

Expected: All tests pass.

**Step 2: Run Pint on all changed files**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat vendor/bin/pint --dirty --format agent`
