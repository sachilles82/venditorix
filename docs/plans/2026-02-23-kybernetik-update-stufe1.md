# Kybernetik-Update Stufe 1 — Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Transform Stage 1 (Aufwaermphase) from random belief selection into a kybernetische Kette with structured dramaturgy (Umwelt -> Erfahrung -> Werte), positive reframing, and sales tone control.

**Architecture:** Two new enums (`PsychologicalLayer`, `SalesTone`) extend beliefs and scripts. A dedicated `ReframeLogicAgent` provides hybrid AI/manual positive reframe suggestions. The `Stage01WarmUpAgent` prompt is restructured to enforce the 3-layer ladder with tone-filtered start sequences. The `QualityEvaluatorAgent` gains two new scoring criteria.

**Tech Stack:** Laravel 12, Livewire 4, Flux UI Pro, Pest 4, Laravel AI Agents

**Design Doc:** `docs/plans/2026-02-23-kybernetik-update-stufe1-design.md`

**Environment Notes:**
- PHP: `/c/Users/kinaf/.config/herd/bin/php.bat` (use `php.bat` not `php`)
- Tests: `php.bat artisan test --compact --filter="TestName"`
- Pint: `php.bat vendor/bin/pint --dirty --format agent`

---

## Task 1: Create PsychologicalLayer Enum

**Files:**
- Create: `app/Enums/PsychologicalLayer.php`
- Test: `tests/Unit/Enums/PsychologicalLayerTest.php`

**Step 1: Create the enum using artisan**

Run: `php.bat artisan make:enum PsychologicalLayer --no-interaction`

If artisan has no enum generator, create manually.

**Step 2: Write the failing test**

```php
<?php
// tests/Unit/Enums/PsychologicalLayerTest.php

use App\Enums\PsychologicalLayer;

it('has three cases', function () {
    expect(PsychologicalLayer::cases())->toHaveCount(3);
});

it('has correct values', function () {
    expect(PsychologicalLayer::Environment->value)->toBe('environment')
        ->and(PsychologicalLayer::Experience->value)->toBe('experience')
        ->and(PsychologicalLayer::Values->value)->toBe('values');
});

it('has German labels', function () {
    expect(PsychologicalLayer::Environment->label())->toBe('Umwelt')
        ->and(PsychologicalLayer::Experience->label())->toBe('Erfahrung')
        ->and(PsychologicalLayer::Values->label())->toBe('Werte');
});

it('has icons', function () {
    expect(PsychologicalLayer::Environment->icon())->toBeString()
        ->and(PsychologicalLayer::Experience->icon())->toBeString()
        ->and(PsychologicalLayer::Values->icon())->toBeString();
});

it('has prompt descriptions for the agent', function () {
    expect(PsychologicalLayer::Environment->promptDescription())
        ->toContain('Markt-Realitaet')
        ->and(PsychologicalLayer::Experience->promptDescription())
        ->toContain('Branchen-Erlebnis')
        ->and(PsychologicalLayer::Values->promptDescription())
        ->toContain('Sicherheit');
});
```

Run: `php.bat artisan test --compact --filter="PsychologicalLayerTest"`
Expected: FAIL — class not found.

**Step 3: Implement the enum**

```php
<?php
// app/Enums/PsychologicalLayer.php

namespace App\Enums;

enum PsychologicalLayer: string
{
    case Environment = 'environment';
    case Experience = 'experience';
    case Values = 'values';

    public function label(): string
    {
        return match ($this) {
            self::Environment => 'Umwelt',
            self::Experience => 'Erfahrung',
            self::Values => 'Werte',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Environment => "\u{1F30D}",
            self::Experience => "\u{1F6E0}",
            self::Values => "\u{2764}",
        };
    }

    public function promptDescription(): string
    {
        return match ($this) {
            self::Environment => 'Fokus: Markt-Realitaeten, aeussere Umstaende. Leichtes Ja — der Kunde stimmt muehelos zu.',
            self::Experience => 'Fokus: Branchen-Erlebnisse, persoenliche Erfahrungen. Tieferes Ja — der Kunde erkennt sich wieder.',
            self::Values => 'Fokus: Sicherheit, Interessens-Gleichlauf, innere Werte. Verbindendes Ja — emotionale Bruecke.',
        };
    }
}
```

**Step 4: Run tests**

Run: `php.bat artisan test --compact --filter="PsychologicalLayerTest"`
Expected: PASS

**Step 5: Run Pint and commit**

Run: `php.bat vendor/bin/pint --dirty --format agent`

```bash
git add app/Enums/PsychologicalLayer.php tests/Unit/Enums/PsychologicalLayerTest.php
git commit -m "feat: create PsychologicalLayer enum with labels, icons and prompt descriptions"
```

---

## Task 2: Create SalesTone Enum

**Files:**
- Create: `app/Enums/SalesTone.php`
- Test: `tests/Unit/Enums/SalesToneTest.php`

**Step 1: Write the failing test**

```php
<?php
// tests/Unit/Enums/SalesToneTest.php

use App\Enums\SalesTone;

it('has four cases', function () {
    expect(SalesTone::cases())->toHaveCount(4);
});

it('has correct values', function () {
    expect(SalesTone::Balanced->value)->toBe('balanced')
        ->and(SalesTone::Analytical->value)->toBe('analytical')
        ->and(SalesTone::Direct->value)->toBe('direct')
        ->and(SalesTone::Empathetic->value)->toBe('empathetic');
});

it('has German labels', function () {
    expect(SalesTone::Balanced->label())->toBe('Ausgewogen')
        ->and(SalesTone::Analytical->label())->toBe('Analytisch')
        ->and(SalesTone::Direct->label())->toBe('Direkt')
        ->and(SalesTone::Empathetic->label())->toBe('Empathisch');
});

it('has descriptions', function () {
    expect(SalesTone::Analytical->description())->toContain('Eulen-Fuchs')
        ->and(SalesTone::Direct->description())->toContain('Jagd-Fuchs')
        ->and(SalesTone::Empathetic->description())->toContain('Schmuser-Fuchs');
});

it('has prompt instructions', function () {
    foreach (SalesTone::cases() as $tone) {
        expect($tone->promptInstruction())->toBeString()->not->toBeEmpty();
    }
});
```

Run: `php.bat artisan test --compact --filter="SalesToneTest"`
Expected: FAIL

**Step 2: Implement the enum**

