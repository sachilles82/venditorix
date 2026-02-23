# Scenario CRUD Flyout Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Add create, edit, copy, and delete functionality for BenchmarkScenarios via a flyout modal on the Benchmark Create page.

**Architecture:** All scenario CRUD logic lives in the existing `Benchmarks\Create` Livewire component. A `<flux:modal variant="flyout">` slides in from the right with a form mirroring `Scripts\Edit`. Scenario cards get Edit/Copy buttons; a "Neues Szenario" button opens an empty form.

**Tech Stack:** Livewire 4, Flux UI Pro (flyout modal), Pest 4, Tailwind CSS v4

**Design Doc:** `docs/plans/2026-02-23-scenario-crud-flyout-design.md`

**Reference files (read these before starting any task):**
- `app/Livewire/Benchmarks/Create.php` — component to modify
- `resources/views/livewire/benchmarks/create.blade.php` — view to modify
- `app/Livewire/Scripts/Edit.php` — pattern to follow for form fields/methods
- `resources/views/livewire/scripts/edit.blade.php` — pattern to follow for view structure
- `resources/views/components/belief-chips.blade.php` — reusable belief chips component
- `app/Models/BenchmarkScenario.php` — model (no changes needed)
- `tests/Feature/Scripts/CreateScriptTest.php` — test pattern to follow

---

### Task 1: Add scenario form properties and computed properties

**Files:**
- Modify: `app/Livewire/Benchmarks/Create.php`

**Step 1: Write the failing test**

Create `tests/Feature/Benchmarks/CreateBenchmarkScenarioTest.php`:

```php
<?php

use App\Enums\BeliefScope;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\TargetAudience;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->industry = Industry::factory()->create(['name' => 'Versicherung', 'user_id' => null]);
    $this->product = Product::factory()->forIndustry($this->industry)->create(['name' => 'Lebensversicherung', 'user_id' => null]);
    $this->generalBelief = Belief::factory()->general()->create(['text' => 'Verkäufer übertreiben']);
    $this->industryBelief = Belief::factory()->forIndustry($this->industry)->create(['text' => 'Versicherung zahlt nicht']);
    $this->productBelief = Belief::factory()->forProduct($this->product)->create(['text' => 'Rendite schlechter als Sparbuch']);
    $this->targetAudience = TargetAudience::factory()->create(['name' => 'Privatperson', 'user_id' => null]);
});

test('computed industries returns available industries', function () {
    $component = Livewire::test(\App\Livewire\Benchmarks\Create::class);
    expect($component->instance()->industries)->toHaveCount(1);
});

test('computed products returns products for selected industry', function () {
    $component = Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->set('industryId', $this->industry->id);
    expect($component->instance()->products)->toHaveCount(1);
});

test('computed products returns empty when no industry selected', function () {
    $component = Livewire::test(\App\Livewire\Benchmarks\Create::class);
    expect($component->instance()->products)->toHaveCount(0);
});

test('computed target audiences returns available target audiences', function () {
    $component = Livewire::test(\App\Livewire\Benchmarks\Create::class);
    expect($component->instance()->targetAudiences)->toHaveCount(1);
});

test('computed general beliefs returns general beliefs', function () {
    $component = Livewire::test(\App\Livewire\Benchmarks\Create::class);
    expect($component->instance()->generalBeliefs)->toHaveCount(1);
});

test('computed industry beliefs returns beliefs for selected industry', function () {
    $component = Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->set('industryId', $this->industry->id);
    expect($component->instance()->industryBeliefs)->toHaveCount(1);
});

test('computed product beliefs returns beliefs for selected product', function () {
    $component = Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id);
    expect($component->instance()->productBeliefs)->toHaveCount(1);
});
```

Run: `php.bat artisan test --compact --filter="CreateBenchmarkScenarioTest"`
Expected: FAIL — computed properties don't exist yet

**Step 2: Add properties and computed properties to Create component**

Modify `app/Livewire/Benchmarks/Create.php`. Add these imports at the top (after existing imports):

```php
use App\Enums\BeliefScope;
use App\Enums\CustomerMood;
use App\Enums\ExampleSize;
use App\Enums\Formality;
use App\Enums\SpeechType;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\TargetAudience;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
```

Add these properties after `$selectedSizes`:

```php
// -- Scenario form --
public ?string $scenarioMode = null;

public ?int $editingScenarioId = null;

public string $scenarioName = '';

public string $speechCategory = 'pos';

public ?string $speechType = null;

public ?int $industryId = null;

public ?int $productId = null;

public ?int $targetAudienceId = null;

public string $formality = 'sie';

public string $customerMood = 'skeptisch';

/** @var array<int, int> */
public array $selectedBeliefIds = [];

public int $exampleCount = 3;

public string $exampleSize = 'mittel';

// -- Inline create fields --
public string $newIndustryName = '';

public string $newProductName = '';

public string $newProductDescription = '';

public string $newTargetAudienceName = '';

public string $newTargetAudienceRole = 'entscheider';

public string $newTargetAudienceAgeGroup = '30-39';

public string $newTargetAudienceDescription = '';

public string $newBeliefText = '';

public string $newBeliefScope = 'general';
```

Add computed properties (after existing `availableProviders()` method):

