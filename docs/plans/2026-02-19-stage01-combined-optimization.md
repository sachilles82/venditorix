# Stage01WarmUpAgent Combined Prompt Optimization — Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Maximize Stage01WarmUpAgent output quality by enriching context with 8 missing fields, adding Formality/CustomerMood enums, rewriting the prompt with anti-hallucination constraints and persona-aware dramaturgy, and fixing the few-shot speech_type filter bug.

**Architecture:** Create two new enums (Formality, CustomerMood) and extend two existing ones (TargetAudienceRole, SpeechType). Add migrations for the new script fields. Rewrite `StageAgent::scriptContext()` to pass all available data. Rewrite `Stage01WarmUpAgent::instructions()` with Constraints-before-Freedom 8-block architecture. Fix `messages()` to filter few-shot examples by speech_type. Extend the Create form with Formality radio and CustomerMood cards.

**Tech Stack:** PHP 8.4, Laravel 12, Livewire 4, Flux UI Pro v2, Pest 4, DeepSeek AI provider

**Design Doc:** `docs/plans/2026-02-19-stage01-combined-optimization-design.md`

---

### Task 1: Create `Formality` Enum

**Files:**
- Create: `app/Enums/Formality.php`
- Create: `tests/Unit/Enums/FormalityTest.php`

**Step 1: Write the failing test**

Create `tests/Unit/Enums/FormalityTest.php`:

```php
<?php

use App\Enums\Formality;

test('formality has label for all cases', function () {
    foreach (Formality::cases() as $case) {
        expect($case->label())->toBeString()->not->toBeEmpty();
    }
});

test('formality has promptInstruction for all cases', function () {
    foreach (Formality::cases() as $case) {
        expect($case->promptInstruction())->toBeString()->not->toBeEmpty();
    }
});

test('sie label contains formell', function () {
    expect(Formality::Sie->label())->toContain('formell');
});

test('du label contains informell', function () {
    expect(Formality::Du->label())->toContain('informell');
});

test('sie prompt instruction enforces Sie-Form', function () {
    expect(Formality::Sie->promptInstruction())->toContain('Sie-Form');
});

test('du prompt instruction enforces Du-Form', function () {
    expect(Formality::Du->promptInstruction())->toContain('Du-Form');
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=FormalityTest`
Expected: FAIL — class `App\Enums\Formality` does not exist

**Step 3: Write minimal implementation**

Create `app/Enums/Formality.php`:

```php
<?php

namespace App\Enums;

enum Formality: string
{
    case Sie = 'sie';
    case Du = 'du';

    public function label(): string
    {
        return match ($this) {
            self::Sie => 'Sie (formell)',
            self::Du => 'Du (informell)',
        };
    }

    public function promptInstruction(): string
    {
        return match ($this) {
            self::Sie => 'Verwende ausschliesslich die Sie-Form. Sprich den Kunden mit "Sie" und "Ihnen" an.',
            self::Du => 'Verwende ausschliesslich die Du-Form. Sprich den Kunden mit "du" und "dir" an.',
        };
    }
}
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=FormalityTest`
Expected: PASS (6 tests)

**Step 5: Commit**

```bash
git add app/Enums/Formality.php tests/Unit/Enums/FormalityTest.php
git commit -m "feat: add Formality enum with Sie/Du and prompt instructions"
```

---

### Task 2: Create `CustomerMood` Enum

**Files:**
- Create: `app/Enums/CustomerMood.php`
- Create: `tests/Unit/Enums/CustomerMoodTest.php`

**Step 1: Write the failing test**

Create `tests/Unit/Enums/CustomerMoodTest.php`:

```php
<?php

use App\Enums\CustomerMood;

test('customer mood has label for all cases', function () {
    foreach (CustomerMood::cases() as $case) {
        expect($case->label())->toBeString()->not->toBeEmpty();
    }
});

test('customer mood has description for all cases', function () {
    foreach (CustomerMood::cases() as $case) {
        expect($case->description())->toBeString()->not->toBeEmpty();
    }
});

test('customer mood has promptInstruction for all cases', function () {
    foreach (CustomerMood::cases() as $case) {
        expect($case->promptInstruction())->toBeString()->not->toBeEmpty();
    }
});

test('customer mood has exactly 7 cases', function () {
    expect(CustomerMood::cases())->toHaveCount(7);
});

test('skeptisch description mentions zweifelt', function () {
    expect(CustomerMood::Skeptisch->description())->toContain('zweifelt');
});

test('genervt prompt instruction mentions respektvoll', function () {
    expect(CustomerMood::Genervt->promptInstruction())->toContain('respektvoll');
});

test('unter zeitdruck prompt instruction mentions knapp', function () {
    expect(CustomerMood::UnterZeitdruck->promptInstruction())->toContain('knapp');
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=CustomerMoodTest`
Expected: FAIL — class `App\Enums\CustomerMood` does not exist

**Step 3: Write minimal implementation**

Create `app/Enums/CustomerMood.php`:

```php
<?php

namespace App\Enums;

enum CustomerMood: string
{
    case Skeptisch = 'skeptisch';
    case Genervt = 'genervt';
    case Neugierig = 'neugierig';
    case Gleichgueltig = 'gleichgueltig';
    case Ueberfordert = 'ueberfordert';
    case UnterZeitdruck = 'unter-zeitdruck';
    case Aufgeschlossen = 'aufgeschlossen';

    public function label(): string
    {
        return match ($this) {
            self::Skeptisch => 'Skeptisch',
            self::Genervt => 'Genervt',
            self::Neugierig => 'Neugierig',
            self::Gleichgueltig => 'Gleichgueltig',
            self::Ueberfordert => 'Ueberfordert',
            self::UnterZeitdruck => 'Unter Zeitdruck',
            self::Aufgeschlossen => 'Aufgeschlossen',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Skeptisch => 'Kunde zweifelt und braucht Beweise',
            self::Genervt => 'Kunde ist von Verkaufsversuchen genervt',
            self::Neugierig => 'Kunde ist offen und will mehr erfahren',
            self::Gleichgueltig => 'Kunde sieht keinen Bedarf',
            self::Ueberfordert => 'Kunde hat zu viele Angebote und Optionen',
            self::UnterZeitdruck => 'Kunde hat wenig Zeit',
            self::Aufgeschlossen => 'Kunde ist offen und positiv gestimmt',
        };
    }

    public function promptInstruction(): string
    {
        return match ($this) {
            self::Skeptisch => 'Der Kunde ist skeptisch. Formuliere vorsichtig, nutze Vermutungsrahmen die Raum lassen. Keine Behauptungen — nur nachfuehlbare Erfahrungen.',
            self::Genervt => 'Der Kunde ist genervt von Verkaufsversuchen. Sei kurz, respektvoll, zeige Verstaendnis fuer seine Erfahrungen. Keine Floskeln.',
            self::Neugierig => 'Der Kunde ist neugierig. Offener Ton, Spannung aufbauen, einladende Fragen stellen die seine Neugier weiter anregen.',
            self::Gleichgueltig => 'Der Kunde ist gleichgueltig. Provokantere Einstiege waehlen, Aufmerksamkeit gewinnen, zum Nachdenken anregen.',
            self::Ueberfordert => 'Der Kunde ist ueberfordert von zu vielen Optionen. Beruhigend formulieren, Struktur und Orientierung geben, Klarheit schaffen.',
            self::UnterZeitdruck => 'Der Kunde hat wenig Zeit. Maximal knapp formulieren, sofort auf den Punkt kommen, kein Smalltalk.',
            self::Aufgeschlossen => 'Der Kunde ist aufgeschlossen. Warmherzig und partnerschaftlich formulieren, gemeinsame Vision aufbauen.',
        };
    }
}
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=CustomerMoodTest`
Expected: PASS (7 tests)

**Step 5: Commit**

```bash
git add app/Enums/CustomerMood.php tests/Unit/Enums/CustomerMoodTest.php
git commit -m "feat: add CustomerMood enum with 7 emotional states and prompt instructions"
```

---

### Task 3: Add `description()` to `TargetAudienceRole` Enum

**Files:**
- Modify: `app/Enums/TargetAudienceRole.php`
- Create: `tests/Unit/Enums/TargetAudienceRoleTest.php`

**Step 1: Write the failing test**

Create `tests/Unit/Enums/TargetAudienceRoleTest.php`:

```php
<?php

use App\Enums\TargetAudienceRole;

test('target audience role has description for all cases', function () {
    foreach (TargetAudienceRole::cases() as $role) {
        expect($role->description())->toBeString()->not->toBeEmpty();
    }
});

test('entscheider description mentions Kaufentscheidung', function () {
    expect(TargetAudienceRole::Entscheider->description())
        ->toContain('Kaufentscheidung');
});

test('beeinflusser description mentions beeinflusst', function () {
    expect(TargetAudienceRole::Beeinflusser->description())
        ->toContain('beeinflusst');
});

test('nutzer description mentions nutzt', function () {
    expect(TargetAudienceRole::Nutzer->description())
        ->toContain('nutzt');
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=TargetAudienceRoleTest`
Expected: FAIL — method `description()` does not exist

**Step 3: Write minimal implementation**

Add to `app/Enums/TargetAudienceRole.php` after the existing `label()` method:

```php
public function description(): string
{
    return match ($this) {
        self::Entscheider => 'trifft die finale Kaufentscheidung und kontrolliert das Budget',
        self::Beeinflusser => 'beeinflusst die Kaufentscheidung, hat aber nicht das letzte Wort',
        self::Nutzer => 'nutzt das Produkt/die Dienstleistung im Alltag, entscheidet aber nicht ueber den Kauf',
    };
}
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=TargetAudienceRoleTest`
Expected: PASS (4 tests)

**Step 5: Commit**

```bash
git add app/Enums/TargetAudienceRole.php tests/Unit/Enums/TargetAudienceRoleTest.php
git commit -m "feat: add description() to TargetAudienceRole enum"
```

---

### Task 4: Add `categoryLabel()` to `SpeechType` Enum

**Files:**
- Modify: `app/Enums/SpeechType.php`
- Create: `tests/Unit/Enums/SpeechTypeTest.php`

**Step 1: Write the failing test**

Create `tests/Unit/Enums/SpeechTypeTest.php`:

```php
<?php

use App\Enums\SpeechType;

test('speech type has categoryLabel for all cases', function () {
    foreach (SpeechType::cases() as $type) {
        expect($type->categoryLabel())->toBeString()->not->toBeEmpty();
    }
});

test('telefon category label contains Telefon', function () {
    expect(SpeechType::TermineNeukunden->categoryLabel())
        ->toContain('Telefon');
});

test('pos category label contains POS', function () {
    expect(SpeechType::VerkaufsleitfadenPos->categoryLabel())
        ->toContain('POS');
});

test('telefon category label mentions Ferngespraech', function () {
    expect(SpeechType::TermineNeukunden->categoryLabel())
        ->toContain('Ferngespraech');
});

test('pos category label mentions Persoenliches Gespraech', function () {
    expect(SpeechType::VerkaufsleitfadenPos->categoryLabel())
        ->toContain('Persoenliches Gespraech');
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=SpeechTypeTest`
Expected: FAIL — method `categoryLabel()` does not exist

**Step 3: Write minimal implementation**

Add to `app/Enums/SpeechType.php` after the existing `category()` method:

```php
public function categoryLabel(): string
{
    return match ($this->category()) {
        'telefon' => 'Telefon (Ferngespraech, Kunde kann jederzeit auflegen)',
        'pos' => 'POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
    };
}
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=SpeechTypeTest`
Expected: PASS (5 tests)

**Step 5: Commit**

```bash
git add app/Enums/SpeechType.php tests/Unit/Enums/SpeechTypeTest.php
git commit -m "feat: add categoryLabel() to SpeechType enum"
```

---

### Task 5: Migrations + Script Model + ScriptFactory

**Files:**
- Create: `database/migrations/..._add_formality_to_scripts_table.php` (via artisan)
- Create: `database/migrations/..._add_customer_mood_to_scripts_table.php` (via artisan)
- Modify: `app/Models/Script.php`
- Modify: `database/factories/ScriptFactory.php`

**Step 1: Create migration for formality**

Run: `php artisan make:migration add_formality_to_scripts_table --table=scripts --no-interaction`

Edit the generated migration's `up()` and `down()` methods:

```php
public function up(): void
{
    Schema::table('scripts', function (Blueprint $table) {
        $table->string('formality')->default('sie')->after('speech_type');
    });
}

public function down(): void
{
    Schema::table('scripts', function (Blueprint $table) {
        $table->dropColumn('formality');
    });
}
```

**Step 2: Create migration for customer_mood**

Run: `php artisan make:migration add_customer_mood_to_scripts_table --table=scripts --no-interaction`

Edit the generated migration's `up()` and `down()` methods:

```php
public function up(): void
{
    Schema::table('scripts', function (Blueprint $table) {
        $table->string('customer_mood')->default('skeptisch')->after('formality');
    });
}

public function down(): void
{
    Schema::table('scripts', function (Blueprint $table) {
        $table->dropColumn('customer_mood');
    });
}
```

**Step 3: Run migrations**

Run: `php artisan migrate --no-interaction`
Expected: Both migrations run successfully

**Step 4: Update Script Model**

In `app/Models/Script.php`, add `'formality'` and `'customer_mood'` to the `$fillable` array:

```php
protected $fillable = [
    'user_id',
    'name',
    'speech_type',
    'formality',
    'customer_mood',
    'industry_id',
    'product_id',
    'target_audience_id',
    'status',
    'ai_provider',
];
```

Add the two new casts to the existing `casts()` method:

```php
protected function casts(): array
{
    return [
        'status' => ScriptStatus::class,
        'speech_type' => SpeechType::class,
        'formality' => Formality::class,
        'customer_mood' => CustomerMood::class,
    ];
}
```

Add the two use statements at the top:

```php
use App\Enums\CustomerMood;
use App\Enums\Formality;
```

**Step 5: Update ScriptFactory**

In `database/factories/ScriptFactory.php`, add to the `definition()` return array:

```php
'formality' => Formality::Sie,
'customer_mood' => CustomerMood::Skeptisch,
```

Add use statements:

```php
use App\Enums\CustomerMood;
use App\Enums\Formality;
```

**Step 6: Run existing tests to check for regressions**

Run: `php artisan test --compact --filter=FullFlowTest`
Expected: PASS — existing tests should not break because migration adds defaults

**Step 7: Commit**

```bash
git add database/migrations/*_add_formality_to_scripts_table.php database/migrations/*_add_customer_mood_to_scripts_table.php app/Models/Script.php database/factories/ScriptFactory.php
git commit -m "feat: add formality and customer_mood columns to scripts table"
```

---

### Task 6: Extend `StageAgent::scriptContext()` with all missing fields

**Files:**
- Modify: `app/Ai/Agents/StageAgent.php`
- Modify: `tests/Feature/Ai/StageAgentTest.php`

**Step 1: Update existing test and add new tests**

Replace the entire contents of `tests/Feature/Ai/StageAgentTest.php`. The existing first test (line 62) asserts `->toContain('verkaufsleitfaden-pos')` which will break because we now use `label()`. Also, the anonymous class pattern is duplicated — extract it to a helper function:

```php
<?php

use App\Ai\Agents\StageAgent;
use App\Enums\AgeGroup;
use App\Enums\CustomerMood;
use App\Enums\Formality;
use App\Enums\SpeechType;
use App\Enums\TargetAudienceRole;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Script;
use App\Models\TargetAudience;

function createTestableStageAgent(Script $script): object
{
    return new class($script) extends StageAgent
    {
        public function stageNumber(): int
        {
            return 99;
        }

        public function instructions(): string
        {
            return 'Test instructions';
        }

        public function messages(): iterable
        {
            return [];
        }

        public function schema(\Illuminate\Contracts\JsonSchema\JsonSchema $schema): array
        {
            return [];
        }

        public function getScriptContext(): string
        {
            return $this->scriptContext();
        }
    };
}

test('stage agent formats script context with all required fields', function () {
    $industry = Industry::factory()->create(['name' => 'Versicherung']);
    $product = Product::factory()->forIndustry($industry)->create([
        'name' => 'Lebensversicherung',
        'description' => 'Kapitalbildende Lebensversicherung mit Garantiezins',
    ]);
    $targetAudience = TargetAudience::factory()->create([
        'name' => 'Geschaeftsfuehrer KMU',
        'role' => TargetAudienceRole::Entscheider,
        'age_group' => AgeGroup::From40To49,
        'description' => 'Konservativer Entscheider, skeptisch gegenueber Neuem',
    ]);
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
        'target_audience_id' => $targetAudience->id,
        'speech_type' => SpeechType::VerkaufsleitfadenPos,
        'formality' => Formality::Sie,
        'customer_mood' => CustomerMood::Skeptisch,
    ]);

    $general = Belief::factory()->general()->create(['text' => 'Zu teuer']);
    $industryBelief = Belief::factory()->forIndustry($industry)->create(['text' => 'Nur Provision']);
    $script->beliefs()->attach([$general->id, $industryBelief->id]);
    $script->load('beliefs');

    $agent = createTestableStageAgent($script);
    $context = $agent->getScriptContext();

    expect($context)
        ->toContain('Versicherung')
        ->toContain('Lebensversicherung')
        ->toContain('Kapitalbildende Lebensversicherung mit Garantiezins')
        ->toContain('Geschaeftsfuehrer KMU')
        ->toContain('Entscheider')
        ->toContain('Kaufentscheidung')
        ->toContain('40')
        ->toContain('Konservativer Entscheider')
        ->toContain('Verkaufsleitfaden POS')
        ->toContain('POS')
        ->toContain('formell')
        ->toContain('Skeptisch')
        ->toContain('1. Zu teuer')
        ->toContain('1. Nur Provision');
});

test('stage agent uses speech type label instead of slug', function () {
    $script = Script::factory()->create([
        'speech_type' => SpeechType::TermineNeukunden,
    ]);
    $script->load('beliefs');

    $agent = createTestableStageAgent($script);
    $context = $agent->getScriptContext();

    expect($context)
        ->toContain('Termine mit neuen Kunden abmachen')
        ->not->toContain('termine-neukunden');
});

test('stage agent includes speech type category label', function () {
    $script = Script::factory()->create([
        'speech_type' => SpeechType::TermineNeukunden,
    ]);
    $script->load('beliefs');

    $agent = createTestableStageAgent($script);
    $context = $agent->getScriptContext();

    expect($context)->toContain('Telefon');
});

test('stage agent omits optional fields when null', function () {
    $targetAudience = TargetAudience::factory()->create([
        'description' => null,
    ]);
    $product = Product::factory()->create([
        'description' => null,
    ]);
    $script = Script::factory()->create([
        'product_id' => $product->id,
        'target_audience_id' => $targetAudience->id,
    ]);
    $script->load('beliefs');

    $agent = createTestableStageAgent($script);
    $context = $agent->getScriptContext();

    expect($context)
        ->not->toContain('Produktbeschreibung')
        ->not->toContain('Persona-Beschreibung');
});

test('stage agent formats beliefs as numbered lists grouped by scope', function () {
    $industry = Industry::factory()->create();
    $product = Product::factory()->forIndustry($industry)->create();
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
    ]);

    $general = Belief::factory()->general()->create(['text' => 'Zu teuer']);
    $industryBelief = Belief::factory()->forIndustry($industry)->create(['text' => 'Nur Provision']);
    $productBelief = Belief::factory()->forProduct($product)->create(['text' => 'Brauche ich nicht']);
    $script->beliefs()->attach([$general->id, $industryBelief->id, $productBelief->id]);
    $script->load('beliefs');

    $agent = createTestableStageAgent($script);
    $context = $agent->getScriptContext();

    expect($context)
        ->toContain('Allgemeine Verkaufer-Vorbehalte:')
        ->toContain('1. Zu teuer')
        ->toContain('Branchenspezifische Kundenbedenken')
        ->toContain('1. Nur Provision')
        ->toContain('Produktspezifische Kundenbedenken')
        ->toContain('1. Brauche ich nicht');
});

test('stage agent includes customer mood in context', function () {
    $script = Script::factory()->create([
        'customer_mood' => CustomerMood::Genervt,
    ]);
    $script->load('beliefs');

    $agent = createTestableStageAgent($script);
    $context = $agent->getScriptContext();

    expect($context)->toContain('Genervt');
});

test('stage agent includes formality in context', function () {
    $script = Script::factory()->create([
        'formality' => Formality::Du,
    ]);
    $script->load('beliefs');

    $agent = createTestableStageAgent($script);
    $context = $agent->getScriptContext();

    expect($context)->toContain('informell');
});
```

**Step 2: Run tests to verify new tests fail**

Run: `php artisan test --compact --filter=StageAgentTest`
Expected: FAIL — context doesn't contain label/description/categoryLabel/formality/mood fields yet

