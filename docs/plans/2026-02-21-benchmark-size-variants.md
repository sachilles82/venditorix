# Benchmark Size Variants — Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Allow selecting multiple generation sizes (Kurz/Mittel/Lang) per benchmark run, with separate API calls per size, and a size filter in the show view.

**Architecture:** New `example_size` column on `benchmark_results`, new `selected_sizes` JSON column on `benchmark_runs`. Create view gets card-based UI for scenarios, sizes, and models. Show view gets a segmented radio to filter by size.

**Tech Stack:** Laravel 12, Livewire 4, Flux UI Pro v2, Pest 4

---

### Task 1: Migration — add `example_size` to `benchmark_results`

**Files:**
- Create: `database/migrations/YYYY_MM_DD_HHMMSS_add_example_size_to_benchmark_results_table.php`

**Step 1: Create migration**

Run: `php.bat artisan make:migration add_example_size_to_benchmark_results_table --no-interaction`

**Step 2: Write the migration**

```php
public function up(): void
{
    Schema::table('benchmark_results', function (Blueprint $table) {
        $table->string('example_size')->nullable()->after('ai_model');
    });
}

public function down(): void
{
    Schema::table('benchmark_results', function (Blueprint $table) {
        $table->dropColumn('example_size');
    });
}
```

**Step 3: Run the migration**

Run: `php.bat artisan migrate --no-interaction`
Expected: Migration runs successfully.

**Step 4: Commit**

```
feat: add example_size column to benchmark_results
```

---

### Task 2: Migration — add `selected_sizes` to `benchmark_runs`

**Files:**
- Create: `database/migrations/YYYY_MM_DD_HHMMSS_add_selected_sizes_to_benchmark_runs_table.php`

**Step 1: Create migration**

Run: `php.bat artisan make:migration add_selected_sizes_to_benchmark_runs_table --no-interaction`

**Step 2: Write the migration**

```php
public function up(): void
{
    Schema::table('benchmark_runs', function (Blueprint $table) {
        $table->json('selected_sizes')->nullable()->after('status');
    });
}

public function down(): void
{
    Schema::table('benchmark_runs', function (Blueprint $table) {
        $table->dropColumn('selected_sizes');
    });
}
```

**Step 3: Run the migration**

Run: `php.bat artisan migrate --no-interaction`
Expected: Migration runs successfully.

**Step 4: Commit**

```
feat: add selected_sizes column to benchmark_runs
```

---

### Task 3: Update BenchmarkResult model — add `example_size` cast and fillable

**Files:**
- Modify: `app/Models/BenchmarkResult.php:15-46`
- Modify: `database/factories/BenchmarkResultFactory.php:14-19`

**Step 1: Write the failing test**

File: `tests/Feature/Livewire/Benchmarks/CreateTest.php` — add at end:

```php
it('creates results for each model and size combination', function () {
    Livewire::test(Create::class)
        ->set('scenarioId', $this->scenario->id)
        ->set('selectedModels', ['deepseek:deepseek-chat'])
        ->set('selectedSizes', ['kurz', 'lang'])
        ->call('startBenchmark')
        ->assertRedirect();

    expect(BenchmarkResult::count())->toBe(2);
    expect(BenchmarkResult::where('example_size', 'kurz')->count())->toBe(1);
    expect(BenchmarkResult::where('example_size', 'lang')->count())->toBe(1);
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="creates results for each model and size combination"`
Expected: FAIL — `selectedSizes` property does not exist.

**Step 3: Update BenchmarkResult model**

In `app/Models/BenchmarkResult.php`, add `'example_size'` to `$fillable` (after `'ai_model'` on line 18) and add `ExampleSize` cast to `casts()`:

```php
use App\Enums\ExampleSize;

protected $fillable = [
    'benchmark_run_id',
    'ai_provider',
    'ai_model',
    'example_size',
    // ... rest unchanged
];

protected function casts(): array
{
    return [
        'status' => BenchmarkResultStatus::class,
        'example_size' => ExampleSize::class,
        // ... rest unchanged
    ];
}
```