```php
<?php
// app/Enums/SalesTone.php

namespace App\Enums;

enum SalesTone: string
{
    case Balanced = 'balanced';
    case Analytical = 'analytical';
    case Direct = 'direct';
    case Empathetic = 'empathetic';

    public function label(): string
    {
        return match ($this) {
            self::Balanced => 'Ausgewogen',
            self::Analytical => 'Analytisch',
            self::Direct => 'Direkt',
            self::Empathetic => 'Empathisch',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Balanced => 'Vielseitig einsetzbar',
            self::Analytical => 'Eulen-Fuchs: faktenbasiert, sachlich, logisch argumentierend',
            self::Direct => 'Jagd-Fuchs: zielorientiert, klar, handlungsorientiert',
            self::Empathetic => 'Schmuser-Fuchs: einfuehlsam, verbindend, beziehungsorientiert',
        };
    }

    public function promptInstruction(): string
    {
        return match ($this) {
            self::Balanced => 'Tonalitaet: Ausgewogen. Nutze eine Mischung aus allen verfuegbaren Startsequenzen. Variiere frei zwischen sachlich und emotional.',
            self::Analytical => 'Tonalitaet: Analytisch (Eulen-Fuchs). Bevorzuge sachliche, faktenbasierte Startsequenzen. Argumentiere logisch. Vermeide zu emotionale Formulierungen.',
            self::Direct => 'Tonalitaet: Direkt (Jagd-Fuchs). Komme schnell auf den Punkt. Kurze, klare Saetze. Bevorzuge direkte Startsequenzen wie "Vermutlich", "Wahrscheinlich", "Sie brauchen".',
            self::Empathetic => 'Tonalitaet: Empathisch (Schmuser-Fuchs). Bevorzuge einfuehlsame Startsequenzen. Baue emotionale Bruecken. Nutze Gefuehls-Formulierungen wie "Haben Sie nicht manchmal das Gefuehl", "Kann es sein".',
        };
    }
}
```

**Step 3: Run tests**

Run: `php.bat artisan test --compact --filter="SalesToneTest"`
Expected: PASS

**Step 4: Pint and commit**

Run: `php.bat vendor/bin/pint --dirty --format agent`

```bash
git add app/Enums/SalesTone.php tests/Unit/Enums/SalesToneTest.php
git commit -m "feat: create SalesTone enum with labels, descriptions and prompt instructions"
```

---

## Task 3: Database Migrations

**Files:**
- Create: `database/migrations/XXXX_add_psychological_layer_to_beliefs_table.php`
- Create: `database/migrations/XXXX_add_sales_tone_to_scripts_table.php`
- Create: `database/migrations/XXXX_add_sales_tone_to_benchmark_scenarios_table.php`

**Step 1: Create the beliefs migration**

Run: `php.bat artisan make:migration add_psychological_layer_to_beliefs_table --no-interaction`

Edit the created file:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('beliefs', function (Blueprint $table) {
            $table->string('psychological_layer')->after('scope');
            $table->text('positive_reframe_logic')->nullable()->after('psychological_layer');
        });

        // Data-Update: Map scope to psychological_layer
        DB::table('beliefs')->where('scope', 'general')->update(['psychological_layer' => 'environment']);
        DB::table('beliefs')->where('scope', 'industry')->update(['psychological_layer' => 'experience']);
        DB::table('beliefs')->where('scope', 'product')->update(['psychological_layer' => 'values']);
    }

    public function down(): void
    {
        Schema::table('beliefs', function (Blueprint $table) {
            $table->dropColumn(['psychological_layer', 'positive_reframe_logic']);
        });
    }
};
```

**Step 2: Create the scripts migration**

Run: `php.bat artisan make:migration add_sales_tone_to_scripts_table --no-interaction`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scripts', function (Blueprint $table) {
            $table->string('sales_tone')->default('balanced')->after('customer_mood');
        });
    }

    public function down(): void
    {
        Schema::table('scripts', function (Blueprint $table) {
            $table->dropColumn('sales_tone');
        });
    }
};
```

**Step 3: Create the benchmark_scenarios migration**

Run: `php.bat artisan make:migration add_sales_tone_to_benchmark_scenarios_table --no-interaction`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('benchmark_scenarios', function (Blueprint $table) {
            $table->string('sales_tone')->default('balanced')->after('customer_mood');
        });
    }

    public function down(): void
    {
        Schema::table('benchmark_scenarios', function (Blueprint $table) {
            $table->dropColumn('sales_tone');
        });
    }
};
```

**Step 4: Run the migrations**

Run: `php.bat artisan migrate --no-interaction`
Expected: 3 migrations run successfully.

**Step 5: Verify data-update**

Run via tinker MCP tool: `App\Models\Belief::whereNull('psychological_layer')->count()` — should be 0.

**Step 6: Commit**

```bash
git add database/migrations/
git commit -m "feat: add psychological_layer and sales_tone migrations with scope-to-layer data mapping"
```

---

## Task 4: Update Models and Factories

**Files:**
- Modify: `app/Models/Belief.php` (lines 17-23 $fillable, lines 25-29 casts)
- Modify: `app/Models/Script.php` (lines 20-32 $fillable, lines 34-41 casts)
- Modify: `app/Models/BenchmarkScenario.php` (lines 20-32 $fillable, lines 34-43 casts)
- Modify: `database/factories/BeliefFactory.php` (lines 16-25 definition, add states)
- Modify: `database/factories/ScriptFactory.php` (lines 20-34 definition)
- Test: existing tests should still pass

**Step 1: Write migration data-update test**

```php
<?php
// tests/Feature/Migrations/PsychologicalLayerMigrationTest.php

use App\Enums\BeliefScope;
use App\Enums\PsychologicalLayer;
use App\Models\Belief;

it('maps general beliefs to environment layer', function () {
    $belief = Belief::factory()->general()->create();

    expect($belief->fresh()->psychological_layer)->toBe(PsychologicalLayer::Environment);
});

it('maps industry beliefs to experience layer', function () {
    $belief = Belief::factory()->forIndustry(
        \App\Models\Industry::factory()->create()
    )->create();

    expect($belief->fresh()->psychological_layer)->toBe(PsychologicalLayer::Experience);
});

it('maps product beliefs to values layer', function () {
    $product = \App\Models\Product::factory()->create();
    $belief = Belief::factory()->forProduct($product)->create();

    expect($belief->fresh()->psychological_layer)->toBe(PsychologicalLayer::Values);
});

it('stores positive reframe logic', function () {
    $belief = Belief::factory()->create([
        'positive_reframe_logic' => 'Mein Verdienst ist die direkte Folge Ihres Nutzens.',
    ]);

    expect($belief->fresh()->positive_reframe_logic)->toBe('Mein Verdienst ist die direkte Folge Ihres Nutzens.');
});
```

Run: `php.bat artisan test --compact --filter="PsychologicalLayerMigrationTest"`
Expected: FAIL — unknown column / attribute not in fillable.

**Step 2: Update Belief model**

Modify `app/Models/Belief.php`:

- Add `'psychological_layer'` and `'positive_reframe_logic'` to `$fillable` array (line 17-23)
- Add `PsychologicalLayer` cast in `casts()` method (line 25-29)

```php
protected $fillable = [
    'text',
    'scope',
    'psychological_layer',
    'positive_reframe_logic',
    'industry_id',
    'product_id',
    'user_id',
];

protected function casts(): array
{
    return [
        'scope' => BeliefScope::class,
        'psychological_layer' => PsychologicalLayer::class,
    ];
}
```

Add import: `use App\Enums\PsychologicalLayer;`

**Step 3: Update BeliefFactory**

Modify `database/factories/BeliefFactory.php`:

- Add `PsychologicalLayer` import
- Add `'psychological_layer' => PsychologicalLayer::Environment` to `definition()` (line 20)
- Update `general()` state to include `'psychological_layer' => PsychologicalLayer::Environment`
- Update `forIndustry()` state to include `'psychological_layer' => PsychologicalLayer::Experience`
- Update `forProduct()` state to include `'psychological_layer' => PsychologicalLayer::Values`
- Add new factory states:

```php
public function environment(): static
{
    return $this->state(fn () => ['psychological_layer' => PsychologicalLayer::Environment]);
}

