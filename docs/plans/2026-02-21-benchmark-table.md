# Benchmark Index Table Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Replace the card-based benchmark run list with a Flux UI Pro table featuring sortable columns, filters, and configurable pagination.

**Architecture:** Livewire `Index` component gains filter/sort properties, a paginated `runs()` computed query, and a `sort()` method. The Blade view replaces the card loop with `flux:table` components and a filter bar above. Empty state is preserved for zero total runs.

**Tech Stack:** Livewire 4, Flux UI Pro `flux:table`, Tailwind CSS v4

---

### Task 1: Livewire Component — Add filter/sort/pagination properties and query

**Files:**
- Modify: `app/Livewire/Benchmarks/Index.php`

**Step 1: Write the failing test — filter by status**

Add to `tests/Feature/Livewire/Benchmarks/IndexTest.php`:

```php
it('filters benchmark runs by status', function () {
    $completed = BenchmarkRun::factory()->completed()->create();
    $pending = BenchmarkRun::factory()->create(); // default: pending

    Livewire::test(Index::class)
        ->set('statusFilter', 'completed')
        ->assertSee($completed->scenario->name)
        ->assertDontSee($pending->scenario->name);
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="filters benchmark runs by status"`
Expected: FAIL — property `statusFilter` does not exist

**Step 3: Write the failing test — search by scenario name**

Add to `tests/Feature/Livewire/Benchmarks/IndexTest.php`:

```php
it('searches benchmark runs by scenario name', function () {
    $matching = BenchmarkRun::factory()
        ->for(BenchmarkScenario::factory()->state(['name' => 'Autohaus Premium']), 'scenario')
        ->create();
    $other = BenchmarkRun::factory()
        ->for(BenchmarkScenario::factory()->state(['name' => 'Restaurant Standard']), 'scenario')
        ->create();

    Livewire::test(Index::class)
        ->set('search', 'Autohaus')
        ->assertSee('Autohaus Premium')
        ->assertDontSee('Restaurant Standard');
});
```

**Step 4: Write the failing test — sort by column**

```php
it('sorts benchmark runs by created_at ascending', function () {
    $old = BenchmarkRun::factory()->create(['created_at' => now()->subDays(2)]);
    $new = BenchmarkRun::factory()->create(['created_at' => now()]);

    Livewire::test(Index::class)
        ->call('sort', 'created_at') // default desc, first call toggles to asc
        ->assertSeeInOrder([$old->scenario->name, $new->scenario->name]);
});
```

**Step 5: Write the failing test — pagination per page**

```php
it('paginates benchmark runs with configurable per page', function () {
    BenchmarkRun::factory()->count(15)->create();

    Livewire::test(Index::class)
        ->set('perPage', 10)
        ->assertViewHas('runs', fn ($runs) => $runs->count() === 10 && $runs->total() === 15);
});
```

**Step 6: Write the failing test — filter by scenario**

```php
it('filters benchmark runs by scenario', function () {
    $scenarioA = BenchmarkScenario::factory()->create(['name' => 'Szenario A']);
    $scenarioB = BenchmarkScenario::factory()->create(['name' => 'Szenario B']);
    $runA = BenchmarkRun::factory()->for($scenarioA, 'scenario')->create();
    $runB = BenchmarkRun::factory()->for($scenarioB, 'scenario')->create();

    Livewire::test(Index::class)
        ->set('scenarioFilter', $scenarioA->id)
        ->assertSee('Szenario A')
        ->assertDontSee('Szenario B');
});
```

**Step 7: Implement the Livewire component**

Replace `app/Livewire/Benchmarks/Index.php` with:

```php
<?php

namespace App\Livewire\Benchmarks;

use App\Enums\BenchmarkRunStatus;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $statusFilter = '';

    #[Url]
    public int|string $scenarioFilter = '';

    #[Url]
    public int $perPage = 10;

    public string $sortBy = 'created_at';

    public string $sortDirection = 'desc';

    public function sort(string $column): void
    {
        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedScenarioFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function runs(): LengthAwarePaginator
    {
        return BenchmarkRun::query()
            ->with('scenario')
            ->withCount('results')
            ->when($this->search, fn ($query) => $query->whereHas(
                'scenario',
                fn ($q) => $q->where('name', 'like', '%' . $this->search . '%')
            ))
            ->when($this->statusFilter, fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->scenarioFilter, fn ($query) => $query->where('benchmark_scenario_id', $this->scenarioFilter))
            ->tap(fn ($query) => $this->sortBy === 'scenario'
                ? $query->orderBy(
                    BenchmarkScenario::select('name')
                        ->whereColumn('benchmark_scenarios.id', 'benchmark_runs.benchmark_scenario_id'),
                    $this->sortDirection
                )
                : $query->orderBy($this->sortBy, $this->sortDirection)
            )
            ->paginate($this->perPage);
    }

    #[Computed]
    public function scenarios(): Collection
    {
        return BenchmarkScenario::query()
            ->whereHas('runs')
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    #[Computed]
    public function totalRunsExist(): bool
    {
        return BenchmarkRun::exists();
    }

    public function render(): View
    {
        return view('livewire.benchmarks.index', [
            'runs' => $this->runs,
        ]);
    }
}
```