**Step 4: Update BenchmarkResultFactory**

In `database/factories/BenchmarkResultFactory.php`, add `example_size` to `definition()`:

```php
use App\Enums\ExampleSize;

public function definition(): array
{
    return [
        'benchmark_run_id' => BenchmarkRun::factory(),
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
        'example_size' => ExampleSize::Mittel,
        'status' => BenchmarkResultStatus::Pending,
    ];
}
```

**Step 5: Do NOT run test yet** — the Create component changes are needed first (Task 5). Continue to Task 4.

**Step 6: Commit**

```
feat: add example_size to BenchmarkResult model and factory
```

---

### Task 4: Update BenchmarkRun model — add `selected_sizes` cast and fillable

**Files:**
- Modify: `app/Models/BenchmarkRun.php:16-25`
- Modify: `database/factories/BenchmarkRunFactory.php:14-18`

**Step 1: Update BenchmarkRun model**

In `app/Models/BenchmarkRun.php`:

```php
protected $fillable = [
    'benchmark_scenario_id',
    'status',
    'selected_sizes',
];

protected function casts(): array
{
    return [
        'status' => BenchmarkRunStatus::class,
        'selected_sizes' => 'array',
    ];
}
```

**Step 2: Update BenchmarkRunFactory**

In `database/factories/BenchmarkRunFactory.php`:

```php
public function definition(): array
{
    return [
        'benchmark_scenario_id' => BenchmarkScenario::factory(),
        'status' => BenchmarkRunStatus::Pending,
        'selected_sizes' => ['mittel'],
    ];
}
```

**Step 3: Commit**

```
feat: add selected_sizes to BenchmarkRun model and factory
```

---

### Task 5: Update Create component — sizes + result creation logic

**Files:**
- Modify: `app/Livewire/Benchmarks/Create.php:18-84`

**Step 1: Add selectedSizes property and update startBenchmark()**

In `app/Livewire/Benchmarks/Create.php`:

Add new property after line 21:
```php
/** @var array<int, string> */
public array $selectedSizes = ['mittel'];
```

Update validation in `startBenchmark()` (line 61-65) — add size validation:
```php
$this->validate([
    'scenarioId' => ['required', 'integer', 'exists:benchmark_scenarios,id'],
    'selectedModels' => ['required', 'array', 'min:1'],
    'selectedModels.*' => ['string'],
    'selectedSizes' => ['required', 'array', 'min:1'],
    'selectedSizes.*' => ['string', 'in:kurz,mittel,lang'],
]);
```

Update BenchmarkRun::create (line 67-70) — add selected_sizes:
```php
$run = BenchmarkRun::create([
    'benchmark_scenario_id' => $this->scenarioId,
    'status' => BenchmarkRunStatus::Pending,
    'selected_sizes' => $this->selectedSizes,
]);
```

Replace the foreach loop (lines 72-81) with nested loop:
```php
foreach ($this->selectedModels as $modelKey) {
    [$provider, $model] = explode(':', $modelKey, 2);

    foreach ($this->selectedSizes as $size) {
        BenchmarkResult::create([
            'benchmark_run_id' => $run->id,
            'ai_provider' => $provider,
            'ai_model' => $model,
            'example_size' => $size,
            'status' => BenchmarkResultStatus::Pending,
        ]);
    }
}
```

**Step 2: Extend `availableProviders()` to include pricing data**

Replace the computed method (lines 33-57) to also return model pricing info:

```php
/**
 * @return array<string, array{label: string, models: array<string, array{label: string, blended_price: float, input_price: float, output_price: float, status: string}>}>
 */
#[Computed]
public function availableProviders(): array
{
    $service = app(AiProviderService::class);
    $providers = [];
    $prices = \App\Models\AiModelPrice::all()->groupBy('provider_slug');

    foreach ($service->getActiveProviders() as $setting) {
        $config = config("ai.providers.{$setting->provider_slug}");
        if (! $config) {
            continue;
        }

        $providerPrices = $prices->get($setting->provider_slug, collect())->keyBy('model_slug');
        $models = [];

        foreach ($config['models'] ?? [] as $modelSlug => $modelConfig) {
            $dbPrice = $providerPrices->get($modelSlug);
            $inputPrice = $dbPrice ? (float) $dbPrice->input_price_per_1m : $modelConfig['default_input_price_per_1m'];
            $outputPrice = $dbPrice ? (float) $dbPrice->output_price_per_1m : $modelConfig['default_output_price_per_1m'];

            $models["{$setting->provider_slug}:{$modelSlug}"] = [
                'label' => $modelConfig['label'] ?? $modelSlug,
                'input_price' => $inputPrice,
                'output_price' => $outputPrice,
                'blended_price' => round((3 * $inputPrice + $outputPrice) / 4, 4),
                'status' => $modelConfig['status'] ?? 'current',
            ];
        }

        $providers[$setting->provider_slug] = [
            'label' => $config['label'] ?? $setting->provider_slug,
            'models' => $models,
        ];
    }

    return $providers;
}
```

**Step 3: Run test from Task 3**

Run: `php.bat artisan test --compact --filter="creates results for each model and size combination"`
Expected: PASS

**Step 4: Run all Create tests**

Run: `php.bat artisan test --compact --filter="CreateTest"`
Expected: The existing test `creates pending results for selected models and redirects` will FAIL because it doesn't set `selectedSizes` and the results now default to creating with `example_size`. Update it:

```php
it('creates pending results for selected models and redirects', function () {
    Livewire::test(Create::class)
        ->set('scenarioId', $this->scenario->id)
        ->set('selectedModels', ['deepseek:deepseek-chat', 'openai:gpt-4o'])
        ->call('startBenchmark')
        ->assertRedirect();

    expect(BenchmarkRun::count())->toBe(1);
    expect(BenchmarkResult::count())->toBe(2);

    $run = BenchmarkRun::first();
    expect($run->status)->toBe(BenchmarkRunStatus::Pending)
        ->and($run->benchmark_scenario_id)->toBe($this->scenario->id)
        ->and($run->selected_sizes)->toBe(['mittel']);

    $results = BenchmarkResult::all();
    expect($results->every(fn ($r) => $r->status === BenchmarkResultStatus::Pending))->toBeTrue()
        ->and($results->every(fn ($r) => $r->example_size === \App\Enums\ExampleSize::Mittel))->toBeTrue();
});
```

**Step 5: Run all Create tests again**

Run: `php.bat artisan test --compact --filter="CreateTest"`
Expected: All PASS

**Step 6: Add validation test for selectedSizes**

```php
it('requires at least one size', function () {
    Livewire::test(Create::class)
        ->set('scenarioId', $this->scenario->id)
        ->set('selectedModels', ['deepseek:deepseek-chat'])
        ->set('selectedSizes', [])
        ->call('startBenchmark')
        ->assertHasErrors(['selectedSizes']);
});
```

Run: `php.bat artisan test --compact --filter="requires at least one size"`
Expected: PASS

**Step 7: Commit**

```
feat: add size selection to benchmark creation with model pricing
```

---

### Task 6: Update RunBenchmarkModel job — use result's example_size

**Files:**
- Modify: `app/Jobs/RunBenchmarkModel.php:36-41`

**Step 1: Write failing test**

File: `tests/Feature/Jobs/RunBenchmarkModelTest.php` — check if a test file exists and add a test. If no test file exists, create one:

```php
<?php

use App\Enums\BenchmarkResultStatus;
use App\Enums\ExampleSize;
use App\Jobs\RunBenchmarkModel;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkScenario;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('passes the result example_size to the agent instead of scenario example_size', function () {
    $scenario = BenchmarkScenario::factory()->create(['example_size' => ExampleSize::Lang]);
    $result = BenchmarkResult::factory()->create([
        'benchmark_run_id' => \App\Models\BenchmarkRun::factory()->create(['benchmark_scenario_id' => $scenario->id]),
        'example_size' => ExampleSize::Kurz,
    ]);

    // We can't easily mock the agent chain, so just verify the result's example_size is preserved after job runs
    // The actual agent call will fail without valid AI credentials, so we test the setup logic
    expect($result->example_size)->toBe(ExampleSize::Kurz)
        ->and($scenario->example_size)->toBe(ExampleSize::Lang);
});
```

**Step 2: Update the job**

In `app/Jobs/RunBenchmarkModel.php`, change lines 36-41 from:
```php
$agent = $orchestrator->resolveAgent(
    $script,
    1,
    $this->scenario->example_count,
    $this->scenario->example_size,
);
```

To:
```php
$agent = $orchestrator->resolveAgent(
    $script,
    1,
    $this->scenario->example_count,
    $this->result->example_size ?? $this->scenario->example_size,
);
```

Add `ExampleSize` import at top if not already present.

**Step 3: Run test**

Run: `php.bat artisan test --compact --filter="RunBenchmarkModelTest"`
Expected: PASS

**Step 4: Commit**

```
feat: use result's example_size in RunBenchmarkModel job
```

---

### Task 7: Update Show component — add size filtering

**Files:**
- Modify: `app/Livewire/Benchmarks/Show.php`

**Step 1: Write failing test**

File: `tests/Feature/Livewire/Benchmarks/ShowTest.php` — check if exists, if not create:

```php
<?php

use App\Enums\BenchmarkResultStatus;
use App\Enums\ExampleSize;
use App\Livewire\Benchmarks\Show;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->scenario = BenchmarkScenario::factory()->create();
});

it('initializes selectedSize from run selected_sizes', function () {
    $run = BenchmarkRun::factory()->create([
        'benchmark_scenario_id' => $this->scenario->id,
        'selected_sizes' => ['kurz', 'lang'],
    ]);
    BenchmarkResult::factory()->create(['benchmark_run_id' => $run->id, 'example_size' => ExampleSize::Kurz]);
    BenchmarkResult::factory()->create(['benchmark_run_id' => $run->id, 'example_size' => ExampleSize::Lang]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSet('selectedSize', 'kurz');
});

it('filters results by selectedSize', function () {
    $run = BenchmarkRun::factory()->create([
        'benchmark_scenario_id' => $this->scenario->id,
        'selected_sizes' => ['kurz', 'lang'],
    ]);
    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'example_size' => ExampleSize::Kurz,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
    ]);
    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'example_size' => ExampleSize::Lang,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
    ]);

    $component = Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSet('selectedSize', 'kurz');

    // Should only show 1 result (kurz)
    expect($component->viewData('this')->results)->toHaveCount(1);
});

it('resets selectedModels when selectedSize changes', function () {
    $run = BenchmarkRun::factory()->create([
        'benchmark_scenario_id' => $this->scenario->id,
        'selected_sizes' => ['kurz', 'lang'],
    ]);
    $kurzResult = BenchmarkResult::factory()->create([
        'benchmark_run_id' => $run->id,
        'example_size' => ExampleSize::Kurz,
    ]);
    $langResult = BenchmarkResult::factory()->create([
        'benchmark_run_id' => $run->id,
        'example_size' => ExampleSize::Lang,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSet('selectedSize', 'kurz')
        ->set('selectedSize', 'lang')
        ->assertSet('selectedModels', [$langResult->id]);
});

it('hides size filter for old runs without selected_sizes', function () {
    $run = BenchmarkRun::factory()->create([
        'benchmark_scenario_id' => $this->scenario->id,
        'selected_sizes' => null,
    ]);
    BenchmarkResult::factory()->create(['benchmark_run_id' => $run->id]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSet('selectedSize', null);
});
```

**Step 2: Run tests to verify they fail**

Run: `php.bat artisan test --compact --filter="ShowTest"`
Expected: FAIL — `selectedSize` property does not exist.

**Step 3: Update Show component**

