# Script Edit Feature Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Allow users to edit all Script metadata (except Leitfaden-Typ) after creation, with optional stage regeneration when AI-relevant fields change.

**Architecture:** A dedicated `Edit.php` Livewire component with its own route (`scripts/{script}/edit`), parallel to the existing `Create.php`. Original field values are tracked in `mount()` to detect AI-relevant changes in `update()`. Navigation links added to Show and Index pages.

**Tech Stack:** Livewire 4, Flux UI Pro, Pest 4, Laravel 12

---

### Task 1: Route & Empty Component Scaffold

**Files:**
- Modify: `routes/scripts.php:11` (add edit route before show route)
- Create: `app/Livewire/Scripts/Edit.php`
- Create: `resources/views/livewire/scripts/edit.blade.php`

**Step 1: Add the route**

In `routes/scripts.php`, add the edit route **before** the `scripts/{script}` show route (otherwise Laravel matches `edit` as a `{script}` parameter):

```php
Route::livewire('scripts/{script}/edit', Edit::class)->name('scripts.edit');
```

Add the import at the top:
```php
use App\Livewire\Scripts\Edit;
```

The full routes block becomes:
```php
Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('scripts', Index::class)->name('scripts.index');
    Route::livewire('scripts/create', Create::class)->name('scripts.create');
    Route::livewire('scripts/{script}/edit', Edit::class)->name('scripts.edit');
    Route::livewire('scripts/{script}', Show::class)->name('scripts.show');
});
```

**Step 2: Create minimal Edit component**

Create `app/Livewire/Scripts/Edit.php`:

```php
<?php

namespace App\Livewire\Scripts;

use App\Models\Script;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Edit extends Component
{
    public Script $script;

    public function mount(Script $script): void
    {
        abort_unless($script->user_id === Auth::id(), 403);
        $this->script = $script;
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.scripts.edit');
    }
}
```

**Step 3: Create minimal view**

Create `resources/views/livewire/scripts/edit.blade.php`:

```blade
<div>
    <flux:heading size="xl">{{ __('Script bearbeiten') }}: {{ $script->name }}</flux:heading>
</div>
```

**Step 4: Run a quick smoke test manually**

Run: `php artisan route:list --name=scripts`

Expected: See all 4 script routes including `scripts.edit`.

**Step 5: Commit**

```bash
git add routes/scripts.php app/Livewire/Scripts/Edit.php resources/views/livewire/scripts/edit.blade.php
git commit -m "feat: scaffold Edit component with route"
```

---

### Task 2: Authorization & Mount Tests

**Files:**
- Create: `tests/Feature/Livewire/Scripts/EditTest.php`

**Step 1: Write failing tests**

Create `tests/Feature/Livewire/Scripts/EditTest.php`:

```php
<?php

use App\Livewire\Scripts\Edit;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Script;
use App\Models\TargetAudience;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->industry = Industry::factory()->create(['user_id' => null]);
    $this->product = Product::factory()->forIndustry($this->industry)->create();
    $this->targetAudience = TargetAudience::factory()->create(['user_id' => $this->user->id]);
    $this->belief = Belief::factory()->general()->create();
    $this->script = Script::factory()->create([
        'user_id' => $this->user->id,
        'name' => 'Original Script',
        'industry_id' => $this->industry->id,
        'product_id' => $this->product->id,
        'target_audience_id' => $this->targetAudience->id,
        'formality' => 'du',
        'customer_mood' => 'genervt',
    ]);
    $this->script->beliefs()->sync([$this->belief->id]);
});

test('cannot edit another users script', function () {
    $otherUser = User::factory()->create();
    $otherScript = Script::factory()->create(['user_id' => $otherUser->id]);

    Livewire::test(Edit::class, ['script' => $otherScript])
        ->assertForbidden();
});

test('mount pre-fills properties from script', function () {
    Livewire::test(Edit::class, ['script' => $this->script])
        ->assertSet('name', 'Original Script')
        ->assertSet('industryId', $this->industry->id)
        ->assertSet('productId', $this->product->id)
        ->assertSet('targetAudienceId', $this->targetAudience->id)
        ->assertSet('formality', 'du')
        ->assertSet('customerMood', 'genervt')
        ->assertSet('selectedBeliefIds', [$this->belief->id]);
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter=EditTest`