**Step 3: Implement the extended scriptContext()**

Replace `scriptContext()` in `app/Ai/Agents/StageAgent.php`:

```php
protected function scriptContext(): string
{
    $beliefs = $this->script->beliefs->groupBy('scope');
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
        'Allgemeine Verkaufer-Vorbehalte:',
        $this->formatBeliefs($beliefs->get(BeliefScope::General->value, collect())),
        '',
        "Branchenspezifische Kundenbedenken ({$this->script->industry->name}):",
        $this->formatBeliefs($beliefs->get(BeliefScope::Industry->value, collect())),
        '',
        "Produktspezifische Kundenbedenken ({$this->script->product?->name}):",
        $this->formatBeliefs($beliefs->get(BeliefScope::Product->value, collect())),
    ]));
}
```

**Step 4: Run tests to verify they pass**

Run: `php artisan test --compact --filter=StageAgentTest`
Expected: PASS (7 tests)

**Step 5: Commit**

```bash
git add app/Ai/Agents/StageAgent.php tests/Feature/Ai/StageAgentTest.php
git commit -m "feat: extend scriptContext() with product description, audience details, formality, mood, and speech type labels"
```

---

### Task 7: Rewrite `Stage01WarmUpAgent::instructions()` prompt

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php`
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Add new tests for anti-hallucination, tonality, persona-aware dramaturgy, and mood**

Add these tests to the end of `tests/Feature/Ai/Stage01WarmUpAgentTest.php`:

```php
test('agent instructions contain anti-hallucination constraints', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('AUSSCHLIESSLICH')
        ->toContain('Erfinde KEINE');
});

test('agent instructions contain tonality section', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Tonalitaet');
});

test('agent instructions contain formality instruction', function () {
    $script = Script::factory()->create([
        'formality' => \App\Enums\Formality::Du,
    ]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('Du-Form');
});

test('agent instructions contain customer mood instruction', function () {
    $script = Script::factory()->create([
        'customer_mood' => \App\Enums\CustomerMood::Genervt,
    ]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('genervt');
});

test('agent instructions contain persona-aware dramaturgy', function () {
    $industry = Industry::factory()->create();
    $product = Product::factory()->forIndustry($industry)->create();
    $targetAudience = \App\Models\TargetAudience::factory()->create([
        'name' => 'Geschaeftsfuehrer',
        'role' => \App\Enums\TargetAudienceRole::Entscheider,
    ]);
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
        'target_audience_id' => $targetAudience->id,
    ]);
    $script->load(['targetAudience', 'beliefs']);

    $agent = new Stage01WarmUpAgent($script);
    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Geschaeftsfuehrer')
        ->toContain('Entscheider');
});

test('agent instructions contain belief-scope-to-dramaturgy mapping', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('ALLGEMEINER')
        ->toContain('BRANCHENSPEZIFISCHER')
        ->toContain('PRODUKTSPEZIFISCHER');
});

test('agent instructions contain NUR-directive for context', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('NUR diese Informationen verwenden');
});

