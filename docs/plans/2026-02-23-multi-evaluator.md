# Multi-Evaluator Benchmark Evaluations — Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Move evaluation data from 7 columns on `benchmark_results` to a separate `benchmark_evaluations` table so multiple AI evaluators can coexist and be compared side-by-side.

**Architecture:** New `benchmark_evaluations` table with a unique constraint on `[benchmark_result_id, provider, model]`. The job uses `updateOrCreate` to upsert evaluations. The Show component adds a tab system to switch between evaluators. The Index component breaks down evaluation costs per evaluator.

**Tech Stack:** Laravel 12, Livewire 4, Flux UI Pro, Pest 4, Tailwind CSS v4

---

### Task 1: Migration — Create `benchmark_evaluations` table + drop old columns

**Files:**
- Create: `database/migrations/YYYY_MM_DD_HHMMSS_create_benchmark_evaluations_table.php` (via artisan)

**Step 1: Generate migration**

Run: `php.bat artisan make:migration create_benchmark_evaluations_table --no-interaction`

**Step 2: Write migration**

```php
public function up(): void
{
    Schema::create('benchmark_evaluations', function (Blueprint $table) {
        $table->id();
        $table->foreignId('benchmark_result_id')->constrained()->cascadeOnDelete();
        $table->json('scores');
        $table->text('summary');
        $table->decimal('overall', 2, 1);
        $table->decimal('cost', 10, 6);
        $table->string('provider');
        $table->string('model');
        $table->unsignedInteger('tokens');
        $table->timestamps();

        $table->unique(['benchmark_result_id', 'provider', 'model']);
    });

    Schema::table('benchmark_results', function (Blueprint $table) {
        $table->dropColumn([
            'evaluation_scores',
            'evaluation_summary',
            'evaluation_overall',
            'evaluation_cost',
            'evaluation_provider',
            'evaluation_model',
            'evaluation_tokens',
        ]);
    });
}
```

**Step 3: Run migration**

Run: `php.bat artisan migrate --no-interaction`
Expected: Migration runs successfully.

**Step 4: Commit**

```bash
git add database/migrations/*create_benchmark_evaluations*
git commit -m "feat: create benchmark_evaluations table and drop old evaluation columns"
```

---

### Task 2: BenchmarkEvaluation model + factory

**Files:**
- Create: `app/Models/BenchmarkEvaluation.php` (via artisan)
- Create: `database/factories/BenchmarkEvaluationFactory.php` (via artisan)

**Step 1: Generate model with factory**

Run: `php.bat artisan make:model BenchmarkEvaluation --factory --no-interaction`

**Step 2: Write the model**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BenchmarkEvaluation extends Model
{
    /** @use HasFactory<\Database\Factories\BenchmarkEvaluationFactory> */
    use HasFactory;

    protected $fillable = [
        'benchmark_result_id',
        'scores',
        'summary',
        'overall',
        'cost',
        'provider',
        'model',
        'tokens',
    ];

    protected function casts(): array
    {
        return [
            'scores' => 'array',
            'overall' => 'decimal:1',
            'cost' => 'decimal:6',
            'tokens' => 'integer',
        ];
    }

    public function result(): BelongsTo
    {
        return $this->belongsTo(BenchmarkResult::class, 'benchmark_result_id');
    }

    public function modelLabel(): string
    {
        return config("ai.providers.{$this->provider}.models.{$this->model}.label", $this->model);
    }
}
```

**Step 3: Write the factory**

```php
<?php

namespace Database\Factories;