Expected: The authorization test passes (already implemented in scaffold). The mount pre-fill test FAILS because properties don't exist yet.

**Step 3: Implement the full mount with properties**

Update `app/Livewire/Scripts/Edit.php` to add all properties and populate them in `mount()`:

```php
<?php

namespace App\Livewire\Scripts;

use App\Enums\BeliefScope;
use App\Enums\CustomerMood;
use App\Enums\Formality;
use App\Enums\ScriptStatus;
use App\Enums\SpeechType;
use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Script;
use App\Models\TargetAudience;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Edit extends Component
{
    public Script $script;

    public string $name = '';

    public string $speechCategory = '';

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

    public string $newIndustryName = '';

    public string $newProductName = '';

    public string $newProductDescription = '';

    public string $newTargetAudienceName = '';

    public string $newTargetAudienceRole = 'entscheider';

    public string $newTargetAudienceAgeGroup = '30-39';

    public string $newTargetAudienceDescription = '';

    public string $newBeliefText = '';

    public string $newBeliefScope = 'general';

    /** @var array<string, mixed> Original values for change detection */
    private array $originalValues = [];

    public function mount(Script $script): void
    {
        abort_unless($script->user_id === Auth::id(), 403);

        $this->script = $script->load(['industry', 'product', 'targetAudience', 'beliefs']);

        $this->name = $script->name;
        $this->speechType = $script->speech_type->value;
        $this->speechCategory = $script->speech_type->category();
        $this->industryId = $script->industry_id;
        $this->productId = $script->product_id;
        $this->targetAudienceId = $script->target_audience_id;
        $this->formality = $script->formality->value;
        $this->customerMood = $script->customer_mood->value;
        $this->selectedBeliefIds = $script->beliefs->pluck('id')->all();

        $latestStage = $script->stages()->latest('stage_number')->first();
        $this->exampleCount = $latestStage?->example_count ?? 3;
        $this->exampleSize = $latestStage?->example_size?->value ?? 'mittel';
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.scripts.edit');
    }
}
```

**Step 4: Run tests to verify they pass**

Run: `php artisan test --compact --filter=EditTest`

Expected: PASS (both tests).

**Step 5: Commit**

```bash
git add tests/Feature/Livewire/Scripts/EditTest.php app/Livewire/Scripts/Edit.php
git commit -m "feat: add Edit mount with property pre-fill and auth tests"
```

---

### Task 3: Update Method & Validation Tests

**Files:**
- Modify: `tests/Feature/Livewire/Scripts/EditTest.php`
- Modify: `app/Livewire/Scripts/Edit.php`

**Step 1: Write failing tests for update**

Append to `tests/Feature/Livewire/Scripts/EditTest.php`:

```php
test('update persists changes to script', function () {
    $newIndustry = Industry::factory()->create(['user_id' => null]);
    $newProduct = Product::factory()->forIndustry($newIndustry)->create();
    $newTargetAudience = TargetAudience::factory()->create(['user_id' => $this->user->id]);
    $newBelief = Belief::factory()->general()->create();

    Livewire::test(Edit::class, ['script' => $this->script])
        ->set('name', 'Updated Script')
        ->set('industryId', $newIndustry->id)
        ->set('productId', $newProduct->id)
        ->set('targetAudienceId', $newTargetAudience->id)
        ->set('formality', 'sie')
        ->set('customerMood', 'neugierig')
        ->set('selectedBeliefIds', [$newBelief->id])
        ->call('update');

    $this->script->refresh();
    expect($this->script->name)->toBe('Updated Script')
        ->and($this->script->industry_id)->toBe($newIndustry->id)
        ->and($this->script->product_id)->toBe($newProduct->id)
        ->and($this->script->target_audience_id)->toBe($newTargetAudience->id)
        ->and($this->script->formality)->toBe(Formality::Sie)
        ->and($this->script->customer_mood)->toBe(CustomerMood::Neugierig)
        ->and($this->script->beliefs->pluck('id')->all())->toBe([$newBelief->id]);
});

test('update validates required fields', function () {
    Livewire::test(Edit::class, ['script' => $this->script])
        ->set('name', '')
        ->call('update')
        ->assertHasErrors(['name']);
});

test('update validates formality enum', function () {
    Livewire::test(Edit::class, ['script' => $this->script])
        ->set('formality', 'invalid')
        ->call('update')
        ->assertHasErrors(['formality']);
});

test('update validates customer mood enum', function () {
    Livewire::test(Edit::class, ['script' => $this->script])
        ->set('customerMood', 'invalid')
        ->call('update')
        ->assertHasErrors(['customerMood']);
});

test('speech type remains unchanged after update', function () {
    $originalSpeechType = $this->script->speech_type;

    Livewire::test(Edit::class, ['script' => $this->script])
        ->set('name', 'Updated Name')
        ->call('update');

    $this->script->refresh();
    expect($this->script->speech_type)->toBe($originalSpeechType);
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter=EditTest`

Expected: FAIL — `update` method doesn't exist yet.

**Step 3: Implement update method**

Add to `app/Livewire/Scripts/Edit.php`:

```php
public function update(): void
{
    $validated = $this->validate([
        'name' => ['required', 'string', 'max:255'],
        'formality' => ['required', 'string', Rule::enum(Formality::class)],
        'customerMood' => ['required', 'string', Rule::enum(CustomerMood::class)],
        'industryId' => ['required', 'integer', 'exists:industries,id'],
        'productId' => ['required', 'integer', 'exists:products,id'],
        'targetAudienceId' => ['required', 'integer', 'exists:target_audiences,id'],
        'selectedBeliefIds' => ['required', 'array', 'min:1'],
        'selectedBeliefIds.*' => ['integer', 'exists:beliefs,id'],
        'exampleCount' => ['required', 'integer', 'min:2', 'max:4'],
        'exampleSize' => ['required', 'string', 'in:kurz,mittel,lang'],
    ]);

    $this->script->update([
        'name' => $validated['name'],
        'formality' => $validated['formality'],
        'customer_mood' => $validated['customerMood'],
        'industry_id' => $validated['industryId'],
        'product_id' => $validated['productId'],
        'target_audience_id' => $validated['targetAudienceId'],
    ]);

    $this->script->beliefs()->sync($validated['selectedBeliefIds']);

    $this->redirect(route('scripts.show', $this->script), navigate: true);
}
```

**Step 4: Run tests to verify they pass**

Run: `php artisan test --compact --filter=EditTest`

Expected: PASS (all tests).

**Step 5: Commit**

```bash
git add tests/Feature/Livewire/Scripts/EditTest.php app/Livewire/Scripts/Edit.php
git commit -m "feat: add update method with validation"
```

---

### Task 4: AI-Relevant Change Detection & Regeneration Modal

**Files:**
- Modify: `tests/Feature/Livewire/Scripts/EditTest.php`
- Modify: `app/Livewire/Scripts/Edit.php`

**Step 1: Write failing tests**

Append to `tests/Feature/Livewire/Scripts/EditTest.php`:

```php
use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\ScriptStage;
use Illuminate\Support\Facades\Bus;

test('update with ai-relevant changes shows regenerate modal', function () {
    ScriptStage::factory()->create([
        'script_id' => $this->script->id,
        'stage_number' => 1,
        'status' => StageStatus::Complete,
    ]);

    Livewire::test(Edit::class, ['script' => $this->script])
        ->set('formality', 'sie')
        ->call('update')
        ->assertSet('showRegenerateModal', true)
        ->assertNoRedirect();
});

test('update without ai-relevant changes redirects directly', function () {
    Livewire::test(Edit::class, ['script' => $this->script])
        ->set('name', 'Just a name change')
        ->call('update')
        ->assertRedirect(route('scripts.show', $this->script));
});

test('regenerate dispatches jobs for existing stages', function () {
    Bus::fake([GenerateScriptStage::class]);

    $stage = ScriptStage::factory()->create([
        'script_id' => $this->script->id,
        'stage_number' => 1,
        'status' => StageStatus::Complete,
    ]);

    Livewire::test(Edit::class, ['script' => $this->script])
        ->set('formality', 'sie')
        ->call('update')
        ->call('regenerateAndRedirect')
        ->assertRedirect(route('scripts.show', $this->script));

    Bus::assertDispatched(GenerateScriptStage::class);
});

test('skip regenerate redirects without dispatching jobs', function () {
    Bus::fake([GenerateScriptStage::class]);

    ScriptStage::factory()->create([
        'script_id' => $this->script->id,
        'stage_number' => 1,
        'status' => StageStatus::Complete,
    ]);

    Livewire::test(Edit::class, ['script' => $this->script])
        ->set('formality', 'sie')
        ->call('update')
        ->call('skipRegenerateAndRedirect')
        ->assertRedirect(route('scripts.show', $this->script));

    Bus::assertNotDispatched(GenerateScriptStage::class);
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter=EditTest`

Expected: FAIL — `showRegenerateModal` property doesn't exist, `regenerateAndRedirect` / `skipRegenerateAndRedirect` methods don't exist.

**Step 3: Implement change detection and regeneration**

Add property to Edit component:

```php
public bool $showRegenerateModal = false;
```

Track originals at end of `mount()`:

```php
$this->originalValues = [
    'industryId' => $this->industryId,
    'productId' => $this->productId,
    'targetAudienceId' => $this->targetAudienceId,
    'formality' => $this->formality,
    'customerMood' => $this->customerMood,
    'selectedBeliefIds' => $this->selectedBeliefIds,
];
```

Update the `update()` method — replace the redirect at the end with change detection:

```php
$hasAiRelevantChanges = $this->hasAiRelevantChanges($validated);
$hasExistingStages = $this->script->stages()->whereIn('status', [
    StageStatus::Complete->value,
    StageStatus::Edited->value,
])->exists();

if ($hasAiRelevantChanges && $hasExistingStages) {
    $this->showRegenerateModal = true;

    return;
}

$this->redirect(route('scripts.show', $this->script), navigate: true);
```

Add helper and action methods:

```php
private function hasAiRelevantChanges(array $validated): bool
{
    $sortedOriginalBeliefs = $this->originalValues['selectedBeliefIds'];
    sort($sortedOriginalBeliefs);
    $sortedNewBeliefs = $validated['selectedBeliefIds'];
    sort($sortedNewBeliefs);

    return $validated['industryId'] !== $this->originalValues['industryId']
        || $validated['productId'] !== $this->originalValues['productId']
        || $validated['targetAudienceId'] !== $this->originalValues['targetAudienceId']
        || $validated['formality'] !== $this->originalValues['formality']
        || $validated['customerMood'] !== $this->originalValues['customerMood']
        || $sortedNewBeliefs !== $sortedOriginalBeliefs;
}

public function regenerateAndRedirect(): void
{
    $stages = $this->script->stages()
        ->whereIn('status', [StageStatus::Complete->value, StageStatus::Edited->value])
        ->get();

    foreach ($stages as $stage) {
        $stage->blocks()->delete();
        $stage->update([
            'status' => StageStatus::Generating,
            'generated_text' => null,
        ]);

        GenerateScriptStage::dispatch($stage);
    }

    $this->redirect(route('scripts.show', $this->script), navigate: true);
}

public function skipRegenerateAndRedirect(): void
{
    $this->redirect(route('scripts.show', $this->script), navigate: true);
}
```