```php
/** @return EloquentCollection<int, Industry> */
#[Computed]
public function industries(): EloquentCollection
{
    return Industry::availableFor(Auth::user())->orderBy('name')->get();
}

/** @return EloquentCollection<int, Product> */
#[Computed]
public function products(): EloquentCollection
{
    if (! $this->industryId) {
        return new EloquentCollection;
    }

    return Product::availableFor(Auth::user())
        ->forIndustry($this->industryId)
        ->orderBy('name')
        ->get();
}

/** @return EloquentCollection<int, TargetAudience> */
#[Computed]
public function targetAudiences(): EloquentCollection
{
    return TargetAudience::availableFor(Auth::user())->orderBy('name')->get();
}

/** @return EloquentCollection<int, Belief> */
#[Computed]
public function generalBeliefs(): EloquentCollection
{
    return Belief::availableFor(Auth::user())->general()->orderBy('text')->get();
}

/** @return EloquentCollection<int, Belief> */
#[Computed]
public function industryBeliefs(): EloquentCollection
{
    if (! $this->industryId) {
        return new EloquentCollection;
    }

    return Belief::availableFor(Auth::user())
        ->forIndustry($this->industryId)
        ->orderBy('text')
        ->get();
}

/** @return EloquentCollection<int, Belief> */
#[Computed]
public function productBeliefs(): EloquentCollection
{
    if (! $this->productId) {
        return new EloquentCollection;
    }

    return Belief::availableFor(Auth::user())
        ->forProduct($this->productId)
        ->orderBy('text')
        ->get();
}
```

**Step 3: Run tests to verify they pass**

Run: `php.bat artisan test --compact --filter="CreateBenchmarkScenarioTest"`
Expected: PASS (7 tests)

**Step 4: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```bash
git add app/Livewire/Benchmarks/Create.php tests/Feature/Benchmarks/CreateBenchmarkScenarioTest.php
git commit -m "feat: add scenario form properties and computed properties to benchmark create"
```

---

### Task 2: Add scenario CRUD methods (create, edit, copy)

**Files:**
- Modify: `app/Livewire/Benchmarks/Create.php`
- Modify: `tests/Feature/Benchmarks/CreateBenchmarkScenarioTest.php`

**Step 1: Write the failing tests**

Append to `tests/Feature/Benchmarks/CreateBenchmarkScenarioTest.php`:

```php
test('openCreateScenario sets mode and resets form', function () {
    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->set('scenarioName', 'leftover')
        ->call('openCreateScenario')
        ->assertSet('scenarioMode', 'create')
        ->assertSet('editingScenarioId', null)
        ->assertSet('scenarioName', '');
});

test('saveScenario in create mode creates a new scenario with beliefs', function () {
    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->call('openCreateScenario')
        ->set('scenarioName', 'Neues Test-Szenario')
        ->set('speechCategory', 'pos')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('formality', 'sie')
        ->set('customerMood', 'skeptisch')
        ->set('selectedBeliefIds', [$this->generalBelief->id, $this->industryBelief->id])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->call('saveScenario');

    $scenario = \App\Models\BenchmarkScenario::where('name', 'Neues Test-Szenario')->first();
    expect($scenario)->not->toBeNull()
        ->and($scenario->industry_id)->toBe($this->industry->id)
        ->and($scenario->product_id)->toBe($this->product->id)
        ->and($scenario->target_audience_id)->toBe($this->targetAudience->id)
        ->and($scenario->speech_type)->toBe(\App\Enums\SpeechType::VerkaufsleitfadenPos)
        ->and($scenario->formality)->toBe(\App\Enums\Formality::Sie)
        ->and($scenario->customer_mood)->toBe(\App\Enums\CustomerMood::Skeptisch)
        ->and($scenario->is_seeded)->toBeFalse()
        ->and($scenario->beliefs)->toHaveCount(2);
});

test('editScenario loads scenario data into form', function () {
    $scenario = \App\Models\BenchmarkScenario::factory()->create([
        'name' => 'Existing Scenario',
        'industry_id' => $this->industry->id,
        'product_id' => $this->product->id,
        'target_audience_id' => $this->targetAudience->id,
        'formality' => 'sie',
        'customer_mood' => 'skeptisch',
        'speech_type' => 'verkaufsleitfaden-pos',
    ]);
    $scenario->beliefs()->attach([$this->generalBelief->id]);

    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->call('editScenario', $scenario->id)
        ->assertSet('scenarioMode', 'edit')
        ->assertSet('editingScenarioId', $scenario->id)
        ->assertSet('scenarioName', 'Existing Scenario')
        ->assertSet('industryId', $this->industry->id)
        ->assertSet('productId', $this->product->id)
        ->assertSet('targetAudienceId', $this->targetAudience->id)
        ->assertSet('speechCategory', 'pos')
        ->assertSet('speechType', 'verkaufsleitfaden-pos')
        ->assertSet('selectedBeliefIds', [$this->generalBelief->id]);
});

test('saveScenario in edit mode updates existing scenario', function () {
    $scenario = \App\Models\BenchmarkScenario::factory()->create([
        'name' => 'Original Name',
        'industry_id' => $this->industry->id,
        'product_id' => $this->product->id,
        'target_audience_id' => $this->targetAudience->id,
    ]);
    $scenario->beliefs()->attach([$this->generalBelief->id]);

    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->call('editScenario', $scenario->id)
        ->set('scenarioName', 'Updated Name')
        ->call('saveScenario');

    expect($scenario->fresh()->name)->toBe('Updated Name');
});

test('copyScenario prefills form with copy prefix and sets mode to copy', function () {
    $scenario = \App\Models\BenchmarkScenario::factory()->create([
        'name' => 'Original Scenario',
        'industry_id' => $this->industry->id,
        'product_id' => $this->product->id,
        'target_audience_id' => $this->targetAudience->id,
    ]);
    $scenario->beliefs()->attach([$this->generalBelief->id]);

    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->call('copyScenario', $scenario->id)
        ->assertSet('scenarioMode', 'copy')
        ->assertSet('editingScenarioId', null)
        ->assertSet('scenarioName', 'Kopie von Original Scenario')
        ->assertSet('industryId', $this->industry->id)
        ->assertSet('selectedBeliefIds', [$this->generalBelief->id]);
});

test('saveScenario in copy mode creates a new scenario', function () {
    $scenario = \App\Models\BenchmarkScenario::factory()->create([
        'name' => 'Original',
        'industry_id' => $this->industry->id,
        'product_id' => $this->product->id,
        'target_audience_id' => $this->targetAudience->id,
        'speech_type' => 'verkaufsleitfaden-pos',
    ]);
    $scenario->beliefs()->attach([$this->generalBelief->id]);

    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->call('copyScenario', $scenario->id)
        ->set('scenarioName', 'Kopie von Original')
        ->call('saveScenario');

    expect(\App\Models\BenchmarkScenario::where('name', 'Kopie von Original')->count())->toBe(1)
        ->and(\App\Models\BenchmarkScenario::count())->toBe(2);
});

test('saveScenario validates required fields', function () {
    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->call('openCreateScenario')
        ->set('scenarioName', '')
        ->call('saveScenario')
        ->assertHasErrors(['scenarioName', 'speechType', 'industryId']);
});

test('saveScenario auto-selects the newly created scenario', function () {
    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->call('openCreateScenario')
        ->set('scenarioName', 'Auto-Select Test')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('selectedBeliefIds', [$this->generalBelief->id])
        ->call('saveScenario')
        ->assertSet('scenarioId', fn ($id) => $id === \App\Models\BenchmarkScenario::where('name', 'Auto-Select Test')->first()->id);
});
```