use App\Models\BenchmarkResult;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\BenchmarkEvaluation> */
class BenchmarkEvaluationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'benchmark_result_id' => BenchmarkResult::factory()->completed(),
            'scores' => [
                'ja_zwang' => fake()->numberBetween(1, 5),
                'belief_stimmigkeit' => fake()->numberBetween(1, 5),
                'natuerlichkeit' => fake()->numberBetween(1, 5),
                'zielgruppen_passung' => fake()->numberBetween(1, 5),
                'dramaturgie' => fake()->numberBetween(1, 5),
                'formeltreue' => fake()->numberBetween(1, 5),
            ],
            'summary' => fake()->sentence(),
            'overall' => fake()->randomFloat(1, 1, 5),
            'cost' => fake()->randomFloat(6, 0.001, 0.05),
            'provider' => 'anthropic',
            'model' => 'claude-sonnet-4-6',
            'tokens' => fake()->numberBetween(1000, 5000),
        ];
    }
}
```

**Step 4: Commit**

```bash
git add app/Models/BenchmarkEvaluation.php database/factories/BenchmarkEvaluationFactory.php
git commit -m "feat: add BenchmarkEvaluation model and factory"
```

---

### Task 3: Update BenchmarkResult model

**Files:**
- Modify: `app/Models/BenchmarkResult.php:16-62` (remove evaluation fields, add relationship)

**Step 1: Remove evaluation fields from $fillable**

Remove these 7 lines from `$fillable` array (lines 32-38):
```
'evaluation_scores',
'evaluation_summary',
'evaluation_overall',
'evaluation_cost',
'evaluation_provider',
'evaluation_model',
'evaluation_tokens',
```

**Step 2: Remove evaluation casts from casts()**

Remove these 4 lines from `casts()` (lines 57-60):
```
'evaluation_scores' => 'array',
'evaluation_overall' => 'decimal:1',
'evaluation_cost' => 'decimal:6',
'evaluation_tokens' => 'integer',
```

**Step 3: Add evaluations() relationship**

Add after the `run()` relationship (after line 67):

```php
use Illuminate\Database\Eloquent\Relations\HasMany;

public function evaluations(): HasMany
{
    return $this->hasMany(BenchmarkEvaluation::class);
}
```

**Step 4: Commit**

```bash
git add app/Models/BenchmarkResult.php
git commit -m "refactor: remove evaluation columns from BenchmarkResult, add evaluations relationship"
```

---

### Task 4: Update BenchmarkResultFactory

**Files:**
- Modify: `database/factories/BenchmarkResultFactory.php:60-78` (replace evaluated state)

**Step 1: Replace evaluated() with withEvaluation()**

Replace the `evaluated()` method (lines 60-78) with:

```php
public function withEvaluation(string $provider = 'anthropic', string $model = 'claude-sonnet-4-6'): static
{
    return $this->completed()->afterCreating(function (\App\Models\BenchmarkResult $result) use ($provider, $model) {
        \App\Models\BenchmarkEvaluation::factory()->create([
            'benchmark_result_id' => $result->id,
            'provider' => $provider,
            'model' => $model,
        ]);
    });
}
```

**Step 2: Commit**

```bash
git add database/factories/BenchmarkResultFactory.php
git commit -m "refactor: replace evaluated() factory state with withEvaluation()"
```

---

### Task 5: Update EvaluateBenchmarkRun job

**Files:**
- Modify: `app/Jobs/EvaluateBenchmarkRun.php:87-95` (change update to updateOrCreate)

**Step 1: Replace $result->update() with evaluations()->updateOrCreate()**

Replace lines 87-95 (the `$result->update([...])` block) with:

```php
$result->evaluations()->updateOrCreate(
    [
        'provider' => $this->provider,
        'model' => $this->model,
    ],
    [
        'scores' => $evaluation['scores'],
        'summary' => $evaluation['summary'],
        'overall' => $evaluation['overall'],
        'cost' => $totalCost / $resultCount,
        'tokens' => (int) ceil($totalTokens / $resultCount),
    ],
);
```

**Step 2: Commit**

```bash
git add app/Jobs/EvaluateBenchmarkRun.php
git commit -m "refactor: store evaluations in benchmark_evaluations table via updateOrCreate"
```

---

### Task 6: Update EvaluateBenchmarkRunTest

**Files:**
- Modify: `tests/Feature/Jobs/EvaluateBenchmarkRunTest.php`

**Step 1: Update the main assertion test (line 48-111)**

Replace assertion block (lines 99-110) with:

```php
$eval0 = $this->results[0]->evaluations()->where('provider', 'anthropic')->where('model', 'claude-sonnet-4-6')->first();
$eval1 = $this->results[1]->evaluations()->where('provider', 'anthropic')->where('model', 'claude-sonnet-4-6')->first();

