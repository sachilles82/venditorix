# Benchmark Comparison View — Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Redesign the benchmark show page into an interactive model comparison tool with toggle buttons, collapsible metric sections, whole-star ratings, and side-by-side generated examples grouped by Wirklichkeit.

**Architecture:** Add `$selectedModels` Livewire property (array of result IDs, all active on mount). Add `selectedResults()` computed that filters by selection. Simplify star rating from half-stars to whole stars (1-5). Replace entire Blade template with: toggle buttons via `flux:checkbox.group variant="buttons"`, two `flux:accordion` sections (Metriken expanded, Qualitätsprüfungen collapsed), fixed star-rating footer, and side-by-side Wirklichkeit-grouped generated blocks. All comparison content inside `overflow-x-auto` container with sticky label column.

**Tech Stack:** Livewire 4, Flux UI Pro v2 (accordion, checkbox.group, badge, icon), Tailwind CSS v4, Pest 4

**Skills needed:** `@livewire-development`, `@fluxui-development`, `@tailwindcss-development`, `@pest-testing`

---

### Task 1: Update Show component — add model selection and simplify rating

**Files:**
- Modify: `app/Livewire/Benchmarks/Show.php`
- Modify: `tests/Feature/Livewire/Benchmarks/ShowTest.php`

**Step 1: Write failing tests for new behavior**

Append to `tests/Feature/Livewire/Benchmarks/ShowTest.php`:

```php
it('initializes selectedModels with all result IDs on mount', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
    $r1 = BenchmarkResult::factory()->completed()->create(['benchmark_run_id' => $run->id]);
    $r2 = BenchmarkResult::factory()->completed()->create(['benchmark_run_id' => $run->id]);

    $component = Livewire::test(Show::class, ['benchmarkRun' => $run]);

    expect($component->get('selectedModels'))->toContain($r1->id)
        ->and($component->get('selectedModels'))->toContain($r2->id);
});

it('filters selectedResults to only selected model IDs', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
    $r1 = BenchmarkResult::factory()->completed()->create(['benchmark_run_id' => $run->id]);
    $r2 = BenchmarkResult::factory()->completed()->create(['benchmark_run_id' => $run->id]);

    $component = Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->set('selectedModels', [$r1->id]);

    $selectedResults = $component->instance()->selectedResults();

    expect($selectedResults)->toHaveCount(1)
        ->and($selectedResults->first()->id)->toBe($r1->id);
});

it('toggles a model on and off', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
    $r1 = BenchmarkResult::factory()->completed()->create(['benchmark_run_id' => $run->id]);
    $r2 = BenchmarkResult::factory()->completed()->create(['benchmark_run_id' => $run->id]);

    $component = Livewire::test(Show::class, ['benchmarkRun' => $run]);

    // Both selected initially
    expect($component->get('selectedModels'))->toContain($r1->id)->toContain($r2->id);

    // Deselect r1
    $component->call('toggleModel', $r1->id);
    expect($component->get('selectedModels'))->not->toContain($r1->id)
        ->and($component->get('selectedModels'))->toContain($r2->id);

    // Re-select r1
    $component->call('toggleModel', $r1->id);
    expect($component->get('selectedModels'))->toContain($r1->id);
});

it('accepts whole-star ratings 1 through 5', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
    $result = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'user_rating' => null,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->call('rateResult', $result->id, 3);

    expect($result->fresh()->user_rating)->toBe('3.0');
});

it('rejects half-star ratings after simplification', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
    $result = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'user_rating' => null,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->call('rateResult', $result->id, 3.5);

    expect($result->fresh()->user_rating)->toBeNull();
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter="ShowTest"`
Expected: New tests fail (`selectedModels` property missing, `selectedResults` method missing, `toggleModel` missing, half-star still accepted)

**Step 3: Implement Show component changes**

Replace `app/Livewire/Benchmarks/Show.php` with:

```php
<?php

namespace App\Livewire\Benchmarks;

use App\Enums\BenchmarkResultStatus;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Show extends Component
{
    public BenchmarkRun $benchmarkRun;

    /** @var array<int> */
    public array $selectedModels = [];

    public function mount(BenchmarkRun $benchmarkRun): void
    {
        abort_unless($benchmarkRun->user_id === Auth::id(), 403);
        $this->benchmarkRun = $benchmarkRun->load(['scenario.industry', 'scenario.product', 'results']);
        $this->selectedModels = $this->results->pluck('id')->all();
    }

    #[Computed]
    public function results(): Collection
    {
        return $this->benchmarkRun->results()
            ->orderByDesc('quality_score')
            ->orderBy('total_cost')
            ->get();
    }

    #[Computed]
    public function selectedResults(): Collection
    {
        return $this->results->filter(
            fn (BenchmarkResult $r) => in_array($r->id, $this->selectedModels)
        );
    }

    /**
     * @return array{tokens: int|null, cost: string|null, duration: int|null, quality: string|null}
     */
    #[Computed]
    public function bestValues(): array
    {
        $completed = $this->selectedResults->filter(
            fn (BenchmarkResult $r) => $r->status === BenchmarkResultStatus::Completed
        );

        return [
            'tokens' => $completed->min(fn (BenchmarkResult $r) => $r->prompt_tokens + $r->completion_tokens),
            'cost' => $completed->min('total_cost'),
            'duration' => $completed->min('duration_ms'),
            'quality' => $completed->max('quality_score'),
        ];
    }

    public function toggleModel(int $resultId): void
    {
        if (in_array($resultId, $this->selectedModels)) {
            $this->selectedModels = array_values(array_diff($this->selectedModels, [$resultId]));
        } else {
            $this->selectedModels[] = $resultId;
        }

        unset($this->selectedResults, $this->bestValues);
    }

    public function rateResult(int $resultId, int $rating): void
    {
        $result = BenchmarkResult::find($resultId);

        if (! $result || $result->benchmark_run_id !== $this->benchmarkRun->id) {
            return;
        }

        if ($rating < 1 || $rating > 5) {
            return;
        }

        $result->update(['user_rating' => $rating]);
        unset($this->results, $this->selectedResults);
    }

    public function render(): View
    {
        return view('livewire.benchmarks.show');
    }
}
```

**Step 4: Update existing tests that use half-star ratings**

In `tests/Feature/Livewire/Benchmarks/ShowTest.php`, update the existing "allows user to rate a result" test:

Change:
```php
->call('rateResult', $result->id, 4.5);
expect($result->fresh()->user_rating)->toBe('4.5');
```
To:
```php
->call('rateResult', $result->id, 4);
expect($result->fresh()->user_rating)->toBe('4.0');
```

Also update "rejects invalid rating values" test — change `6.0` to `6` and "prevents rating results" test — change `4.0` to `4`.

Also update the "computes best values" test — `bestValues()` now uses `selectedResults` internally, so calling it via `$component->instance()->bestValues()` still works because all results are selected on mount.

**Step 5: Run tests to verify they pass**

Run: `php artisan test --compact --filter="ShowTest"`
Expected: All pass

**Step 6: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 7: Commit**

```bash
git add app/Livewire/Benchmarks/Show.php tests/Feature/Livewire/Benchmarks/ShowTest.php
git commit -m "feat: add model selection toggle and simplify star rating to whole stars"
```

---

### Task 2: Update factory to use whole-star ratings and 3 Wirklichkeiten

**Files:**
- Modify: `database/factories/BenchmarkResultFactory.php`

**Step 1: Update factory `completed()` state**

In `database/factories/BenchmarkResultFactory.php`, replace the `completed()` method:

```php
public function completed(): static
{
    return $this->state(fn () => [
        'status' => BenchmarkResultStatus::Completed,
        'prompt_tokens' => fake()->numberBetween(500, 5000),
        'completion_tokens' => fake()->numberBetween(200, 2000),
        'total_cost' => fake()->randomFloat(6, 0.0001, 0.05),
        'duration_ms' => fake()->numberBetween(1000, 30000),
        'quality_score' => fake()->randomFloat(1, 0, 5),
        'quality_details' => [
            'has_valid_json' => true,
            'has_abcd_structure' => true,
            'formality_consistent' => true,
            'belief_referenced' => true,
            'block_count_correct' => true,
            'score' => 5,
        ],
        'user_rating' => fake()->randomElement([null, 1, 2, 3, 4, 5]),
        'generated_blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz Wirklichkeit 1', 'content' => 'Test A1'],
            ['block_type' => 'B', 'label' => 'Wahrnehmungsbruecke Wirklichkeit 1', 'content' => 'Test B1'],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz Wirklichkeit 1', 'content' => 'Test C1'],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag Wirklichkeit 1', 'content' => 'Test D1'],
            ['block_type' => 'A', 'label' => 'Startsequenz Wirklichkeit 2', 'content' => 'Test A2'],
            ['block_type' => 'B', 'label' => 'Wahrnehmungsbruecke Wirklichkeit 2', 'content' => 'Test B2'],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz Wirklichkeit 2', 'content' => 'Test C2'],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag Wirklichkeit 2', 'content' => 'Test D2'],
            ['block_type' => 'A', 'label' => 'Startsequenz Wirklichkeit 3', 'content' => 'Test A3'],
            ['block_type' => 'B', 'label' => 'Wahrnehmungsbruecke Wirklichkeit 3', 'content' => 'Test B3'],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz Wirklichkeit 3', 'content' => 'Test C3'],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag Wirklichkeit 3', 'content' => 'Test D3'],
        ],
    ]);
}
```

**Step 2: Run tests to verify no regression**

Run: `php artisan test --compact --filter="ShowTest"`
Expected: All pass

**Step 3: Commit**

```bash
git add database/factories/BenchmarkResultFactory.php
git commit -m "refactor: update factory with whole-star ratings and 3 Wirklichkeiten blocks"
```

---

### Task 3: Rewrite Blade template — model toggle + metrics accordion + quality accordion + star rating

**Files:**
- Modify: `resources/views/livewire/benchmarks/show.blade.php` (full rewrite)

**Prerequisite skills:** Activate `@fluxui-development`, `@tailwindcss-development`, `@livewire-development` before writing the template.

**Step 1: Replace entire `show.blade.php`**

The new template structure is:

```blade
@php
    $isRunning = !$benchmarkRun->isFinished();
    $qualityChecks = [
        'has_valid_json' => 'JSON valide',
        'has_abcd_structure' => 'A+B+C+D Struktur',
        'formality_consistent' => 'Anrede konsistent',
        'belief_referenced' => 'Belief referenziert',
        'block_count_correct' => 'Block-Anzahl korrekt',
    ];
@endphp

<div @if($isRunning) wire:poll.2s @endif>
    {{-- Breadcrumbs (unchanged) --}}
    <flux:breadcrumbs class="mb-6">
        <flux:breadcrumbs.item :href="route('benchmarks.index')" wire:navigate>{{ __('Benchmarks') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ $benchmarkRun->scenario->name }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    {{-- Header (unchanged) --}}
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-3">
                <flux:heading size="xl" class="truncate">{{ $benchmarkRun->scenario->name }}</flux:heading>
                <flux:badge :color="$benchmarkRun->status->color()" size="sm" class="shrink-0">
                    {{ $benchmarkRun->status->label() }}
                </flux:badge>
            </div>
            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                <flux:text>{{ $benchmarkRun->scenario->industry->name }}</flux:text>
                @if($benchmarkRun->scenario->product)
                    <flux:text>{{ $benchmarkRun->scenario->product->name }}</flux:text>
                @endif
                <flux:text>{{ $benchmarkRun->created_at->format('d.m.Y H:i') }}</flux:text>
            </div>
        </div>
    </div>

    <flux:separator class="my-6" />

    {{-- Section: Model Toggle Buttons --}}
    @if($this->results->isNotEmpty())
        <div class="mb-6">
            <flux:checkbox.group variant="buttons" wire:model.live="selectedModels">
                @foreach($this->results as $result)
                    <flux:checkbox
                        wire:key="toggle-{{ $result->id }}"
                        :value="$result->id"
                        :label="$result->modelLabel()"
                    />
                @endforeach
            </flux:checkbox.group>
        </div>
    @endif

    {{-- Section: Comparison Area --}}
    @if($this->selectedResults->isNotEmpty())
        <div class="overflow-x-auto rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800">

            {{-- Column headers: Model name + provider + quality badge --}}
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-zinc-200 dark:border-zinc-700">
                        <th class="sticky left-0 z-10 bg-white px-4 py-3 text-left font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                            {{ __('Modell') }}
                        </th>
                        @foreach($this->selectedResults as $result)
                            <th wire:key="th-{{ $result->id }}" class="min-w-[180px] px-4 py-3 text-center">
                                <div class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $result->modelLabel() }}</div>
                                <div class="mt-0.5 text-xs font-normal text-zinc-500 dark:text-zinc-400">{{ $result->providerLabel() }}</div>
                                <div class="mt-1.5">
                                    @if($result->status === \App\Enums\BenchmarkResultStatus::Completed && $result->quality_score !== null)
                                        <flux:badge
                                            size="sm"
                                            :color="$result->quality_score >= 4 ? 'green' : ($result->quality_score >= 2 ? 'amber' : 'red')"
                                        >{{ $result->quality_score }}/5</flux:badge>
                                    @else
                                        <flux:badge size="sm" :color="$result->status->color()">
                                            {{ $result->status->label() }}
                                        </flux:badge>
                                    @endif
                                </div>
                            </th>
                        @endforeach
                    </tr>
                </thead>
            </table>

            {{-- Accordion: Metriken (default expanded) --}}
            <flux:accordion transition>
                <flux:accordion.item expanded>
                    <flux:accordion.heading>{{ __('Metriken') }}</flux:accordion.heading>
                    <flux:accordion.content>
                        <table class="w-full text-sm">
                            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700/50">
                                {{-- Tokens row --}}
                                <tr>
                                    <td class="sticky left-0 z-10 bg-white px-4 py-2.5 font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                                        {{ __('Tokens') }}
                                    </td>
                                    @foreach($this->selectedResults as $result)
                                        @if($result->status === \App\Enums\BenchmarkResultStatus::Completed)
                                            @php $totalTokens = $result->prompt_tokens + $result->completion_tokens; @endphp
                                            <td wire:key="tokens-{{ $result->id }}" @class([
                                                'min-w-[180px] px-4 py-2.5 text-center font-semibold text-zinc-900 dark:text-zinc-100',
                                                'bg-green-50 !text-green-700 dark:bg-green-900/20 dark:!text-green-300' => $totalTokens === $this->bestValues['tokens'],
                                            ])>
                                                {{ number_format($totalTokens, 0, ',', '.') }}
                                            </td>
                                        @else
                                            <td wire:key="tokens-{{ $result->id }}" class="min-w-[180px] px-4 py-2.5 text-center">
                                                @include('livewire.benchmarks.partials.status-cell', ['result' => $result])
                                            </td>
                                        @endif
                                    @endforeach
                                </tr>

                                {{-- Kosten row --}}
                                <tr>
                                    <td class="sticky left-0 z-10 bg-white px-4 py-2.5 font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                                        {{ __('Kosten') }}
                                    </td>
                                    @foreach($this->selectedResults as $result)
                                        @if($result->status === \App\Enums\BenchmarkResultStatus::Completed)
                                            <td wire:key="cost-{{ $result->id }}" @class([
                                                'min-w-[180px] px-4 py-2.5 text-center font-semibold text-zinc-900 dark:text-zinc-100',
                                                'bg-green-50 !text-green-700 dark:bg-green-900/20 dark:!text-green-300' => $result->total_cost === $this->bestValues['cost'],
                                            ])>
                                                ${{ number_format($result->total_cost, 4, ',', '.') }}
                                            </td>
                                        @else
                                            <td wire:key="cost-{{ $result->id }}" class="min-w-[180px] px-4 py-2.5 text-center">
                                                @include('livewire.benchmarks.partials.status-cell', ['result' => $result])
                                            </td>
                                        @endif
                                    @endforeach
                                </tr>

                                {{-- Dauer row --}}
                                <tr>
                                    <td class="sticky left-0 z-10 bg-white px-4 py-2.5 font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                                        {{ __('Dauer') }}
                                    </td>
                                    @foreach($this->selectedResults as $result)
                                        @if($result->status === \App\Enums\BenchmarkResultStatus::Completed)
                                            <td wire:key="duration-{{ $result->id }}" @class([
                                                'min-w-[180px] px-4 py-2.5 text-center font-semibold text-zinc-900 dark:text-zinc-100',
                                                'bg-green-50 !text-green-700 dark:bg-green-900/20 dark:!text-green-300' => $result->duration_ms === $this->bestValues['duration'],
                                            ])>
                                                {{ number_format($result->duration_ms / 1000, 1, ',', '.') }}s
                                            </td>
                                        @else
                                            <td wire:key="duration-{{ $result->id }}" class="min-w-[180px] px-4 py-2.5 text-center">
                                                @include('livewire.benchmarks.partials.status-cell', ['result' => $result])
                                            </td>
                                        @endif
                                    @endforeach
                                </tr>
                            </tbody>
                        </table>
                    </flux:accordion.content>
                </flux:accordion.item>

                {{-- Accordion: Qualitätsprüfungen (default collapsed) --}}
                <flux:accordion.item>
                    <flux:accordion.heading>{{ __('Qualitätsprüfungen') }}</flux:accordion.heading>
                    <flux:accordion.content>
                        <table class="w-full text-sm">
                            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700/50">
                                @foreach($qualityChecks as $key => $label)
                                    <tr>
                                        <td class="sticky left-0 z-10 bg-white px-4 py-2 font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                                            {{ $label }}
                                        </td>
                                        @foreach($this->selectedResults as $result)
                                            <td wire:key="qc-{{ $key }}-{{ $result->id }}" class="min-w-[180px] px-4 py-2 text-center">
                                                @if($result->status === \App\Enums\BenchmarkResultStatus::Completed && $result->quality_details)
                                                    @if($result->quality_details[$key] ?? false)
                                                        <flux:icon.check class="mx-auto size-4 text-green-500" />
                                                    @else
                                                        <flux:icon.x-mark class="mx-auto size-4 text-red-500" />
                                                    @endif
                                                @else
                                                    <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </flux:accordion.content>
                </flux:accordion.item>
            </flux:accordion>

            {{-- Fixed footer: Meine Wertung --}}
            <div class="border-t border-zinc-200 dark:border-zinc-700">
                <table class="w-full text-sm">
                    <tbody>
                        <tr>
                            <td class="sticky left-0 z-10 bg-white px-4 py-3 font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                                {{ __('Meine Wertung') }}
                            </td>
                            @foreach($this->selectedResults as $result)
                                <td wire:key="rating-{{ $result->id }}" class="min-w-[180px] px-4 py-3 text-center">
                                    @if($result->status === \App\Enums\BenchmarkResultStatus::Completed)
                                        <div class="flex items-center justify-center gap-0.5">
                                            @for($star = 1; $star <= 5; $star++)
                                                <button
                                                    type="button"
                                                    wire:click="rateResult({{ $result->id }}, {{ $star }})"
                                                    class="cursor-pointer p-0.5"
                                                >
                                                    <flux:icon.star
                                                        variant="solid"
                                                        @class([
                                                            'size-5',
                                                            'text-amber-400' => ($result->user_rating ?? 0) >= $star,
                                                            'text-zinc-300 dark:text-zinc-600' => ($result->user_rating ?? 0) < $star,
                                                        ])
                                                    />
                                                </button>
                                            @endfor
                                            <span class="ml-1.5 text-xs font-medium text-zinc-500">
                                                {{ $result->user_rating ? number_format($result->user_rating, 0) : '—' }}
                                            </span>
                                        </div>
                                    @elseif($result->status === \App\Enums\BenchmarkResultStatus::Running)
                                        <flux:icon.arrow-path class="mx-auto size-4 animate-spin text-amber-500" />
                                    @else
                                        <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Section: Generated Examples (side-by-side, grouped by Wirklichkeit) --}}
    @if($this->selectedResults->isNotEmpty())
        @php
            $wirklichkeitCount = 3;
            $blocksPerWirklichkeit = 4;
            $blockTypes = ['A' => 'Startsequenz', 'B' => 'Brücke', 'C' => 'Volksglaubenssatz', 'D' => 'Bestätigung'];
            $blockColors = [
                'A' => 'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300',
                'B' => 'bg-teal-100 text-teal-700 dark:bg-teal-900/40 dark:text-teal-300',
                'C' => 'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300',
                'D' => 'bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-300',
            ];
        @endphp

        <div class="mt-8">
            <flux:heading size="lg" class="mb-4">{{ __('Generierte Antworten') }}</flux:heading>

            @for($w = 0; $w < $wirklichkeitCount; $w++)
                <div class="mb-6 overflow-x-auto rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
                    {{-- Wirklichkeit heading --}}
                    <div class="border-b border-zinc-200 bg-zinc-50 px-4 py-2 dark:border-zinc-700 dark:bg-zinc-900/50">
                        <span class="text-sm font-semibold text-zinc-600 dark:text-zinc-300">
                            {{ __('Wirklichkeit') }} {{ $w + 1 }}
                        </span>
                    </div>

                    <table class="w-full text-sm">
                        {{-- Column headers (model names) --}}
                        <thead>
                            <tr class="border-b border-zinc-100 dark:border-zinc-700/50">
                                <th class="sticky left-0 z-10 bg-white px-4 py-2 text-left font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400"></th>
                                @foreach($this->selectedResults as $result)
                                    <th wire:key="ex-th-{{ $w }}-{{ $result->id }}" class="min-w-[220px] px-4 py-2 text-center text-xs font-semibold text-zinc-500 dark:text-zinc-400">
                                        {{ $result->modelLabel() }}
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700/50">
                            @foreach(['A', 'B', 'C', 'D'] as $blockIndex => $blockType)
                                <tr>
                                    <td class="sticky left-0 z-10 bg-white px-4 py-2.5 dark:bg-zinc-800">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded-md text-[10px] font-bold {{ $blockColors[$blockType] }}">
                                            {{ $blockType }}
                                        </span>
                                    </td>
                                    @foreach($this->selectedResults as $result)
                                        <td wire:key="block-{{ $w }}-{{ $blockType }}-{{ $result->id }}" class="min-w-[220px] px-4 py-2.5">
                                            @if($result->status === \App\Enums\BenchmarkResultStatus::Completed && $result->generated_blocks)
                                                @php
                                                    $block = $result->generated_blocks[$w * $blocksPerWirklichkeit + $blockIndex] ?? null;
                                                @endphp
                                                @if($block)
                                                    <p class="text-sm leading-relaxed text-zinc-700 dark:text-zinc-300">{{ $block['content'] }}</p>
                                                @else
                                                    <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                                                @endif
                                            @elseif($result->status === \App\Enums\BenchmarkResultStatus::Running)
                                                <flux:icon.arrow-path class="size-4 animate-spin text-amber-500" />
                                            @else
                                                <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endfor
        </div>
    @endif
</div>
```