Run: `php.bat artisan test --compact --filter="CreateBenchmarkScenarioTest"`
Expected: FAIL — methods don't exist yet

**Step 2: Implement CRUD methods**

Add these methods to `app/Livewire/Benchmarks/Create.php` (before `render()`):

```php
public function openCreateScenario(): void
{
    $this->resetScenarioForm();
    $this->scenarioMode = 'create';
    $this->modal('scenario-form')->show();
}

public function editScenario(int $id): void
{
    $this->loadScenarioIntoForm($id);
    $this->scenarioMode = 'edit';
    $this->editingScenarioId = $id;
    $this->modal('scenario-form')->show();
}

public function copyScenario(int $id): void
{
    $this->loadScenarioIntoForm($id);
    $this->scenarioMode = 'copy';
    $this->editingScenarioId = null;
    $this->scenarioName = 'Kopie von ' . $this->scenarioName;
    $this->modal('scenario-form')->show();
}

public function saveScenario(): void
{
    $validated = $this->validate([
        'scenarioName' => ['required', 'string', 'max:255'],
        'speechType' => ['required', 'string', Rule::enum(SpeechType::class)],
        'industryId' => ['required', 'integer', 'exists:industries,id'],
        'productId' => ['nullable', 'integer', 'exists:products,id'],
        'targetAudienceId' => ['nullable', 'integer', 'exists:target_audiences,id'],
        'formality' => ['required', 'string', Rule::enum(Formality::class)],
        'customerMood' => ['required', 'string', Rule::enum(CustomerMood::class)],
        'selectedBeliefIds' => ['required', 'array', 'min:1'],
        'selectedBeliefIds.*' => ['integer', 'exists:beliefs,id'],
        'exampleCount' => ['required', 'integer', 'min:2', 'max:4'],
        'exampleSize' => ['required', 'string', 'in:kurz,mittel,lang'],
    ]);

    $data = [
        'name' => $validated['scenarioName'],
        'speech_type' => $validated['speechType'],
        'industry_id' => $validated['industryId'],
        'product_id' => $validated['productId'],
        'target_audience_id' => $validated['targetAudienceId'],
        'formality' => $validated['formality'],
        'customer_mood' => $validated['customerMood'],
        'example_count' => $validated['exampleCount'],
        'example_size' => $validated['exampleSize'],
        'is_seeded' => false,
    ];

    if ($this->scenarioMode === 'edit' && $this->editingScenarioId) {
        $scenario = BenchmarkScenario::findOrFail($this->editingScenarioId);
        $scenario->update($data);
    } else {
        $scenario = BenchmarkScenario::create($data);
    }

    $scenario->beliefs()->sync($validated['selectedBeliefIds']);

    $this->scenarioId = $scenario->id;
    unset($this->scenarios);
    $this->modal('scenario-form')->close();
    $this->resetScenarioForm();
}

public function deleteScenario(): void
{
    if (! $this->editingScenarioId) {
        return;
    }

    $scenario = BenchmarkScenario::findOrFail($this->editingScenarioId);

    if ($scenario->is_seeded) {
        return;
    }

    $scenario->beliefs()->detach();
    $scenario->delete();

    if ($this->scenarioId === $this->editingScenarioId) {
        $this->scenarioId = null;
    }

    unset($this->scenarios);
    $this->modal('scenario-form')->close();
    $this->modal('delete-scenario-confirm')->close();
    $this->resetScenarioForm();
}

public function updatedSpeechCategory(): void
{
    $this->speechType = null;
}

public function updatedIndustryId(): void
{
    $this->productId = null;
    unset($this->products);

    $generalBeliefIds = Belief::availableFor(Auth::user())
        ->general()
        ->pluck('id')
        ->all();

    $this->selectedBeliefIds = array_values(array_filter(
        $this->selectedBeliefIds,
        fn (int $id) => in_array($id, $generalBeliefIds),
    ));

    unset($this->industryBeliefs);
    unset($this->productBeliefs);
}

public function updatedProductId(): void
{
    $productBeliefIds = $this->productBeliefs->pluck('id')->all();

    $this->selectedBeliefIds = array_values(array_filter(
        $this->selectedBeliefIds,
        fn (int $id) => ! in_array($id, $productBeliefIds),
    ));

    unset($this->productBeliefs);
}

public function toggleBelief(int $id): void
{
    if (in_array($id, $this->selectedBeliefIds)) {
        $this->selectedBeliefIds = array_values(array_filter(
            $this->selectedBeliefIds,
            fn (int $beliefId) => $beliefId !== $id,
        ));
    } else {
        $this->selectedBeliefIds[] = $id;
    }
}

private function loadScenarioIntoForm(int $id): void
{
    $scenario = BenchmarkScenario::with('beliefs')->findOrFail($id);

    $this->scenarioName = $scenario->name;
    $this->speechType = $scenario->speech_type->value;
    $this->speechCategory = $scenario->speech_type->category();
    $this->industryId = $scenario->industry_id;
    $this->productId = $scenario->product_id;
    $this->targetAudienceId = $scenario->target_audience_id;
    $this->formality = $scenario->formality->value;
    $this->customerMood = $scenario->customer_mood->value;
    $this->selectedBeliefIds = $scenario->beliefs->pluck('id')->all();
    $this->exampleCount = $scenario->example_count;
    $this->exampleSize = $scenario->example_size->value;
}

private function resetScenarioForm(): void
{
    $this->scenarioMode = null;
    $this->editingScenarioId = null;
    $this->scenarioName = '';
    $this->speechCategory = 'pos';
    $this->speechType = null;
    $this->industryId = null;
    $this->productId = null;
    $this->targetAudienceId = null;
    $this->formality = 'sie';
    $this->customerMood = 'skeptisch';
    $this->selectedBeliefIds = [];
    $this->exampleCount = 3;
    $this->exampleSize = 'mittel';
    $this->newIndustryName = '';
    $this->newProductName = '';
    $this->newProductDescription = '';
    $this->newTargetAudienceName = '';
    $this->newTargetAudienceRole = 'entscheider';
    $this->newTargetAudienceAgeGroup = '30-39';
    $this->newTargetAudienceDescription = '';
    $this->newBeliefText = '';
    $this->newBeliefScope = 'general';
}
```