expect($eval0->overall)->toBe('4.2')
    ->and($eval0->scores)->toHaveKeys(['ja_zwang', 'belief_stimmigkeit'])
    ->and($eval0->summary)->toBe('Starker Text mit gutem Ja-Zwang.')
    ->and($eval0->provider)->toBe('anthropic')
    ->and($eval0->model)->toBe('claude-sonnet-4-6')
    ->and($eval0->tokens)->toBeGreaterThan(0);

expect($eval1->overall)->toBe('3.5')
    ->and($eval1->summary)->toBe('Solider Text, etwas steif.');
```

**Step 2: Update skips-non-completed test (line 142-143)**

Replace assertion (line 143):

```php
expect($pendingResult->evaluations()->count())->toBe(0);
```

**Step 3: Update handles-exceptions test (line 154-155)**

Replace assertion (line 155):

```php
expect($this->results[0]->evaluations()->count())->toBe(0);
```

**Step 4: Add multi-evaluator coexistence test**

Add at the end of the file:

```php
it('allows multiple evaluators to coexist for the same results', function () {
    $mockResponse = new StructuredAgentResponse(
        invocationId: 'eval-test',
        structured: [
            'reasoning' => 'Evaluation',
            'evaluations' => [
                ['text_id' => 1, 'scores' => ['ja_zwang' => 4, 'belief_stimmigkeit' => 4, 'natuerlichkeit' => 4, 'zielgruppen_passung' => 4, 'dramaturgie' => 4, 'formeltreue' => 4], 'overall' => 4.0, 'summary' => 'Good from evaluator 1'],
                ['text_id' => 2, 'scores' => ['ja_zwang' => 3, 'belief_stimmigkeit' => 3, 'natuerlichkeit' => 3, 'zielgruppen_passung' => 3, 'dramaturgie' => 3, 'formeltreue' => 3], 'overall' => 3.0, 'summary' => 'OK from evaluator 1'],
            ],
            'ranking' => [1, 2],
        ],
        text: '',
        usage: new Usage(promptTokens: 2000, completionTokens: 400),
        meta: new Meta(provider: 'anthropic', model: 'claude-sonnet-4-6'),
    );

    $mockAgent1 = Mockery::mock(QualityEvaluatorAgent::class);
    $mockAgent1->shouldReceive('prompt')->once()->andReturn($mockResponse);

    $mockAgent2 = Mockery::mock(QualityEvaluatorAgent::class);
    $mockAgent2->shouldReceive('prompt')->once()->andReturn($mockResponse);

    $job1 = new EvaluateBenchmarkRun($this->run, 'anthropic', 'claude-sonnet-4-6');
    $job1->handleWithAgent($mockAgent1);

    $job2 = new EvaluateBenchmarkRun($this->run, 'deepseek', 'deepseek-chat');
    $job2->handleWithAgent($mockAgent2);

    expect($this->results[0]->evaluations()->count())->toBe(2)
        ->and($this->results[1]->evaluations()->count())->toBe(2);

    $anthropicEval = $this->results[0]->evaluations()->where('provider', 'anthropic')->first();
    $deepseekEval = $this->results[0]->evaluations()->where('provider', 'deepseek')->first();

    expect($anthropicEval)->not->toBeNull()
        ->and($deepseekEval)->not->toBeNull();
});
```

**Step 5: Run tests**

Run: `php.bat artisan test --compact --filter="EvaluateBenchmarkRunTest"`
Expected: All 4 tests pass.

**Step 6: Commit**

```bash
git add tests/Feature/Jobs/EvaluateBenchmarkRunTest.php
git commit -m "test: update evaluation tests for benchmark_evaluations table"
```

---

### Task 7: Update Show.php component — tab system

**Files:**
- Modify: `app/Livewire/Benchmarks/Show.php`

**Step 1: Add activeEvaluationTab property**

Add after line 30 (`evaluatorModel`):

```php
public ?string $activeEvaluationTab = null;
```

**Step 2: Update mount() to eager load evaluations + auto-select tab**

Replace line 34 with:

```php
$this->benchmarkRun = $benchmarkRun->load(['scenario.industry', 'scenario.product', 'results.evaluations']);
```

Add at the end of `mount()` (after line 36):

```php
$this->activeEvaluationTab = $this->benchmarkRun->results
    ->flatMap->evaluations
    ->map(fn ($e) => "{$e->provider}|{$e->model}")
    ->unique()
    ->first();