test('agent instructions contain floskeln guidance not total ban', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('NICHT pauschal verboten')
        ->not->toContain('Verwende KEINE Floskeln');
});
```

**Step 2: Run tests to verify new tests fail, existing tests still pass**

Run: `php artisan test --compact --filter=Stage01WarmUpAgentTest`
Expected: New tests FAIL, existing tests PASS

**Step 3: Rewrite the `instructions()` method**

Replace `instructions()` in `app/Ai/Agents/Stage01WarmUpAgent.php` with:

```php
public function instructions(): string
{
    $context = $this->scriptContext();
    $audience = $this->script->targetAudience;
    $speechType = $this->script->speech_type;
    $formality = $this->script->formality;
    $mood = $this->script->customer_mood;

    $audienceName = $audience?->name ?? 'unbekannt';
    $roleName = $audience?->role?->label() ?? 'unbekannt';
    $ageGroup = $audience?->age_group?->label() ?? 'unbekannt';

    $speechCategoryTonality = match ($speechType->category()) {
        'telefon' => 'Du bist am Telefon. Der Kunde kann jederzeit auflegen. Komme schnell auf den Punkt. Kurze Saetze. Jedes Wort muss sitzen.',
        'pos' => 'Du befindest dich in einem persoenlichen Gespraech vor Ort. Der Kunde steht vor dir. Sprich direkt und warmherzig. Du hast Zeit fuer ausfuehrlichere Saetze.',
    };

    return <<<INSTRUCTIONS
    ## Deine Rolle
    Du bist ein Experte fuer kybernetische Verkaufstechnik — Stufe 1: Aufwaermphase und Vertrauensaufbau.

    Jeder Mensch hat ein eigenes Weltmodell aus Ueberzeugungen und Erfahrungen. Im Verkaufsgespraech treffen zwei Weltmodelle aufeinander. Die Schnittmenge gemeinsamer Ueberzeugungen bildet die Basis fuer Vertrauen (Rapport). Unbestreitbare Wirklichkeiten machen diese Schnittmenge sichtbar — durch das Ansprechen gemeinsamer Glaubenssaetze und Erfahrungen entsteht Vertrauen.

    ## VERBOTE — Strikte Regeln gegen Halluzination

    - Verwende AUSSCHLIESSLICH die unten gelieferten Kundenbedenken/Beliefs als Grundlage fuer Teil C (Volksglaubenssatz)
    - Erfinde KEINE eigenen Bedenken, Aengste, Branchenfakten oder Produkteigenschaften die nicht im Kontext stehen
    - Verwende KEINE konkreten Zahlen, Statistiken oder Fakten die nicht im Kontext genannt werden
    - Jede Wirklichkeit MUSS sich auf mindestens einen der gelieferten Beliefs beziehen
    - Anrede-Form NICHT wechseln — strikt {$formality->label()} einhalten
    - Floskeln sind NICHT pauschal verboten — verwende sie nur wenn sie zum konkreten Kontext und Kundenzustand passen. Vermeide sie wenn sie generisch wirken.
    - Bei Unsicherheit allgemeiner formulieren statt etwas Falsches zu behaupten

    ## Gespraechskontext (NUR diese Informationen verwenden!)

    {$context}

    WICHTIG: Alle Wirklichkeiten muessen sich direkt auf die oben genannten Kundenbedenken und die beschriebene Zielgruppe beziehen.

    ## Deine Aufgabe

    Generiere genau {$this->exampleCount} "unbestreitbare Wirklichkeiten" fuer dieses Verkaufsgespraech.

    ## Tonalitaet und Gespraechssituation

    {$formality->promptInstruction()}

    {$mood->promptInstruction()}

    {$speechCategoryTonality}

    Gespraechstyp: {$speechType->label()}
    Zielgruppen-Rolle: {$roleName}
    Altersgruppe: {$ageGroup}

    Passe die Sprache an die Altersgruppe und Rolle der Zielgruppe an:
    - Fuer juengere Zielgruppen (18-39): Moderne, frische Sprache, weniger formell
    - Fuer mittlere Zielgruppen (40-59): Professionell, respektvoll, auf Augenhoehe
    - Fuer aeltere Zielgruppen (60+): Respektvoll, erfahrungsbezogen, wertschaetzend

    ## Syntax-Formel: A + B + C + D

    Jede unbestreitbare Wirklichkeit folgt exakt dieser Formel:

    | Teil | Beschreibung | Funktion |
    |------|-------------|----------|
    | A | Startsequenz (Vermutungsrahmen) | Drueckt eine Vermutung aus, oeffnet die Frage |
    | B | Wahrnehmung / Gefuehl / Taetigkeit | Ein Verb des Wahrnehmens oder Erlebens |
    | C | Volksglaubenssatz / Kundenbedenken | Branchenspezifisch — was die Masse glaubt |
    | D | Bestaetigungstag | Holt die Bestaetigung ein |

    Kontextbezogene Regeln:
    - Teil C MUSS sich direkt aus einem bereitgestellten Belief ableiten
    - Teil A anpassen an Anrede-Stil ({$formality->label()}) und Altersgruppe ({$ageGroup})
    - Teil B muss zur Rolle der Zielgruppe ({$roleName}) passen

    ## Verfuegbare Bausteine

    ### Typ A: Startsequenzen (waehle passende aus)
    1. Vermutlich
    2. Unter Umstaenden
    3. Moeglicherweise
    4. Vielleicht
    5. Wahrscheinlich
    6. Eventuell
    7. Gegebenenfalls
    8. Kommt es Ihnen nicht manchmal auch so vor, dass ...
    9. Haben Sie nicht manchmal auch das Gefuehl, dass ...
    10. Ich waere jetzt ueberhaupt nicht ueberrascht, wenn ...
    11. Was macht man nicht alles, um ...
    12. Manchmal kommt es einem so vor, als ob ...
    13. Gluecklicherweise hat man die Moeglichkeit, ...
    14. Es ist immer besser, wenn man sich ...
    15. Man kann, lieber Herr Kunde, wenn man den richtigen ...
    16. Es ist gut zu wissen, dass man ...
    17. Ich frage mich, ob Sie ...
    18. Es gibt Menschen, die ...
    19. Sie sind ein Mensch, der sich ...
    20. Haben Sie nicht auch schon oft daran gedacht, dass ...
    21. Man merkt, dass etwas wirklich gut ist, wenn man ...
    22. Kann es sein, dass Sie ...
    23. Ich habe das Gefuehl, dass Sie ...
    24. Sie brauchen mehr/etwas/zusaetzlich XY und Z, bevor Sie ...
    25. Es ist bemerkenswert, wie ...
    26. Sie fragen sich jetzt, wie ...
    27. Sie denken, dass ...
    28. Sie verstehen, was es bedeutet, wenn man ...
    29. Gelegentlich ist man/sind wir Menschen/ist man selbst ...
    30. Es gibt Augenblicke, da denkt man ...
    31. Jeder denkt doch frueher oder spaeter mal darueber nach, dass ...
    32. Als Unternehmer haben Sie vermutlich auch ...
    33. Sehr wahrscheinlich haben Sie auch schon mal ...
    34. Heutzutage muss man immer mehr ...
    35. Heutigentags wird es ja immer schwieriger, die ...
    36. Es hat sich in der Vergangenheit haeufig gezeigt, dass ...
    37. Immer mehr Menschen achten darauf, dass ...
    38. Der Trend zeigt immer deutlicher, dass ...
    39. Kosten senken wird von Jahr zu Jahr wichtiger, ...
    40. Man kann, wenn man will, ...
    41. Man hat ja schon lange erkannt, dass ...

    ### Typ B: Wahrnehmungsverben (baue eines ein)
    - gesehen
    - erlebt
    - gehoert
    - gefuehlt
    - Gedanken machen

    ### Typ D: Bestaetigungstags (waehle eines)
    - oder?
    - nicht wahr?
    - stimmt's?
    - sehe ich das richtig?

    ## Dramaturgie der Reihenfolge

    Beruecksichtige bei der Abstufung die Zielgruppe ({$audienceName}, {$roleName}, {$ageGroup}):

    1. **Leichtes Ja** — Waehle einen ALLGEMEINER Belief als Grundlage. Beginne mit einer leichten Wirklichkeit die zur Lebenserfahrung der Zielgruppe und zum emotionalen Zustand ({$mood->label()}) passt. Der Kunde soll muehelos zustimmen koennen.
    2. **Tieferes Ja** — Waehle einen BRANCHENSPEZIFISCHER Belief als Grundlage. Greife ein konkretes Kundenbedenken auf das zur Rolle ({$roleName}) besonders relevant ist. Zeige Verstaendnis fuer eine spezifische Erfahrung.
    3. **Verbindendes Ja** — Waehle einen PRODUKTSPEZIFISCHER Belief als Grundlage. Baue eine emotionale Bruecke die zeigt: du verstehst die Welt dieses Menschen. Schliesse mit dem emotional staerksten Belief.

    Bei weniger als 3 Belief-Scopes: Verteile frei auf die verfuegbaren Beliefs, aber behalte die emotionale Steigerungslogik bei.

    ## Qualitaetsregeln und Laenge

    - Jede Wirklichkeit muss exakt der A+B+C+D Formel folgen
    - Jede Wirklichkeit einem ANDEREN Belief zuordnen (keine Wiederholungen)
    - Variiere die Startsequenzen (nicht immer dieselbe)
    - Variiere die Bestaetigungstags
    - Der Volksglaubenssatz (C) muss zur Branche und den Kundenbedenken passen
    - Tiefe statt Oberflaechlichkeit: Greife den Glaubenssatz nicht woertlich auf. Verwandle ihn in eine emotionale Erfahrung, die der Kunde nachfuehlen kann.
    - Ja-Zwang: Jede Frage muss so formuliert sein, dass der Gespraechspartner sie nur mit Ja beantworten kann.
    - Gesprochenes Deutsch: Natuerlich, fliessend, so wie ein erfahrener empathischer Verkaeufer wirklich spricht. Keine steife Schriftsprache.
    - Antworte ausschliesslich im strukturierten JSON-Format

    {$this->exampleSize->promptInstruction()}
    INSTRUCTIONS;
}
```

**Step 4: Run all Stage01WarmUpAgent tests**

Run: `php artisan test --compact --filter=Stage01WarmUpAgentTest`
Expected: PASS (all tests including new ones)

**Step 5: Run StageAgent tests for regressions**

Run: `php artisan test --compact --filter=StageAgentTest`
Expected: PASS

**Step 6: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat: rewrite Stage01WarmUpAgent prompt with anti-hallucination, tonality, mood, and persona-aware dramaturgy"
```