**Step 3: Run tests to verify they pass**

Run: `php.bat artisan test --compact --filter="CreateBenchmarkScenarioTest"`
Expected: PASS (all tests)

**Step 4: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```bash
git add app/Livewire/Benchmarks/Create.php tests/Feature/Benchmarks/CreateBenchmarkScenarioTest.php
git commit -m "feat: add scenario CRUD methods (create, edit, copy, delete)"
```

---

### Task 3: Add inline entity creation methods

**Files:**
- Modify: `app/Livewire/Benchmarks/Create.php`
- Modify: `tests/Feature/Benchmarks/CreateBenchmarkScenarioTest.php`

**Step 1: Write the failing tests**

Append to `tests/Feature/Benchmarks/CreateBenchmarkScenarioTest.php`:

```php
test('createIndustry creates new industry and sets industryId', function () {
    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->set('newIndustryName', 'Pharma')
        ->call('createIndustry');

    $industry = Industry::where('name', 'Pharma')->first();
    expect($industry)->not->toBeNull()
        ->and($industry->user_id)->toBe($this->user->id);
});

test('createProduct creates new product for selected industry', function () {
    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->set('industryId', $this->industry->id)
        ->set('newProductName', 'Unfallversicherung')
        ->set('newProductDescription', 'Test')
        ->call('createProduct');

    $product = Product::where('name', 'Unfallversicherung')->first();
    expect($product)->not->toBeNull()
        ->and($product->industry_id)->toBe($this->industry->id)
        ->and($product->user_id)->toBe($this->user->id);
});

test('createTargetAudience creates new target audience', function () {
    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->set('newTargetAudienceName', 'Freelancer')
        ->set('newTargetAudienceRole', 'entscheider')
        ->set('newTargetAudienceAgeGroup', '30-39')
        ->call('createTargetAudience');

    $ta = TargetAudience::where('name', 'Freelancer')->first();
    expect($ta)->not->toBeNull()
        ->and($ta->user_id)->toBe($this->user->id);
});

test('createBelief creates new belief and auto-selects it', function () {
    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->set('industryId', $this->industry->id)
        ->set('newBeliefText', 'Neuer Glaubenssatz')
        ->set('newBeliefScope', 'industry')
        ->call('createBelief');

    $belief = Belief::where('text', 'Neuer Glaubenssatz')->first();
    expect($belief)->not->toBeNull()
        ->and($belief->scope)->toBe(BeliefScope::Industry)
        ->and($belief->industry_id)->toBe($this->industry->id)
        ->and($belief->user_id)->toBe($this->user->id);
});

test('toggleBelief adds and removes beliefs', function () {
    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->call('toggleBelief', $this->generalBelief->id)
        ->assertSet('selectedBeliefIds', [$this->generalBelief->id])
        ->call('toggleBelief', $this->generalBelief->id)
        ->assertSet('selectedBeliefIds', []);
});

test('changing industry resets product and belief selections', function () {
    $otherIndustry = Industry::factory()->create();

    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->set('industryId', $this->industry->id)
        ->call('toggleBelief', $this->industryBelief->id)
        ->set('industryId', $otherIndustry->id)
        ->assertSet('productId', null)
        ->assertSet('selectedBeliefIds', fn ($ids) => ! in_array($this->industryBelief->id, $ids));
});

test('switching speech category resets speech type', function () {
    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->set('speechCategory', 'telefon')
        ->set('speechType', 'termine-neukunden')
        ->set('speechCategory', 'pos')
        ->assertSet('speechType', null);
});

test('deleteScenario removes non-seeded scenario', function () {
    $scenario = \App\Models\BenchmarkScenario::factory()->create([
        'industry_id' => $this->industry->id,
        'is_seeded' => false,
    ]);

    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->call('editScenario', $scenario->id)
        ->call('deleteScenario');

    expect(\App\Models\BenchmarkScenario::find($scenario->id))->toBeNull();
});

test('deleteScenario does not remove seeded scenario', function () {
    $scenario = \App\Models\BenchmarkScenario::factory()->seeded()->create([
        'industry_id' => $this->industry->id,
    ]);

    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->call('editScenario', $scenario->id)
        ->call('deleteScenario');

    expect(\App\Models\BenchmarkScenario::find($scenario->id))->not->toBeNull();
});
```

