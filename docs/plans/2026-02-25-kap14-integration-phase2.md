# Kapitel 14 Integration — Phase 2 Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Add the CustomerNeed enum and integrate it through the full stack: database, model, form UI, ReframeLogicAgent, Stage01WarmUpAgent prompt context, ScriptOrchestratorAgent passthrough, and BenchmarkScenarioSeeder defaults.

**Architecture:** New `CustomerNeed` enum with 5 values, nullable `customer_need` column on `benchmark_scenarios` and `scripts` tables, Livewire form dropdown, agent prompt injection. The need is nullable — when null, the agent auto-derives via BEDUERFNIS-KOMPASS reasoning step (already implemented in Phase 1). When set, the prompt provides explicit guidance.

**Tech Stack:** PHP 8.4, Pest 4, Laravel 12, Livewire 4, Flux UI Pro v2

**Design Doc:** `docs/plans/2026-02-25-kap14-integration-design.md` (Section 5)

---

## Task 1: Create CustomerNeed Enum

**Files:**
- Create: `app/Enums/CustomerNeed.php`
- Test: `tests/Unit/Enums/CustomerNeedTest.php`

**Step 1: Write the failing test**

```php
<?php

use App\Enums\CustomerNeed;

test('customer need has five cases', function () {
    expect(CustomerNeed::cases())->toHaveCount(5);
});

test('customer need cases have correct values', function () {
    expect(CustomerNeed::Profit->value)->toBe('profit')
        ->and(CustomerNeed::Sicherheit->value)->toBe('sicherheit')
        ->and(CustomerNeed::Komfort->value)->toBe('komfort')
        ->and(CustomerNeed::Ansehen->value)->toBe('ansehen')
        ->and(CustomerNeed::Freude->value)->toBe('freude');
});

test('customer need has label method', function () {
    expect(CustomerNeed::Profit->label())->toBe('Profit')
        ->and(CustomerNeed::Sicherheit->label())->toBe('Sicherheit')
        ->and(CustomerNeed::Komfort->label())->toBe('Komfort')
        ->and(CustomerNeed::Ansehen->label())->toBe('Ansehen')
        ->and(CustomerNeed::Freude->label())->toBe('Freude');
});

test('customer need has prompt hint method', function () {
    expect(CustomerNeed::Profit->promptHint())->toBeString()->not->toBeEmpty()
        ->and(CustomerNeed::Sicherheit->promptHint())->toBeString()->not->toBeEmpty()
        ->and(CustomerNeed::Komfort->promptHint())->toBeString()->not->toBeEmpty()
        ->and(CustomerNeed::Ansehen->promptHint())->toBeString()->not->toBeEmpty()
        ->and(CustomerNeed::Freude->promptHint())->toBeString()->not->toBeEmpty();
});

test('customer need has description method', function () {
    expect(CustomerNeed::Profit->description())->toBeString()->not->toBeEmpty()
        ->and(CustomerNeed::Sicherheit->description())->toBeString()->not->toBeEmpty();
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=CustomerNeedTest`
Expected: FAIL — class not found

**Step 3: Write minimal implementation**

Create `app/Enums/CustomerNeed.php` following `CustomerMood` pattern:

```php
<?php

namespace App\Enums;

enum CustomerNeed: string
{
    case Profit = 'profit';
    case Sicherheit = 'sicherheit';
    case Komfort = 'komfort';
    case Ansehen = 'ansehen';
    case Freude = 'freude';

    public function label(): string
    {
        return match ($this) {
            self::Profit => 'Profit',
            self::Sicherheit => 'Sicherheit',
            self::Komfort => 'Komfort',
            self::Ansehen => 'Ansehen',
            self::Freude => 'Freude',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Profit => 'Was bringt mir das finanziell?',
            self::Sicherheit => 'Kann ich dem vertrauen? Bin ich abgesichert?',
            self::Komfort => 'Wie einfach und bequem ist das?',
            self::Ansehen => 'Was denken andere ueber mich?',
            self::Freude => 'Fuehlt sich das richtig und gut an?',
        };
    }

    public function promptHint(): string
    {
        return match ($this) {
            self::Profit => 'Der Kunde denkt in ROI, Ersparnis, Gewinn. Der C-Teil sollte Werthaltigkeit, Rendite oder wirtschaftlichen Mehrwert als Naturgesetz formulieren.',
            self::Sicherheit => 'Der Kunde sucht Absicherung, Verlaesslichkeit, Kontrolle. Der C-Teil sollte Planungssicherheit, Vertrauen oder Stabilitaet als Naturgesetz formulieren.',
            self::Komfort => 'Der Kunde will Einfachheit, Entlastung, weniger Komplexitaet. Der C-Teil sollte Leichtigkeit, Klarheit oder Reduktion auf das Wesentliche als Naturgesetz formulieren.',
            self::Ansehen => 'Der Kunde achtet auf Status, Reputation, Anerkennung. Der C-Teil sollte Souveraenitaet, Vorreiterschaft oder Handlungsfaehigkeit als Naturgesetz formulieren.',
            self::Freude => 'Der Kunde sucht ein gutes Gefuehl, Begeisterung, emotionale Resonanz. Der C-Teil sollte Lebensqualitaet, Erfuellung oder innere Stimmigkeit als Naturgesetz formulieren.',
        };
    }
}
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=CustomerNeedTest`
Expected: PASS

**Step 5: Commit**

```bash
git add app/Enums/CustomerNeed.php tests/Unit/Enums/CustomerNeedTest.php
git commit -m "feat: add CustomerNeed enum with 5 Grundbeduerfnisse"
```

---

## Task 2: Migration — add customer_need to benchmark_scenarios

**Files:**
- Create: `database/migrations/xxxx_add_customer_need_to_benchmark_scenarios_table.php`
- Modify: `app/Models/BenchmarkScenario.php`

**Step 1: Create the migration**

Run: `php artisan make:migration add_customer_need_to_benchmark_scenarios_table --table=benchmark_scenarios --no-interaction`

Edit the generated migration:

```php
public function up(): void
{
    Schema::table('benchmark_scenarios', function (Blueprint $table) {
        $table->string('customer_need')->nullable()->after('sales_tone');
    });
}

public function down(): void
{
    Schema::table('benchmark_scenarios', function (Blueprint $table) {
        $table->dropColumn('customer_need');
    });
}
```

**Step 2: Run the migration**

Run: `php artisan migrate`

**Step 3: Update BenchmarkScenario model**

In `app/Models/BenchmarkScenario.php`:
- Add `use App\Enums\CustomerNeed;` import
- Add `'customer_need'` to `$fillable` array (after `'sales_tone'`)
- Add `'customer_need' => CustomerNeed::class` to `casts()` method

**Step 4: Update BenchmarkScenarioFactory**

In `database/factories/BenchmarkScenarioFactory.php`:
- Add `use App\Enums\CustomerNeed;` import
- Add `'customer_need' => null` to `definition()` (nullable by default)
- Add factory state method:

```php
public function withNeed(CustomerNeed $need): static
{
    return $this->state(fn () => ['customer_need' => $need]);
}
```

**Step 5: Write test for model cast**

In a new file or extend existing `BenchmarkScenarioTest.php`:

```php
test('benchmark scenario casts customer_need to CustomerNeed enum', function () {
    $scenario = BenchmarkScenario::factory()->create([
        'customer_need' => 'sicherheit',
    ]);

    expect($scenario->customer_need)->toBeInstanceOf(CustomerNeed::class)
        ->and($scenario->customer_need)->toBe(CustomerNeed::Sicherheit);
});

test('benchmark scenario allows null customer_need', function () {
    $scenario = BenchmarkScenario::factory()->create([
        'customer_need' => null,
    ]);

    expect($scenario->customer_need)->toBeNull();
});
```

**Step 6: Run tests**

Run: `php artisan test --compact --filter=BenchmarkScenario`
Expected: PASS

**Step 7: Commit**

