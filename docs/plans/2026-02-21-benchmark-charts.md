# Benchmark Charts Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Add Flux UI charts to the benchmark index page comparing AI models on cost, speed, quality, and token usage.

**Architecture:** New `Benchmarks\Charts` Livewire component embedded in the index view. Data aggregated from `BenchmarkResult` records, grouped by model. Run filter dropdown switches between "all runs" (AVG) and a specific run.

**Tech Stack:** Livewire 4, Flux UI Pro charts (`flux:chart.*`), Pest 4

---

### Task 1: Create the Charts Livewire Component (Data Layer)

**Files:**
- Create: `app/Livewire/Benchmarks/Charts.php`

**Step 1: Write the failing test**

Create `tests/Feature/Livewire/Benchmarks/ChartsTest.php`:

```php
<?php

use App\Enums\BenchmarkRunStatus;
use App\Livewire\Benchmarks\Charts;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('renders the charts component', function () {
    Livewire::test(Charts::class)->assertOk();
});

it('shows empty state when no completed results exist', function () {
    Livewire::test(Charts::class)
        ->assertSee('Noch keine Ergebnisse');
});

it('lists available runs in the dropdown', function () {
    $run = BenchmarkRun::factory()->completed()->create();

    Livewire::test(Charts::class)
        ->assertSee($run->scenario->name);
});

it('aggregates data across all runs by default', function () {
    $run1 = BenchmarkRun::factory()->completed()->create();
    $run2 = BenchmarkRun::factory()->completed()->create();

    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run1->id,
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-6',
        'total_cost' => 0.010000,
        'duration_ms' => 2000,
        'quality_score' => 4.0,
        'prompt_tokens' => 1000,
        'completion_tokens' => 500,
    ]);

    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run2->id,
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-6',
        'total_cost' => 0.020000,
        'duration_ms' => 4000,
        'quality_score' => 2.0,
        'prompt_tokens' => 2000,
        'completion_tokens' => 1000,
    ]);

    $component = Livewire::test(Charts::class);

    $chartData = $component->get('chartData');

    // Should have one entry for anthropic:claude-sonnet-4-6
    expect($chartData)->toHaveCount(1);
    expect($chartData[0]['model'])->toBe('Claude Sonnet 4.6');
    expect((float) $chartData[0]['cost'])->toBe(0.015); // AVG(0.01, 0.02)
    expect($chartData[0]['duration'])->toBe(3000); // AVG(2000, 4000)
    expect((float) $chartData[0]['quality'])->toBe(3.0); // AVG(4.0, 2.0)
    expect($chartData[0]['prompt_tokens'])->toBe(1500); // AVG(1000, 2000)
    expect($chartData[0]['completion_tokens'])->toBe(750); // AVG(500, 1000)
});

it('filters data to a specific run when selected', function () {
    $run1 = BenchmarkRun::factory()->completed()->create();
    $run2 = BenchmarkRun::factory()->completed()->create();

    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run1->id,
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-6',
        'total_cost' => 0.010000,
    ]);

    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run2->id,
        'ai_provider' => 'openai',
        'ai_model' => 'gpt-5-1',
        'total_cost' => 0.020000,
    ]);

    $component = Livewire::test(Charts::class)
        ->set('selectedRunId', $run1->id);

    $chartData = $component->get('chartData');

    // Should only have the result from run1
    expect($chartData)->toHaveCount(1);
    expect($chartData[0]['model'])->toBe('Claude Sonnet 4.6');
});

it('computes overview data with normalized values', function () {
    $run = BenchmarkRun::factory()->completed()->create();

    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-6',
        'total_cost' => 0.010000,
        'duration_ms' => 2000,
        'quality_score' => 5.0,
    ]);

    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'ai_provider' => 'openai',
        'ai_model' => 'gpt-5-1',
        'total_cost' => 0.020000,
        'duration_ms' => 4000,
        'quality_score' => 2.5,
    ]);

    $component = Livewire::test(Charts::class);

    $overviewData = $component->get('overviewData');

    expect($overviewData)->toHaveCount(2);

    // Quality: 5.0 is max → 100%, 2.5 → 50%
    // Cost: inverted, 0.01 is best → 100%, 0.02 → 50%
    // Duration: inverted, 2000 is best → 100%, 4000 → 50%
    $claude = collect($overviewData)->firstWhere('model', 'Claude Sonnet 4.6');
    $gpt = collect($overviewData)->firstWhere('model', 'GPT-5.1');

    expect($claude['quality_pct'])->toBe(100.0);
    expect($claude['cost_pct'])->toBe(100.0);
    expect($claude['speed_pct'])->toBe(100.0);
    expect($gpt['quality_pct'])->toBe(50.0);
    expect($gpt['cost_pct'])->toBe(50.0);
    expect($gpt['speed_pct'])->toBe(50.0);
});
```

