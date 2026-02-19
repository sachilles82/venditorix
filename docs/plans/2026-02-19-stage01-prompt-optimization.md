# Stage01WarmUpAgent Prompt-Optimierung — Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Maximize output quality of Stage01WarmUpAgent by enriching context, hardening the prompt against hallucination, and adding tonality controls.

**Architecture:** Extend `StageAgent::scriptContext()` with 6 missing fields already in DB. Rewrite `Stage01WarmUpAgent::instructions()` with anti-hallucination constraints, dynamic tonality steering, and persona-aware dramaturgy. Fix few-shot filtering by `speech_type`. Add `description()` to `TargetAudienceRole` and `categoryLabel()` to `SpeechType`.

**Tech Stack:** PHP 8.4, Laravel 12, Pest 4, DeepSeek AI provider

---

### Task 1: Add `description()` to TargetAudienceRole Enum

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

Add to `app/Enums/TargetAudienceRole.php` after the `label()` method:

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

### Task 2: Add `categoryLabel()` to SpeechType Enum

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
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=SpeechTypeTest`
Expected: FAIL — method `categoryLabel()` does not exist

**Step 3: Write minimal implementation**

Add to `app/Enums/SpeechType.php` after the `category()` method:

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
Expected: PASS (3 tests)

**Step 5: Commit**

```bash
git add app/Enums/SpeechType.php tests/Unit/Enums/SpeechTypeTest.php
git commit -m "feat: add categoryLabel() to SpeechType enum"
```

---

### Task 3: Extend `StageAgent::scriptContext()` with 6 missing fields

**Files:**
- Modify: `app/Ai/Agents/StageAgent.php`
- Modify: `tests/Feature/Ai/StageAgentTest.php`

**Step 1: Update existing tests and add new tests**

The existing test at `tests/Feature/Ai/StageAgentTest.php:62` asserts `->toContain('verkaufsleitfaden-pos')` — this will break because we now use `label()` instead of `value`. Update it.

Replace the first test entirely and add new tests. The full file should become:

```php
<?php

use App\Ai\Agents\StageAgent;
use App\Enums\AgeGroup;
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
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter=StageAgentTest`
Expected: FAIL — context doesn't contain label/description/categoryLabel fields yet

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
Expected: PASS (5 tests)

**Step 5: Run related tests to check for regressions**

Run: `php artisan test --compact --filter=Stage01WarmUpAgentTest`
Expected: PASS — the agent tests don't assert on `verkaufsleitfaden-pos` slug directly (they test instructions, not context)

Run: `php artisan test --compact --filter=FullFlowTest`
Expected: PASS

**Step 6: Commit**

```bash
git add app/Ai/Agents/StageAgent.php tests/Feature/Ai/StageAgentTest.php
git commit -m "feat: extend scriptContext() with product description, target audience details, and speech type labels"
```

---

### Task 4: Rewrite `Stage01WarmUpAgent::instructions()` prompt

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php`
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Add new tests for anti-hallucination, tonality, and persona-aware dramaturgy**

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