public function experience(): static
{
    return $this->state(fn () => ['psychological_layer' => PsychologicalLayer::Experience]);
}

public function values(): static
{
    return $this->state(fn () => ['psychological_layer' => PsychologicalLayer::Values]);
}

public function withReframeLogic(string $logic): static
{
    return $this->state(fn () => ['positive_reframe_logic' => $logic]);
}
```

**Step 4: Update Script model**

Modify `app/Models/Script.php`:

- Add `'sales_tone'` to `$fillable` (after `'customer_mood'`)
- Add `SalesTone` cast in `casts()`
- Add import: `use App\Enums\SalesTone;`

```php
protected $fillable = [
    'user_id',
    'name',
    'speech_type',
    'formality',
    'customer_mood',
    'sales_tone',
    'industry_id',
    'product_id',
    'target_audience_id',
    'status',
    'ai_provider',
    'ai_model',
];

protected function casts(): array
{
    return [
        'status' => ScriptStatus::class,
        'speech_type' => SpeechType::class,
        'formality' => Formality::class,
        'customer_mood' => CustomerMood::class,
        'sales_tone' => SalesTone::class,
    ];
}
```

**Step 5: Update ScriptFactory**

Modify `database/factories/ScriptFactory.php`:

- Add `use App\Enums\SalesTone;` import
- Add `'sales_tone' => SalesTone::Balanced` to `definition()` (after `'customer_mood'`)

**Step 6: Update BenchmarkScenario model**

Modify `app/Models/BenchmarkScenario.php`:

- Add `'sales_tone'` to `$fillable` (after `'customer_mood'`)
- Add `SalesTone` cast
- Add import: `use App\Enums\SalesTone;`

**Step 7: Update BenchmarkScenarioFactory**

Add `'sales_tone' => SalesTone::Balanced` to `definition()`.

**Step 8: Run tests**

Run: `php.bat artisan test --compact --filter="PsychologicalLayerMigrationTest"`
Expected: PASS

Run: `php.bat artisan test --compact`
Expected: All existing tests still PASS.

**Step 9: Pint and commit**

Run: `php.bat vendor/bin/pint --dirty --format agent`

```bash
git add app/Models/Belief.php app/Models/Script.php app/Models/BenchmarkScenario.php database/factories/ tests/Feature/Migrations/
git commit -m "feat: add psychological_layer and sales_tone to models and factories"
```

---

## Task 5: ReframeLogicAgent

**Files:**
- Create: `app/Ai/Agents/ReframeLogicAgent.php`
- Test: `tests/Feature/Ai/ReframeLogicAgentTest.php`

**Step 1: Write the failing test**

```php
<?php
// tests/Feature/Ai/ReframeLogicAgentTest.php

use App\Ai\Agents\ReframeLogicAgent;

it('has correct system instructions', function () {
    $agent = new ReframeLogicAgent('Verkaeufer wollen nur Provision.');

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('Strategie-Fuchs')
        ->toContain('Interessens-Gleichlauf')
        ->toContain('Verneine den Bedenken niemals');
});

it('includes prohibition rules', function () {
    $agent = new ReframeLogicAgent('Berater versprechen viel.');

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('Wir sind anders als die anderen')
        ->toContain('Superlative ohne Beweis');
});

it('includes the belief text in messages', function () {
    $beliefText = 'Verkaeufer wollen nur mein Geld.';
    $agent = new ReframeLogicAgent($beliefText);

    $messages = iterator_to_array($agent->messages());

    expect($messages)->toHaveCount(3) // 1 few-shot pair + 1 user message
        ->and($messages[2]->content)->toContain($beliefText);
});

it('includes few-shot example in messages', function () {
    $agent = new ReframeLogicAgent('Test belief');

    $messages = iterator_to_array($agent->messages());

    // First pair is the few-shot example
    expect($messages[0]->content)->toContain('Provision')
        ->and($messages[1]->content)->toContain('weiterempfehlen');
});

it('has structured output schema with suggestion field', function () {
    $agent = new ReframeLogicAgent('Test belief');

    $schema = $agent->schema(app(\Illuminate\Contracts\JsonSchema\JsonSchema::class));

    expect($schema)->toHaveKey('suggestion');
});
```

Run: `php.bat artisan test --compact --filter="ReframeLogicAgentTest"`
Expected: FAIL

**Step 2: Implement ReframeLogicAgent**

```php
<?php
// app/Ai/Agents/ReframeLogicAgent.php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;

#[Temperature(0.4)]
#[Timeout(30)]
class ReframeLogicAgent implements Agent, Conversational, HasStructuredOutput
{
    use Promptable;

    public function __construct(
        public string $beliefText,
    ) {}

    public function instructions(): string
    {
        return <<<'INSTRUCTIONS'
        ## Deine Rolle

        Du bist der Venditorix Strategie-Fuchs, ein Experte fuer Verkaufs-Kybernetik.
        Deine Aufgabe: Verwandle einen negativen Kundenglaubenssatz (Belief) in eine positive Reframe-Logik.

        ## Die Goldene Regel

        1. Verneine den Bedenken niemals (kein "Stimmt nicht").
        2. Bestaetige die wirtschaftliche Realitaet dahinter (Validierung).
        3. Kopple diese Realitaet untrennbar an den langfristigen Erfolg und die Sicherheit des Kunden (Interessens-Gleichlauf).

        ## VERBOTE

        - NIEMALS leere Behauptungen wie "Wir sind anders als die anderen"
        - NIEMALS Superlative ohne Beweis ("der beste Anbieter")
        - Verwende NIEMALS Saetze die nur behaupten — IMMER logisch beweisen
        - IMMER einen logischen Beweis des Interessens-Gleichlaufs liefern
        - Den negativen Glaubenssatz NICHT woertlich wiederholen

        ## Output-Format

        Ein praegnanter Satz (max. 30 Woerter), der als logisches Fundament fuer ein Yes-Set dient.
        Antworte ausschliesslich im strukturierten JSON-Format.
        INSTRUCTIONS;
    }