**Step 2: Run tests to verify they fail**

Run: `php.bat artisan test --compact --filter=ChartsTest`
Expected: FAIL — class Charts not found

**Step 3: Create the Livewire component**

Run: `php.bat artisan make:livewire Benchmarks/Charts --no-interaction`

Then replace the generated `app/Livewire/Benchmarks/Charts.php` with:

```php
<?php

namespace App\Livewire\Benchmarks;

use App\Enums\BenchmarkResultStatus;
use App\Enums\BenchmarkRunStatus;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Charts extends Component
{
    public ?int $selectedRunId = null;

    #[Computed]
    public function availableRuns(): Collection
    {
        return BenchmarkRun::with('scenario')
            ->where('status', BenchmarkRunStatus::Completed)
            ->latest()
            ->get();
    }

    /**
     * Aggregated chart data: one record per model with avg metrics.
     *
     * @return array<int, array{model: string, provider: string, cost: float, duration: int, quality: float, prompt_tokens: int, completion_tokens: int}>
     */
    #[Computed]
    public function chartData(): array
    {
        $query = BenchmarkResult::query()
            ->where('status', BenchmarkResultStatus::Completed);

        if ($this->selectedRunId) {
            $query->where('benchmark_run_id', $this->selectedRunId);
        }

        return $query
            ->selectRaw("ai_provider, ai_model")
            ->selectRaw("AVG(total_cost) as cost")
            ->selectRaw("AVG(duration_ms) as duration")
            ->selectRaw("AVG(quality_score) as quality")
            ->selectRaw("AVG(prompt_tokens) as prompt_tokens")
            ->selectRaw("AVG(completion_tokens) as completion_tokens")
            ->groupBy('ai_provider', 'ai_model')
            ->get()
            ->map(fn ($row) => [
                'model' => config("ai.providers.{$row->ai_provider}.models.{$row->ai_model}.label", $row->ai_model),
                'provider' => $row->ai_provider,
                'cost' => round((float) $row->cost, 6),
                'duration' => (int) round((float) $row->duration),
                'quality' => round((float) $row->quality, 1),
                'prompt_tokens' => (int) round((float) $row->prompt_tokens),
                'completion_tokens' => (int) round((float) $row->completion_tokens),
            ])
            ->sortBy('model')
            ->values()
            ->all();
    }

    /**
     * Overview chart data with metrics normalized to 0-100%.
     * Cost and duration are inverted (lower = better = higher %).
     *
     * @return array<int, array{model: string, quality_pct: float, cost_pct: float, speed_pct: float}>
     */
    #[Computed]
    public function overviewData(): array
    {
        $data = $this->chartData;

        if (empty($data)) {
            return [];
        }

        $maxQuality = max(array_column($data, 'quality'));
        $minCost = min(array_column($data, 'cost'));
        $minDuration = min(array_column($data, 'duration'));

        return array_map(function (array $row) use ($maxQuality, $minCost, $minDuration): array {
            return [
                'model' => $row['model'],
                'quality_pct' => $maxQuality > 0
                    ? round($row['quality'] / $maxQuality * 100, 1)
                    : 0.0,
                'cost_pct' => $row['cost'] > 0
                    ? round($minCost / $row['cost'] * 100, 1)
                    : 0.0,
                'speed_pct' => $row['duration'] > 0
                    ? round($minDuration / $row['duration'] * 100, 1)
                    : 0.0,
            ];
        }, $data);
    }

    public function updatedSelectedRunId(): void
    {
        unset($this->chartData, $this->overviewData);
    }

    public function render(): View
    {
        return view('livewire.benchmarks.charts');
    }
}
```

**Step 4: Run tests to verify they pass**

Run: `php.bat artisan test --compact --filter=ChartsTest`
Expected: All 6 tests PASS

**Step 5: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 6: Commit**