**Step 4: Run tests to verify they pass**

Run: `php artisan test --compact --filter=EditTest`

Expected: PASS (all tests).

**Step 5: Commit**

```bash
git add tests/Feature/Livewire/Scripts/EditTest.php app/Livewire/Scripts/Edit.php
git commit -m "feat: add AI-relevant change detection and regeneration modal"
```

---

### Task 5: Computed Properties & Inline Create Methods

**Files:**
- Modify: `app/Livewire/Scripts/Edit.php`

These are the same as in `Create.php`. Copy them into `Edit.php`.

**Step 1: Add computed properties**

Add the same computed properties from `Create.php` (see `app/Livewire/Scripts/Create.php:66-126`):

```php
/** @return Collection<int, Industry> */
#[Computed]
public function industries(): Collection
{
    return Industry::availableFor(Auth::user())->orderBy('name')->get();
}

/** @return Collection<int, Product> */
#[Computed]
public function products(): Collection
{
    if (! $this->industryId) {
        return new Collection;
    }

    return Product::availableFor(Auth::user())
        ->forIndustry($this->industryId)
        ->orderBy('name')
        ->get();
}

/** @return Collection<int, TargetAudience> */
#[Computed]
public function targetAudiences(): Collection
{
    return TargetAudience::availableFor(Auth::user())->orderBy('name')->get();
}

/** @return Collection<int, Belief> */
#[Computed]
public function generalBeliefs(): Collection
{
    return Belief::availableFor(Auth::user())->general()->orderBy('text')->get();
}

/** @return Collection<int, Belief> */
#[Computed]
public function industryBeliefs(): Collection
{
    if (! $this->industryId) {
        return new Collection;
    }

    return Belief::availableFor(Auth::user())
        ->forIndustry($this->industryId)
        ->orderBy('text')
        ->get();
}

/** @return Collection<int, Belief> */
#[Computed]
public function productBeliefs(): Collection
{
    if (! $this->productId) {
        return new Collection;
    }

    return Belief::availableFor(Auth::user())
        ->forProduct($this->productId)
        ->orderBy('text')
        ->get();
}
```

**Step 2: Add lifecycle hooks and inline create methods**

Copy from `Create.php` (see lines 128-278):

```php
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
```

**Step 3: Run all tests**

Run: `php artisan test --compact --filter=EditTest`

Expected: PASS (all existing tests still pass).

**Step 4: Commit**

```bash
git add app/Livewire/Scripts/Edit.php
git commit -m "feat: add computed properties and inline create methods to Edit"
```

---

### Task 6: Edit Blade Template

**Files:**
- Modify: `resources/views/livewire/scripts/edit.blade.php`

**Step 1: Write the full edit view**

Use `@livewire-development` and `@fluxui-development` and `@tailwindcss-development` skills.

Based on `create.blade.php` with these changes:
- Breadcrumbs point to Show page
- Header uses `pencil-square` icon and "Script bearbeiten"
- Section 2 (Leitfaden) is a read-only callout showing the current type
- Actions: "Abbrechen" links to Show, submit says "Aenderungen speichern"
- Added regeneration confirmation modal

Write the complete `resources/views/livewire/scripts/edit.blade.php`. Copy `create.blade.php` and apply these diffs:

**Breadcrumbs:** Replace:
```blade
<flux:breadcrumbs.item>{{ __('Neues Script') }}</flux:breadcrumbs.item>
```
with:
```blade
<flux:breadcrumbs.item :href="route('scripts.show', $script)" wire:navigate>{{ $script->name }}</flux:breadcrumbs.item>
<flux:breadcrumbs.item>{{ __('Bearbeiten') }}</flux:breadcrumbs.item>
```

**Header icon:** Replace `document-plus` with `pencil-square`.

**Header text:** Replace "Neues Verkaufsscript erstellen" with "Script bearbeiten". Replace description with "Passen Sie die Basisdaten Ihres Scripts an."

**Form action:** Replace `wire:submit="generate"` with `wire:submit="update"`.