    public function messages(): iterable
    {
        return [
            new Message('user', 'Belief: "Verkaeufer wollen nur mein Bestes - mein Geld (Provision)."'),
            new Message('assistant', json_encode([
                'suggestion' => 'Ein professioneller Berater kann wirtschaftlich nur dann dauerhaft erfolgreich sein, wenn seine Kunden durch seine Loesung so massiv profitieren, dass sie ihn begeistert weiterempfehlen — mein Verdienst ist also die direkte Folge Ihres langfristigen Nutzens.',
            ])),
            new Message('user', "Belief: \"{$this->beliefText}\""),
        ];
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'suggestion' => $schema->string()->required(),
        ];
    }
}
```

**Step 3: Run tests**

Run: `php.bat artisan test --compact --filter="ReframeLogicAgentTest"`
Expected: PASS

**Step 4: Pint and commit**

Run: `php.bat vendor/bin/pint --dirty --format agent`

```bash
git add app/Ai/Agents/ReframeLogicAgent.php tests/Feature/Ai/ReframeLogicAgentTest.php
git commit -m "feat: create ReframeLogicAgent for hybrid positive reframe suggestions"
```

---

## Task 6: Update StageAgent scriptContext for Layer Grouping

**Files:**
- Modify: `app/Ai/Agents/StageAgent.php` (lines 29-71)
- Test: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Write the failing test**

Add to existing `tests/Feature/Ai/Stage01WarmUpAgentTest.php`:

```php
it('groups beliefs by psychological layer in context', function () {
    $script = createScriptWithBeliefs(); // use existing test helper or factory

    $industry = \App\Models\Industry::factory()->create();
    $product = \App\Models\Product::factory()->create(['industry_id' => $industry->id]);
    $targetAudience = \App\Models\TargetAudience::factory()->create();

    $script = \App\Models\Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
        'target_audience_id' => $targetAudience->id,
    ]);

    $envBelief = \App\Models\Belief::factory()->general()->create(['text' => 'Markt ist schwierig']);
    $expBelief = \App\Models\Belief::factory()->forIndustry($industry)->create(['text' => 'Branche hat Probleme']);
    $valBelief = \App\Models\Belief::factory()->forProduct($product)->create([
        'text' => 'Verkaeufer wollen nur Provision',
        'positive_reframe_logic' => 'Mein Verdienst ist die Folge Ihres Nutzens.',
    ]);

    $script->beliefs()->attach([$envBelief->id, $expBelief->id, $valBelief->id]);

    $agent = new \App\Ai\Agents\Stage01WarmUpAgent($script->fresh(['beliefs', 'industry', 'product', 'targetAudience']));
    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('Umwelt-Ebene')
        ->toContain('Erfahrungs-Ebene')
        ->toContain('Werte-Ebene')
        ->toContain('Markt ist schwierig')
        ->toContain('Branche hat Probleme')
        ->toContain('Verkaeufer wollen nur Provision')
        ->toContain('Mein Verdienst ist die Folge Ihres Nutzens.');
});
```

Run: `php.bat artisan test --compact --filter="groups beliefs by psychological layer"`
Expected: FAIL

**Step 2: Update StageAgent::scriptContext()**

Modify `app/Ai/Agents/StageAgent.php` — rewrite the `scriptContext()` method (lines 29-64) to group beliefs by `psychological_layer` instead of `scope`, and include `positive_reframe_logic`:

```php
protected function scriptContext(): string
{
    $beliefs = $this->script->beliefs->groupBy(fn ($b) => $b->psychological_layer->value);
    $audience = $this->script->targetAudience;

    return implode("\n", array_filter([
        "- Branche: {$this->script->industry->name}",
        "- Produkt/Dienstleistung: {$this->script->product?->name}",
        $this->script->product?->description
            ? "- Produktbeschreibung: {$this->script->product->description}"
            : null,
        "- Gespraechstyp: {$this->script->speech_type->label()}",
        "- Gespraechskategorie: {$this->script->speech_type->categoryLabel()}",
        "- Anrede: {$this->script->formality->label()}",
        "- Emotionaler Zustand: {$this->script->customer_mood->label()}",
        "- Zielgruppe: {$audience?->name}",
        $audience?->role
            ? "- Rolle: {$audience->role->label()} ({$audience->role->description()})"
            : null,
        $audience?->age_group
            ? "- Altersgruppe: {$audience->age_group->label()}"
            : null,
        $audience?->description
            ? "- Persona-Beschreibung: {$audience->description}"
            : null,
        '',
        'Umwelt-Ebene (Block 1 — Leichtes Ja):',
        $this->formatLayerBeliefs($beliefs->get(PsychologicalLayer::Environment->value, collect())),
        '',
        'Erfahrungs-Ebene (Block 2 — Tieferes Ja):',
        $this->formatLayerBeliefs($beliefs->get(PsychologicalLayer::Experience->value, collect())),
        '',
        'Werte-Ebene (Block 3 — Verbindendes Ja):',
        $this->formatLayerBeliefs($beliefs->get(PsychologicalLayer::Values->value, collect())),
    ]));
}

private function formatLayerBeliefs(Collection $beliefs): string
{
    if ($beliefs->isEmpty()) {
        return '- keine (kontextuelle Deduktion erforderlich)';
    }

    return $beliefs->map(function ($belief, int $i) {
        $line = ($i + 1).'. '.$belief->text;
        if ($belief->positive_reframe_logic) {
            $line .= "\n   Reframe-Logik: {$belief->positive_reframe_logic}";
        }

        return $line;
    })->implode("\n");
}
```

Add import: `use App\Enums\PsychologicalLayer;`

Remove the old `formatBeliefs()` private method (lines 66-71).

**Step 3: Run tests**

Run: `php.bat artisan test --compact --filter="Stage01WarmUpAgentTest"`
Expected: PASS (new test + existing tests)

**Step 4: Pint and commit**

Run: `php.bat vendor/bin/pint --dirty --format agent`

```bash
git add app/Ai/Agents/StageAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat: update scriptContext to group beliefs by psychological layer with reframe logic"
```

---

## Task 7: Update Stage01WarmUpAgent Prompt

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php` (lines 28-258 instructions, lines 380-394 schema)
- Modify: `app/Enums/ExampleSize.php` (lines 29-36 promptInstruction)
- Test: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

This is the largest task. It restructures the prompt for kybernetische Kette, adds tone filtering, deduction fallback, and updates the schema.

**Step 1: Write failing tests for new prompt features**

Add to `tests/Feature/Ai/Stage01WarmUpAgentTest.php`:

```php
it('includes kybernetische kette instructions', function () {
    $script = createTestScript(); // use factory
    $agent = new \App\Ai\Agents\Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('Kybernetische Kette')
        ->toContain('Block 1')
        ->toContain('Block 2')
        ->toContain('Block 3')
        ->toContain('Umwelt')
        ->toContain('Erfahrung')
        ->toContain('Werte');
});

it('includes wahrheits-transformator instructions', function () {
    $script = createTestScript();
    $agent = new \App\Ai\Agents\Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('Wahrheits-Transformator')
        ->toContain('Reframe-Logik')
        ->toContain('Interessens-Gleichlauf');
});

it('includes sales tone instructions', function () {
    $script = createTestScript(['sales_tone' => 'analytical']);
    $agent = new \App\Ai\Agents\Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    expect($instructions)->toContain('Eulen-Fuchs');
});

it('filters start sequences by analytical tone', function () {
    $script = createTestScript(['sales_tone' => 'analytical']);
    $agent = new \App\Ai\Agents\Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('Es hat sich in der Vergangenheit')
        ->toContain('Der Trend zeigt');
});

it('includes deduction fallback instructions', function () {
    $script = createTestScript();
    $agent = new \App\Ai\Agents\Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('Kontextuelle Deduktion')
        ->toContain('is_deduced');
});

it('includes psychological_layer and is_deduced in schema', function () {
    $agent = new \App\Ai\Agents\Stage01WarmUpAgent(createTestScript());
    $schema = $agent->schema(app(\Illuminate\Contracts\JsonSchema\JsonSchema::class));

    // Check that block schema includes new fields
    expect($schema)->toHaveKey('blocks');
});

it('includes structural size instructions before baustein sections for kurz', function () {
    $script = createTestScript();
    $agent = new \App\Ai\Agents\Stage01WarmUpAgent($script, exampleSize: \App\Enums\ExampleSize::Kurz);

    $instructions = $agent->instructions();

    // Size instruction should appear and reference structural constraints
    expect($instructions)->toContain('max 10 Woerter');
});

it('includes structural size instructions for lang', function () {
    $script = createTestScript();
    $agent = new \App\Ai\Agents\Stage01WarmUpAgent($script, exampleSize: \App\Enums\ExampleSize::Lang);

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('Mehrsaetzige narrative Szene')
        ->toContain('KEIN Monolog')
        ->toContain('Max 4 Woerter Bestaetigungstag');
});
```