**Step 8: Run all tests to verify they pass**

Run: `php.bat artisan test --compact --filter="IndexTest"`
Expected: All tests PASS

**Step 9: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 10: Commit**

```bash
git add app/Livewire/Benchmarks/Index.php tests/Feature/Livewire/Benchmarks/IndexTest.php
git commit -m "feat: add filter, sort, and pagination to benchmark index component"
```

---

### Task 2: Blade View — Replace cards with Flux table and filter bar

**Files:**
- Modify: `resources/views/livewire/benchmarks/index.blade.php`

**Step 1: Write the failing test — table renders with columns**

Add to `tests/Feature/Livewire/Benchmarks/IndexTest.php`:

```php
it('renders the benchmark table with correct columns', function () {
    BenchmarkRun::factory()->completed()->create();

    Livewire::test(Index::class)
        ->assertSee(__('Status'))
        ->assertSee(__('Szenario'))
        ->assertSee(__('Modelle'))
        ->assertSee(__('Größen'))
        ->assertSee(__('Datum'));
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="renders the benchmark table with correct columns"`
Expected: FAIL — column headers not found in current card-based view

**Step 3: Replace the Blade view**

Replace the entire content of `resources/views/livewire/benchmarks/index.blade.php`:

```blade
<div>
    {{-- Page Header --}}
    <div class="flex items-start justify-between gap-4">
        <div class="flex items-start gap-4">
            <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-zinc-900 dark:bg-zinc-100">
                <flux:icon.beaker class="size-6 text-white dark:text-zinc-900" />
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-3">
                    <flux:heading size="xl">{{ __('AI Benchmarks') }}</flux:heading>
                    @if($runs->total() > 0)
                        <flux:badge color="zinc" size="sm">{{ $runs->total() }} {{ __('Läufe') }}</flux:badge>
                    @endif
                </div>
                <flux:text class="mt-1">{{ __('Vergleichen Sie KI-Modelle anhand vordefinierter Verkaufsszenarien.') }}</flux:text>
            </div>
        </div>
        <flux:button variant="primary" :href="route('benchmarks.create')" wire:navigate icon="play" class="shrink-0">
            {{ __('Benchmark starten') }}
        </flux:button>
    </div>

    <flux:separator class="my-6" />

    @if($this->totalRunsExist)
        {{-- Filters --}}
        <div class="mb-4 flex flex-wrap items-end gap-3">
            <div class="min-w-48 flex-1">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="{{ __('Szenario suchen...') }}" icon="magnifying-glass" size="sm" />
            </div>
            <div class="w-44">
                <flux:select wire:model.live="statusFilter" size="sm" placeholder="{{ __('Alle Status') }}">
                    <flux:select.option value="">{{ __('Alle Status') }}</flux:select.option>
                    @foreach(\App\Enums\BenchmarkRunStatus::cases() as $status)
                        <flux:select.option value="{{ $status->value }}">{{ $status->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="w-52">
                <flux:select wire:model.live="scenarioFilter" size="sm" placeholder="{{ __('Alle Szenarien') }}">
                    <flux:select.option value="">{{ __('Alle Szenarien') }}</flux:select.option>
                    @foreach($this->scenarios as $scenario)
                        <flux:select.option value="{{ $scenario->id }}">{{ $scenario->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="w-28">
                <flux:select wire:model.live="perPage" size="sm">
                    <flux:select.option value="10">10</flux:select.option>
                    <flux:select.option value="20">20</flux:select.option>
                    <flux:select.option value="50">50</flux:select.option>
                </flux:select>
            </div>
        </div>

        {{-- Table --}}
        <flux:table :paginate="$runs">
            <flux:table.columns>
                <flux:table.column sortable :sorted="$sortBy === 'status'" :direction="$sortDirection" wire:click="sort('status')">{{ __('Status') }}</flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'scenario'" :direction="$sortDirection" wire:click="sort('scenario')">{{ __('Szenario') }}</flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'results_count'" :direction="$sortDirection" wire:click="sort('results_count')">{{ __('Modelle') }}</flux:table.column>
                <flux:table.column>{{ __('Größen') }}</flux:table.column>
                <flux:table.column sortable :sorted="$sortBy === 'created_at'" :direction="$sortDirection" wire:click="sort('created_at')">{{ __('Datum') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse($runs as $run)
                    <flux:table.row :key="$run->id" class="cursor-pointer" wire:click="$dispatch('navigate', { url: '{{ route('benchmarks.show', $run) }}' })">
                        <flux:table.cell>
                            <flux:badge :color="$run->status->color()" size="sm" inset="top bottom">{{ $run->status->label() }}</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell variant="strong">{{ $run->scenario->name }}</flux:table.cell>
                        <flux:table.cell>{{ $run->results_count }}</flux:table.cell>
                        <flux:table.cell>
                            <div class="flex gap-1">
                                @foreach($run->selected_sizes ?? [] as $size)
                                    <flux:badge color="zinc" size="sm" inset="top bottom">{{ strtoupper(mb_substr($size, 0, 1)) }}</flux:badge>
                                @endforeach
                            </div>
                        </flux:table.cell>
                        <flux:table.cell class="whitespace-nowrap">{{ $run->created_at->format('d.m.Y H:i') }}</flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="5" class="text-center">
                            <flux:text>{{ __('Keine Benchmark-Läufe gefunden.') }}</flux:text>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    @else
        {{-- Empty State --}}
        <div class="rounded-xl border-2 border-dashed border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-800/50">
            <div class="flex flex-col items-center justify-center px-6 py-16">
                <div class="flex size-14 items-center justify-center rounded-2xl bg-zinc-100 ring-1 ring-zinc-900/5 dark:bg-zinc-800 dark:ring-white/10">
                    <flux:icon.chart-bar class="size-7 text-zinc-400 dark:text-zinc-500" />
                </div>
                <flux:heading size="lg" class="mt-5">{{ __('Noch keine Benchmarks ausgeführt') }}</flux:heading>
                <flux:text class="mt-2 max-w-sm text-center">{{ __('Starten Sie Ihren ersten Benchmark, um KI-Modelle zu vergleichen.') }}</flux:text>
                <flux:button variant="primary" :href="route('benchmarks.create')" wire:navigate class="mt-8" icon="play">
                    {{ __('Ersten Benchmark starten') }}
                </flux:button>
            </div>
        </div>
    @endif
</div>
```