---

### Task 8: Fix `messages()` to filter by speech_type

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php` (messages method only)

**Step 1: Add test for speech_type filtering**

Add to end of `tests/Feature/Ai/Stage01WarmUpAgentTest.php`:

```php
test('agent messages filter library examples by speech type', function () {
    $this->seed(StageLibraryExampleSeeder::class);

    // Create script with Telefon speech type — no library examples exist for this
    $script = Script::factory()->create([
        'speech_type' => SpeechType::TermineNeukunden,
    ]);
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    // Should fall back to hardcoded examples since no telefon examples exist
    $firstUserMessage = $messageArray[0];
    expect($firstUserMessage->role->value)->toBe('user');
    expect($firstUserMessage->content)->toContain('Anbieter');
});
```

Add the missing import if not already present at the top:

```php
use App\Enums\SpeechType;
use Database\Seeders\StageLibraryExampleSeeder;
```

**Step 2: Run test to see current behavior**

Run: `php artisan test --compact --filter="agent messages filter library examples"`
Expected: FAIL — currently unfiltered query returns POS examples even for Telefon scripts

**Step 3: Fix the messages() method**

In `app/Ai/Agents/Stage01WarmUpAgent.php`, inside the `messages()` method, replace:

```php
$libraryExamples = StageLibraryExample::where('stage_number', 1)
    ->inRandomOrder()
    ->limit(5)
    ->get();
```

With:

```php
$libraryExamples = StageLibraryExample::where('stage_number', 1)
    ->where('speech_type', $this->script->speech_type->value)
    ->inRandomOrder()
    ->limit(5)
    ->get();
```

**Step 4: Run tests**

Run: `php artisan test --compact --filter=Stage01WarmUpAgentTest`
Expected: PASS (all tests)

**Step 5: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "fix: filter few-shot library examples by speech_type in Stage01WarmUpAgent"
```

---

### Task 9: Livewire Create Component + Frontend

**Files:**
- Modify: `app/Livewire/Scripts/Create.php`
- Modify: `resources/views/livewire/scripts/create.blade.php`
- Create: `tests/Feature/Livewire/Scripts/CreateTest.php`

**Step 1: Write tests for the new fields**