```bash
git add database/migrations/*add_customer_need_to_benchmark_scenarios* app/Models/BenchmarkScenario.php database/factories/BenchmarkScenarioFactory.php tests/
git commit -m "feat: add customer_need column to benchmark_scenarios table"
```

---

## Task 3: Migration — add customer_need to scripts

**Files:**
- Create: `database/migrations/xxxx_add_customer_need_to_scripts_table.php`
- Modify: `app/Models/Script.php`
- Modify: `database/factories/ScriptFactory.php`

**Step 1: Create the migration**

Run: `php artisan make:migration add_customer_need_to_scripts_table --table=scripts --no-interaction`

Edit the generated migration:

```php
public function up(): void
{
    Schema::table('scripts', function (Blueprint $table) {
        $table->string('customer_need')->nullable()->after('sales_tone');
    });
}

public function down(): void
{
    Schema::table('scripts', function (Blueprint $table) {
        $table->dropColumn('customer_need');
    });
}
```

**Step 2: Run the migration**

Run: `php artisan migrate`

**Step 3: Update Script model**

In `app/Models/Script.php`:
- Add `use App\Enums\CustomerNeed;` import
- Add `'customer_need'` to `$fillable` array (after `'sales_tone'`)
- Add `'customer_need' => CustomerNeed::class` to `casts()` method

**Step 4: Update ScriptFactory**

In `database/factories/ScriptFactory.php`:
- Add `'customer_need' => null` to `definition()`

**Step 5: Run existing tests to ensure no regression**

Run: `php artisan test --compact --filter=ScriptOrchestratorAgentTest`
Expected: PASS (all existing tests should still pass with nullable column)

**Step 6: Commit**

```bash
git add database/migrations/*add_customer_need_to_scripts* app/Models/Script.php database/factories/ScriptFactory.php
git commit -m "feat: add customer_need column to scripts table"
```

---

## Task 4: ScenarioForm — add customerNeed property and validation

**Files:**
- Modify: `app/Livewire/Benchmarks/ScenarioForm.php`
- Test: `tests/Feature/Livewire/Benchmarks/ScenarioFormTest.php`

**Step 1: Write the failing test**

```php
use App\Enums\CustomerNeed;

test('scenario form saves customer need', function () {
    // Create prerequisite data
    $user = User::factory()->create();
    $industry = Industry::factory()->create(['user_id' => $user->id]);
    $belief = Belief::factory()->general()->create(['user_id' => $user->id]);

    Livewire::actingAs($user)
        ->test(ScenarioForm::class)
        ->set('scenarioName', 'Test Scenario')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('industryId', $industry->id)
        ->set('formality', 'sie')
        ->set('customerMood', 'skeptisch')
        ->set('salesTone', 'balanced')
        ->set('customerNeed', 'sicherheit')
        ->set('selectedBeliefIds', [$belief->id])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->call('saveScenario')
        ->assertRedirect();

    $scenario = BenchmarkScenario::latest()->first();
    expect($scenario->customer_need)->toBe(CustomerNeed::Sicherheit);
});

test('scenario form allows null customer need', function () {
    $user = User::factory()->create();
    $industry = Industry::factory()->create(['user_id' => $user->id]);
    $belief = Belief::factory()->general()->create(['user_id' => $user->id]);

    Livewire::actingAs($user)
        ->test(ScenarioForm::class)
        ->set('scenarioName', 'Test Without Need')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('industryId', $industry->id)
        ->set('formality', 'sie')
        ->set('customerMood', 'skeptisch')
        ->set('salesTone', 'balanced')
        ->set('customerNeed', null)
        ->set('selectedBeliefIds', [$belief->id])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->call('saveScenario')
        ->assertRedirect();

    $scenario = BenchmarkScenario::latest()->first();
    expect($scenario->customer_need)->toBeNull();
});

test('scenario form loads customer need from existing scenario', function () {
    $scenario = BenchmarkScenario::factory()->create([
        'customer_need' => CustomerNeed::Profit,
    ]);

    // Simulate edit route
    Livewire::actingAs(User::factory()->create())
        ->test(ScenarioForm::class, ['scenario' => $scenario])
        ->assertSet('customerNeed', 'profit');
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter="scenario form saves customer need"`
Expected: FAIL — property doesn't exist