```bash
git add app/Livewire/Benchmarks/Charts.php tests/Feature/Livewire/Benchmarks/ChartsTest.php
git commit -m "feat: add BenchmarkCharts Livewire component with data aggregation"
```

---

### Task 2: Create the Charts Blade View

**Files:**
- Create: `resources/views/livewire/benchmarks/charts.blade.php`

**Context:**
- @fluxui-development — Use Flux UI Pro chart components
- @tailwindcss-development — Use Tailwind v4 utilities
- Provider colors: anthropic=violet, openai=green, google=blue, deepseek=amber, mistral=rose
- Flux chart API: `flux:chart` with `wire:model`, `flux:chart.svg`, `flux:chart.bar`, `flux:chart.group`, `flux:chart.stack`, `flux:chart.axis`, `flux:chart.tooltip`, `flux:chart.legend`

**Step 1: Create the view**

Write `resources/views/livewire/benchmarks/charts.blade.php`:

```blade
<div>
    {{-- Section Header + Run Filter --}}
    <div class="flex items-start justify-between gap-4">
        <div>
            <flux:heading size="lg">{{ __('Modell-Vergleich') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Leistungskennzahlen der getesteten KI-Modelle im Überblick.') }}</flux:text>
        </div>
        @if($this->availableRuns->isNotEmpty())
            <flux:select wire:model.live="selectedRunId" class="w-56 shrink-0" size="sm">
                <flux:select.option :value="null">{{ __('Alle Läufe') }}</flux:select.option>
                @foreach($this->availableRuns as $run)
                    <flux:select.option :value="$run->id">
                        {{ $run->scenario->name }} — {{ $run->created_at->format('d.m.Y') }}
                    </flux:select.option>
                @endforeach
            </flux:select>
        @endif
    </div>

    @if(empty($this->chartData))
        {{-- Empty State --}}
        <div class="mt-6 rounded-xl border-2 border-dashed border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-800/50">
            <div class="flex flex-col items-center justify-center px-6 py-12">
                <div class="flex size-14 items-center justify-center rounded-2xl bg-zinc-100 ring-1 ring-zinc-900/5 dark:bg-zinc-800 dark:ring-white/10">
                    <flux:icon.chart-bar class="size-7 text-zinc-400 dark:text-zinc-500" />
                </div>
                <flux:heading size="lg" class="mt-5">{{ __('Noch keine Ergebnisse') }}</flux:heading>
                <flux:text class="mt-2 max-w-sm text-center">{{ __('Führen Sie einen Benchmark durch, um Modell-Vergleiche zu sehen.') }}</flux:text>
            </div>
        </div>
    @else
        {{-- Overview Chart (full width) --}}
        <div class="mt-6">
            <flux:card>
                <flux:heading size="sm" class="mb-4">{{ __('Gesamtbewertung') }}</flux:heading>
                <flux:chart :value="$this->overviewData">
                    <flux:chart.viewport class="aspect-[3/1]">
                        <flux:chart.svg>
                            <flux:chart.group>
                                <flux:chart.bar field="cost_pct" class="text-emerald-500 dark:text-emerald-400" radius="4 0" />
                                <flux:chart.bar field="speed_pct" class="text-sky-500 dark:text-sky-400" radius="4 0" />
                                <flux:chart.bar field="quality_pct" class="text-violet-500 dark:text-violet-400" radius="4 0" />
                            </flux:chart.group>
                            <flux:chart.axis axis="x" field="model" scale="categorical">
                                <flux:chart.axis.tick />
                                <flux:chart.axis.line />
                            </flux:chart.axis>
                            <flux:chart.axis axis="y" tick-suffix="%" tick-start="0" tick-end="100">
                                <flux:chart.axis.grid />
                                <flux:chart.axis.tick />
                            </flux:chart.axis>
                            <flux:chart.cursor type="area" />
                        </flux:chart.svg>
                    </flux:chart.viewport>
                    <div class="flex justify-center gap-6 pt-4">
                        <flux:chart.legend label="{{ __('Kosten') }}">
                            <flux:chart.legend.indicator class="bg-emerald-500" />
                        </flux:chart.legend>
                        <flux:chart.legend label="{{ __('Geschwindigkeit') }}">
                            <flux:chart.legend.indicator class="bg-sky-500" />
                        </flux:chart.legend>
                        <flux:chart.legend label="{{ __('Qualität') }}">
                            <flux:chart.legend.indicator class="bg-violet-500" />
                        </flux:chart.legend>
                    </div>
                </flux:chart>
            </flux:card>
        </div>

        {{-- Detail Charts (2-column grid) --}}
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            {{-- Kosten Chart --}}
            <flux:card>
                <flux:heading size="sm" class="mb-4">{{ __('Kosten (Ø)') }}</flux:heading>
                <flux:chart :value="$this->chartData">
                    <flux:chart.viewport class="aspect-[4/3]">
                        <flux:chart.svg>
                            <flux:chart.bar field="cost" class="text-emerald-500 dark:text-emerald-400" radius="4 0" />
                            <flux:chart.axis axis="x" field="model" scale="categorical">
                                <flux:chart.axis.tick />
                                <flux:chart.axis.line />
                            </flux:chart.axis>
                            <flux:chart.axis axis="y" tick-prefix="€" :format="['maximumFractionDigits' => 4]">
                                <flux:chart.axis.grid />
                                <flux:chart.axis.tick />
                            </flux:chart.axis>
                            <flux:chart.cursor type="area" />
                        </flux:chart.svg>
                    </flux:chart.viewport>
                    <flux:chart.tooltip>
                        <flux:chart.tooltip.heading field="model" />
                        <flux:chart.tooltip.value field="cost" label="{{ __('Kosten') }}" prefix="€" :format="['maximumFractionDigits' => 6]" />
                    </flux:chart.tooltip>
                </flux:chart>
            </flux:card>

            {{-- Geschwindigkeit Chart --}}
            <flux:card>
                <flux:heading size="sm" class="mb-4">{{ __('Geschwindigkeit (Ø)') }}</flux:heading>
                <flux:chart :value="$this->chartData">
                    <flux:chart.viewport class="aspect-[4/3]">
                        <flux:chart.svg>
                            <flux:chart.bar field="duration" class="text-sky-500 dark:text-sky-400" radius="4 0" />
                            <flux:chart.axis axis="x" field="model" scale="categorical">
                                <flux:chart.axis.tick />
                                <flux:chart.axis.line />
                            </flux:chart.axis>
                            <flux:chart.axis axis="y" tick-suffix=" ms" :format="['useGrouping' => true]">
                                <flux:chart.axis.grid />
                                <flux:chart.axis.tick />
                            </flux:chart.axis>
                            <flux:chart.cursor type="area" />
                        </flux:chart.svg>
                    </flux:chart.viewport>
                    <flux:chart.tooltip>
                        <flux:chart.tooltip.heading field="model" />
                        <flux:chart.tooltip.value field="duration" label="{{ __('Dauer') }}" :format="['useGrouping' => true]" />
                    </flux:chart.tooltip>
                </flux:chart>
            </flux:card>

            {{-- Qualität Chart --}}
            <flux:card>
                <flux:heading size="sm" class="mb-4">{{ __('Qualität (Ø)') }}</flux:heading>
                <flux:chart :value="$this->chartData">
                    <flux:chart.viewport class="aspect-[4/3]">
                        <flux:chart.svg>
                            <flux:chart.bar field="quality" class="text-violet-500 dark:text-violet-400" radius="4 0" />
                            <flux:chart.axis axis="x" field="model" scale="categorical">
                                <flux:chart.axis.tick />
                                <flux:chart.axis.line />
                            </flux:chart.axis>
                            <flux:chart.axis axis="y" tick-start="0" tick-end="5">
                                <flux:chart.axis.grid />
                                <flux:chart.axis.tick />
                            </flux:chart.axis>
                            <flux:chart.cursor type="area" />
                        </flux:chart.svg>
                    </flux:chart.viewport>
                    <flux:chart.tooltip>
                        <flux:chart.tooltip.heading field="model" />
                        <flux:chart.tooltip.value field="quality" label="{{ __('Score') }}" :format="['maximumFractionDigits' => 1]" />
                    </flux:chart.tooltip>
                </flux:chart>
            </flux:card>

            {{-- Token-Nutzung Chart (Stacked) --}}
            <flux:card>
                <flux:heading size="sm" class="mb-4">{{ __('Token-Nutzung (Ø)') }}</flux:heading>
                <flux:chart :value="$this->chartData">
                    <flux:chart.viewport class="aspect-[4/3]">
                        <flux:chart.svg>
                            <flux:chart.stack width="65%">
                                <flux:chart.bar field="prompt_tokens" class="text-amber-500 dark:text-amber-400" />
                                <flux:chart.bar field="completion_tokens" class="text-orange-500 dark:text-orange-400" radius="4 0" />
                            </flux:chart.stack>
                            <flux:chart.axis axis="x" field="model" scale="categorical">
                                <flux:chart.axis.tick />
                                <flux:chart.axis.line />
                            </flux:chart.axis>
                            <flux:chart.axis axis="y" :format="['useGrouping' => true, 'notation' => 'compact']">
                                <flux:chart.axis.grid />
                                <flux:chart.axis.tick />
                            </flux:chart.axis>
                            <flux:chart.cursor type="area" />
                        </flux:chart.svg>
                    </flux:chart.viewport>
                    <div class="flex justify-center gap-6 pt-4">
                        <flux:chart.legend label="Prompt">
                            <flux:chart.legend.indicator class="bg-amber-500" />
                        </flux:chart.legend>
                        <flux:chart.legend label="Completion">
                            <flux:chart.legend.indicator class="bg-orange-500" />
                        </flux:chart.legend>
                    </div>
                    <flux:chart.tooltip>
                        <flux:chart.tooltip.heading field="model" />
                        <flux:chart.tooltip.value field="prompt_tokens" label="Prompt" :format="['useGrouping' => true]" />
                        <flux:chart.tooltip.value field="completion_tokens" label="Completion" :format="['useGrouping' => true]" />
                    </flux:chart.tooltip>
                </flux:chart>
            </flux:card>
        </div>
    @endif
</div>
```