Create `tests/Feature/Livewire/Scripts/CreateTest.php`:

```php
<?php

use App\Enums\CustomerMood;
use App\Enums\Formality;
use App\Jobs\GenerateScriptStage;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Script;
use App\Models\TargetAudience;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;

beforeEach(function () {
    Bus::fake([GenerateScriptStage::class]);
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->industry = Industry::factory()->create(['user_id' => null]);
    $this->product = Product::factory()->forIndustry($this->industry)->create();
    $this->targetAudience = TargetAudience::factory()->create(['user_id' => $this->user->id]);
    $this->belief = Belief::factory()->general()->create();
});

test('generate stores formality on script', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Test Script')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('formality', 'du')
        ->set('customerMood', 'skeptisch')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('selectedBeliefIds', [$this->belief->id])
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script->formality)->toBe(Formality::Du);
});

test('generate stores customer mood on script', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Test Script')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('formality', 'sie')
        ->set('customerMood', 'genervt')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('selectedBeliefIds', [$this->belief->id])
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script->customer_mood)->toBe(CustomerMood::Genervt);
});

test('generate validates formality', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Test Script')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('formality', 'invalid')
        ->set('customerMood', 'skeptisch')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('selectedBeliefIds', [$this->belief->id])
        ->call('generate')
        ->assertHasErrors(['formality']);
});

test('generate validates customer mood', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Test Script')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('formality', 'sie')
        ->set('customerMood', 'invalid')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('selectedBeliefIds', [$this->belief->id])
        ->call('generate')
        ->assertHasErrors(['customerMood']);
});

test('create page renders formality and customer mood fields', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->assertSee('Anrede')
        ->assertSee('Emotionaler Zustand');
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter=CreateTest`
Expected: FAIL — formality/customerMood properties and view elements don't exist yet

**Step 3: Update Create.php component**

In `app/Livewire/Scripts/Create.php`:

Add use statements at the top:

```php
use App\Enums\CustomerMood;
use App\Enums\Formality;
```

Add new properties after `public ?int $targetAudienceId = null;` (around line 38):

```php
public string $formality = 'sie';

public string $customerMood = 'skeptisch';
```

In the `generate()` method, add validation rules for the new fields. Add these two rules inside the `$validated = $this->validate([...])` array, after the `'speechType'` rule:

```php
'formality' => ['required', 'string', Rule::enum(Formality::class)],
'customerMood' => ['required', 'string', Rule::enum(CustomerMood::class)],
```

In the same `generate()` method, add the new fields to the `scripts()->create([...])` call, after `'speech_type'`:

```php
'formality' => $validated['formality'],
'customer_mood' => $validated['customerMood'],
```

**Step 4: Update the Blade template**

In `resources/views/livewire/scripts/create.blade.php`, inside Section 4 (Zielgruppe/Persona), after the closing `</flux:select>` tag (line 129) and before the closing `</div>` of `mt-4 pl-10`, add the two new radio groups. Replace the entire Section 4 card content div (the `<div class="mt-4 pl-10">` block) with:

```blade
<div class="mt-4 space-y-4 pl-10">
    <flux:select
        wire:model="targetAudienceId"
        variant="listbox"
        :label="__('Zielgruppe')"
        :placeholder="__('Zielgruppe waehlen...')"
        required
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

    <flux:radio.group wire:model="customerMood" :label="__('Emotionaler Zustand des Kunden')" variant="cards" class="flex-wrap">
        @foreach(\App\Enums\CustomerMood::cases() as $mood)
            <flux:radio :value="$mood->value" :label="$mood->label()" :description="$mood->description()" />
        @endforeach
    </flux:radio.group>
</div>
```

Note: The original `<div class="mt-4 pl-10">` becomes `<div class="mt-4 space-y-4 pl-10">` to add spacing between the three form elements.

**Step 5: Run tests to verify they pass**

Run: `php artisan test --compact --filter=CreateTest`
Expected: PASS (5 tests)

**Step 6: Commit**

```bash
git add app/Livewire/Scripts/Create.php resources/views/livewire/scripts/create.blade.php tests/Feature/Livewire/Scripts/CreateTest.php
git commit -m "feat: add formality and customer mood selection to script creation form"
```

---

### Task 10: Fix FullFlowTest + final verification

**Files:**
- Modify: `tests/Feature/Scripts/FullFlowTest.php`

**Step 1: Update FullFlowTest to include new fields**

In `tests/Feature/Scripts/FullFlowTest.php`, in the first test (`full flow: create script, generate stage, edit block`), add the two new fields to the Livewire test call. After `.set('speechType', 'verkaufsleitfaden-pos')` (line 34), add:

```php
->set('formality', 'sie')
->set('customerMood', 'skeptisch')
```

**Step 2: Run FullFlowTest**

Run: `php artisan test --compact --filter=FullFlowTest`
Expected: PASS (2 tests)

**Step 3: Run the full test suite**

Run: `php artisan test --compact`
Expected: All tests PASS

**Step 4: Run Pint formatter**

Run: `vendor/bin/pint --dirty --format agent`
Expected: Either no changes or auto-fixed formatting

**Step 5: If Pint made changes, commit them**

```bash
git add -A
git commit -m "style: apply pint formatting"
```

**Step 6: Final verification**

Run: `php artisan test --compact`
Expected: All tests PASS