**Step 3: Implement the changes in ScenarioForm.php**

Add to `app/Livewire/Benchmarks/ScenarioForm.php`:

1. Add import: `use App\Enums\CustomerNeed;`

2. Add property after `public string $salesTone = 'balanced';`:
```php
public ?string $customerNeed = null;
```

3. Update `saveScenario()` validation array — add:
```php
'customerNeed' => ['nullable', 'string', Rule::enum(CustomerNeed::class)],
```

4. Update `$data` array in `saveScenario()` — add:
```php
'customer_need' => $validated['customerNeed'],
```

5. Update `loadScenarioIntoForm()` — add at end:
```php
$this->customerNeed = $scenario->customer_need?->value;
```

**Step 4: Run tests to verify they pass**

Run: `php artisan test --compact --filter="scenario form"`
Expected: PASS

**Step 5: Commit**

```bash
git add app/Livewire/Benchmarks/ScenarioForm.php tests/Feature/Livewire/Benchmarks/ScenarioFormTest.php
git commit -m "feat: add customerNeed to ScenarioForm with validation"
```

---

## Task 5: ScenarioForm UI — add CustomerNeed dropdown

**Files:**
- Modify: `resources/views/livewire/benchmarks/scenario-form.blade.php`

**Step 1: Add dropdown to the blade template**

Insert a new fieldset AFTER the "Verkaufs-Tonalitaet" fieldset (after line 144) and BEFORE the "Glaubenssaetze" fieldset:

```blade
{{-- Grundbeduerfnis --}}
<flux:fieldset>
    <flux:legend>{{ __('Grundbeduerfnis') }}</flux:legend>
    <flux:text class="mb-3">{{ __('Optional: Welches Grundbeduerfnis soll der Agent ansprechen? Wenn leer, leitet der Agent es automatisch ab.') }}</flux:text>

    <flux:select
        wire:model="customerNeed"
        :label="__('Grundbeduerfnis')"
        :placeholder="__('Agent entscheidet automatisch')"
    >
        @foreach(\App\Enums\CustomerNeed::cases() as $need)
            <flux:select.option :value="$need->value">{{ $need->label() }} — {{ $need->description() }}</flux:select.option>
        @endforeach
    </flux:select>
</flux:fieldset>
```

**Step 2: Verify visually**

Ask the user to check the form in the browser or run `npm run build` if needed.

**Step 3: Commit**

```bash
git add resources/views/livewire/benchmarks/scenario-form.blade.php
git commit -m "feat: add CustomerNeed dropdown to scenario form UI"
```

---

## Task 6: ReframeLogicAgent — add optional CustomerNeed parameter

**Files:**
- Modify: `app/Ai/Agents/ReframeLogicAgent.php`
- Modify: `tests/Feature/Ai/ReframeLogicAgentTest.php`

**Step 1: Write the failing tests**

Add to `tests/Feature/Ai/ReframeLogicAgentTest.php`:

```php
use App\Enums\CustomerNeed;

it('accepts optional customer need parameter', function () {
    $agent = new ReframeLogicAgent('Test belief', CustomerNeed::Sicherheit);

    expect($agent->need)->toBe(CustomerNeed::Sicherheit);
});

it('defaults need to null', function () {
    $agent = new ReframeLogicAgent('Test belief');

    expect($agent->need)->toBeNull();
});

it('includes customer need instruction in instructions when need is set', function () {
    $agent = new ReframeLogicAgent('Test belief', CustomerNeed::Profit);

    $instructions = $agent->instructions();

    expect($instructions)->toContain('Grundbeduerfnis')
        ->toContain('Profit');
});

it('does not include customer need instruction when need is null', function () {
    $agent = new ReframeLogicAgent('Test belief');

    $instructions = $agent->instructions();

    expect($instructions)->not->toContain('BEDUERFNIS-FILTER');
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter=ReframeLogicAgentTest`
Expected: FAIL — constructor doesn't accept second parameter