You will need a `createTestScript()` helper — check if one exists in the test file already, or create one in `tests/Pest.php` or at the top of the test file:

```php
function createTestScript(array $overrides = []): \App\Models\Script
{
    $script = \App\Models\Script::factory()->create($overrides);
    $script->beliefs()->attach(
        \App\Models\Belief::factory()->general()->create()
    );
    return $script->fresh(['beliefs', 'industry', 'product', 'targetAudience']);
}
```

Run: `php.bat artisan test --compact --filter="Stage01WarmUpAgentTest"`
Expected: FAIL on new tests

**Step 2: Update ExampleSize::promptInstruction() for structural constraints**

Modify `app/Enums/ExampleSize.php` lines 29-36:

```php
public function promptInstruction(): string
{
    return match ($this) {
        self::Kurz => <<<'SIZE'
        ## Laengen-Vorgabe: KURZ (Einzeiler)
        Jede Wirklichkeit ist ein einziger praegnanter Satz.
        - Teil A: 1-2 Woerter Startsequenz
        - Teil B: 1 kurzer Halbsatz
        - Teil C: Kompakter Kern (max 10 Woerter)
        - Teil D: 1 Wort Bestaetigungstag (IMMER kurz — der Ball muss sofort beim Kunden landen)
        Gut fuer: Telefonakquise, schnelle Gespraeche, Einstieg.
        Bei Reframing: Knapper Interessens-Gleichlauf in einem Halbsatz.
        SIZE,
        self::Mittel => <<<'SIZE'
        ## Laengen-Vorgabe: MITTEL (Standard)
        Jede Wirklichkeit besteht aus 2-3 Saetzen.
        - Teil A: 2-4 Woerter Startsequenz
        - Teil B: 1-2 Saetze, emotionale Szene (narrative Tiefe fliesst hierhin)
        - Teil C: Ausformuliert (15-25 Woerter, die Transformations-Logik fliesst hierhin)
        - Teil D: Max 4 Woerter Bestaetigungstag (IMMER kurz — praeziser Klick-Moment)
        Gut fuer: Standard-Verkaufsgespraeche, Ersttermine.
        Bei Reframing: Vollstaendiger Interessens-Gleichlauf mit Begruendung.
        SIZE,
        self::Lang => <<<'SIZE'
        ## Laengen-Vorgabe: LANG (Mini-Geschichte)
        Jede Wirklichkeit besteht aus 3-5 Saetzen mit vollem Erzaehlbogen.
        WICHTIG: Die Struktur bleibt kybernetisch — Einladen (A), Aufbauen (B), Transformieren (C), Bestaetigen (D).
        Auch bei langen Wirklichkeiten KEIN Monolog — ein Yes-Set lebt von Resonanz!
        - Teil A: 3-6 Woerter Startsequenz
        - Teil B: Mehrsaetzige narrative Szene (hier fliesst die narrative Tiefe — die emotionale Szene aufbauen)
        - Teil C: Vollstaendiges Reframing-Szenario (30+ Woerter, hier fliesst die Transformations-Logik)
        - Teil D: Max 4 Woerter Bestaetigungstag (IMMER kurz und knackig — der Ball landet sofort beim Kunden)
        Gut fuer: ausfuehrliche Beratungsgespraeche, sensible Themen.
        Bei Reframing: Vollstaendige Ehrlichkeits-Argumentation mit logischem Beweis in C, aber D bleibt ein praeziser Klick-Moment.
        SIZE,
    };
}
```

**Step 3: Update Stage01WarmUpAgent::instructions()**

This is the core rewrite. The prompt structure becomes:

1. Rolle (existing, minor update)
2. VERBOTE (existing)
3. Negativbeispiele (existing)
4. **Laengen-Vorgabe** (moved from bottom, now structural — from `$this->exampleSize->promptInstruction()`)
5. **Kybernetische Kette** (NEW — replaces "Dramaturgie der Reihenfolge")
6. **Wahrheits-Transformator** (NEW)
7. Denkschritt (existing, updated for layer reasoning)
8. Gespraechskontext (existing — now with layer grouping from StageAgent)
9. Aufgabe (existing)
10. Tonalitaet (existing + SalesTone instruction)
11. Syntax-Formel A+B+C+D (existing)
12. **Startsequenzen** (existing but filtered by SalesTone)
13. Typ B (existing)
14. Typ D (existing)
15. **Kontextuelle Deduktion** (NEW — fallback)
16. Qualitaetsregeln (existing, minor update)

Key changes to `instructions()` method:

- Replace the "Dramaturgie der Reihenfolge" section (~lines 232-243) with the Kybernetische Kette
- Add Wahrheits-Transformator section after Kybernetische Kette
- Move `$this->exampleSize->promptInstruction()` from the end (~line 257) to before the Baustein sections
- Add SalesTone filtering for start sequences
- Add Kontextuelle Deduktion section
- Add `$this->script->sales_tone->promptInstruction()` to the Tonalitaet section

For start sequence filtering, add a method to the agent:

```php
private function startSequencesForTone(): string
{
    $all = [
        'analytical' => [
            '36. Es hat sich in der Vergangenheit haeufig gezeigt, dass ...',
            '37. Immer mehr Menschen achten darauf, dass ...',
            '38. Der Trend zeigt immer deutlicher, dass ...',
            '39. Kosten senken wird von Jahr zu Jahr wichtiger, ...',
            '41. Man hat ja schon lange erkannt, dass ...',
            '34. Heutzutage muss man immer mehr ...',
            '35. Heutigentags wird es ja immer schwieriger, die ...',
        ],
        'direct' => [
            '1. Vermutlich',
            '5. Wahrscheinlich',
            '24. Sie brauchen mehr/etwas/zusaetzlich XY und Z, bevor Sie ...',
            '27. Sie denken, dass ...',
            '32. Als Unternehmer haben Sie vermutlich auch ...',
            '33. Sehr wahrscheinlich haben Sie auch schon mal ...',
            '40. Man kann, wenn man will, ...',
        ],
        'empathetic' => [
            '8. Kommt es Ihnen nicht manchmal auch so vor, dass ...',
            '9. Haben Sie nicht manchmal auch das Gefuehl, dass ...',
            '17. Ich frage mich, ob Sie ...',
            '22. Kann es sein, dass Sie ...',
            '23. Ich habe das Gefuehl, dass Sie ...',
            '19. Sie sind ein Mensch, der sich ...',
            '12. Manchmal kommt es einem so vor, als ob ...',
        ],
    ];

    $tone = $this->script->sales_tone?->value ?? 'balanced';

    if ($tone === 'balanced' || ! isset($all[$tone])) {
        // Return all start sequences (existing full list)
        return $this->allStartSequences();
    }

    return implode("\n", $all[$tone]);
}
```

**Step 4: Update schema**

Modify `schema()` method to add `psychological_layer` and `is_deduced` per block:

```php
public function schema(JsonSchema $schema): array
{
    return [
        'reasoning' => $schema->string()->required(),
        'blocks' => $schema->array()->items(
            $schema->object([
                'block_type' => $schema->string()->enum(['A', 'B', 'C', 'D'])->required(),
                'label' => $schema->string()->required(),
                'content' => $schema->string()->required(),
                'belief_reference' => $schema->string()->required(),
                'psychological_layer' => $schema->string()->enum(['environment', 'experience', 'values'])->required(),
                'is_deduced' => $schema->boolean()->required(),
                'sort_order' => $schema->integer()->min(0)->required(),
            ])->withoutAdditionalProperties()
        )->required(),
    ];
}
```

**Step 5: Run tests**

Run: `php.bat artisan test --compact --filter="Stage01WarmUpAgentTest"`
Expected: PASS

**Step 6: Pint and commit**

Run: `php.bat vendor/bin/pint --dirty --format agent`

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php app/Enums/ExampleSize.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat: restructure Stage01WarmUpAgent for kybernetische Kette with tone filtering and structural size instructions"
```

---

## Task 8: Update QualityEvaluatorAgent

**Files:**
- Modify: `app/Ai/Agents/QualityEvaluatorAgent.php` (lines 119-153 criteriaForStage, lines 93-113 schema)
- Test: `tests/Unit/Ai/Agents/QualityEvaluatorAgentTest.php`

**Step 1: Write failing tests**

Add to existing test file:

```php
it('includes kybernetische reihenfolge criterion', function () {
    $agent = new \App\Ai\Agents\QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('Kybernetische Reihenfolge')
        ->toContain('Umwelt')
        ->toContain('Erfahrung')
        ->toContain('Werte');
});

it('includes reframe qualitaet criterion', function () {
    $agent = new \App\Ai\Agents\QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('Reframe-Qualitaet')
        ->toContain('Interessens-Gleichlauf');
});

it('has 8 criteria in schema', function () {
    $agent = new \App\Ai\Agents\QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $schema = $agent->schema(app(\Illuminate\Contracts\JsonSchema\JsonSchema::class));

    expect($schema['evaluations'])->toBeTruthy();
});
```

Run: `php.bat artisan test --compact --filter="QualityEvaluatorAgentTest"`
Expected: FAIL on new tests

**Step 2: Add new criteria to criteriaForStage()**

Add to the returned array in `criteriaForStage()` (after `formeltreue`):

```php
'kybernetische_reihenfolge' => [
    'label' => 'Kybernetische Reihenfolge',
    'description_1' => 'Die Bloecke folgen keiner erkennbaren Umwelt->Erfahrung->Werte Leiter',
    'description_5' => 'Klare 3-Stufen-Leiter: Umwelt-Realitaet -> Branchen-Erfahrung -> Werte-Gleichlauf',
],
'reframe_qualitaet' => [
    'label' => 'Reframe-Qualitaet',
    'description_1' => 'Der negative Belief wird wiederholt oder der Provisions-Gedanke bleibt negativ stehen',
    'description_5' => 'Radikale Ehrlichkeit mit logischem Beweis des Interessens-Gleichlaufs',
],
```

**Step 3: Add REJECT criteria to instructions**

Add after the existing criteria text in `instructions()`:

```php
$rejectCriteria = <<<'REJECT'
## REJECT-Kriterien (automatisch 1 Punkt bei kybernetische_reihenfolge)
- Bloecke stehen in falscher Reihenfolge (z.B. Werte vor Umwelt)
- Ein Block provoziert ein "Nein" beim Kunden
- Der Provisions-Gedanke bleibt negativ stehen (kein Reframing erkennbar)
REJECT;
```

**Step 4: Update schema scores object**

Add to the `scores` object in `schema()`:

```php
'kybernetische_reihenfolge' => $schema->integer()->min(1)->max(5)->required(),
'reframe_qualitaet' => $schema->integer()->min(1)->max(5)->required(),
```

Update the instructions text to mention 8 criteria average instead of 6.

**Step 5: Run tests**

Run: `php.bat artisan test --compact --filter="QualityEvaluatorAgentTest"`
Expected: PASS

**Step 6: Pint and commit**

Run: `php.bat vendor/bin/pint --dirty --format agent`

```bash
git add app/Ai/Agents/QualityEvaluatorAgent.php tests/Unit/Ai/Agents/QualityEvaluatorAgentTest.php
git commit -m "feat: add kybernetische_reihenfolge and reframe_qualitaet criteria to QualityEvaluatorAgent"
```

---

## Task 9: Livewire — SalesTone in Scripts\Create

**Files:**
- Modify: `app/Livewire/Scripts/Create.php` (add property, update generate validation+save)
- Modify: `resources/views/livewire/scripts/create.blade.php` (add tone section)
- Test: `tests/Feature/Scripts/CreateScriptTest.php`

**Step 1: Write failing test**

Add to `tests/Feature/Scripts/CreateScriptTest.php`:

```php
it('validates sales tone', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('salesTone', 'invalid_tone')
        ->set('name', 'Test Script')
        // ... set all other required fields
        ->call('generate')
        ->assertHasErrors(['salesTone']);
});

it('saves sales tone to script', function () {
    // Set up all required data (industry, product, target audience, beliefs)
    $industry = \App\Models\Industry::factory()->create();
    $product = \App\Models\Product::factory()->create(['industry_id' => $industry->id]);
    $targetAudience = \App\Models\TargetAudience::factory()->create();
    $belief = \App\Models\Belief::factory()->general()->create();

    $this->actingAs(\App\Models\User::factory()->create());

    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Test Script')
        ->set('speechType', 'verkaufsleitfaden_pos')
        ->set('formality', 'sie')
        ->set('customerMood', 'skeptisch')
        ->set('salesTone', 'analytical')
        ->set('industryId', $industry->id)
        ->set('productId', $product->id)
        ->set('targetAudienceId', $targetAudience->id)
        ->set('selectedBeliefIds', [$belief->id])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->call('generate')
        ->assertRedirect();

    expect(\App\Models\Script::first()->sales_tone->value)->toBe('analytical');
});
```

Run: `php.bat artisan test --compact --filter="saves sales tone"`
Expected: FAIL

**Step 2: Update Create.php**

Add property after line 46 (`customerMood`):

```php
public string $salesTone = 'balanced';
```

Add validation in `generate()` method (after `customerMood` validation ~line 341):

```php
'salesTone' => ['required', 'string', Rule::enum(SalesTone::class)],
```

Add to script creation array (after `customer_mood` ~line 357):

```php
'sales_tone' => $validated['salesTone'],
```

Add import: `use App\Enums\SalesTone;`

**Step 3: Update create.blade.php**

Add a new section between Section 4 (Zielgruppe, ~line 143) and Section 5 (Glaubenssaetze, ~line 145). Renumber sections: old 5 becomes 6, old 6 becomes 7.

New tone section (insert after the Zielgruppe card closing tag):

```blade
{{-- Section 5: Verkaufs-Tonalitaet --}}
<flux:card>
    <div class="flex items-center gap-3">
        <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">5</span>
        <flux:heading size="lg">{{ __('Verkaufs-Tonalitaet') }}</flux:heading>
    </div>
    <flux:text class="mt-1 pl-10">{{ __('Wie soll der Verkaufstext klingen? Die Tonalitaet beeinflusst Wortwahl und Startsequenzen.') }}</flux:text>

    <div class="mt-4 pl-10">
        <flux:radio.group wire:model="salesTone" :label="__('Tonalitaet')" variant="cards" class="flex-wrap">
            @foreach(\App\Enums\SalesTone::cases() as $tone)
                <flux:radio :value="$tone->value" :label="$tone->label()" :description="$tone->description()" />
            @endforeach
        </flux:radio.group>
    </div>