```

**Step 3: Add evaluationTabs() computed**

Add new computed property:

```php
/** @return array<string, string> Tab key (provider|model) => model label */
#[Computed]
public function evaluationTabs(): array
{
    return $this->benchmarkRun->results
        ->flatMap->evaluations
        ->unique(fn ($e) => "{$e->provider}|{$e->model}")
        ->mapWithKeys(fn ($e) => [
            "{$e->provider}|{$e->model}" => $e->modelLabel(),
        ])
        ->all();
}
```

**Step 4: Add activeEvaluations() computed**

Add new computed property:

```php
/** @return array<int, \App\Models\BenchmarkEvaluation> Keyed by benchmark_result_id */
#[Computed]
public function activeEvaluations(): array
{
    if (! $this->activeEvaluationTab) {
        return [];
    }

    [$provider, $model] = explode('|', $this->activeEvaluationTab);

    return $this->benchmarkRun->results
        ->mapWithKeys(function ($result) use ($provider, $model) {
            $eval = $result->evaluations
                ->first(fn ($e) => $e->provider === $provider && $e->model === $model);

            return $eval ? [$result->id => $eval] : [];
        })
        ->all();
}
```

**Step 5: Update hasEvaluation()**

Replace the existing `hasEvaluation()` (lines 133-139) with:

```php
#[Computed]
public function hasEvaluation(): bool
{
    return $this->benchmarkRun->results
        ->flatMap->evaluations
        ->isNotEmpty();
}
```

**Step 6: Update totalEvaluationCost()**

Replace the existing `totalEvaluationCost()` (lines 125-131) with:

```php
#[Computed]
public function totalEvaluationCost(): float
{
    return (float) $this->benchmarkRun->results
        ->flatMap->evaluations
        ->sum('cost');
}
```

**Step 7: Update evaluateRun() to set active tab**

After the `unset(...)` line (line 156), add:

```php
$this->activeEvaluationTab = "{$this->evaluatorProvider}|{$this->evaluatorModel}";
```

Also add `$this->hasEvaluation, $this->totalEvaluationCost, $this->evaluationTabs, $this->activeEvaluations` to the `unset()` call. Reload evaluations:

```php
$this->benchmarkRun->load('results.evaluations');
unset($this->results, $this->selectedResults, $this->bestValues, $this->hasEvaluation, $this->totalEvaluationCost, $this->evaluationTabs, $this->activeEvaluations);
$this->activeEvaluationTab = "{$this->evaluatorProvider}|{$this->evaluatorModel}";
```

**Step 8: Commit**

```bash
git add app/Livewire/Benchmarks/Show.php
git commit -m "feat: add evaluation tab system to Show component"
```

---

### Task 8: Update show.blade.php — evaluation tab UI

**Files:**
- Modify: `resources/views/livewire/benchmarks/show.blade.php`

**Step 1: Replace KI-Bewertung sub-header badge with tab badges**

Replace lines 337-352 (the `@if($this->hasEvaluation)` block through the closing `</tr>`) with:

```blade
@if($this->hasEvaluation)
    <tr class="cursor-pointer select-none border-t border-zinc-200 dark:border-zinc-700" @click="kiBewertung = !kiBewertung">
        <td class="sticky left-0 z-10 bg-zinc-50 px-4 py-2.5 dark:bg-zinc-900/50" colspan="{{ $this->selectedResults->count() + 1 }}">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="whitespace-nowrap text-xs font-bold tracking-wider text-zinc-600 uppercase dark:text-zinc-300">
                        {{ __('KI-Bewertung') }}
                    </span>
                    @foreach($this->evaluationTabs as $tabKey => $tabLabel)
                        <button
                            type="button"
                            wire:click.stop="$set('activeEvaluationTab', '{{ $tabKey }}')"
                            @class([
                                'inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium transition-colors',
                                'bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-300' => $activeEvaluationTab === $tabKey,
                                'bg-zinc-100 text-zinc-500 hover:bg-zinc-200 dark:bg-zinc-700 dark:text-zinc-400 dark:hover:bg-zinc-600' => $activeEvaluationTab !== $tabKey,
                            ])
                        >{{ $tabLabel }}</button>
                    @endforeach
                </div>
                <flux:icon.chevron-down class="size-4 text-zinc-400 transition-transform duration-200" ::class="kiBewertung ? 'rotate-180' : ''" />
            </div>
        </td>
    </tr>