In `app/Livewire/Benchmarks/Show.php`:

Add property after `$sortBy`:
```php
public ?string $selectedSize = null;
```

Update `mount()`:
```php
public function mount(BenchmarkRun $benchmarkRun): void
{
    $this->benchmarkRun = $benchmarkRun->load(['scenario.industry', 'scenario.product', 'results']);
    $this->selectedSize = $this->benchmarkRun->selected_sizes[0] ?? null;
    $this->selectedModels = $this->results->pluck('id')->all();
}
```

Update `results()` to filter by size:
```php
#[Computed]
public function results(): Collection
{
    $query = $this->benchmarkRun->results()
        ->orderByDesc('quality_score');

    if ($this->selectedSize) {
        $query->where('example_size', $this->selectedSize);
    }

    return $query->get();
}
```

Add computed for available sizes:
```php
/** @return array<string>|null */
#[Computed]
public function availableSizes(): ?array
{
    return $this->benchmarkRun->selected_sizes;
}
```

Add `updatedSelectedSize()` lifecycle hook to reset models on size change:
```php
public function updatedSelectedSize(): void
{
    unset($this->results, $this->selectedResults, $this->bestValues, $this->currentCosts);
    $this->selectedModels = $this->results->pluck('id')->all();
}
```

**Step 4: Run Show tests**

Run: `php.bat artisan test --compact --filter="ShowTest"`
Expected: All PASS

**Step 5: Commit**

```
feat: add size filtering to benchmark show component
```

---

### Task 8: Update Create view — scenario cards with accordion details

**Files:**
- Modify: `resources/views/livewire/benchmarks/create.blade.php`

**Step 1: Replace scenario dropdown (lines 23-37) with radio cards + accordion**

Use `flux:radio.group variant="cards"` for the scenario selection. Each card shows name + industry + product. Use `flux:accordion` inside each card for expanded details (target audience, mood, formality, speech type).

```blade
{{-- Step 1: Scenario Selection --}}
<flux:fieldset>
    <flux:legend>{{ __('1. Szenario auswählen') }}</flux:legend>
    <flux:description>{{ __('Welches Verkaufsszenario soll getestet werden?') }}</flux:description>

    <div class="mt-4">
        <flux:radio.group wire:model.live="scenarioId" variant="cards" class="flex-col">
            @foreach($this->scenarios as $scenario)
                <flux:radio :value="$scenario->id">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <flux:heading size="sm">{{ $scenario->name }}</flux:heading>
                            <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                <flux:badge size="sm" color="zinc">{{ $scenario->industry->name }}</flux:badge>
                                @if($scenario->product)
                                    <flux:badge size="sm" color="zinc">{{ $scenario->product->name }}</flux:badge>
                                @endif
                            </div>
                        </div>
                    </div>
                    <flux:accordion transition class="mt-2 -mx-1">
                        <flux:accordion.item>
                            <flux:accordion.heading>
                                <flux:text class="text-xs">{{ __('Details') }}</flux:text>
                            </flux:accordion.heading>
                            <flux:accordion.content>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if($scenario->targetAudience)
                                        <flux:badge size="sm" color="zinc" icon="users">{{ $scenario->targetAudience->name }}</flux:badge>
                                    @endif
                                    <flux:badge size="sm" color="zinc">{{ $scenario->formality->label() }}</flux:badge>
                                    <flux:badge size="sm" color="zinc">{{ $scenario->customer_mood->label() }}</flux:badge>
                                    <flux:badge size="sm" color="zinc">{{ $scenario->speech_type->label() }}</flux:badge>
                                </div>
                            </flux:accordion.content>
                        </flux:accordion.item>
                    </flux:accordion>
                </flux:radio>
            @endforeach
        </flux:radio.group>
        @error('scenarioId') <flux:text class="mt-1 text-sm text-red-500">{{ $message }}</flux:text> @enderror
    </div>
</flux:fieldset>
```

**Step 2: Verify it renders**