**Step 4: Run all tests**

Run: `php.bat artisan test --compact --filter="IndexTest"`
Expected: All tests PASS

**Step 5: Commit**

```bash
git add resources/views/livewire/benchmarks/index.blade.php
git commit -m "feat: replace benchmark cards with Flux table, filters and pagination"
```

---

### Task 3: Row click navigation

**Files:**
- Modify: `resources/views/livewire/benchmarks/index.blade.php` (if `wire:click` dispatch approach doesn't work with Livewire navigate)

The table row uses `wire:click="$dispatch('navigate', ...)"` which relies on Livewire's navigate feature. If this doesn't work, an alternative is using Alpine.js:

```blade
<flux:table.row :key="$run->id" class="cursor-pointer" x-on:click="Livewire.navigate('{{ route('benchmarks.show', $run) }}')">
```

**Step 1: Write the test**

```php
it('navigates to benchmark detail when clicking a run row', function () {
    $run = BenchmarkRun::factory()->completed()->create();

    Livewire::test(Index::class)
        ->assertSeeHtml(route('benchmarks.show', $run));
});
```

**Step 2: Run test, verify the route is in the rendered HTML**

Run: `php.bat artisan test --compact --filter="navigates to benchmark detail"`
Expected: PASS (the route URL is embedded in the row's click handler)

**Step 3: Commit**

```bash
git add tests/Feature/Livewire/Benchmarks/IndexTest.php
git commit -m "test: add row navigation test for benchmark table"
```

---

### Task 4: Update existing test for new `$runs` variable

**Files:**
- Modify: `tests/Feature/Livewire/Benchmarks/IndexTest.php`

**Step 1: Update the existing `displays recent benchmark runs` test**

The original test uses `$this->recentRuns` which no longer exists. The test should still pass because `assertSee` checks rendered output, not variable names. But the `viewHas` tests reference `runs` now.

Verify: `php.bat artisan test --compact --filter="IndexTest"`

If the existing test `displays recent benchmark runs` still passes, no changes needed.

**Step 2: Add import for BenchmarkScenario at top of test file**

```php
use App\Models\BenchmarkScenario;
```

**Step 3: Run full test suite**

Run: `php.bat artisan test --compact --filter="IndexTest"`
Expected: All tests PASS

**Step 4: Run Pint on all changed files**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```bash
git add tests/Feature/Livewire/Benchmarks/IndexTest.php
git commit -m "test: update benchmark index tests for table redesign"
```