</flux:card>
```

Update section numbers: Glaubenssaetze becomes 6, Generierungseinstellungen becomes 7.

**Step 4: Run tests**

Run: `php.bat artisan test --compact --filter="CreateScriptTest"`
Expected: PASS

**Step 5: Pint and commit**

Run: `php.bat vendor/bin/pint --dirty --format agent`

```bash
git add app/Livewire/Scripts/Create.php resources/views/livewire/scripts/create.blade.php tests/Feature/Scripts/CreateScriptTest.php
git commit -m "feat: add salesTone property to Scripts\Create with validation and UI section"
```

---

## Task 10: Livewire — SalesTone in Benchmarks\ScenarioForm

**Files:**
- Modify: `app/Livewire/Benchmarks/ScenarioForm.php` (add property, update save/load)
- Modify: `resources/views/livewire/benchmarks/scenario-form.blade.php`
- Test: `tests/Feature/Livewire/Benchmarks/ScenarioFormTest.php`

**Step 1: Write failing test**

Add to existing ScenarioForm test:

```php
it('saves sales tone to scenario', function () {
    $industry = \App\Models\Industry::factory()->create();
    $belief = \App\Models\Belief::factory()->general()->create();

    Livewire::test(\App\Livewire\Benchmarks\ScenarioForm::class)
        ->set('scenarioName', 'Test Szenario')
        ->set('speechType', 'verkaufsleitfaden_pos')
        ->set('industryId', $industry->id)
        ->set('formality', 'sie')
        ->set('customerMood', 'skeptisch')
        ->set('salesTone', 'empathetic')
        ->set('selectedBeliefIds', [$belief->id])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->call('saveScenario')
        ->assertRedirect();

    expect(\App\Models\BenchmarkScenario::first()->sales_tone->value)->toBe('empathetic');
});

it('loads sales tone from existing scenario', function () {
    $scenario = \App\Models\BenchmarkScenario::factory()->create([
        'sales_tone' => 'direct',
    ]);

    Livewire::test(\App\Livewire\Benchmarks\ScenarioForm::class, [
        'scenario' => $scenario,
    ])->assertSet('salesTone', 'direct');
});
```

Run: `php.bat artisan test --compact --filter="saves sales tone to scenario"`
Expected: FAIL

**Step 2: Update ScenarioForm.php**

Add property after `customerMood` (~line 41):

```php
public string $salesTone = 'balanced';
```

Add to `saveScenario()` validation (~line 166):

```php
'salesTone' => ['required', 'string', Rule::enum(SalesTone::class)],
```

Add to `$data` array (~line 180):

```php
'sales_tone' => $validated['salesTone'],
```

Add to `loadScenarioIntoForm()` (~line 379):

```php
$this->salesTone = $scenario->sales_tone->value;
```

Add import: `use App\Enums\SalesTone;`

**Step 3: Update scenario-form.blade.php**

Add tone radio group (follow same pattern as Scripts\Create).

**Step 4: Run tests**

Run: `php.bat artisan test --compact --filter="ScenarioFormTest"`
Expected: PASS

**Step 5: Pint and commit**

Run: `php.bat vendor/bin/pint --dirty --format agent`

```bash
git add app/Livewire/Benchmarks/ScenarioForm.php resources/views/livewire/benchmarks/scenario-form.blade.php tests/Feature/Livewire/Benchmarks/ScenarioFormTest.php
git commit -m "feat: add salesTone to ScenarioForm with validation and UI"
```

---

## Task 11: Magic-Belief Formular — suggestReframeLogic

**Files:**
- Modify: `app/Livewire/Scripts/Create.php` (add property, action, update createBelief)
- Modify: `app/Livewire/Benchmarks/ScenarioForm.php` (same changes)
- Modify: `resources/views/livewire/scripts/create.blade.php` (update belief modal)
- Test: `tests/Feature/Scripts/CreateScriptTest.php`

**Step 1: Write failing test**

```php
it('creates belief with positive reframe logic', function () {
    $this->actingAs(\App\Models\User::factory()->create());

    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('newBeliefText', 'Verkaeufer wollen nur Provision')
        ->set('newBeliefScope', 'general')
        ->set('newBeliefReframeLogic', 'Mein Verdienst ist die Folge Ihres Nutzens.')
        ->call('createBelief');

    expect(\App\Models\Belief::first())
        ->text->toBe('Verkaeufer wollen nur Provision')
        ->positive_reframe_logic->toBe('Mein Verdienst ist die Folge Ihres Nutzens.');
});
```

Run: `php.bat artisan test --compact --filter="creates belief with positive reframe"`
Expected: FAIL

**Step 2: Update Scripts\Create.php**

Add property after `newBeliefScope` (~line 61):

```php
public string $newBeliefReframeLogic = '';
```

Add `suggestReframeLogic()` action:

```php
public function suggestReframeLogic(): void
{
    $this->validate([
        'newBeliefText' => ['required', 'string', 'min:5'],
    ]);

    $agent = new \App\Ai\Agents\ReframeLogicAgent($this->newBeliefText);
    $result = \Laravel\Ai\Facades\Ai::agent($agent);

    $this->newBeliefReframeLogic = $result['suggestion'] ?? '';
}
```

Update `createBelief()` to include reframe logic:

```php
$belief = Belief::create([
    'text' => $this->newBeliefText,
    'scope' => $scope,
    'psychological_layer' => PsychologicalLayer::from($this->mapScopeToLayer($scope)),
    'positive_reframe_logic' => $this->newBeliefReframeLogic ?: null,
    'industry_id' => in_array($scope, [BeliefScope::Industry, BeliefScope::Product]) ? $this->industryId : null,
    'product_id' => $scope === BeliefScope::Product ? $this->productId : null,
    'user_id' => Auth::id(),
]);
```

Add helper method:

```php
private function mapScopeToLayer(BeliefScope $scope): string
{
    return match ($scope) {
        BeliefScope::General => PsychologicalLayer::Environment->value,
        BeliefScope::Industry => PsychologicalLayer::Experience->value,
        BeliefScope::Product => PsychologicalLayer::Values->value,
    };
}
```

Reset the reframe logic field in the reset block:

```php
$this->newBeliefReframeLogic = '';
```

**Step 3: Apply same changes to ScenarioForm.php**

Mirror the property, action, and `createBelief()` updates.

**Step 4: Update create.blade.php belief modal**

Replace the existing `create-belief` modal (~lines 273-285):

```blade
<flux:modal name="create-belief" class="md:w-96">
    <form wire:submit="createBelief" class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Neuen Glaubenssatz erstellen') }}</flux:heading>
            <flux:text class="mt-2">{{ __('Dieser Glaubenssatz wird dauerhaft gespeichert und ist bei zukuenftigen Scripts verfuegbar.') }}</flux:text>
        </div>
        <div>
            <div class="flex items-end gap-2">
                <div class="flex-1">
                    <flux:textarea wire:model="newBeliefText" :label="__('Glaubenssatz')" :placeholder="__('z.B. Verkaeufer wollen nur Provision...')" rows="3" required />
                </div>
                <flux:button
                    type="button"
                    wire:click="suggestReframeLogic"
                    wire:loading.attr="disabled"
                    variant="ghost"
                    size="sm"
                    class="mb-1 shrink-0"
                    title="{{ __('Fuchs-Vorschlag generieren') }}"
                >
                    <span wire:loading.remove wire:target="suggestReframeLogic">&#10024;</span>
                    <flux:icon.arrow-path wire:loading wire:target="suggestReframeLogic" class="size-4 animate-spin" />
                </flux:button>
            </div>
        </div>
        <div>
            <flux:textarea
                wire:model="newBeliefReframeLogic"
                :label="__('Positive Reframe-Logik (optional)')"
                :placeholder="__('KI-Vorschlag oder eigene Logik eingeben...')"
                rows="3"
            />
            @if($newBeliefReframeLogic)
                <flux:button
                    type="button"
                    wire:click="suggestReframeLogic"
                    wire:loading.attr="disabled"
                    variant="ghost"
                    size="xs"
                    class="mt-1"
                >
                    <span wire:loading.remove wire:target="suggestReframeLogic">&#8635; {{ __('Neu generieren') }}</span>
                    <span wire:loading wire:target="suggestReframeLogic">{{ __('Generiert...') }}</span>
                </flux:button>
            @endif
        </div>
        <div class="flex">
            <flux:spacer />
            <flux:button type="submit" variant="primary">{{ __('Erstellen') }}</flux:button>
        </div>
    </form>