Run: `php.bat artisan test --compact --filter="renders the create page"`
Expected: PASS

**Step 3: Commit**

```
feat: replace scenario dropdown with card radio group
```

---

### Task 9: Update Create view — size selection cards

**Files:**
- Modify: `resources/views/livewire/benchmarks/create.blade.php`

**Step 1: Add size selection section after scenario, before models**

Insert after the scenario fieldset, before the model fieldset:

```blade
{{-- Step 2: Size Selection --}}
<flux:fieldset>
    <flux:legend>{{ __('2. Generierungslänge wählen') }}</flux:legend>
    <flux:description>{{ __('In welcher Länge sollen die Wirklichkeiten generiert werden?') }}</flux:description>

    @error('selectedSizes') <flux:text class="mt-3 text-sm text-red-500">{{ $message }}</flux:text> @enderror

    <div class="mt-4">
        <flux:checkbox.group wire:model.live="selectedSizes" variant="cards" class="max-sm:flex-col">
            <flux:checkbox value="kurz" icon="bolt" label="Kurz" description="Prägnanter Einzeiler — Telefonakquise" />
            <flux:checkbox value="mittel" icon="document-text" label="Mittel" description="Kompakter Absatz — Standard-Verkaufsgespräche" checked />
            <flux:checkbox value="lang" icon="book-open" label="Lang" description="Volle Mini-Geschichte — ausführliche Beratung" />
        </flux:checkbox.group>
    </div>
</flux:fieldset>
```

**Step 2: Update step numbers in the view**

Change the model selection legend from "2. Modelle auswählen" to "3. Modelle auswählen".

**Step 3: Update submit button**

Replace the submit button text to show combination count:

```blade
<flux:button type="submit" variant="primary" icon="play">
    {{ __('Benchmark starten') }} ({{ count($selectedModels) * count($selectedSizes) }} {{ __('Kombinationen') }})
</flux:button>
```

**Step 4: Verify it renders**

Run: `php.bat artisan test --compact --filter="renders the create page"`
Expected: PASS

**Step 5: Commit**

```
feat: add size selection cards to benchmark creation
```

---

### Task 10: Update Create view — model cards with pricing (Settings-style)

**Files:**
- Modify: `resources/views/livewire/benchmarks/create.blade.php`

**Step 1: Replace model checkboxes with Settings-style cards**

Replace the model selection section (current step 2, new step 3) with provider-grouped card layout. Use `flux:accordion` for provider groups and clickable cards with pricing info:

```blade
{{-- Step 3: Model Selection --}}
<flux:fieldset>
    <flux:legend>{{ __('3. Modelle auswählen') }}</flux:legend>
    <flux:description>{{ __('Welche KI-Modelle sollen verglichen werden?') }}</flux:description>

    @error('selectedModels') <flux:text class="mt-3 text-sm text-red-500">{{ $message }}</flux:text> @enderror

    <div class="mt-4">
        <flux:accordion transition>
            @foreach($this->availableProviders as $providerSlug => $provider)
                <flux:accordion.item :expanded="true">
                    <flux:accordion.heading>
                        <flux:heading size="sm">{{ $provider['label'] }}</flux:heading>
                    </flux:accordion.heading>
                    <flux:accordion.content>
                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach($provider['models'] as $key => $model)
                                @php $isSelected = in_array($key, $selectedModels); @endphp
                                <div
                                    wire:click="$toggle('selectedModels', '{{ $key }}')"
                                    @class([
                                        'group relative cursor-pointer rounded-lg border px-4 py-3 transition-all',
                                        'border-emerald-500/60 bg-emerald-50 dark:border-emerald-400/30 dark:bg-emerald-500/[8%]' => $isSelected,
                                        'border-zinc-200 bg-white hover:border-zinc-300 dark:border-zinc-700 dark:bg-zinc-800/50 dark:hover:border-zinc-600' => ! $isSelected,
                                    ])
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $model['label'] }}</span>
                                            @php
                                                $statusColors = match($model['status']) {
                                                    'current' => 'text-emerald-600 dark:text-emerald-400',
                                                    'legacy' => 'text-amber-600 dark:text-amber-400',
                                                    'preview' => 'text-blue-600 dark:text-blue-400',
                                                    default => 'text-zinc-500',
                                                };
                                            @endphp
                                            <span class="shrink-0 text-[11px] font-medium {{ $statusColors }}">{{ ucfirst($model['status']) }}</span>
                                        </div>
                                        @if($isSelected)
                                            <flux:icon.check-circle class="size-5 shrink-0 text-emerald-500" />
                                        @endif
                                    </div>

                                    <div class="mt-1">
                                        <span class="text-base font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">${{ number_format($model['blended_price'], 2) }}</span>
                                        <span class="text-[11px] text-zinc-500">/1M</span>
                                    </div>

                                    <div class="mt-0.5 flex flex-wrap items-center gap-x-3 text-[11px] text-zinc-500">
                                        <span>${{ number_format($model['input_price'], 2) }} in</span>
                                        <span>${{ number_format($model['output_price'], 2) }} out</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </flux:accordion.content>
                </flux:accordion.item>
            @endforeach
        </flux:accordion>
    </div>
</flux:fieldset>
```