**Step 3: Implement changes in ReframeLogicAgent.php**

1. Add import: `use App\Enums\CustomerNeed;`

2. Update constructor:
```php
public function __construct(
    public string $beliefText,
    public ?CustomerNeed $need = null,
) {}
```

3. Add need instruction to `instructions()` method — append before the `INSTRUCTIONS` closing heredoc tag:

```php
$needInstruction = '';
if ($this->need) {
    $needInstruction = <<<NEED

    ## BEDUERFNIS-FILTER

    Das erkannte Grundbeduerfnis des Kunden ist: **{$this->need->label()}**
    {$this->need->promptHint()}

    Filtere das naturgesetz_prinzip und die suggestion durch dieses Beduerfnis:
    Die Warum-Kette wird: belief_kern → gegenteil → [{$this->need->label()}-Filter] → naturgesetz_prinzip → suggestion.
    NEED;
}
```

Then include `{$needInstruction}` in the instructions string before the output format section.

**Step 4: Run tests to verify they pass**

Run: `php artisan test --compact --filter=ReframeLogicAgentTest`
Expected: PASS

**Step 5: Commit**

```bash
git add app/Ai/Agents/ReframeLogicAgent.php tests/Feature/Ai/ReframeLogicAgentTest.php
git commit -m "feat: add optional CustomerNeed parameter to ReframeLogicAgent"
```

---

## Task 7: ScriptOrchestratorAgent — pass need to ReframeLogicAgent

**Files:**
- Modify: `app/Ai/Agents/ScriptOrchestratorAgent.php`
- Modify: `tests/Feature/Ai/ScriptOrchestratorAgentTest.php`

**Step 1: Write the failing test**

Add to `tests/Feature/Ai/ScriptOrchestratorAgentTest.php`:

```php
use App\Enums\CustomerNeed;

test('orchestrator passes customer need to reframe logic agent', function () {
    $industry = Industry::factory()->create(['name' => 'Versicherung']);
    $product = Product::factory()->forIndustry($industry)->create(['name' => 'Lebensversicherung']);
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
        'customer_need' => CustomerNeed::Sicherheit,
    ]);
    $belief = Belief::factory()->general()->create([
        'text' => 'Zu teuer',
        'positive_reframe_logic' => null,
    ]);
    $script->beliefs()->attach($belief);

    ReframeLogicAgent::fake([
        [
            'belief_kern' => 'KOSTEN',
            'gegenteil' => 'Werthaltigkeit',
            'naturgesetz_prinzip' => 'Sicherheitsprinzip',
            'suggestion' => 'Echte Sicherheit entsteht durch Werthaltigkeit.',
        ],
    ]);

    Stage01WarmUpAgent::fake([
        ['reasoning' => 'Test', 'wirklichkeiten' => [
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'environment', 'is_deduced' => false],
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'experience', 'is_deduced' => true],
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'values', 'is_deduced' => true],
        ]],
    ]);

    $orchestrator = app(ScriptOrchestratorAgent::class);
    $orchestrator->generate($script, 1);

    // Verify ReframeLogicAgent was instantiated — the need is passed via constructor
    ReframeLogicAgent::assertPrompted();
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="orchestrator passes customer need"`
Expected: FAIL (or unexpected behavior since need is not passed yet)

**Step 3: Implement changes in ScriptOrchestratorAgent.php**

1. Add import: `use App\Enums\CustomerNeed;`

2. Update `enrichBeliefsWithReframeLogic()` method — change the `new ReframeLogicAgent($belief->text)` line to:

```php
$need = $script->customer_need;
$reframeAgent = new ReframeLogicAgent($belief->text, $need);
```

Move `$need` resolution outside the loop for efficiency:

```php
private function enrichBeliefsWithReframeLogic(Script $script, string $provider, string $model): void
{
    $selectedBeliefs = $this->selectBeliefs($script);
    $need = $script->customer_need;

    foreach ($selectedBeliefs as $belief) {
        if (empty($belief->positive_reframe_logic)) {
            $reframeAgent = new ReframeLogicAgent($belief->text, $need);

            $response = $reframeAgent->prompt(
                'Generiere die positive Reframe-Logik fuer diesen Belief.',
                provider: $provider,
                model: $model,
            );

            $belief->update([
                'positive_reframe_logic' => $response['suggestion'],
            ]);
        }
    }
}
```

**Step 4: Run tests to verify they pass**

Run: `php artisan test --compact --filter=ScriptOrchestratorAgentTest`
Expected: PASS (all existing + new test)

**Step 5: Commit**

```bash
git add app/Ai/Agents/ScriptOrchestratorAgent.php tests/Feature/Ai/ScriptOrchestratorAgentTest.php
git commit -m "feat: pass CustomerNeed from Script to ReframeLogicAgent"
```

---

## Task 8: Stage01WarmUpAgent — inject need context into prompt

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php`
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Write the failing tests**

Add to `tests/Feature/Ai/Stage01WarmUpAgentTest.php`:

```php
use App\Enums\CustomerNeed;