**Section 2 (Leitfaden):** Replace the entire card contents with a read-only info display:
```blade
<flux:card>
    <div class="flex items-center gap-3">
        <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">2</span>
        <flux:heading size="lg">{{ __('Leitfaden') }}</flux:heading>
    </div>
    <flux:text class="mt-1 pl-10">{{ __('Der Leitfaden-Typ ist nach der Erstellung fixiert.') }}</flux:text>

    <div class="mt-4 pl-10">
        <flux:callout icon="information-circle">
            <flux:callout.heading>{{ $script->speech_type->categoryLabel() }}</flux:callout.heading>
            <flux:callout.text>{{ $script->speech_type->label() }}</flux:callout.text>
        </flux:callout>
    </div>
</flux:card>
```

**KI Callout text:** Replace with "Aenderungen an KI-relevanten Feldern (Branche, Produkt, Zielgruppe, Glaubenssaetze, Anrede, Kundenstimmung) koennen eine Neugenerierung der Stufen erfordern."

**Actions:** Replace cancel href with `route('scripts.show', $script)`. Replace submit button:
```blade
<flux:button variant="primary" type="submit" icon="check">
    <span wire:loading.remove wire:target="update">{{ __('Aenderungen speichern') }}</span>
    <span wire:loading wire:target="update">{{ __('Wird gespeichert...') }}</span>
</flux:button>
```

**Regenerate modal:** Add after the form closing tag and modals:
```blade
<flux:modal name="regenerate-confirm" class="md:w-96">
    <div class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Stufen neu generieren?') }}</flux:heading>
            <flux:text class="mt-2">{{ __('Sie haben KI-relevante Einstellungen geaendert. Moechten Sie die generierten Stufen neu generieren lassen?') }}</flux:text>
        </div>
        <div class="flex justify-end gap-3">
            <flux:button variant="ghost" wire:click="skipRegenerateAndRedirect">
                {{ __('Nein, nur speichern') }}
            </flux:button>
            <flux:button variant="primary" wire:click="regenerateAndRedirect" icon="arrow-path">
                {{ __('Ja, neu generieren') }}
            </flux:button>
        </div>
    </div>
</flux:modal>
```

In the `Edit.php` component, change the `update()` method's modal show line to use Flux modal:
```php
// Replace: $this->showRegenerateModal = true;
// With:
$this->modal('regenerate-confirm')->show();
```

And update `skipRegenerateAndRedirect` to close the modal first:
```php
public function skipRegenerateAndRedirect(): void
{
    $this->modal('regenerate-confirm')->close();
    $this->redirect(route('scripts.show', $this->script), navigate: true);
}
```

Remove the `showRegenerateModal` property — use Flux modal instead.

**Step 2: Update tests that check `showRegenerateModal`**

In `EditTest.php`, change the regenerate modal test:
```php
test('update with ai-relevant changes shows regenerate modal', function () {
    ScriptStage::factory()->create([
        'script_id' => $this->script->id,
        'stage_number' => 1,
        'status' => StageStatus::Complete,
    ]);

    Livewire::test(Edit::class, ['script' => $this->script])
        ->set('formality', 'sie')
        ->call('update')
        ->assertNoRedirect();
});
```

**Step 3: Run all tests**

Run: `php artisan test --compact --filter=EditTest`

Expected: PASS.

**Step 4: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```bash
git add resources/views/livewire/scripts/edit.blade.php app/Livewire/Scripts/Edit.php tests/Feature/Livewire/Scripts/EditTest.php
git commit -m "feat: add Edit blade template with regeneration modal"
```

---

### Task 7: Navigation — Show Page Edit Button

**Files:**
- Modify: `resources/views/livewire/scripts/show.blade.php:9-32`

**Step 1: Add edit button to Show header**

In `show.blade.php`, find the header `<div>` (line 9). Inside the `flex items-start justify-between` div, after the closing `</div>` of the left column (line 32), add the edit button:

Replace the header section:
```blade
<div class="flex items-start justify-between gap-4">
    <div class="min-w-0 flex-1">
        {{-- ... existing content ... --}}
    </div>
</div>
```

with:
```blade
<div class="flex items-start justify-between gap-4">
    <div class="min-w-0 flex-1">
        {{-- ... existing content stays the same ... --}}
    </div>
    <flux:button variant="ghost" :href="route('scripts.edit', $script)" wire:navigate icon="pencil-square" class="shrink-0">
        {{ __('Bearbeiten') }}
    </flux:button>
</div>
```

**Step 2: Run all tests to ensure nothing broke**

Run: `php artisan test --compact --filter=Scripts`

Expected: PASS.

**Step 3: Commit**

```bash
git add resources/views/livewire/scripts/show.blade.php
git commit -m "feat: add Edit button to Script Show page header"
```

---

### Task 8: Navigation — Index Page Dropdown Menu

**Files:**
- Modify: `resources/views/livewire/scripts/index.blade.php:43-103`

**Step 1: Add dropdown menu to Index cards**

In `index.blade.php`, the script cards are wrapped in an `<a>` tag (line 44). We need to change the card structure to support a dropdown menu while keeping the card clickable.

Replace the card header section (lines 57-79) to include a dropdown. Inside the `flex items-start justify-between gap-3` div, add a dropdown after the badge:

Find the card footer area (around line 96-99) with the date and arrow. Add a dropdown menu there:

Replace:
```blade
<div class="mt-4 flex items-center justify-between border-t border-zinc-100 pt-3 dark:border-zinc-700/50">
    <flux:text class="text-xs">{{ $script->created_at->diffForHumans() }}</flux:text>
    <flux:icon.arrow-right class="size-4 text-zinc-400 transition-transform group-hover:translate-x-1" />
</div>
```

with:
```blade
<div class="mt-4 flex items-center justify-between border-t border-zinc-100 pt-3 dark:border-zinc-700/50">
    <flux:text class="text-xs">{{ $script->created_at->diffForHumans() }}</flux:text>
    <flux:dropdown>
        <flux:button variant="ghost" size="xs" icon="ellipsis-vertical" class="relative z-10" @click.prevent @click.stop />
        <flux:menu>
            <flux:menu.item :href="route('scripts.show', $script)" wire:navigate icon="eye">{{ __('Anzeigen') }}</flux:menu.item>
            <flux:menu.item :href="route('scripts.edit', $script)" wire:navigate icon="pencil-square">{{ __('Bearbeiten') }}</flux:menu.item>
        </flux:menu>
    </flux:dropdown>
</div>
```

**Step 2: Run all tests**

Run: `php artisan test --compact --filter=Scripts`

Expected: PASS.

**Step 3: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 4: Commit**

```bash
git add resources/views/livewire/scripts/index.blade.php
git commit -m "feat: add dropdown menu with Edit option to Index cards"
```

---

### Task 9: Final Integration Test & Cleanup

**Files:**
- Modify: `tests/Feature/Livewire/Scripts/EditTest.php`
- Modify: `app/Livewire/Scripts/Edit.php`

**Step 1: Add inline create test**

Append to `EditTest.php`:

```php
test('can create new industry inline while editing', function () {
    Livewire::test(Edit::class, ['script' => $this->script])
        ->set('newIndustryName', 'Neue Testbranche')
        ->call('createIndustry')
        ->assertSet('newIndustryName', '');

    expect(\App\Models\Industry::where('name', 'Neue Testbranche')->exists())->toBeTrue();
});
```

**Step 2: Run tests**

Run: `php artisan test --compact --filter=EditTest`

Expected: PASS.

**Step 3: Run full test suite**

Run: `php artisan test --compact`

Expected: All tests PASS.

**Step 4: Run Pint on all touched files**

Run: `vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```bash
git add tests/Feature/Livewire/Scripts/EditTest.php
git commit -m "test: add inline create test for Edit component"
```