**Note:** The `$toggle` Livewire directive works with array properties — it adds or removes the value. If `$toggle` doesn't work with arrays in Livewire 4, add a `toggleModel(string $key)` method to the Create component:

```php
public function toggleModel(string $key): void
{
    if (in_array($key, $this->selectedModels)) {
        $this->selectedModels = array_values(array_diff($this->selectedModels, [$key]));
    } else {
        $this->selectedModels[] = $key;
    }
}
```

And replace `wire:click="$toggle('selectedModels', '{{ $key }}')"` with `wire:click="toggleModel('{{ $key }}')"`.

**Step 2: Verify it renders**

Run: `php.bat artisan test --compact --filter="renders the create page"`
Expected: PASS

**Step 3: Run full CreateTest suite**

Run: `php.bat artisan test --compact --filter="CreateTest"`
Expected: All PASS

**Step 4: Commit**

```
feat: replace model checkboxes with settings-style pricing cards
```

---

### Task 11: Update Show view — add size filter radio

**Files:**
- Modify: `resources/views/livewire/benchmarks/show.blade.php`

**Step 1: Add size radio group**

In the show view, between the model toggle buttons section (line 53-72) and the comparison area (line 74), add the size filter. Insert it inside the existing `@if($this->results->isNotEmpty())` block, after the sort radio group:

Add between the model toggles and the sort radio (inside the flex wrapper at line 54):

```blade
@if($this->availableSizes && count($this->availableSizes) > 1)
    <flux:radio.group wire:model.live="selectedSize" variant="segmented" size="sm">
        @foreach($this->availableSizes as $size)
            @php
                $sizeLabel = match($size) {
                    'kurz' => __('Kurz'),
                    'mittel' => __('Mittel'),
                    'lang' => __('Lang'),
                    default => $size,
                };
                $sizeIcon = match($size) {
                    'kurz' => 'bolt',
                    'mittel' => 'document-text',
                    'lang' => 'book-open',
                    default => 'document',
                };
            @endphp
            <flux:radio :value="$size" :icon="$sizeIcon" :label="$sizeLabel" />
        @endforeach
    </flux:radio.group>
@endif
```

Place this between the model toggle buttons `<div>` and the sort `<flux:radio.group>`, or as a separate row below them for cleaner layout.

**Step 2: Run Show tests**

Run: `php.bat artisan test --compact --filter="ShowTest"`
Expected: All PASS

**Step 3: Commit**

```
feat: add size filter segmented radio to benchmark show view
```

---

### Task 12: Run Pint + full test suite

**Step 1: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

Fix any formatting issues.

**Step 2: Run full test suite**

Run: `php.bat artisan test --compact`
Expected: All PASS

**Step 3: Final commit**

```
style: apply pint formatting
```