Run: `php.bat artisan test --compact --filter="CreateBenchmarkScenarioTest"`
Expected: FAIL — inline create methods don't exist yet

**Step 2: Add inline entity creation methods**

Add to `app/Livewire/Benchmarks/Create.php` (before `render()`):

```php
public function createIndustry(): void
{
    $validated = $this->validate([
        'newIndustryName' => ['required', 'string', 'max:255'],
    ]);

    $industry = Industry::firstOrCreate([
        'name' => $validated['newIndustryName'],
        'user_id' => Auth::id(),
    ]);

    $this->industryId = $industry->id;
    $this->newIndustryName = '';
    unset($this->industries);

    $this->modal('create-industry')->close();
}

public function createProduct(): void
{
    $validated = $this->validate([
        'newProductName' => ['required', 'string', 'max:255'],
        'newProductDescription' => ['nullable', 'string', 'max:1000'],
    ]);

    $product = Product::firstOrCreate(
        [
            'name' => $validated['newProductName'],
            'industry_id' => $this->industryId,
            'user_id' => Auth::id(),
        ],
        ['description' => $validated['newProductDescription'] ?: null],
    );

    $this->productId = $product->id;
    $this->newProductName = '';
    $this->newProductDescription = '';
    unset($this->products);

    $this->modal('create-product')->close();
}

public function createTargetAudience(): void
{
    $validated = $this->validate([
        'newTargetAudienceName' => ['required', 'string', 'max:255'],
        'newTargetAudienceRole' => ['required', 'string', 'in:entscheider,beeinflusser,nutzer'],
        'newTargetAudienceAgeGroup' => ['required', 'string', 'in:18-29,30-39,40-49,50-59,60+'],
        'newTargetAudienceDescription' => ['nullable', 'string', 'max:1000'],
    ]);

    $targetAudience = TargetAudience::firstOrCreate(
        [
            'name' => $validated['newTargetAudienceName'],
            'user_id' => Auth::id(),
        ],
        [
            'role' => $validated['newTargetAudienceRole'],
            'age_group' => $validated['newTargetAudienceAgeGroup'],
            'description' => $validated['newTargetAudienceDescription'] ?: null,
        ],
    );

    $this->targetAudienceId = $targetAudience->id;
    $this->newTargetAudienceName = '';
    $this->newTargetAudienceRole = 'entscheider';
    $this->newTargetAudienceAgeGroup = '30-39';
    $this->newTargetAudienceDescription = '';
    unset($this->targetAudiences);

    $this->modal('create-target-audience')->close();
}

public function createBelief(): void
{
    $this->validate([
        'newBeliefText' => ['required', 'string', 'max:500'],
    ]);

    $scope = BeliefScope::from($this->newBeliefScope);

    $belief = Belief::create([
        'text' => $this->newBeliefText,
        'scope' => $scope,
        'industry_id' => in_array($scope, [BeliefScope::Industry, BeliefScope::Product]) ? $this->industryId : null,
        'product_id' => $scope === BeliefScope::Product ? $this->productId : null,
        'user_id' => Auth::id(),
    ]);

    $this->selectedBeliefIds[] = $belief->id;
    $this->newBeliefText = '';
    $this->newBeliefScope = 'general';

    if ($scope === BeliefScope::General) {
        unset($this->generalBeliefs);
    } elseif ($scope === BeliefScope::Industry) {
        unset($this->industryBeliefs);
    } else {
        unset($this->productBeliefs);
    }

    $this->modal('create-belief')->close();
}
```

**Step 3: Run tests to verify they pass**

Run: `php.bat artisan test --compact --filter="CreateBenchmarkScenarioTest"`
Expected: PASS (all tests)

**Step 4: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```bash
git add app/Livewire/Benchmarks/Create.php tests/Feature/Benchmarks/CreateBenchmarkScenarioTest.php
git commit -m "feat: add inline entity creation methods for scenario form"
```

---

### Task 4: Update view — scenario cards with Edit/Copy/Create buttons

**Files:**
- Modify: `resources/views/livewire/benchmarks/create.blade.php`

**Step 1: Update the scenario section**

Replace the entire `Step 1: Scenario Selection` fieldset (lines 22-57 of `create.blade.php`) with:

```blade
{{-- Step 1: Scenario Selection --}}
<flux:fieldset>
    <div class="flex items-center justify-between">
        <div>
            <flux:legend>{{ __('1. Szenario auswählen') }}</flux:legend>
            <flux:description>{{ __('Welches Verkaufsszenario soll getestet werden?') }}</flux:description>
        </div>
        <flux:button size="sm" variant="primary" icon="plus" wire:click="openCreateScenario">
            {{ __('Neues Szenario') }}
        </flux:button>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-3">
        @foreach($this->scenarios as $scenario)
            @php $isSelected = $scenarioId === $scenario->id; @endphp
            <div
                wire:key="scenario-{{ $scenario->id }}"
                wire:click="$set('scenarioId', {{ $scenario->id }})"
                @class([
                    'group relative cursor-pointer rounded-lg border px-4 py-3 transition-all',
                    'border-emerald-500/60 bg-emerald-50 dark:border-emerald-400/30 dark:bg-emerald-500/[8%]' => $isSelected,
                    'border-zinc-200 bg-white hover:border-zinc-300 dark:border-zinc-700 dark:bg-zinc-800/50 dark:hover:border-zinc-600' => ! $isSelected,
                ])
            >
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $scenario->name }}</span>
                        @if($scenario->is_seeded)
                            <flux:badge size="sm" color="zinc" class="shrink-0">{{ __('Vorlage') }}</flux:badge>
                        @endif
                    </div>
                    @if($isSelected)
                        <flux:icon.check-circle class="size-5 shrink-0 text-emerald-500" />
                    @endif
                </div>
                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                    <flux:badge size="sm" color="zinc">{{ $scenario->industry->name }}</flux:badge>
                    @if($scenario->product)
                        <flux:badge size="sm" color="zinc">{{ $scenario->product->name }}</flux:badge>
                    @endif
                    <flux:badge size="sm" color="zinc">{{ $scenario->formality->label() }}</flux:badge>
                    <flux:badge size="sm" color="zinc">{{ $scenario->customer_mood->label() }}</flux:badge>
                </div>
                <div class="mt-2 flex items-center gap-1 border-t border-zinc-100 pt-2 dark:border-zinc-700/50">
                    <flux:button
                        size="xs"
                        variant="ghost"
                        icon="pencil-square"
                        wire:click.stop="editScenario({{ $scenario->id }})"
                    >
                        {{ __('Bearbeiten') }}
                    </flux:button>
                    <flux:button
                        size="xs"
                        variant="ghost"
                        icon="document-duplicate"
                        wire:click.stop="copyScenario({{ $scenario->id }})"
                    >
                        {{ __('Kopieren') }}
                    </flux:button>
                </div>
            </div>
        @endforeach
    </div>
    @error('scenarioId') <flux:text class="mt-1 text-sm text-red-500">{{ $message }}</flux:text> @enderror
</flux:fieldset>
```

**Step 2: Verify visually**

Open `https://venditorix.test/benchmarks/create` in the browser. Verify:
- "Neues Szenario" button appears top-right of section
- Each scenario card has "Bearbeiten" and "Kopieren" buttons at the bottom
- Seeded scenarios show a "Vorlage" badge
- Clicking Edit/Copy buttons does NOT select the scenario (due to `wire:click.stop`)

**Step 3: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 4: Commit**

```bash
git add resources/views/livewire/benchmarks/create.blade.php
git commit -m "feat: add edit, copy, create buttons to scenario cards"
```

---

### Task 5: Add flyout modal with scenario form

**Files:**
- Modify: `resources/views/livewire/benchmarks/create.blade.php`

**Step 1: Add the flyout modal and nested modals**

After the closing `</form>` tag (line 151 of `create.blade.php`), add:

```blade
{{-- Scenario Form Flyout --}}
<flux:modal name="scenario-form" variant="flyout" class="w-[28rem]">
    <form wire:submit="saveScenario" class="flex h-full flex-col">
        <div class="flex-1 space-y-6 overflow-y-auto">
            <div>
                <flux:heading size="lg">
                    @if($scenarioMode === 'edit')
                        {{ __('Szenario bearbeiten') }}
                    @elseif($scenarioMode === 'copy')
                        {{ __('Szenario kopieren') }}
                    @else
                        {{ __('Neues Szenario erstellen') }}
                    @endif
                </flux:heading>
                <flux:text class="mt-1">{{ __('Konfigurieren Sie die Parameter fuer das Verkaufsszenario.') }}</flux:text>
            </div>

            {{-- Name --}}
            <flux:input
                wire:model="scenarioName"
                :label="__('Szenario-Name')"
                :placeholder="__('z.B. Versicherung — Skeptischer GF')"
                required
            />

            {{-- Leitfaden --}}
            <div class="space-y-3">
                <flux:radio.group wire:model.live="speechCategory" :label="__('Gespraechsart')" variant="segmented">
                    <flux:radio value="telefon" label="Telefon" icon="phone" />
                    <flux:radio value="pos" label="POS" icon="building-storefront" />
                </flux:radio.group>

                <flux:radio.group wire:model="speechType" :label="__('Leitfaden')" variant="cards" class="flex-wrap">
                    @foreach(\App\Enums\SpeechType::forCategory($speechCategory) as $type)
                        <flux:radio :value="$type->value" :label="$type->label()" />
                    @endforeach
                </flux:radio.group>
                <flux:error name="speechType" />
            </div>

            {{-- Branche & Produkt --}}
            <div class="space-y-3">
                <flux:heading size="sm">{{ __('Branche & Produkt') }}</flux:heading>
                <div class="grid gap-3 sm:grid-cols-2">
                    <flux:select
                        wire:model.live="industryId"
                        variant="listbox"
                        :label="__('Branche')"
                        :placeholder="__('Branche waehlen...')"
                        required
                    >
                        @foreach($this->industries as $industry)
                            <flux:select.option :value="$industry->id">{{ $industry->name }}</flux:select.option>
                        @endforeach
                        <flux:select.option.create modal="create-industry">{{ __('Neue Branche erstellen') }}</flux:select.option.create>
                    </flux:select>

                    <flux:select
                        wire:model="productId"
                        variant="listbox"
                        :label="__('Produkt / Dienstleistung')"
                        :placeholder="__('Produkt waehlen...')"
                        :disabled="! $industryId"
                    >
                        @foreach($this->products as $product)
                            <flux:select.option :value="$product->id">{{ $product->name }}</flux:select.option>
                        @endforeach
                        @if($industryId)
                            <flux:select.option.create modal="create-product">{{ __('Neues Produkt erstellen') }}</flux:select.option.create>
                        @endif
                    </flux:select>
                </div>
            </div>

            {{-- Zielgruppe --}}
            <div class="space-y-3">
                <flux:heading size="sm">{{ __('Zielgruppe & Stimmung') }}</flux:heading>
                <flux:select
                    wire:model="targetAudienceId"
                    variant="listbox"
                    :label="__('Zielgruppe')"
                    :placeholder="__('Zielgruppe waehlen...')"
                >
                    @foreach($this->targetAudiences as $ta)
                        <flux:select.option :value="$ta->id">{{ $ta->name }}</flux:select.option>
                    @endforeach
                    <flux:select.option.create modal="create-target-audience">{{ __('Neue Zielgruppe erstellen') }}</flux:select.option.create>
                </flux:select>

                <flux:radio.group wire:model="formality" :label="__('Anrede')" variant="segmented">
                    @foreach(\App\Enums\Formality::cases() as $f)
                        <flux:radio :value="$f->value" :label="$f->label()" />
                    @endforeach
                </flux:radio.group>

                <flux:radio.group wire:model="customerMood" :label="__('Emotionaler Zustand')" variant="cards" class="flex-wrap">
                    @foreach(\App\Enums\CustomerMood::cases() as $mood)
                        <flux:radio :value="$mood->value" :label="$mood->label()" :description="$mood->description()" />
                    @endforeach
                </flux:radio.group>
            </div>

            {{-- Glaubenssaetze --}}
            <div class="space-y-3">
                <flux:heading size="sm">{{ __('Glaubenssaetze') }}</flux:heading>

                <x-belief-chips
                    :beliefs="$this->generalBeliefs"
                    :selected-belief-ids="$selectedBeliefIds"
                    scope="general"
                    :label="__('Allgemeine Vorbehalte')"
                />

                @if($industryId)
                    <x-belief-chips
                        :beliefs="$this->industryBeliefs"
                        :selected-belief-ids="$selectedBeliefIds"
                        scope="industry"
                        :label="__('Branchenspezifisch') . ': ' . $this->industries->firstWhere('id', $industryId)?->name"
                    />
                @endif

                @if($productId)
                    <x-belief-chips
                        :beliefs="$this->productBeliefs"
                        :selected-belief-ids="$selectedBeliefIds"
                        scope="product"
                        :label="__('Produktspezifisch') . ': ' . $this->products->firstWhere('id', $productId)?->name"
                    />
                @endif

                <flux:error name="selectedBeliefIds" />
            </div>

            {{-- Generierungseinstellungen --}}
            <div class="space-y-3">
                <flux:heading size="sm">{{ __('Generierungseinstellungen') }}</flux:heading>
                <div class="grid gap-3 sm:grid-cols-2">
                    <flux:select wire:model="exampleCount" :label="__('Anzahl Wirklichkeiten')">
                        <flux:select.option value="2">2</flux:select.option>
                        <flux:select.option value="3">3 ({{ __('Empfohlen') }})</flux:select.option>
                        <flux:select.option value="4">4</flux:select.option>
                    </flux:select>

                    <flux:select wire:model="exampleSize" :label="__('Ausfuehrlichkeit')">
                        <flux:select.option value="kurz">{{ __('Praegnanter Einzeiler') }}</flux:select.option>
                        <flux:select.option value="mittel">{{ __('Kompakter Absatz') }} ({{ __('Empfohlen') }})</flux:select.option>
                        <flux:select.option value="lang">{{ __('Volle Mini-Geschichte') }}</flux:select.option>
                    </flux:select>
                </div>
            </div>
        </div>

        {{-- Footer --}}
        <div class="mt-6 flex items-center justify-between border-t border-zinc-200 pt-4 dark:border-zinc-700">
            <div>
                @if($scenarioMode === 'edit' && $editingScenarioId)
                    @php $editingScenario = $this->scenarios->firstWhere('id', $editingScenarioId); @endphp
                    @if($editingScenario && ! $editingScenario->is_seeded)
                        <flux:button
                            size="sm"
                            variant="danger"
                            icon="trash"
                            x-on:click="$flux.modal('delete-scenario-confirm').show()"
                        >
                            {{ __('Loeschen') }}
                        </flux:button>
                    @endif
                @endif
            </div>
            <flux:button type="submit" variant="primary" icon="check">
                {{ __('Speichern') }}
            </flux:button>
        </div>
    </form>
</flux:modal>

{{-- Delete Confirmation --}}
<flux:modal name="delete-scenario-confirm" class="md:w-96">
    <div class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Szenario loeschen?') }}</flux:heading>
            <flux:text class="mt-2">{{ __('Dieses Szenario wird unwiderruflich geloescht. Bestehende Benchmark-Runs bleiben erhalten.') }}</flux:text>
        </div>
        <div class="flex justify-end gap-3">
            <flux:button variant="ghost" x-on:click="$flux.modal('delete-scenario-confirm').close()">
                {{ __('Abbrechen') }}
            </flux:button>
            <flux:button variant="danger" wire:click="deleteScenario" icon="trash">
                {{ __('Ja, loeschen') }}
            </flux:button>
        </div>
    </div>
</flux:modal>

{{-- Inline Create Modals --}}
<flux:modal name="create-industry" class="md:w-96">
    <form wire:submit="createIndustry" class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Neue Branche erstellen') }}</flux:heading>
            <flux:text class="mt-2">{{ __('Name der neuen Branche eingeben.') }}</flux:text>
        </div>
        <flux:input wire:model="newIndustryName" :label="__('Name')" :placeholder="__('z.B. Versicherung')" required />
        <div class="flex">
            <flux:spacer />
            <flux:button type="submit" variant="primary">{{ __('Erstellen') }}</flux:button>
        </div>
    </form>
</flux:modal>

<flux:modal name="create-product" class="md:w-96">
    <form wire:submit="createProduct" class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Neues Produkt erstellen') }}</flux:heading>
            <flux:text class="mt-2">{{ __('Produkt fuer die ausgewaehlte Branche erstellen.') }}</flux:text>
        </div>
        <flux:input wire:model="newProductName" :label="__('Name')" :placeholder="__('z.B. Lebensversicherung')" required />
        <flux:textarea wire:model="newProductDescription" :label="__('Beschreibung (optional)')" :placeholder="__('Kurze Beschreibung des Produkts...')" rows="3" />
        <div class="flex">
            <flux:spacer />
            <flux:button type="submit" variant="primary">{{ __('Erstellen') }}</flux:button>
        </div>
    </form>
</flux:modal>

<flux:modal name="create-target-audience" class="md:w-96">
    <form wire:submit="createTargetAudience" class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Neue Zielgruppe erstellen') }}</flux:heading>
            <flux:text class="mt-2">{{ __('Beschreiben Sie die Persona Ihres Gespraechspartners.') }}</flux:text>
        </div>
        <flux:input wire:model="newTargetAudienceName" :label="__('Name')" :placeholder="__('z.B. Geschaeftsfuehrer KMU')" required />
        <flux:radio.group wire:model="newTargetAudienceRole" :label="__('Rolle')" variant="segmented">
            @foreach(\App\Enums\TargetAudienceRole::cases() as $role)
                <flux:radio :value="$role->value" :label="$role->label()" />
            @endforeach
        </flux:radio.group>
        <flux:select wire:model="newTargetAudienceAgeGroup" :label="__('Altersgruppe')">
            @foreach(\App\Enums\AgeGroup::cases() as $ageGroup)
                <flux:select.option :value="$ageGroup->value">{{ $ageGroup->label() }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:textarea wire:model="newTargetAudienceDescription" :label="__('Beschreibung (optional)')" :placeholder="__('z.B. Konservativer Entscheider...')" rows="3" />
        <div class="flex">
            <flux:spacer />
            <flux:button type="submit" variant="primary">{{ __('Erstellen') }}</flux:button>
        </div>
    </form>
</flux:modal>

<flux:modal name="create-belief" class="md:w-96">
    <form wire:submit="createBelief" class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Neuen Glaubenssatz erstellen') }}</flux:heading>
            <flux:text class="mt-2">{{ __('Dieser Glaubenssatz wird dauerhaft gespeichert.') }}</flux:text>
        </div>
        <flux:textarea wire:model="newBeliefText" :label="__('Glaubenssatz')" :placeholder="__('z.B. Viele haben erlebt, dass...')" rows="3" required />
        <div class="flex">
            <flux:spacer />
            <flux:button type="submit" variant="primary">{{ __('Erstellen') }}</flux:button>
        </div>
    </form>
</flux:modal>
```

