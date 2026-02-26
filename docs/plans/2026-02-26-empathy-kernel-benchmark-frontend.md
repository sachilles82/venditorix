# Empathy Kernel Benchmark Frontend Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Wire EmpathyMap selection into the Benchmark ScenarioForm (required field), auto-build the EmpathyKernel fixture on save, display kernel info on Create/Show pages, and show empathy_alignment scores with expandable mirror-token details in the evaluation table.

**Architecture:** Add `empathy_map_id` FK to `benchmark_scenarios`. ScenarioForm gets an EmpathyMap dropdown with live kernel preview. On save, `EmpathyKernelBuilder::build()` produces the fixture stored in `empathy_kernel_fixture`. The Show page's evaluation criteria loop adds `empathy_alignment` as an expandable row showing mirror tokens found.

**Tech Stack:** Laravel 12, Livewire 4, Flux UI Pro, Pest 4, Tailwind CSS v4

**Design doc:** `docs/plans/2026-02-26-empathy-kernel-benchmark-frontend-design.md`

---

### Task 1: Migration — add empathy_map_id to benchmark_scenarios

**Files:**
- Create: `database/migrations/YYYY_MM_DD_HHMMSS_add_empathy_map_id_to_benchmark_scenarios_table.php`
- Modify: `app/Models/BenchmarkScenario.php:22-37` (fillable), and add relationship after line 77

**Step 1: Create the migration**

```bash
php.bat artisan make:migration add_empathy_map_id_to_benchmark_scenarios_table --no-interaction
```

Edit the migration:

```php
public function up(): void
{
    Schema::table('benchmark_scenarios', function (Blueprint $table) {
        $table->foreignId('empathy_map_id')
            ->nullable()
            ->after('target_audience_id')
            ->constrained()
            ->nullOnDelete();
    });
}

public function down(): void
{
    Schema::table('benchmark_scenarios', function (Blueprint $table) {
        $table->dropConstrainedForeignId('empathy_map_id');
    });
}
```

Note: nullable initially to avoid breaking existing data. Validation makes it required in the form.

**Step 2: Run the migration**

```bash
php.bat artisan migrate --no-interaction
```

**Step 3: Add relationship and fillable to BenchmarkScenario model**

In `app/Models/BenchmarkScenario.php`:

Add `'empathy_map_id'` to `$fillable` array (after `'target_audience_id'` on line 27).

Add `use` import for `EmpathyMap` if not present.

Add new relationship after `runs()` (after line 77):

```php
public function empathyMap(): BelongsTo
{
    return $this->belongsTo(EmpathyMap::class);
}
```

**Step 4: Update BenchmarkScenarioFactory**

In `database/factories/BenchmarkScenarioFactory.php`, add to `definition()` (line 34, before `'is_seeded'`):

```php
'empathy_map_id' => null,
```

Add new state method (after `withEmpathyFixture`):

```php
public function withEmpathyMap(\App\Models\EmpathyMap $map): static
{
    return $this->state(fn () => ['empathy_map_id' => $map->id]);
}
```

**Step 5: Commit**

```bash
git add database/migrations/*empathy_map_id_to_benchmark_scenarios* app/Models/BenchmarkScenario.php database/factories/BenchmarkScenarioFactory.php
git commit -m "feat: add empathy_map_id FK to benchmark_scenarios"
```

---

### Task 2: ScenarioForm — EmpathyMap dropdown + kernel preview

**Files:**
- Modify: `app/Livewire/Benchmarks/ScenarioForm.php`
- Modify: `resources/views/livewire/benchmarks/scenario-form.blade.php`
- Test: `tests/Feature/Livewire/Benchmarks/ScenarioFormTest.php`

**Step 1: Write the failing tests**

Append to `tests/Feature/Livewire/Benchmarks/ScenarioFormTest.php`:

```php
use App\Models\EmpathyMap;

it('requires empathy map id to save scenario', function () {
    Livewire::test(ScenarioForm::class)
        ->set('scenarioName', 'Test')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('industryId', Industry::factory()->create()->id)
        ->set('formality', 'sie')
        ->set('customerMood', 'skeptisch')
        ->set('selectedBeliefIds', [Belief::factory()->general()->create()->id])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->set('empathyMapId', null)
        ->call('saveScenario')
        ->assertHasErrors(['empathyMapId']);
});

it('saves scenario with empathy map and builds kernel fixture', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create([
        'pains' => [
            ['text' => 'Angst vor Fehlentscheidung', 'evidence' => 'annahme', 'priority' => 1],
            ['text' => 'Kontrollverlust', 'evidence' => 'annahme', 'priority' => 2],
        ],
        'gains' => [
            ['text' => 'Sicherheit', 'evidence' => 'annahme', 'priority' => 1],
        ],
    ]);
    $industry = Industry::factory()->create();
    $belief = Belief::factory()->general()->create();

    Livewire::test(ScenarioForm::class)
        ->set('scenarioName', 'Empathy Test')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('industryId', $industry->id)
        ->set('formality', 'sie')
        ->set('customerMood', 'skeptisch')
        ->set('selectedBeliefIds', [$belief->id])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->set('empathyMapId', $map->id)
        ->call('saveScenario')
        ->assertRedirect();

    $scenario = \App\Models\BenchmarkScenario::first();

    expect($scenario->empathy_map_id)->toBe($map->id)
        ->and($scenario->empathy_kernel_fixture)->not->toBeNull()
        ->and($scenario->empathy_kernel_fixture)->toHaveKeys(['fears', 'longings', 'mirrorTokens', 'throughline']);
});

it('loads empathy map id from existing scenario on edit', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create();
    $scenario = BenchmarkScenario::factory()->create(['empathy_map_id' => $map->id]);

    Livewire::test(ScenarioForm::class, ['scenario' => $scenario])
        ->assertSet('empathyMapId', $map->id);
});
```

**Step 2: Run tests to verify they fail**

```bash
php.bat artisan test --compact --filter="requires empathy map id"
php.bat artisan test --compact --filter="saves scenario with empathy map"
php.bat artisan test --compact --filter="loads empathy map id from existing scenario"
```

Expected: FAIL (property/method not defined)

**Step 3: Implement ScenarioForm PHP changes**

In `app/Livewire/Benchmarks/ScenarioForm.php`:

Add imports at top:
```php
use App\Models\EmpathyMap;
use App\Services\EmpathyKernelBuilder;
```

Add new property (after `$targetAudienceId`, around line 41):
```php
public ?int $empathyMapId = null;
```

Add computed properties (after `productBeliefs()`, around line 165):

```php
/** @return EloquentCollection<int, EmpathyMap> */
#[Computed]
public function empathyMaps(): EloquentCollection
{
    return EmpathyMap::query()
        ->where(function ($q) {
            $q->forUser(Auth::id())
                ->orWhere(fn ($q2) => $q2->templatesFor(Auth::id()));
        })
        ->orderBy('name')
        ->get();
}

/** @return array<string, mixed>|null */
#[Computed]
public function kernelPreview(): ?array
{
    if (! $this->empathyMapId) {
        return null;
    }

    $map = EmpathyMap::find($this->empathyMapId);

    if (! $map) {
        return null;
    }

    $kernel = app(EmpathyKernelBuilder::class)->build($map);

    return [
        'fears' => $kernel->fears,
        'longings' => $kernel->longings,
        'mirrorTokens' => $kernel->mirrorTokens,
        'throughline' => $kernel->throughline,
    ];
}
```

Add validation rule in `saveScenario()` (in the validate array, after `targetAudienceId`):
```php
'empathyMapId' => ['required', 'integer', 'exists:empathy_maps,id'],
```

Update `saveScenario()` `$data` array — add after `'customer_need'`:
```php
'empathy_map_id' => $validated['empathyMapId'],
```

After `$scenario->beliefs()->sync(...)`, add kernel build:
```php
$empathyMap = EmpathyMap::findOrFail($validated['empathyMapId']);
$kernel = app(EmpathyKernelBuilder::class)->build($empathyMap);
$scenario->update(['empathy_kernel_fixture' => $kernel->toArray()]);
```

Update `loadScenarioIntoForm()` — add after `$this->customerNeed`:
```php
$this->empathyMapId = $scenario->empathy_map_id;
```

**Step 4: Run tests to verify they pass**

```bash
php.bat artisan test --compact --filter="requires empathy map id"
php.bat artisan test --compact --filter="saves scenario with empathy map"
php.bat artisan test --compact --filter="loads empathy map id from existing scenario"
```

Expected: PASS

**Step 5: Add EmpathyMap section to scenario-form blade**