**Step 2: Run tests to verify they pass**

Run: `php.bat artisan test --compact --filter=ChartsTest`
Expected: All 6 tests PASS (the `assertSee('Noch keine Ergebnisse')` test now works with the view)

**Step 3: Commit**

```bash
git add resources/views/livewire/benchmarks/charts.blade.php
git commit -m "feat: add benchmark charts blade view with 5 Flux UI charts"
```

---

### Task 3: Embed Charts in the Index View

**Files:**
- Modify: `resources/views/livewire/benchmarks/index.blade.php:22-23`

**Step 1: Write a failing test**

Add to `tests/Feature/Livewire/Benchmarks/IndexTest.php`:

```php
it('embeds the benchmark charts component', function () {
    Livewire::test(Index::class)
        ->assertSeeLivewire(\App\Livewire\Benchmarks\Charts::class);
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter=IndexTest`
Expected: FAIL — Charts component not found in rendered output

**Step 3: Embed charts in index view**

In `resources/views/livewire/benchmarks/index.blade.php`, insert `<livewire:benchmarks.charts />` between the page header and the separator (after line 21, before the `<flux:separator>`):

```blade
    </div>

    {{-- Charts Section --}}
    <div class="mt-8">
        <livewire:benchmarks.charts />
    </div>

    <flux:separator class="my-6" />
```