**Step 2: Verify visually**

Open `https://venditorix.test/benchmarks/create`. Test:
- Click "Neues Szenario" → Flyout opens from right with empty form
- Click "Bearbeiten" on a card → Flyout opens pre-filled
- Click "Kopieren" on a card → Flyout opens with "Kopie von ..." name
- Fill form and save → Flyout closes, new scenario appears in list
- SpeechType cards update when switching Telefon/POS
- Inline create modals for Industry/Product/TargetAudience/Belief work

**Step 3: Run existing tests to make sure nothing broke**

Run: `php.bat artisan test --compact --filter="CreateBenchmarkScenarioTest"`
Expected: PASS (all tests)

**Step 4: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```bash
git add resources/views/livewire/benchmarks/create.blade.php
git commit -m "feat: add scenario CRUD flyout modal and inline create modals"
```

---

### Task 6: Final verification and cleanup

**Step 1: Run the full test suite (benchmark-related)**

Run: `php.bat artisan test --compact --filter="CreateBenchmarkScenarioTest"`
Expected: PASS (all tests)

**Step 2: Run Pint on all changed files**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 3: Verify the page renders**

Run: `php.bat artisan route:list --name=benchmarks`
Expected: All benchmark routes listed, no errors

**Step 4: Final commit if any cleanup was needed**

Only commit if Pint or tests required changes.