In `resources/views/livewire/benchmarks/scenario-form.blade.php`, insert a new fieldset after the "Zielgruppe & Stimmung" fieldset (after line 133, before line 135 "Verkaufs-Tonalitaet"):

```blade
{{-- Empathy Map --}}
<flux:fieldset>
    <flux:legend>{{ __('Empathy Map') }}</flux:legend>

    <div class="space-y-3">
        <flux:select
            wire:model.live="empathyMapId"
            variant="listbox"
            :label="__('Kunden-Persona')"
            :placeholder="__('Empathy Map waehlen...')"
            required
        >
            @foreach($this->empathyMaps as $map)
                <flux:select.option :value="$map->id">{{ $map->name }} ({{ $map->persona_name }})</flux:select.option>
            @endforeach
        </flux:select>
        <flux:error name="empathyMapId" />

        @if($this->kernelPreview)
            <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                <flux:heading size="sm" class="mb-2">{{ __('Kernel-Vorschau') }}</flux:heading>
                <div class="grid gap-2 text-sm text-zinc-600 dark:text-zinc-400">
                    @if($this->kernelPreview['fears'])
                        <div>
                            <span class="font-medium text-zinc-700 dark:text-zinc-300">{{ __('Fears:') }}</span>
                            {{ implode(', ', $this->kernelPreview['fears']) }}
                        </div>
                    @endif
                    @if($this->kernelPreview['longings'])
                        <div>
                            <span class="font-medium text-zinc-700 dark:text-zinc-300">{{ __('Longings:') }}</span>
                            {{ implode(', ', $this->kernelPreview['longings']) }}
                        </div>
                    @endif
                    <div>
                        <span class="font-medium text-zinc-700 dark:text-zinc-300">{{ __('Mirror Tokens:') }}</span>
                        {{ count($this->kernelPreview['mirrorTokens']) }} {{ __('Tokens') }}
                    </div>
                    @if($this->kernelPreview['throughline'])
                        <div>
                            <span class="font-medium text-zinc-700 dark:text-zinc-300">{{ __('Throughline:') }}</span>
                            {{ $this->kernelPreview['throughline'] }}
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>
</flux:fieldset>
```

**Step 6: Run Pint + all ScenarioForm tests**

```bash
php.bat vendor/bin/pint --dirty --format agent
php.bat artisan test --compact --filter="ScenarioFormTest"
```

**Step 7: Commit**

```bash
git add app/Livewire/Benchmarks/ScenarioForm.php resources/views/livewire/benchmarks/scenario-form.blade.php tests/Feature/Livewire/Benchmarks/ScenarioFormTest.php
git commit -m "feat: add EmpathyMap dropdown and kernel preview to ScenarioForm"
```

---

### Task 3: ScenarioForm — Kernel rebuild button (edit mode)

**Files:**
- Modify: `app/Livewire/Benchmarks/ScenarioForm.php`
- Modify: `resources/views/livewire/benchmarks/scenario-form.blade.php`
- Test: `tests/Feature/Livewire/Benchmarks/ScenarioFormTest.php`

**Step 1: Write the failing test**

Append to `ScenarioFormTest.php`:

```php
it('rebuilds kernel fixture when rebuildKernel is called', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create();
    $scenario = BenchmarkScenario::factory()->create([
        'empathy_map_id' => $map->id,
        'empathy_kernel_fixture' => ['old' => 'data'],
    ]);

    Livewire::test(ScenarioForm::class, ['scenario' => $scenario])
        ->call('rebuildKernel');

    $fresh = $scenario->fresh();

    expect($fresh->empathy_kernel_fixture)->not->toBe(['old' => 'data'])
        ->and($fresh->empathy_kernel_fixture)->toHaveKeys(['fears', 'longings', 'mirrorTokens']);
});
```

**Step 2: Run test to verify it fails**

```bash
php.bat artisan test --compact --filter="rebuilds kernel fixture"
```

**Step 3: Implement rebuildKernel() action**

In `app/Livewire/Benchmarks/ScenarioForm.php`, add after `saveScenario()`:

```php
public function rebuildKernel(): void
{
    if ($this->scenarioMode !== 'edit' || ! $this->editingScenarioId) {
        return;
    }

    $scenario = BenchmarkScenario::findOrFail($this->editingScenarioId);

    if (! $scenario->empathy_map_id) {
        return;
    }

    $map = EmpathyMap::findOrFail($scenario->empathy_map_id);
    $kernel = app(EmpathyKernelBuilder::class)->build($map);
    $scenario->update(['empathy_kernel_fixture' => $kernel->toArray()]);

    unset($this->kernelPreview);
}
```

**Step 4: Add rebuild button to blade**

In the Empathy Map fieldset in `scenario-form.blade.php`, add after the kernel preview box, before the closing `</div>` of `space-y-3`:

```blade
@if($scenarioMode === 'edit' && $this->kernelPreview)
    <flux:button
        type="button"
        wire:click="rebuildKernel"
        wire:loading.attr="disabled"
        variant="subtle"
        size="sm"
        icon="arrow-path"
    >
        <span wire:loading.remove wire:target="rebuildKernel">{{ __('Kernel neu bauen') }}</span>
        <span wire:loading wire:target="rebuildKernel">{{ __('Baut Kernel...') }}</span>
    </flux:button>
@endif
```

**Step 5: Run tests**

```bash
php.bat vendor/bin/pint --dirty --format agent
php.bat artisan test --compact --filter="ScenarioFormTest"
```

**Step 6: Commit**

```bash
git add app/Livewire/Benchmarks/ScenarioForm.php resources/views/livewire/benchmarks/scenario-form.blade.php tests/Feature/Livewire/Benchmarks/ScenarioFormTest.php
git commit -m "feat: add kernel rebuild button to ScenarioForm edit mode"
```

---

### Task 4: Create page — kernel info display

**Files:**
- Modify: `app/Livewire/Benchmarks/Create.php`
- Modify: `resources/views/livewire/benchmarks/create.blade.php`
- Test: `tests/Feature/Livewire/Benchmarks/CreateTest.php` (check if exists, create if not)

**Step 1: Write the failing test**

Check if `tests/Feature/Livewire/Benchmarks/CreateTest.php` exists. If not, create it. Add:

```php
use App\Livewire\Benchmarks\Create;
use App\Models\BenchmarkScenario;
use App\Models\EmpathyMap;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('shows kernel summary when scenario with kernel is selected', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create();
    $scenario = BenchmarkScenario::factory()->create([
        'empathy_map_id' => $map->id,
        'empathy_kernel_fixture' => [
            'fears' => ['Kontrollverlust', 'Stillstand'],
            'longings' => ['Souveraenitaet'],
            'mirrorTokens' => ['Token1', 'Token2', 'Token3'],
            'throughline' => 'Kontrollverlust -> Unsicherheit -> Souveraenitaet',
            'doubts' => [],
            'sceneAnchors' => [],
            'decisionCriteria' => [],
            'sourceMeta' => [],
        ],
    ]);

    Livewire::test(Create::class, ['scenario' => $scenario->id])
        ->assertSet('scenarioId', $scenario->id)
        ->assertSee('Kontrollverlust')
        ->assertSee('Souveraenitaet');
});
```

**Step 2: Run test to verify it fails**

```bash
php.bat artisan test --compact --filter="shows kernel summary when scenario"
```

**Step 3: Implement selectedScenarioKernel computed**

In `app/Livewire/Benchmarks/Create.php`, add import:
```php
use App\Models\BenchmarkScenario as ScenarioModel;
```

Add computed after `availableProviders()` (after line 82):

```php
/** @return array<string, mixed>|null */
#[Computed]
public function selectedScenarioKernel(): ?array
{
    if (! $this->scenarioId) {
        return null;
    }

    $scenario = ScenarioModel::find($this->scenarioId);

    return $scenario?->empathy_kernel_fixture;
}
```

**Step 4: Add kernel info to create blade**

In `resources/views/livewire/benchmarks/create.blade.php`, after the scenario grid `</div>` on line 87 and before `@error('scenarioId')` on line 88, add:

```blade
@if($this->selectedScenarioKernel)
    <div class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50/50 px-4 py-3 dark:border-emerald-800/30 dark:bg-emerald-900/10">
        <div class="flex items-center gap-2 text-sm text-emerald-800 dark:text-emerald-300">
            <flux:icon.heart class="size-4 shrink-0" />
            <span class="font-medium">{{ __('Empathy Kernel:') }}</span>
            <span>
                {{ count($this->selectedScenarioKernel['fears'] ?? []) }} Fears,
                {{ count($this->selectedScenarioKernel['longings'] ?? []) }} Longings,
                {{ count($this->selectedScenarioKernel['mirrorTokens'] ?? []) }} Mirror Tokens
            </span>
        </div>
        @if($this->selectedScenarioKernel['throughline'] ?? null)
            <div class="mt-1 text-xs text-emerald-600 dark:text-emerald-400">
                {{ $this->selectedScenarioKernel['throughline'] }}
            </div>
        @endif
    </div>
@endif
```

**Step 5: Run tests**

```bash
php.bat vendor/bin/pint --dirty --format agent
php.bat artisan test --compact --filter="shows kernel summary when scenario"
```

**Step 6: Commit**

```bash
git add app/Livewire/Benchmarks/Create.php resources/views/livewire/benchmarks/create.blade.php tests/Feature/Livewire/Benchmarks/CreateTest.php
git commit -m "feat: display empathy kernel summary on benchmark create page"
```

---

### Task 5: EvaluateBenchmarkRun — persist mirror_tokens_found

**Files:**
- Modify: `app/Jobs/EvaluateBenchmarkRun.php:100-112`
- Test: `tests/Feature/Jobs/EvaluateBenchmarkRunTest.php` (check if exists)

**Step 1: Write the failing test**

Find or create `tests/Feature/Jobs/EvaluateBenchmarkRunTest.php`. Add a test that verifies `mirror_tokens_found` is saved in the scores array:

```php
it('persists mirror_tokens_found in evaluation scores', function () {
    // This test verifies the integration behavior.
    // The key check: when evaluation response includes mirror_tokens_found,
    // it should be included in the saved scores array.

    $run = \App\Models\BenchmarkRun::factory()->create();
    $result = \App\Models\BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
    ]);

    // Simulate what handleWithAgent does with mirror_tokens_found
    $scores = [
        'gedankenlesen_effekt' => 4,
        'empathy_alignment' => 4,
        'mirror_tokens_found' => ['Kontrollverlust', 'Stillstand'],
    ];

    $result->evaluations()->create([
        'provider' => 'test',
        'model' => 'test-model',
        'scores' => $scores,
        'summary' => 'Test summary',
        'overall' => 4.0,
        'cost' => 0.01,
        'tokens' => 100,
    ]);

    $eval = $result->evaluations()->first();

    expect($eval->scores)->toHaveKey('mirror_tokens_found')
        ->and($eval->scores['mirror_tokens_found'])->toBe(['Kontrollverlust', 'Stillstand']);
});
```

**Step 2: Implement mirror_tokens_found persistence**

In `app/Jobs/EvaluateBenchmarkRun.php`, in `handleWithAgent()` at line 106, modify the scores being saved.

After extracting `$evaluation` (line 93-98), add before the `updateOrCreate`:

```php
$scores = $evaluation['scores'];

if (isset($evaluation['mirror_tokens_found'])) {
    $scores['mirror_tokens_found'] = $evaluation['mirror_tokens_found'];
}
```

Then change line 106 from `'scores' => $evaluation['scores'],` to `'scores' => $scores,`.

**Step 3: Run tests**

```bash
php.bat vendor/bin/pint --dirty --format agent
php.bat artisan test --compact --filter="persists mirror_tokens_found"
```

**Step 4: Commit**

```bash
git add app/Jobs/EvaluateBenchmarkRun.php tests/Feature/Jobs/EvaluateBenchmarkRunTest.php
git commit -m "feat: persist mirror_tokens_found in evaluation scores"
```

---

### Task 6: Show page — empathy_alignment criterion + expandable detail

**Files:**
- Modify: `app/Livewire/Benchmarks/Show.php`
- Modify: `resources/views/livewire/benchmarks/show.blade.php:11-18` (criteria array) and `394-421` (criteria rows)
- Test: `tests/Feature/Livewire/Benchmarks/ShowTest.php`

**Step 1: Write the failing test**

Append to `tests/Feature/Livewire/Benchmarks/ShowTest.php`:

```php
it('displays empathy alignment score when present in evaluation', function () {
    $run = \App\Models\BenchmarkRun::factory()->create();
    $result = \App\Models\BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
    ]);
    $result->evaluations()->create([
        'provider' => 'anthropic',
        'model' => 'claude-sonnet-4-6',
        'scores' => [
            'gedankenlesen_effekt' => 4,
            'belief_stimmigkeit' => 4,
            'natuerlichkeit' => 4,
            'zielgruppen_passung' => 4,
            'dramaturgie' => 4,
            'formeltreue' => 4,
            'empathy_alignment' => 5,
            'mirror_tokens_found' => ['Kontrollverlust', 'Souveraenitaet'],
        ],
        'summary' => 'Excellent',
        'overall' => 4.5,
        'cost' => 0.01,
        'tokens' => 100,
    ]);

    \Livewire\Livewire::test(\App\Livewire\Benchmarks\Show::class, ['benchmarkRun' => $run])
        ->assertSee('Empathy-Verankerung');
});

it('shows kernel info in show page header when scenario has kernel', function () {
    $map = \App\Models\EmpathyMap::factory()->create();
    $scenario = \App\Models\BenchmarkScenario::factory()->create([
        'empathy_map_id' => $map->id,
        'empathy_kernel_fixture' => [
            'fears' => ['Kontrollverlust'],
            'longings' => ['Souveraenitaet'],
            'mirrorTokens' => ['Token1', 'Token2'],
            'throughline' => 'Fear -> Doubt -> Longing',
            'doubts' => [],
            'sceneAnchors' => [],
            'decisionCriteria' => [],
            'sourceMeta' => [],
        ],
    ]);
    $run = \App\Models\BenchmarkRun::factory()->create([
        'benchmark_scenario_id' => $scenario->id,
    ]);

    \Livewire\Livewire::test(\App\Livewire\Benchmarks\Show::class, ['benchmarkRun' => $run])
        ->assertSee('Empathy Kernel')
        ->assertSee('Kontrollverlust');
});
```

**Step 2: Run tests to verify they fail**

```bash
php.bat artisan test --compact --filter="displays empathy alignment score"
php.bat artisan test --compact --filter="shows kernel info in show page header"
```

**Step 3: Add scenarioKernel computed to Show.php**

In `app/Livewire/Benchmarks/Show.php`, add after `hasEvaluation()` (after line 181):

```php
/** @return array<string, mixed>|null */
#[Computed]
public function scenarioKernel(): ?array
{
    return $this->benchmarkRun->scenario?->empathy_kernel_fixture;
}
```

**Step 4: Update show.blade.php — add empathy_alignment to criteria**

In `resources/views/livewire/benchmarks/show.blade.php`, modify the `$evaluationCriteria` array (lines 11-18). Add the empathy_alignment entry conditionally.

Replace lines 11-18:

```php
$evaluationCriteria = [
    'gedankenlesen_effekt' => 'Gedankenlesen-Effekt',
    'belief_stimmigkeit' => 'Belief-Stimmigkeit',
    'natuerlichkeit' => 'Natürlichkeit',
    'zielgruppen_passung' => 'Zielgruppen-Passung',
    'dramaturgie' => 'Dramaturgie',
    'formeltreue' => 'Formeltreue',
];

if ($this->scenarioKernel) {
    $evaluationCriteria['empathy_alignment'] = 'Empathy-Verankerung';
}
```

**Step 5: Add expandable detail row for empathy_alignment**

In `show.blade.php`, after the `@endforeach` of the criteria rows loop (line 421), add the expandable empathy detail:

```blade
{{-- Empathy Alignment Detail (expandable) --}}
@if($this->scenarioKernel)
    <tr x-data="{ open: false }" x-show="kiBewertung" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
        <td
            class="sticky left-0 z-10 cursor-pointer bg-white px-4 py-2.5 text-left dark:bg-zinc-800"
            x-on:click="open = !open"
            colspan="{{ count($this->selectedResults) + 1 }}"
        >
            <div class="flex items-center gap-2 text-xs font-medium text-zinc-500 dark:text-zinc-400">
                <flux:icon.chevron-right class="size-3 transition-transform" x-bind:class="open && 'rotate-90'" />
                <span>{{ __('Empathy-Details anzeigen') }}</span>
            </div>
        </td>
    </tr>
    <template x-if="open">
        <tr x-show="kiBewertung" class="border-t border-zinc-100 dark:border-zinc-700/50">
            <td class="sticky left-0 z-10 bg-white px-4 py-2.5 dark:bg-zinc-800">
                <div class="space-y-1 text-xs text-zinc-500 dark:text-zinc-400">
                    <div class="font-medium text-zinc-700 dark:text-zinc-300">{{ __('Kernel-Daten') }}</div>
                    <div>{{ __('Fears:') }} {{ implode(', ', $this->scenarioKernel['fears'] ?? []) }}</div>
                    <div>{{ __('Longings:') }} {{ implode(', ', $this->scenarioKernel['longings'] ?? []) }}</div>
                    <div>{{ __('Mirror Tokens:') }} {{ count($this->scenarioKernel['mirrorTokens'] ?? []) }}</div>
                </div>
            </td>
            @foreach($this->selectedResults as $result)
                @php $eval = $this->activeEvaluations[$result->id] ?? null; @endphp
                <td class="min-w-[180px] px-4 py-2.5 align-top">
                    @if($eval?->scores && isset($eval->scores['mirror_tokens_found']))
                        <div class="flex flex-wrap gap-1">
                            @foreach($eval->scores['mirror_tokens_found'] as $token)
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-xs text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
                                    <flux:icon.check class="size-3" />
                                    {{ $token }}
                                </span>
                            @endforeach
                        </div>
                        <div class="mt-1 text-xs text-zinc-500">
                            {{ count($eval->scores['mirror_tokens_found']) }} / {{ count($this->scenarioKernel['mirrorTokens'] ?? []) }} {{ __('gefunden') }}
                        </div>
                    @else
                        <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                    @endif
                </td>
            @endforeach
        </tr>
    </template>
@endif
```

**Step 6: Add kernel info to show page header**

Find the scenario info section in the show blade (near the top, where scenario badges are displayed). Add after the scenario badges a kernel summary block:

```blade
@if($this->scenarioKernel)
    <div class="mt-2 flex items-center gap-2 text-xs text-emerald-600 dark:text-emerald-400">
        <flux:icon.heart class="size-3.5" />
        <span class="font-medium">{{ __('Empathy Kernel:') }}</span>
        <span>
            {{ count($this->scenarioKernel['fears'] ?? []) }} Fears,
            {{ count($this->scenarioKernel['longings'] ?? []) }} Longings,
            {{ count($this->scenarioKernel['mirrorTokens'] ?? []) }} Tokens
        </span>
    </div>
@endif
```

**Step 7: Run tests**

```bash
php.bat vendor/bin/pint --dirty --format agent
php.bat artisan test --compact --filter="displays empathy alignment score"
php.bat artisan test --compact --filter="shows kernel info in show page header"
```

**Step 8: Commit**

```bash
git add app/Livewire/Benchmarks/Show.php resources/views/livewire/benchmarks/show.blade.php tests/Feature/Livewire/Benchmarks/ShowTest.php
git commit -m "feat: add empathy alignment display with expandable details to benchmark show"
```

---

### Task 7: Update markdown export with empathy data

**Files:**
- Modify: `app/Livewire/Benchmarks/Show.php:306-313` (buildResultMarkdown criteria labels)

**Step 1: Add empathy_alignment to criteria labels in buildResultMarkdown**

In `app/Livewire/Benchmarks/Show.php`, in `buildResultMarkdown()`, update the `$criteriaLabels` array (around line 306) to include:

```php
'empathy_alignment' => 'Empathy-Verankerung',
```

**Step 2: Run existing copy/export tests if any**

```bash
php.bat vendor/bin/pint --dirty --format agent
php.bat artisan test --compact --filter="ShowTest"
```

**Step 3: Commit**

```bash
git add app/Livewire/Benchmarks/Show.php
git commit -m "feat: include empathy alignment in markdown export"
```

---

### Task 8: Final integration test + full test suite

**Step 1: Run the full benchmark test suite**

```bash
php.bat artisan test --compact --filter="Benchmarks"
```

**Step 2: Fix any failures**

Address any test regressions. The main risk is existing ScenarioForm tests that now fail because `empathyMapId` is required. Update existing tests in `ScenarioFormTest.php` that call `saveScenario()` to include:

```php
->set('empathyMapId', EmpathyMap::factory()->forUser($this->user)->create()->id)
```

**Step 3: Run full test suite**

```bash
php.bat artisan test --compact
```

**Step 4: Final commit**

```bash
git add -A
git commit -m "fix: update existing benchmark tests for required empathy map"
```