```

**Step 2: Update Overall score row (lines 354-381)**

Replace `$result->evaluation_overall` with `($this->activeEvaluations[$result->id] ?? null)?->overall`:

```blade
{{-- Overall score row --}}
<tr x-show="kiBewertung" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
    <td class="sticky left-0 z-10 bg-white px-4 py-2.5 text-left font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
        {{ __('Gesamt') }}
    </td>
    @foreach($this->selectedResults as $result)
        @php $eval = $this->activeEvaluations[$result->id] ?? null; @endphp
        <td wire:key="eval-overall-{{ $result->id }}-{{ $activeEvaluationTab }}" class="min-w-[180px] px-4 py-2.5 text-center">
            @if($eval?->overall)
                <div class="flex items-center justify-center gap-1">
                    @for($star = 1; $star <= 5; $star++)
                        <flux:icon.star
                            variant="solid"
                            @class([
                                'size-4',
                                'text-amber-400' => $eval->overall >= $star,
                                'text-amber-400/50' => $eval->overall >= ($star - 0.5) && $eval->overall < $star,
                                'text-zinc-300 dark:text-zinc-600' => $eval->overall < ($star - 0.5),
                            ])
                        />
                    @endfor
                    <span class="ml-1 text-sm font-bold text-zinc-900 dark:text-zinc-100">{{ number_format($eval->overall, 1) }}</span>
                </div>
            @else
                <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
            @endif
        </td>
    @endforeach
</tr>
```

**Step 3: Update criteria rows (lines 383-410)**

Replace `$result->evaluation_scores` with `$eval->scores`:

```blade
@foreach($evaluationCriteria as $key => $label)
    <tr x-show="kiBewertung" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
        <td class="sticky left-0 z-10 bg-white px-4 py-2.5 text-left font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
            {{ $label }}
        </td>
        @foreach($this->selectedResults as $result)
            @php $eval = $this->activeEvaluations[$result->id] ?? null; @endphp
            <td wire:key="eval-{{ $key }}-{{ $result->id }}-{{ $activeEvaluationTab }}" class="min-w-[180px] px-4 py-2.5 text-center">
                @if($eval?->scores && isset($eval->scores[$key]))
                    @php $score = $eval->scores[$key]; @endphp
                    <div class="flex items-center justify-center gap-2">
                        <div class="h-1.5 w-16 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
                            <div @class([
                                'h-full rounded-full',
                                'bg-red-500' => $score <= 2,
                                'bg-amber-500' => $score === 3,
                                'bg-green-500' => $score >= 4,
                            ]) style="width: {{ $score * 20 }}%"></div>
                        </div>
                        <span class="text-xs font-semibold tabular-nums text-zinc-700 dark:text-zinc-300">{{ $score }}/5</span>
                    </div>
                @else
                    <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                @endif
            </td>
        @endforeach
    </tr>