**Step 4: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter=IndexTest`
Expected: All 3 tests PASS

**Step 5: Run all benchmark tests**

Run: `php.bat artisan test --compact --filter=Benchmarks`
Expected: All tests PASS

**Step 6: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 7: Commit**

```bash
git add resources/views/livewire/benchmarks/index.blade.php tests/Feature/Livewire/Benchmarks/IndexTest.php
git commit -m "feat: embed benchmark charts component in index page"
```

---

### Task 4: Visual QA and Polish

**Step 1: Build frontend assets**

Run: `npm run build`

**Step 2: Open the page in browser**

Use `get-absolute-url` tool to get the URL, then open `/benchmarks` in browser.

**Step 3: Verify visually**

Check:
- Charts render with real data (if any completed benchmarks exist)
- Empty state displays correctly when no data
- Run filter dropdown works
- Dark mode looks correct
- Responsive layout (charts stack on mobile)
- Tooltips appear on hover

**Step 4: Fix any visual issues**

Adjust spacing, colors, or chart props as needed based on visual review.

**Step 5: Run all tests one final time**

Run: `php.bat artisan test --compact --filter=Benchmarks`
Expected: All tests PASS

**Step 6: Final commit (if changes)**

```bash
git add -A
git commit -m "fix: polish benchmark charts layout and styling"
```