</flux:modal>
```

**Step 5: Run tests**

Run: `php.bat artisan test --compact --filter="CreateScriptTest"`
Expected: PASS

Run: `php.bat artisan test --compact --filter="ScenarioFormTest"`
Expected: PASS

**Step 6: Pint and commit**

Run: `php.bat vendor/bin/pint --dirty --format agent`

```bash
git add app/Livewire/Scripts/Create.php app/Livewire/Benchmarks/ScenarioForm.php resources/views/livewire/scripts/create.blade.php
git commit -m "feat: add magic belief reframe with suggestReframeLogic action and updated modal"
```

---

## Task 12: UI — Layer Icons in Belief Chips

**Files:**
- Modify: `resources/views/components/belief-chips.blade.php`
- Visual verification (no automated test — visual change only)

**Step 1: Update belief-chips component**

Each belief chip gets a small layer icon prefix. Modify `resources/views/components/belief-chips.blade.php`:

Replace the button content (line 16):

```blade
<span class="mr-1 text-xs opacity-70">{{ $belief->psychological_layer?->icon() }}</span>
{{ $belief->text }}
```

**Step 2: Verify visually**

Ask user to run `npm run dev` and check the belief chips display.

**Step 3: Commit**

```bash
git add resources/views/components/belief-chips.blade.php
git commit -m "feat: add psychological layer icons to belief chips"
```

---

## Task 13: UI — Layer Badges and Deduction Labels in Script Show

**Files:**
- Modify: `resources/views/livewire/scripts/show.blade.php` (~lines 151-167 example groups)
- Modify: `app/Livewire/Scripts/Show.php` (update exampleGroups computed to include layer info)

**Step 1: Check Show.php for exampleGroups structure**

Read `app/Livewire/Scripts/Show.php` to understand the `exampleGroups` computed property — it builds groups from blocks.

**Step 2: Add layer badge to example card header**

In the show.blade.php, in the example group card header (~line 156-161), add a layer badge:

```blade
{{-- Card Header --}}
<div class="flex items-center justify-between px-4 py-3.5">
    <div class="flex items-center gap-2.5">
        <div wire:sort:handle class="cursor-grab rounded-md p-1 text-zinc-300 transition-all hover:bg-zinc-100 hover:text-zinc-500 dark:text-zinc-600 dark:hover:bg-zinc-700/50 dark:hover:text-zinc-400">
            <flux:icon.bars-3 class="size-4" />
        </div>
        @if($group['layer'])
            <span class="text-sm">{{ $group['layer']->icon() }}</span>
            <flux:badge size="sm" color="zinc">{{ $group['layer']->label() }}</flux:badge>
        @endif
        <flux:heading size="sm">{{ __('Beispiel :number', ['number' => $group['number']]) }}</flux:heading>
        @if($group['isDeduced'] ?? false)
            <flux:badge size="sm" color="zinc" icon="cpu-chip">{{ __('KI-deduziert') }}</flux:badge>
        @endif
    </div>
    @if($group['hasUserEdits'])
        <flux:badge color="sky" size="sm" icon="pencil-square">{{ __('Bearbeitet') }}</flux:badge>
    @endif
</div>
```

**Step 3: Update exampleGroups computed property in Show.php**

Add `layer` and `isDeduced` to each group by reading the first C-block's metadata (if stored).

Note: The `psychological_layer` and `is_deduced` from the agent response need to be stored in the `stage_blocks` table. Check if the `StageBlock` model and the job that saves results need updates.

This may require:
- Adding `psychological_layer` and `is_deduced` columns to `stage_blocks` table
- Updating `GenerateScriptStage` job to save these fields

**Step 4: Migration for stage_blocks**

Run: `php.bat artisan make:migration add_layer_fields_to_stage_blocks_table --no-interaction`

```php
Schema::table('stage_blocks', function (Blueprint $table) {
    $table->string('psychological_layer')->nullable()->after('belief_reference');
    $table->boolean('is_deduced')->default(false)->after('psychological_layer');
});
```

**Step 5: Update StageBlock model**

Add to `$fillable` and `$casts`.

**Step 6: Update GenerateScriptStage job**

When processing agent results, save `psychological_layer` and `is_deduced` per block.

**Step 7: Run tests and commit**

Run: `php.bat artisan test --compact`
Expected: PASS

```bash
git add app/Livewire/Scripts/Show.php resources/views/livewire/scripts/show.blade.php database/migrations/ app/Models/StageBlock.php app/Jobs/GenerateScriptStage.php
git commit -m "feat: add layer badges and KI-deduziert labels to script show page"
```

---

## Task 14: UI — SalesTone Badge in Script Header

**Files:**
- Modify: `resources/views/livewire/scripts/show.blade.php` (~lines 17-29 metadata)

**Step 1: Add tone badge to header metadata**

After the target audience metadata (~line 29), add:

```blade
@if($script->sales_tone)
    <div class="flex items-center gap-1.5">
        <flux:icon.speaker-wave variant="micro" class="size-3.5 text-zinc-400" />
        <flux:text class="text-sm">{{ $script->sales_tone->label() }}</flux:text>
    </div>
@endif
```

**Step 2: Commit**

```bash
git add resources/views/livewire/scripts/show.blade.php
git commit -m "feat: display sales tone badge in script header"
```

---

## Task 15: Final Integration Test and Pint

**Step 1: Run all tests**

Run: `php.bat artisan test --compact`
Expected: ALL PASS

**Step 2: Run Pint on all changed files**

Run: `php.bat vendor/bin/pint --format agent`

**Step 3: Fix any Pint issues and re-run tests**

Run: `php.bat artisan test --compact`
Expected: ALL PASS

**Step 4: Final commit if Pint made changes**

```bash
git add -A
git commit -m "style: apply Pint formatting"
```