@endforeach
```

**Step 4: Update summary row (lines 412-426)**

Replace `$result->evaluation_summary` with `$eval->summary`:

```blade
<tr x-show="kiBewertung" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
    <td class="sticky left-0 z-10 bg-white px-4 py-2.5 text-left font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
        {{ __('Fazit') }}
    </td>
    @foreach($this->selectedResults as $result)
        @php $eval = $this->activeEvaluations[$result->id] ?? null; @endphp
        <td wire:key="eval-summary-{{ $result->id }}-{{ $activeEvaluationTab }}" class="min-w-[180px] px-4 py-2.5">
            @if($eval?->summary)
                <p class="text-xs leading-relaxed text-zinc-600 dark:text-zinc-400">{{ $eval->summary }}</p>
            @else
                <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
            @endif
        </td>
    @endforeach
</tr>
```

**Step 5: Update Bewertungskosten row (lines 278-299)**

Replace `$result->evaluation_cost` / `$result->evaluation_provider` / `$result->evaluation_model` with `$eval`:

```blade
@if($this->hasEvaluation)
    <tr x-show="metriken" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
        <td class="sticky left-0 z-10 bg-white px-4 py-2.5 text-left font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
            {{ __('Bewertung') }}
        </td>
        @foreach($this->selectedResults as $result)
            @php $eval = $this->activeEvaluations[$result->id] ?? null; @endphp
            <td wire:key="eval-cost-{{ $result->id }}-{{ $activeEvaluationTab }}" class="min-w-[180px] px-4 py-2.5 text-center">
                @if($eval?->cost)
                    <span class="font-semibold text-zinc-900 dark:text-zinc-100">${{ number_format($eval->cost, 4, ',', '.') }}</span>
                    <div class="mt-0.5">
                        <span class="text-[10px] font-medium text-zinc-400 dark:text-zinc-500">
                            {{ $eval->modelLabel() }}
                        </span>
                    </div>
                @else
                    <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                @endif
            </td>
        @endforeach
    </tr>
@endif
```

**Step 6: Commit**

```bash
git add resources/views/livewire/benchmarks/show.blade.php
git commit -m "feat: update show blade to use evaluation tabs"
```

---

### Task 9: Update Index.php component — per-evaluator cost breakdown

**Files:**
- Modify: `app/Livewire/Benchmarks/Index.php:130-138`

**Step 1: Replace totalEvaluationCost() with evaluationCostBreakdown()**

Replace `totalEvaluationCost()` (lines 130-138) with two computed properties:

```php
/** @return array<string, float> model label => total cost */
#[Computed]
public function evaluationCostBreakdown(): array
{
    return \App\Models\BenchmarkEvaluation::query()
        ->when($this->selectedRunId, fn ($query) => $query->whereHas('result', fn ($q) => $q->where('benchmark_run_id', $this->selectedRunId)))
        ->when(! $this->selectedRunId && $this->scenarioFilter, fn ($query) => $query->whereHas('result.run', fn ($q) => $q->where('benchmark_scenario_id', $this->scenarioFilter)))
        ->selectRaw('provider, model, SUM(cost) as total_cost')
        ->groupBy('provider', 'model')
        ->get()
        ->mapWithKeys(fn ($row) => [
            config("ai.providers.{$row->provider}.models.{$row->model}.label", $row->model) => round((float) $row->total_cost, 4),
        ])
        ->all();
}