test('agent instructions frame context with NUR-directive', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('NUR diese Informationen verwenden');
});
```

**Step 2: Run tests to verify new tests fail**

Run: `php artisan test --compact --filter=Stage01WarmUpAgentTest`
Expected: New tests FAIL (anti-hallucination, tonality, persona-aware not in prompt yet). Existing tests still PASS.

**Step 3: Rewrite the `instructions()` method**

Replace `instructions()` in `app/Ai/Agents/Stage01WarmUpAgent.php` with:

```php
public function instructions(): string
{
    $context = $this->scriptContext();
    $audience = $this->script->targetAudience;
    $speechType = $this->script->speech_type;

    $audienceName = $audience?->name ?? 'unbekannt';
    $roleName = $audience?->role?->label() ?? 'unbekannt';
    $ageGroup = $audience?->age_group?->label() ?? 'unbekannt';

    $tonalityInstruction = match ($speechType->category()) {
        'telefon' => 'Du bist am Telefon. Der Kunde kann jederzeit auflegen. Komme schnell auf den Punkt. Kurze Saetze. Jedes Wort muss sitzen. Kein Smalltalk, kein Ausschmücken.',
        'pos' => 'Du befindest dich in einem persoenlichen Gespraech vor Ort. Der Kunde steht vor dir. Sprich direkt, warmherzig, mit Augenkontakt-Sprache. Du hast Zeit fuer ausfuehrlichere Saetze.',
    };

    return <<<INSTRUCTIONS
    ## Deine Rolle
    Du bist ein Experte fuer kybernetische Verkaufstechnik — Stufe 1: Aufwaermphase und Vertrauensaufbau.

    ## Theoretisches Fundament

    Jeder Mensch verfuegt ueber ein eigenes Weltmodell — bestehend aus Ueberzeugungen, Erfahrungen, Meinungen und Redewendungen. Im Verkaufsgespraech treffen zwei Weltmodelle aufeinander: das des Kunden und das des Verkaeufers.

    Die Schnittmenge der gemeinsamen Ueberzeugungen bildet die Basis fuer Vertrauen (auch Rapport genannt). Je groesser diese Schnittmenge, desto vertrauter erscheint der Verkaeufer dem Kunden — und desto weiter oeffnet sich der Kunde.

    Unbestreitbare Wirklichkeiten zielen darauf ab, diese Schnittmenge gezielt sichtbar zu machen. Durch das Ansprechen gemeinsamer Glaubenssaetze, Aengste und Erfahrungen zeigt der Verkaeufer, dass Teile seines Weltmodells mit dem des Kunden uebereinstimmen. Es entstehen Gemeinsamkeiten und Vertrauen.

    ## Gespraechskontext (NUR diese Informationen verwenden!)

    {$context}

    WICHTIG: Alle Wirklichkeiten muessen sich direkt auf die oben genannten Kundenbedenken und die beschriebene Zielgruppe beziehen. Nichts erfinden.

    ## Deine Aufgabe

    Generiere genau {$this->exampleCount} "unbestreitbare Wirklichkeiten" fuer dieses Verkaufsgespraech.

    ## Tonalitaet und Gespraechssituation

    {$tonalityInstruction}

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

    1. **Leichtes Ja** — Beginne mit einer allgemeinen Wirklichkeit die zur Lebenserfahrung der Zielgruppe passt. Der Kunde soll muehelos zustimmen koennen. Waehle den allgemeinsten Belief als Grundlage.
    2. **Tieferes Ja** — Greife ein konkretes Kundenbedenken auf das zur Rolle ({$roleName}) besonders relevant ist. Zeige Verstaendnis fuer eine spezifische Erfahrung.
    3. **Verbindendes Ja** — Baue eine emotionale Bruecke die zeigt: du verstehst die Welt dieses Menschen. Schliesse mit dem emotional staerksten Belief.

    ## Laenge

    {$this->exampleSize->promptInstruction()}

    ## Qualitaetsregeln
    - Jede Wirklichkeit muss exakt der A+B+C+D Formel folgen
    - Variiere die Startsequenzen (nicht immer dieselbe)
    - Variiere die Bestaetigungstags
    - Der Volksglaubenssatz (C) muss zur Branche und den Kundenbedenken passen
    - Tiefe statt Oberflaechlichkeit: Greife den Glaubenssatz nicht woertlich auf. Verwandle ihn in eine emotionale Erfahrung, die der Kunde nachfuehlen kann.
    - Ja-Zwang: Jede Frage muss so formuliert sein, dass der Gespraechspartner sie nur mit Ja beantworten kann.
    - Gesprochenes Deutsch: Natuerlich, fliessend, so wie ein erfahrener empathischer Verkaeufer wirklich spricht. Keine steife Schriftsprache.
    - Antworte ausschliesslich im strukturierten JSON-Format

    ## Strikte Regeln gegen Halluzination
    - Verwende AUSSCHLIESSLICH die oben gelieferten Kundenbedenken/Beliefs als Grundlage fuer Teil C (Volksglaubenssatz)
    - Erfinde KEINE eigenen Bedenken, Aengste oder Branchenfakten die nicht im Kontext stehen
    - Wenn du dir bei einem Branchendetail unsicher bist, formuliere allgemeiner statt etwas Falsches zu behaupten
    - Jede Wirklichkeit MUSS sich auf mindestens einen der gelieferten Beliefs beziehen
    - Verwende KEINE konkreten Zahlen, Statistiken oder Fakten die nicht im Kontext genannt werden
    INSTRUCTIONS;
}
```

**Step 4: Run all Stage01WarmUpAgent tests**

Run: `php artisan test --compact --filter=Stage01WarmUpAgentTest`
Expected: PASS (all tests including new ones)

**Step 5: Run related tests for regressions**

Run: `php artisan test --compact --filter=FullFlowTest`
Expected: PASS

**Step 6: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat: rewrite Stage01WarmUpAgent prompt with anti-hallucination, tonality steering, and persona-aware dramaturgy"
```

---

### Task 5: Fix few-shot messages() to filter by speech_type

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php` (messages method only)
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Add test for speech_type filtering**

Add to end of `tests/Feature/Ai/Stage01WarmUpAgentTest.php`:

```php
test('agent filters library examples by speech type', function () {
    // Seed POS examples
    $this->seed(StageLibraryExampleSeeder::class);

    // Create script with Telefon speech type (no examples exist for this)
    $script = Script::factory()->create([
        'speech_type' => SpeechType::TermineNeukunden,
    ]);
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    // Should fall back to hardcoded examples since no telefon examples exist
    $firstUserMessage = $messageArray[0];
    expect($firstUserMessage->role->value)->toBe('user');

    // Verify the hardcoded fallback is used (check for known hardcoded content)
    expect($firstUserMessage->content)->toContain('Anbieter');
});

test('agent uses library examples when matching speech type exists', function () {
    $this->seed(StageLibraryExampleSeeder::class);

    // POS speech type has library examples
    $script = Script::factory()->create([
        'speech_type' => SpeechType::VerkaufsleitfadenPos,
    ]);
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    // Should use library examples (10 messages = 5 user + 5 assistant pairs)
    expect(count($messageArray))->toBe(10);
});
```

**Step 2: Run tests to verify new tests fail/reveal issue**

Run: `php artisan test --compact --filter="agent filters library examples"`
Expected: FAIL — currently unfiltered query returns POS examples even for Telefon scripts

**Step 3: Fix the messages() method**

In `app/Ai/Agents/Stage01WarmUpAgent.php`, update the `messages()` method. Replace:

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
git commit -m "fix: filter few-shot library examples by speech_type"
```

---

### Task 6: Run full test suite and lint

**Step 1: Run full test suite**

Run: `php artisan test --compact`
Expected: All tests PASS

**Step 2: Run Pint formatter**

Run: `vendor/bin/pint --dirty --format agent`
Expected: Either no changes or auto-fixed formatting

**Step 3: If Pint made changes, commit them**

```bash
git add -A
git commit -m "style: apply pint formatting"
```

**Step 4: Final verification**

Run: `php artisan test --compact`
Expected: All tests PASS