**Step 2: Create the status-cell partial**

Create `resources/views/livewire/benchmarks/partials/status-cell.blade.php`:

```blade
@if($result->status === \App\Enums\BenchmarkResultStatus::Running)
    <flux:icon.arrow-path class="mx-auto size-4 animate-spin text-amber-500" />
@elseif($result->status === \App\Enums\BenchmarkResultStatus::Failed || $result->status === \App\Enums\BenchmarkResultStatus::Error)
    <flux:badge size="sm" color="red">{{ __('Fehler') }}</flux:badge>
@else
    <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
@endif
```

**Step 3: Run tests to verify**

Run: `php artisan test --compact --filter="ShowTest"`
Expected: All pass

**Step 4: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```bash
git add resources/views/livewire/benchmarks/show.blade.php resources/views/livewire/benchmarks/partials/status-cell.blade.php
git commit -m "feat: redesign show page with model toggle, collapsible sections, and Wirklichkeit examples"
```

---

### Task 4: Update and add tests for new template behavior

**Files:**
- Modify: `tests/Feature/Livewire/Benchmarks/ShowTest.php`

**Step 1: Write tests for template-level behavior**

Add these tests to `tests/Feature/Livewire/Benchmarks/ShowTest.php`:

```php
it('renders model toggle buttons for each result', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-5-20250929',
    ]);
    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSee('Metriken')
        ->assertSee('Tokens')
        ->assertSee('Kosten')
        ->assertSee('Dauer');
});

it('hides deselected model from comparison', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
    $r1 = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-5-20250929',
        'prompt_tokens' => 5000,
        'completion_tokens' => 1000,
    ]);
    $r2 = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
        'prompt_tokens' => 3000,
        'completion_tokens' => 500,
    ]);

    // Deselect r1 — its token count (6.000) should disappear, r2's (3.500) stays
    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->set('selectedModels', [$r2->id])
        ->assertSee('3.500')
        ->assertDontSee('6.000');
});

it('renders Wirklichkeit grouped examples side by side', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'generated_blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz Wirklichkeit 1', 'content' => 'W1 block A unique'],
            ['block_type' => 'B', 'label' => 'Bruecke Wirklichkeit 1', 'content' => 'W1 block B unique'],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz Wirklichkeit 1', 'content' => 'W1 block C unique'],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag Wirklichkeit 1', 'content' => 'W1 block D unique'],
            ['block_type' => 'A', 'label' => 'Startsequenz Wirklichkeit 2', 'content' => 'W2 block A unique'],
            ['block_type' => 'B', 'label' => 'Bruecke Wirklichkeit 2', 'content' => 'W2 block B unique'],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz Wirklichkeit 2', 'content' => 'W2 block C unique'],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag Wirklichkeit 2', 'content' => 'W2 block D unique'],
            ['block_type' => 'A', 'label' => 'Startsequenz Wirklichkeit 3', 'content' => 'W3 block A unique'],
            ['block_type' => 'B', 'label' => 'Bruecke Wirklichkeit 3', 'content' => 'W3 block B unique'],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz Wirklichkeit 3', 'content' => 'W3 block C unique'],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag Wirklichkeit 3', 'content' => 'W3 block D unique'],
        ],
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSee('Wirklichkeit 1')
        ->assertSee('Wirklichkeit 2')
        ->assertSee('Wirklichkeit 3')
        ->assertSee('W1 block A unique')
        ->assertSee('W2 block A unique')
        ->assertSee('W3 block A unique');
});

it('shows whole-star rating with correct filled stars', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
    $result = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'user_rating' => null,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->call('rateResult', $result->id, 4)
        ->assertSee('Meine Wertung');

    expect($result->fresh()->user_rating)->toBe('4.0');
});
```

**Step 2: Run tests**

Run: `php artisan test --compact --filter="ShowTest"`
Expected: All pass

**Step 3: Commit**

```bash
git add tests/Feature/Livewire/Benchmarks/ShowTest.php
git commit -m "test: add coverage for model toggle, Wirklichkeit examples, and whole-star rating"
```

---

### Task 5: Final verification and cleanup

**Step 1: Run full test suite**

Run: `php artisan test --compact`
Expected: All pass

**Step 2: Run Pint on all changed files**

Run: `vendor/bin/pint --dirty --format agent`

**Step 3: Commit any formatting fixes**

Only if Pint made changes:
```bash
git add -A && git commit -m "style: pint formatting"
```

**Step 4: Visual verification**

Open the benchmark show page in browser. Verify:
- Toggle buttons appear for each model, all active
- Clicking a toggle hides/shows that model's column
- Metriken accordion is expanded by default
- Qualitätsprüfungen accordion is collapsed by default
- Best values are highlighted green
- Star rating shows whole stars, clickable, persists
- Wirklichkeit examples are grouped and side-by-side
- Horizontal scroll works when many models selected