#[Computed]
public function totalEvaluationCost(): float
{
    return array_sum($this->evaluationCostBreakdown);
}
```

**Step 2: Commit**

```bash
git add app/Livewire/Benchmarks/Index.php
git commit -m "feat: add per-evaluator cost breakdown to Index component"
```

---

### Task 10: Update index.blade.php — per-evaluator cost display

**Files:**
- Modify: `resources/views/livewire/benchmarks/index.blade.php:37-41`

**Step 1: Replace single cost line with per-evaluator breakdown**

Replace lines 37-41 with:

```blade
@if($this->totalEvaluationCost > 0)
    <flux:text class="mt-1 text-xs text-zinc-400">
        {{ __('davon Bewertung') }}:
        @foreach($this->evaluationCostBreakdown as $label => $cost)
            {{ $label }}: ${{ number_format($cost, 4) }}@if(! $loop->last) · @endif
        @endforeach
        @if(count($this->evaluationCostBreakdown) > 1)
            · {{ __('Gesamt') }}: ${{ number_format($this->totalEvaluationCost, 4) }}
        @endif
    </flux:text>
@endif
```

**Step 2: Commit**

```bash
git add resources/views/livewire/benchmarks/index.blade.php
git commit -m "feat: show per-evaluator cost breakdown in index"
```

---

### Task 11: Update ShowEvaluationTest

**Files:**
- Modify: `tests/Feature/Livewire/Benchmarks/ShowEvaluationTest.php`

**Step 1: Update totalEvaluationCost test (lines 43-51)**

Replace `BenchmarkResult::factory()->evaluated()->create(...)` with:

```php
$result = BenchmarkResult::factory()->completed()->create([
    'benchmark_run_id' => $this->run->id,
]);
\App\Models\BenchmarkEvaluation::factory()->create([
    'benchmark_result_id' => $result->id,
]);
```

**Step 2: Add test for evaluation tabs**

```php
it('shows evaluation tabs when evaluations exist', function () {
    $result = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $this->run->id,
    ]);
    \App\Models\BenchmarkEvaluation::factory()->create([
        'benchmark_result_id' => $result->id,
        'provider' => 'anthropic',
        'model' => 'claude-sonnet-4-6',
    ]);
    \App\Models\BenchmarkEvaluation::factory()->create([
        'benchmark_result_id' => $result->id,
        'provider' => 'deepseek',
        'model' => 'deepseek-chat',
    ]);

    $component = Livewire::test(\App\Livewire\Benchmarks\Show::class, ['benchmarkRun' => $this->run]);

    expect($component->get('evaluationTabs'))->toHaveCount(2)
        ->and($component->get('activeEvaluationTab'))->not->toBeNull();
});
```

**Step 3: Run tests**

Run: `php.bat artisan test --compact --filter="ShowEvaluationTest"`
Expected: All tests pass.

**Step 4: Commit**

```bash
git add tests/Feature/Livewire/Benchmarks/ShowEvaluationTest.php
git commit -m "test: update ShowEvaluationTest for evaluation tabs"
```

---

### Task 12: Run Pint + full test suite

**Step 1: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`
Expected: All files pass or are auto-fixed.

**Step 2: Run full test suite**

Run: `php.bat artisan test --compact`
Expected: All tests pass.

**Step 3: Fix any failures and commit**

```bash
git add -A
git commit -m "chore: pint formatting + fix any remaining test issues"
```

---

### Task 13: Fresh migrate + seed

**Step 1: Run fresh migration with seed**

Run: `php.bat artisan migrate:fresh --seed --no-interaction`
Expected: All migrations run, seeders complete.

**Step 2: Final commit if any seeder changes were needed**

```bash
git add -A
git commit -m "chore: update seeders for benchmark_evaluations"
```