test('agent instructions contain customer need context when need is set on script', function () {
    $script = Script::factory()->create([
        'customer_need' => CustomerNeed::Komfort,
    ]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('Grundbeduerfnis: Komfort')
        ->toContain('Komfort');
});

test('agent instructions contain auto-derive hint when need is null', function () {
    $script = Script::factory()->create([
        'customer_need' => null,
    ]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('BEDUERFNIS-KOMPASS')
        ->not->toContain('Grundbeduerfnis:');
});

test('agent instructions contain prompt hint for each customer need', function (CustomerNeed $need) {
    $script = Script::factory()->create([
        'customer_need' => $need,
    ]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain("Grundbeduerfnis: {$need->label()}")
        ->toContain($need->promptHint());
})->with(CustomerNeed::cases());
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter="customer need context"`
Expected: FAIL — instructions don't contain "Grundbeduerfnis: Komfort"

**Step 3: Implement changes in Stage01WarmUpAgent.php**

1. Add import: `use App\Enums\CustomerNeed;`

2. In the `instructions()` method, after the existing `$mood` variable, add:

```php
$need = $this->script->customer_need;
```

3. Build the need context string:

```php
$needContext = '';
if ($need) {
    $needContext = <<<NEED
    ## Grundbeduerfnis: {$need->label()}

    {$need->promptHint()}

    WICHTIG: Dieses Beduerfnis wurde vom Benutzer vorgegeben. Nutze es als Kompass
    fuer den C-Teil jeder Wirklichkeit. Der BEDUERFNIS-KOMPASS im Reasoning-Schritt 1
    ist damit bereits beantwortet — trage "{$need->label()}" ein.
    NEED;
}
```

4. Insert `{$needContext}` into the instructions string — AFTER the Beduerfnis-Kontrast-Beispiel section and BEFORE the Gespraechskontext section (between lines ~153 and ~155 in the current file):

```
        {$needContext}

        ## Gespraechskontext (NUR diese Informationen verwenden!)
```

**Step 4: Run tests to verify they pass**

Run: `php artisan test --compact --filter="customer need context"` and `php artisan test --compact --filter=Stage01WarmUpAgentTest`
Expected: PASS

**Step 5: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat: inject CustomerNeed context into Stage01WarmUpAgent prompt"
```

---

## Task 9: BenchmarkScenarioSeeder — assign customer_need to scenarios

**Files:**
- Modify: `database/seeders/BenchmarkScenarioSeeder.php`
- Test: `tests/Feature/Seeders/BenchmarkScenarioSeederTest.php` (check if exists, create if needed)

**Step 1: Write the failing test**

```php
use App\Enums\CustomerNeed;
use App\Models\BenchmarkScenario;
use Database\Seeders\BenchmarkScenarioSeeder;

test('benchmark scenario seeder assigns customer needs to scenarios', function () {
    // Run prerequisite seeders
    $this->seed(\Database\Seeders\IndustrySeeder::class);
    $this->seed(\Database\Seeders\ProductSeeder::class);
    $this->seed(\Database\Seeders\TargetAudienceSeeder::class);
    $this->seed(\Database\Seeders\BeliefSeeder::class);
    $this->seed(BenchmarkScenarioSeeder::class);

    $versicherung = BenchmarkScenario::where('name', 'like', 'Versicherung%')->first();
    $immobilien = BenchmarkScenario::where('name', 'like', 'Immobilien%')->first();
    $automobil = BenchmarkScenario::where('name', 'like', 'Automobil%')->first();
    $energie = BenchmarkScenario::where('name', 'like', 'Energie%')->first();
    $it = BenchmarkScenario::where('name', 'like', 'IT%')->first();

    expect($versicherung->customer_need)->toBe(CustomerNeed::Sicherheit)
        ->and($immobilien->customer_need)->toBe(CustomerNeed::Profit)
        ->and($automobil->customer_need)->toBe(CustomerNeed::Komfort)
        ->and($energie->customer_need)->toBe(CustomerNeed::Profit)
        ->and($it->customer_need)->toBe(CustomerNeed::Komfort);
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="benchmark scenario seeder assigns customer needs"`
Expected: FAIL — customer_need is null

**Step 3: Implement changes in BenchmarkScenarioSeeder.php**

1. Add import: `use App\Enums\CustomerNeed;`

2. Add `'customer_need'` key to each scenario in the `$scenarios` array:

```php
[
    'name' => 'Versicherung — Skeptischer Geschäftsführer',
    // ... existing fields ...
    'customer_need' => CustomerNeed::Sicherheit,
],
[
    'name' => 'Immobilien — Gleichgueltiger Privatperson',
    // ... existing fields ...
    'customer_need' => CustomerNeed::Profit,
],
[
    'name' => 'Automobil — Skeptischer Privatkunde',
    // ... existing fields ...
    'customer_need' => CustomerNeed::Komfort,
],
[
    'name' => 'Energie — Neugieriger Freiberufler',
    // ... existing fields ...
    'customer_need' => CustomerNeed::Profit,
],
[
    'name' => 'IT — Genervte Führungskraft',
    // ... existing fields ...
    'customer_need' => CustomerNeed::Komfort,
],
```

3. Add `'customer_need' => $data['customer_need']` to the `firstOrCreate` second argument array.

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter="benchmark scenario seeder assigns customer needs"`
Expected: PASS

**Step 5: Commit**

```bash
git add database/seeders/BenchmarkScenarioSeeder.php tests/Feature/Seeders/BenchmarkScenarioSeederTest.php
git commit -m "feat: assign CustomerNeed to benchmark scenarios in seeder"
```

---

## Task 10: Full regression test

**Files:** None (test-only)

**Step 1: Run full test suite**

Run: `php artisan test --compact`
Expected: ALL PASS (644+ tests, 0 failures)

**Step 2: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 3: Fix any issues found**

**Step 4: Final commit if pint made changes**

```bash
git add -A
git commit -m "style: fix formatting after Phase 2 implementation"
```

---

## Summary

| Task | What | Files |
|------|------|-------|
| 1 | CustomerNeed Enum | `app/Enums/CustomerNeed.php`, test |
| 2 | Migration: benchmark_scenarios | migration, model, factory |
| 3 | Migration: scripts | migration, model, factory |
| 4 | ScenarioForm: property + validation | `ScenarioForm.php`, test |
| 5 | ScenarioForm: UI dropdown | blade template |
| 6 | ReframeLogicAgent: need parameter | agent, test |
| 7 | ScriptOrchestratorAgent: passthrough | agent, test |
| 8 | Stage01WarmUpAgent: prompt context | agent, test |
| 9 | BenchmarkScenarioSeeder: need values | seeder, test |
| 10 | Full regression test + pint | — |
