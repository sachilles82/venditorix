# Stage 1 Empathy Map Fusion — Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Integrate the Empathy Map as a mandatory input into the Stage 1 generation pipeline so that "unbestreitbare Wirklichkeiten" are grounded in real customer pain/longing/doubt triads and customer language.

**Architecture:** Four-phase approach: (1) Fix prompt-level issues (ReframeLogic MBA-tone, B/C design principle, few-shot consistency), (2) Wire EmpathyMap into the pipeline via new EmpathyFusionAgent + EmpathyKernel Value Object + Script relation + orchestrator integration + stage snapshot for determinism, (3) Add weighted scoring and empathy quality criterion to the evaluator, (4) Final verification. Phase 5 (Future) documents deferred enhancements.

**Tech Stack:** Laravel 12, Livewire 4, Pest 4, Laravel AI SDK (Agents, Promptable, HasStructuredOutput)

---

## Phase 1: Prompt-Level Fixes (No New Models/Agents)

### Task 1: Fix ReframeLogic Few-Shots — Remove MBA-Tone (E6)

**Files:**
- Modify: `app/Ai/Agents/ReframeLogicAgent.php:100-133`
- Test: `tests/Feature/Ai/ReframeLogicAgentTest.php`

**Context:** The current few-shots use "operative Souveränität", "Das Prinzip der Handlungsfähigkeit durch Struktur", "wertstiftenden Zusammenarbeit" — words that are in `FuchsVokabular::FORBIDDEN_TERMS` or violate the antiAkademikFilter. This creates an internal contradiction: ReframeLogic teaches MBA-tone, then Stage01 bans it.

**Step 1: Write the failing test**

```php
test('reframe logic few-shots contain no forbidden FuchsVokabular terms', function () {
    $agent = new ReframeLogicAgent('Test belief');
    $messages = iterator_to_array($agent->messages());

    $forbiddenPattern = \App\Support\FuchsVokabular::forbiddenTermsPattern();

    $assistantMessages = collect($messages)
        ->filter(fn ($m) => $m->role === 'assistant')
        ->map(fn ($m) => $m->content);

    foreach ($assistantMessages as $content) {
        $decoded = json_decode($content, true);
        expect($decoded['suggestion'])->not->toMatch($forbiddenPattern);
    }
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="reframe logic few-shots contain no forbidden"`
Expected: FAIL — current suggestions contain "Mehrwert", "Souveränität" etc.

**Step 3: Replace the three few-shot assistant messages in ReframeLogicAgent**

Replace lines 106-129 with new Stammtisch-tone examples:

```php
// Beispiel 1: Umwelt-Ebene (Geld/Motiv)
new Message('user', 'Belief: "Verkaeufer wollen nur mein Bestes - mein Geld (Provision)."'),
new Message('assistant', json_encode([
    'belief_kern' => 'EIGENNUTZ',
    'gegenteil' => 'Beidseitige Fairness',
    'naturgesetz_prinzip' => 'Nachhaltige Geschaeftsbeziehungen leben von gegenseitigem Nutzen',
    'suggestion' => '...denn am Ende bleibt man nur dort, wo man das Gefuehl hat, fair behandelt zu werden.',
])),

// Beispiel 2: Prozess-Ebene (Zeit/Chaos)
new Message('user', 'Belief: "Die Einfuehrung neuer Software endet immer im Chaos und kostet Zeit."'),
new Message('assistant', json_encode([
    'belief_kern' => 'KONTROLLVERLUST',
    'gegenteil' => 'Sicher weiterlaufen koennen',
    'naturgesetz_prinzip' => 'Jede gute Veraenderung steht und faellt mit dem Plan dahinter',
    'suggestion' => '...weil man eine Veraenderung nur dann gut findet, wenn der Laden dabei weiterlaeuft.',
])),

// Beispiel 3: Identitaets-Ebene (Faehigkeit/Werte)
new Message('user', 'Belief: "Das ist mir alles zu modern und kompliziert, das verstehe ich sowieso nicht."'),
new Message('assistant', json_encode([
    'belief_kern' => 'SELBSTBILD / KOMPLEXITAET',
    'gegenteil' => 'Durchblick ohne Fachwissen',
    'naturgesetz_prinzip' => 'Das Einfache ist immer das Zeichen von etwas wirklich Durchdachtem',
    'suggestion' => '...denn echte Klarheit faengt da an, wo man nicht mehr nachdenken muss, um es zu verstehen.',
])),
```

**Step 4: Also remove "nicht wahr?" and "stimmts?" from suggestions**

These tag questions leak into Stage01 output. Replace the instruction text at line 95:

Old: `Ein praegnanter Satz in suggestion (max. 30 Woerter), der als logisches Fundament fuer den C-Teil (Volksglaubenssatz) im Yes-Set dient.`

New: `Ein praegnanter Satz in suggestion (max. 30 Woerter), der als logisches Fundament fuer den C-Teil (Volksglaubenssatz) im Yes-Set dient. VERBOT: Keine Bestaetigungstags ("nicht wahr?", "stimmts?", "oder?") in der suggestion — die gehoeren NUR in den D-Teil.`

**Step 5: Update Erickson-Nominalisierungen instruction (lines 75-83)**

Add a clarification that the nominalisierungen are for the *naturgesetz_prinzip* field (internal compass), NOT for the suggestion (which goes to Stage01):

Add after line 83:
```
WICHTIG: Die Nominalisierungen sind Denkwerkzeuge fuer das naturgesetz_prinzip.
Die suggestion selbst muss den STAMMTISCH-TEST bestehen: "Wuerde man das so im Gespraech unter Freunden sagen?"
```

**Step 6: Run test to verify it passes**

Run: `php artisan test --compact --filter="reframe logic few-shots contain no forbidden"`
Expected: PASS

**Step 7: Run all ReframeLogic tests**

Run: `php artisan test --compact tests/Feature/Ai/ReframeLogicAgentTest.php`
Expected: All pass

**Step 8: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Note on Temperature:** The ReframeLogicAgent currently uses temperature 0.65. We keep this value unchanged for now — the Stammtisch-tone few-shots should sufficiently steer output quality. Temperature reduction to 0.3 is documented as a Future Enhancement (Phase 5) if MBA-tone continues leaking.

**Step 9: Commit**

```bash
git add app/Ai/Agents/ReframeLogicAgent.php tests/Feature/Ai/ReframeLogicAgentTest.php
git commit -m "fix(reframe): replace MBA-tone few-shots with Stammtisch-tone examples

Removes 'operative Souveränität', 'Mehrwert', 'wertstiftende Zusammenarbeit'
from few-shot suggestions. Adds Stammtisch-test instruction. Bans tag questions
in suggestion field to prevent leaking into Stage01 D-Teil."
```

---

### Task 2: Add B/C Design Principle to Stage01 Foundation (E3)

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php:240-265` (psychologicalFoundationInstruction)
- Test: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Context:** B-Teil and C-Teil have implicit roles via Kamera-Regel and Abstraktions-Lift, but the explicit design principle "B = Gedankenlesen-Zone (maximal kundenspezifisch), C = Pacing-Zone (maximal universell)" is missing from the foundation prompt. The AI sometimes mixes goals.

**Step 1: Write the failing test**

```php
test('stage01 instructions contain B-zone and C-zone design principle', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('GEDANKENLESEN-ZONE')
        ->toContain('PACING-ZONE')
        ->toContain('maximal kundenspezifisch')
        ->toContain('maximal universell');
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="stage01 instructions contain B-zone and C-zone"`
Expected: FAIL — foundation doesn't have these terms explicitly as design principle (it's in the table at line 196-197 but not in the foundation block)

**Step 3: Add the design principle to psychologicalFoundationInstruction()**

After the existing foundation text (line 265, before the closing `FOUNDATION;`), add:

```text

DESIGNPRINZIP (PFLICHT):
- Teil B = GEDANKENLESEN-ZONE: So spezifisch wie moeglich. Persona, Szene, Kundensprache.
  Der Kunde muss denken: "Woher weiss der das ueber MICH?"
  → maximal kundenspezifisch, maximal nah, maximal konkret.
- Teil C = PACING-ZONE: So allgemein wie moeglich. Taxifahrer-Test, Volksglaubenssatz.
  JEDER Mensch muss diesem Satz zustimmen, ohne den Kontext zu kennen.
  → maximal universell, maximal sicher, maximal unbestreitbar.
B baut Naehe. C baut Sicherheit. Diese Trennung ist unverhandelbar.
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter="stage01 instructions contain B-zone and C-zone"`
Expected: PASS

**Step 5: Run all Stage01 tests**

Run: `php artisan test --compact tests/Feature/Ai/Stage01WarmUpAgentTest.php`
Expected: All pass

**Step 6: Run Pint + Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat(stage01): add explicit B/C design principle to psychological foundation

B = Gedankenlesen-Zone (maximal kundenspezifisch)
C = Pacing-Zone (maximal universell / Taxifahrer-Test)
Anchors the implicit Kamera-Regel/Abstraktions-Lift as an explicit design principle."
```

---

### Task 3: Fix Few-Shot Schema Consistency (E7)

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php:454-574` (fallbackFewShots)
- Test: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Context:** The fallback few-shots use `a_teil/b_teil/c_teil/d_teil` keys but the schema expects `a/b/c/d`. They also lack `belief_reference`, `is_deduced`, and `dornen_vermieden` fields. This inconsistency can confuse the model's structured output.

**Step 1: Write the failing test**

```php
test('fallback few-shots use schema-consistent keys', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    // No library examples → fallback few-shots
    $messages = iterator_to_array($agent->messages());

    $assistantMessages = collect($messages)
        ->filter(fn ($m) => $m->role === 'assistant')
        ->map(fn ($m) => json_decode($m->content, true));

    foreach ($assistantMessages as $decoded) {
        expect($decoded)->toHaveKey('reasoning');
        expect($decoded)->toHaveKey('wirklichkeiten');

        foreach ($decoded['wirklichkeiten'] as $w) {
            expect($w)->toHaveKeys(['a', 'b', 'c', 'd', 'belief_reference', 'psychological_layer', 'is_deduced', 'dornen_vermieden']);
            expect($w)->not->toHaveKey('a_teil');
            expect($w)->not->toHaveKey('b_teil');
        }
    }
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="fallback few-shots use schema-consistent"`
Expected: FAIL — keys are `a_teil`, `b_teil` etc., missing `belief_reference`, `is_deduced`

**Step 3: Rewrite all 3 fallback few-shot wirklichkeiten arrays**

For each of the 3 scenarios (IT, Handwerk, Beratung), change every wirklichkeit from:
```php
['a_teil' => '...', 'b_teil' => '...', 'c_teil' => '...', 'd_teil' => '...', 'psychological_layer' => '...']
```
to:
```php
['a' => '...', 'b' => '...', 'c' => '...', 'd' => '...', 'belief_reference' => '...', 'psychological_layer' => '...', 'is_deduced' => false, 'dornen_vermieden' => ['...', '...']]
```

Also move `dornen_vermieden` from the outer response level into each wirklichkeit (split per belief).

**Scenario 1 (IT) — wirklichkeiten array (lines 456-479):**
```php
'wirklichkeiten' => [
    [
        'a' => 'Wahrscheinlich',
        'b' => 'kennt man das in der IT nur zu gut: Man oeffnet morgens das Logfile und sieht, wie IP-Adressen aus Fernost im Sekundentakt auftauchen, waehrend der Server-Luefter auf Hochtouren laeuft und am Monitor eine rote Warnung nach der anderen aufblinkt, da',
        'c' => 'echte Handlungsfaehigkeit erst dann entsteht, wenn klare Strukturen dafuer sorgen, dass man nicht mehr reagieren muss, sondern steuern kann',
        'd' => 'oder?',
        'belief_reference' => 'Cloud-Migrationen enden im Chaos',
        'psychological_layer' => 'environment',
        'is_deduced' => false,
        'dornen_vermieden' => ['Chaos', 'Migration', 'Cloud'],
    ],
    [
        'a' => 'Vermutlich',
        'b' => 'erinnern Sie sich noch gut an diesen Moment, als der Bildschirm schwarz wurde, die Luefter pfiffen und das Telefon pausenlos klingelte, weil nichts mehr ging, denn',
        'c' => 'wirkliche Kontinuitaet entsteht nur dort, wo jeder einzelne Schritt vorher durchdacht wurde, damit der Betrieb weiterlaeuft',
        'd' => 'nicht wahr?',
        'belief_reference' => 'Beim letzten Wechsel stand alles zwei Tage still',
        'psychological_layer' => 'experience',
        'is_deduced' => false,
        'dornen_vermieden' => ['Stillstand', 'Wechsel'],
    ],
    [
        'a' => 'Ich waere ueberhaupt nicht ueberrascht, wenn',
        'b' => 'Sie als IT-Leiter abends manchmal vor dem Dashboard sitzen, die roten Ampeln zaehlen und sich fragen, ob die Technik gerade Ihnen dient oder ob Sie laengst der Technik dienen, weil',
        'c' => 'echte Reife und Entlastung sich darin zeigen, dass Systeme fuer Menschen arbeiten und nicht Menschen fuer Systeme',
        'd' => 'sehe ich das richtig?',
        'belief_reference' => 'Technologie soll dem Menschen dienen, nicht umgekehrt',
        'psychological_layer' => 'values',
        'is_deduced' => false,
        'dornen_vermieden' => ['Fremdbestimmung', 'umgekehrt'],
    ],
],
```

Remove the top-level `'dornen_vermieden'` key from the response.

Apply the same pattern to Scenario 2 (Handwerk, lines 503-527) and Scenario 3 (Beratung, lines 550-574). Each wirklichkeit gets `belief_reference`, `is_deduced`, and its own `dornen_vermieden`.

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter="fallback few-shots use schema-consistent"`
Expected: PASS

**Step 5: Run full Stage01 + Orchestrator tests**

Run: `php artisan test --compact tests/Feature/Ai/Stage01WarmUpAgentTest.php tests/Feature/Ai/ScriptOrchestratorAgentTest.php`
Expected: All pass

**Step 6: Run Pint + Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "fix(stage01): align fallback few-shots with structured output schema

Renames a_teil→a, b_teil→b etc. Adds belief_reference, is_deduced,
dornen_vermieden per wirklichkeit. Removes top-level dornen_vermieden."
```

---

## Phase 2: Empathy Map Pipeline Integration (Core Feature)

### Task 4: Add empathy_map_id to scripts table + Script model relation

**Files:**
- Create: `database/migrations/2026_02_26_XXXXXX_add_empathy_map_id_to_scripts_table.php`
- Modify: `app/Models/Script.php:22-37` (fillable), `app/Models/Script.php:39-49` (casts + relation)
- Modify: `database/factories/ScriptFactory.php` (add empathy_map_id)
- Test: `tests/Feature/Ai/ScriptOrchestratorAgentTest.php` (new test)

**Step 1: Create the migration**

Run: `php artisan make:migration add_empathy_map_id_to_scripts_table --table=scripts --no-interaction`

**Step 2: Write the migration**

```php
public function up(): void
{
    Schema::table('scripts', function (Blueprint $table) {
        $table->foreignId('empathy_map_id')->nullable()->after('target_audience_id')
            ->constrained('empathy_maps')->nullOnDelete();
    });
}

public function down(): void
{
    Schema::table('scripts', function (Blueprint $table) {
        $table->dropConstrainedForeignId('empathy_map_id');
    });
}
```

**Step 3: Run the migration**

Run: `php artisan migrate --no-interaction`

**Step 4: Add relation + fillable to Script model**

In `app/Models/Script.php`:
- Add `'empathy_map_id'` to `$fillable` array (after `'target_audience_id'`)
- Add relation method:

```php
public function empathyMap(): BelongsTo
{
    return $this->belongsTo(EmpathyMap::class);
}
```

- Add import: `use App\Models\EmpathyMap;` (already imported via namespace, but the relation return type needs it)

**Step 5: Write the test**

```php
test('script can have an empathy map relation', function () {
    $empathyMap = \App\Models\EmpathyMap::factory()->create();
    $script = Script::factory()->create(['empathy_map_id' => $empathyMap->id]);

    expect($script->empathyMap)->toBeInstanceOf(\App\Models\EmpathyMap::class)
        ->and($script->empathyMap->id)->toBe($empathyMap->id);
});

test('script empathy map is nullable', function () {
    $script = Script::factory()->create(['empathy_map_id' => null]);

    expect($script->empathyMap)->toBeNull();
});
```

**Step 6: Run tests**

Run: `php artisan test --compact --filter="script can have an empathy map"`
Expected: PASS

**Step 7: Run Pint + Commit**

```bash
vendor/bin/pint --dirty --format agent
git add database/migrations/*empathy_map_id* app/Models/Script.php tests/Feature/Ai/ScriptOrchestratorAgentTest.php
git commit -m "feat(script): add nullable empathy_map_id foreign key to scripts table

Allows linking a Script to an EmpathyMap for fusion pipeline integration."
```

---

### Task 4b: Add empathy_kernel_snapshot to script_stages table

**Files:**
- Create: `database/migrations/2026_02_26_XXXXXX_add_empathy_kernel_snapshot_to_script_stages_table.php`
- Modify: `app/Models/ScriptStage.php` (fillable + cast)

**Context:** When regenerating or debugging a stage, we need deterministic reproducibility. The `empathy_kernel_snapshot` stores the exact EmpathyKernel JSON that was used during generation. This ensures that a re-evaluation or audit can always reference the exact fusion data that influenced the output.

**Step 1: Create the migration**

Run: `php artisan make:migration add_empathy_kernel_snapshot_to_script_stages_table --table=script_stages --no-interaction`

**Step 2: Write the migration**

```php
public function up(): void
{
    Schema::table('script_stages', function (Blueprint $table) {
        $table->json('empathy_kernel_snapshot')->nullable()->after('reasoning');
    });
}

public function down(): void
{
    Schema::table('script_stages', function (Blueprint $table) {
        $table->dropColumn('empathy_kernel_snapshot');
    });
}
```

**Step 3: Run the migration**

Run: `php artisan migrate --no-interaction`

**Step 4: Add fillable + cast to ScriptStage model**

In `app/Models/ScriptStage.php`:
- Add `'empathy_kernel_snapshot'` to `$fillable` array
- Add cast: `'empathy_kernel_snapshot' => 'array'` in the `casts()` method (or `$casts` property, follow existing convention)

**Step 5: Write the test**

```php
test('script stage can store empathy kernel snapshot', function () {
    $stage = \App\Models\ScriptStage::factory()->create([
        'empathy_kernel_snapshot' => [
            'environment' => ['belief' => 'Test', 'fear' => 'Loss', 'longing' => 'Safety', 'doubt' => 'Will it work?', 'wording_markers' => ['test'], 'scene_anchors' => []],
            'experience' => ['belief' => 'Test', 'fear' => 'Pain', 'longing' => 'Relief', 'doubt' => 'Again?', 'wording_markers' => ['again'], 'scene_anchors' => []],
            'values' => ['belief' => 'Test', 'fear' => 'Betrayal', 'longing' => 'Trust', 'doubt' => 'Can I trust?', 'wording_markers' => ['trust'], 'scene_anchors' => []],
        ],
    ]);

    $stage->refresh();

    expect($stage->empathy_kernel_snapshot)->toBeArray()
        ->toHaveKeys(['environment', 'experience', 'values'])
        ->and($stage->empathy_kernel_snapshot['environment'])->toHaveKey('fear');
});

test('script stage empathy kernel snapshot is nullable', function () {
    $stage = \App\Models\ScriptStage::factory()->create([
        'empathy_kernel_snapshot' => null,
    ]);

    expect($stage->empathy_kernel_snapshot)->toBeNull();
});
```

**Step 6: Run tests + Pint + Commit**

```bash
php artisan test --compact --filter="script stage can store empathy kernel"
vendor/bin/pint --dirty --format agent
git add database/migrations/*empathy_kernel_snapshot* app/Models/ScriptStage.php tests/
git commit -m "feat(stages): add empathy_kernel_snapshot JSON column to script_stages

Stores the exact EmpathyKernel fusion data used during generation for
deterministic reproducibility and audit trail."
```

---

### Task 5: Create EmpathyFusionAgent

**Files:**
- Create: `app/Ai/Agents/EmpathyFusionAgent.php`
- Test: `tests/Feature/Ai/EmpathyFusionAgentTest.php`

**Context:** This agent takes Empathy Map data + selected beliefs (one per layer) and produces a structured "Empathy-Triade" per layer: fear, longing, doubt, wording_markers, scene_anchors. This is the missing K3 step.

**Step 1: Create the agent**

Run: `php artisan make:class Ai/Agents/EmpathyFusionAgent --no-interaction`

Then replace contents:

```php
<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;

#[Temperature(0.3)]
#[Timeout(60)]
class EmpathyFusionAgent implements Agent, Conversational, HasStructuredOutput
{
    use Promptable;

    /**
     * @param  array<string, string>  $selectedBeliefsByLayer  ['environment'=>"...", 'experience'=>"...", 'values'=>"..."]
     */
    public function __construct(
        public string $empathyMapContext,
        public array $selectedBeliefsByLayer,
    ) {}

    public function instructions(): string
    {
        return <<<'INSTRUCTIONS'
        ## Deine Rolle

        Du bist ein Kybernetik-Experte fuer Stufe 1 (Aufwaermphase) UND Empathy-Map-Experte.

        ## Aufgabe

        Fuer JEDE Ebene (environment/experience/values) baust du aus der Empathy Map + dem zugehoerigen Belief eine "Empathie-Triade":

        - **fear**: Wovor schuetzt sich der Kunde? Formuliere in Kundensprache (nicht Marketing).
        - **longing**: Was will er stattdessen fuehlen/gewinnen? Der hoehere Wert hinter der Angst.
        - **doubt**: Welche innere Frage blockiert ihn? Was denkt er, aber sagt er nicht laut?
        - **wording_markers**: 2-4 Originalwoerter oder Redewendungen direkt aus der Empathy Map (says_does/thinks_feels/pains). NICHT umformulieren — echte Kundensprache!
        - **scene_anchors**: 2 konkrete Vorschlaege fuer filmbare Szenen-Anker (ORT + HANDLUNG + GEGENSTAND), die zur Persona passen. Diese muessen die Kamera-Regel erfuellen: Ein Kameramann koennte sie filmen.

        ## Regeln

        - Keine Marketing-Sprache, keine abstrakten MBA-Woerter.
        - fear/longing/doubt muessen sich direkt aus Empathy-Map-Items ableiten lassen.
        - scene_anchors muessen "filmbare" Anker liefern (Kamera-Regel kompatibel).
        - wording_markers muessen WOERTLICHE Ausdruecke aus der Map sein, nicht deine Zusammenfassung.
        - Jede Ebene muss sich auf den zugehoerigen Belief beziehen.

        ## Output

        Antworte ausschliesslich im strukturierten JSON-Format.
        INSTRUCTIONS;
    }

    public function messages(): iterable
    {
        return [
            new Message('user', "EMPATHY_MAP:\n{$this->empathyMapContext}\n\nSELECTED_BELIEFS:\n".json_encode($this->selectedBeliefsByLayer, JSON_UNESCAPED_UNICODE)),
        ];
    }

    public function schema(JsonSchema $schema): array
    {
        $sceneAnchor = $schema->object([
            'ort' => $schema->string()->description('Konkreter Ort (Buero, Wohnzimmer, Werkstatt...)')->required(),
            'handlung' => $schema->string()->description('Konkrete Handlung (tippt, blaettert, telefoniert...)')->required(),
            'gegenstand' => $schema->string()->description('Konkretes Objekt im Bild (Rechnung, Bildschirm, Vertrag...)')->required(),
        ])->withoutAdditionalProperties();

        $triad = $schema->object([
            'belief' => $schema->string()->description('Der zugehoerige Belief-Text')->required(),
            'fear' => $schema->string()->description('Wovor schuetzt sich der Kunde (Kundensprache)')->required(),
            'longing' => $schema->string()->description('Was will er stattdessen (Gain, hoeherer Wert)')->required(),
            'doubt' => $schema->string()->description('Welche innere Frage blockiert ihn')->required(),
            'wording_markers' => $schema->array()->items($schema->string())->min(2)->max(4)
                ->description('Originalwoerter/Redewendungen aus der Empathy Map')->required(),
            'scene_anchors' => $schema->array()->items($sceneAnchor)->min(2)->max(2)
                ->description('Filmbare Szenen-Anker passend zur Persona')->required(),
        ])->withoutAdditionalProperties();

        return [
            'environment' => $triad->required(),
            'experience' => $triad->required(),
            'values' => $triad->required(),
        ];
    }
}
```

**Step 2: Create the test**

Run: `php artisan make:test --pest Ai/EmpathyFusionAgentTest --no-interaction`

```php
<?php

use App\Ai\Agents\EmpathyFusionAgent;

test('empathy fusion agent has correct temperature', function () {
    $ref = new ReflectionClass(EmpathyFusionAgent::class);
    $attrs = $ref->getAttributes(\Laravel\Ai\Attributes\Temperature::class);

    expect($attrs)->toHaveCount(1);
    expect($attrs[0]->newInstance()->value)->toBe(0.3);
});

test('empathy fusion agent schema has all three layers', function () {
    $agent = new EmpathyFusionAgent('test context', [
        'environment' => 'test belief',
        'experience' => 'test belief',
        'values' => 'test belief',
    ]);

    $schema = $agent->schema(app(\Illuminate\Contracts\JsonSchema\JsonSchema::class));

    expect($schema)->toHaveKeys(['environment', 'experience', 'values']);
});

test('empathy fusion agent returns structured triads', function () {
    $agent = new EmpathyFusionAgent('Persona: IT-Leiter, Pains: Kontrollverlust', [
        'environment' => 'Cloud-Migrationen enden im Chaos',
        'experience' => 'Beim letzten Wechsel stand alles still',
        'values' => 'Technologie soll Menschen dienen',
    ]);

    EmpathyFusionAgent::fake([
        [
            'environment' => [
                'belief' => 'Cloud-Migrationen enden im Chaos',
                'fear' => 'Dass alles zusammenbricht',
                'longing' => 'Ruhe und Kontrolle behalten',
                'doubt' => 'Kann man das wirklich sauber hinkriegen?',
                'wording_markers' => ['zusammenbricht', 'Chaos'],
                'scene_anchors' => [
                    ['ort' => 'Serverraum', 'handlung' => 'starrt auf Bildschirm', 'gegenstand' => 'blinkende Warnmeldung'],
                    ['ort' => 'Buero', 'handlung' => 'telefoniert hektisch', 'gegenstand' => 'offenes Ticket-System'],
                ],
            ],
            'experience' => [
                'belief' => 'Beim letzten Wechsel stand alles still',
                'fear' => 'Nochmal tagelanger Stillstand',
                'longing' => 'Weiterlaufen ohne Unterbrechung',
                'doubt' => 'Wird es diesmal wirklich anders?',
                'wording_markers' => ['stillgestanden', 'nichts ging mehr'],
                'scene_anchors' => [
                    ['ort' => 'Grossraumbuero', 'handlung' => 'Team wartet', 'gegenstand' => 'dunkle Bildschirme'],
                    ['ort' => 'Kaffeeraum', 'handlung' => 'nervoes scrollen', 'gegenstand' => 'Handy mit Status-Updates'],
                ],
            ],
            'values' => [
                'belief' => 'Technologie soll Menschen dienen',
                'fear' => 'Von der Technik getrieben werden',
                'longing' => 'Entlastung statt Belastung',
                'doubt' => 'Wird die Technik mich entlasten oder noch mehr Arbeit machen?',
                'wording_markers' => ['getrieben', 'Entlastung'],
                'scene_anchors' => [
                    ['ort' => 'Home-Office', 'handlung' => 'nach Feierabend noch Mails checken', 'gegenstand' => 'Laptop auf dem Kuechentisch'],
                    ['ort' => 'Meeting-Raum', 'handlung' => 'Dashboard erklaeren muessen', 'gegenstand' => 'Beamer-Praesentation'],
                ],
            ],
        ],
    ]);

    $result = $agent->prompt('Baue die Empathy-Triaden.', provider: config('ai.default'), model: 'test');

    expect($result->toArray())
        ->toHaveKeys(['environment', 'experience', 'values'])
        ->and($result['environment'])->toHaveKeys(['belief', 'fear', 'longing', 'doubt', 'wording_markers', 'scene_anchors'])
        ->and($result['environment']['scene_anchors'])->toHaveCount(2)
        ->and($result['environment']['wording_markers'])->toHaveCount(2);
});
```

**Step 3: Run test**

Run: `php artisan test --compact tests/Feature/Ai/EmpathyFusionAgentTest.php`
Expected: PASS

**Step 4: Run Pint + Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Ai/Agents/EmpathyFusionAgent.php tests/Feature/Ai/EmpathyFusionAgentTest.php
git commit -m "feat(agents): add EmpathyFusionAgent for pain/longing/doubt triads

Bridges Empathy Map data into Stage01 pipeline by producing structured
triads (fear, longing, doubt, wording_markers, scene_anchors) per
psychological layer. Temperature 0.3 for stable creative abstraction."
```

---

### Task 5b: Create EmpathyKernel Value Object

**Files:**
- Create: `app/Ai/Support/EmpathyKernel.php`
- Test: `tests/Unit/Ai/EmpathyKernelTest.php`

**Context:** The EmpathyKernel is a structured Value Object (DTO) that wraps the EmpathyFusionAgent output. It provides type-safe access to the triads per layer, is serializable to JSON (for the `empathy_kernel_snapshot`), and is constructable from both agent output and a stored snapshot. This replaces loose `?array $fusion` with a proper domain object.

**Step 1: Create the Value Object**

```php
<?php

namespace App\Ai\Support;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Structured fusion artifact per psychological layer.
 *
 * @phpstan-type EmpathyTriad array{belief: string, fear: string, longing: string, doubt: string, wording_markers: array<string>, scene_anchors: array<array{ort: string, handlung: string, gegenstand: string}>}
 */
class EmpathyKernel implements Arrayable
{
    /**
     * @param  EmpathyTriad  $environment
     * @param  EmpathyTriad  $experience
     * @param  EmpathyTriad  $values
     */
    public function __construct(
        public readonly array $environment,
        public readonly array $experience,
        public readonly array $values,
    ) {}

    /**
     * Create from EmpathyFusionAgent response or stored snapshot.
     *
     * @param  array{environment: EmpathyTriad, experience: EmpathyTriad, values: EmpathyTriad}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            environment: $data['environment'],
            experience: $data['experience'],
            values: $data['values'],
        );
    }

    /**
     * Get the triad for a specific psychological layer.
     *
     * @return EmpathyTriad
     */
    public function forLayer(string $layer): array
    {
        return match ($layer) {
            'environment' => $this->environment,
            'experience' => $this->experience,
            'values' => $this->values,
            default => throw new \InvalidArgumentException("Unknown layer: {$layer}"),
        };
    }

    /**
     * Get all wording markers across all layers.
     *
     * @return array<string>
     */
    public function allWordingMarkers(): array
    {
        return array_merge(
            $this->environment['wording_markers'] ?? [],
            $this->experience['wording_markers'] ?? [],
            $this->values['wording_markers'] ?? [],
        );
    }

    /**
     * Serialize to array (for JSON storage in empathy_kernel_snapshot).
     *
     * @return array{environment: EmpathyTriad, experience: EmpathyTriad, values: EmpathyTriad}
     */
    public function toArray(): array
    {
        return [
            'environment' => $this->environment,
            'experience' => $this->experience,
            'values' => $this->values,
        ];
    }
}
```

**Step 2: Write the test**

```php
<?php

use App\Ai\Support\EmpathyKernel;

test('empathy kernel can be created from array', function () {
    $data = [
        'environment' => [
            'belief' => 'Zu teuer', 'fear' => 'Geldverschwendung', 'longing' => 'Faire Preise',
            'doubt' => 'Lohnt sich das?', 'wording_markers' => ['teuer', 'Geld'],
            'scene_anchors' => [['ort' => 'Buero', 'handlung' => 'Rechnung pruefen', 'gegenstand' => 'Rechnung']],
        ],
        'experience' => [
            'belief' => 'Schlechte Erfahrung', 'fear' => 'Wieder enttaeuscht', 'longing' => 'Zuverlaessigkeit',
            'doubt' => 'Wird es diesmal anders?', 'wording_markers' => ['enttaeuscht'],
            'scene_anchors' => [['ort' => 'Zuhause', 'handlung' => 'Reklamation schreiben', 'gegenstand' => 'Laptop']],
        ],
        'values' => [
            'belief' => 'Kein Vertrauen', 'fear' => 'Betrug', 'longing' => 'Ehrlichkeit',
            'doubt' => 'Kann man dem glauben?', 'wording_markers' => ['ehrlich', 'Vertrauen'],
            'scene_anchors' => [['ort' => 'Meeting', 'handlung' => 'Vertrag lesen', 'gegenstand' => 'Kleingedrucktes']],
        ],
    ];

    $kernel = EmpathyKernel::fromArray($data);

    expect($kernel->environment['fear'])->toBe('Geldverschwendung')
        ->and($kernel->experience['longing'])->toBe('Zuverlaessigkeit')
        ->and($kernel->values['doubt'])->toBe('Kann man dem glauben?');
});

test('empathy kernel forLayer returns correct triad', function () {
    $kernel = EmpathyKernel::fromArray([
        'environment' => ['belief' => 'A', 'fear' => 'fA', 'longing' => 'lA', 'doubt' => 'dA', 'wording_markers' => [], 'scene_anchors' => []],
        'experience' => ['belief' => 'B', 'fear' => 'fB', 'longing' => 'lB', 'doubt' => 'dB', 'wording_markers' => [], 'scene_anchors' => []],
        'values' => ['belief' => 'C', 'fear' => 'fC', 'longing' => 'lC', 'doubt' => 'dC', 'wording_markers' => [], 'scene_anchors' => []],
    ]);

    expect($kernel->forLayer('experience')['belief'])->toBe('B');
});

test('empathy kernel forLayer throws on unknown layer', function () {
    $kernel = EmpathyKernel::fromArray([
        'environment' => ['belief' => '', 'fear' => '', 'longing' => '', 'doubt' => '', 'wording_markers' => [], 'scene_anchors' => []],
        'experience' => ['belief' => '', 'fear' => '', 'longing' => '', 'doubt' => '', 'wording_markers' => [], 'scene_anchors' => []],
        'values' => ['belief' => '', 'fear' => '', 'longing' => '', 'doubt' => '', 'wording_markers' => [], 'scene_anchors' => []],
    ]);

    $kernel->forLayer('unknown');
})->throws(InvalidArgumentException::class);

test('empathy kernel allWordingMarkers merges all layers', function () {
    $kernel = EmpathyKernel::fromArray([
        'environment' => ['belief' => '', 'fear' => '', 'longing' => '', 'doubt' => '', 'wording_markers' => ['teuer'], 'scene_anchors' => []],
        'experience' => ['belief' => '', 'fear' => '', 'longing' => '', 'doubt' => '', 'wording_markers' => ['enttaeuscht', 'nie wieder'], 'scene_anchors' => []],
        'values' => ['belief' => '', 'fear' => '', 'longing' => '', 'doubt' => '', 'wording_markers' => ['ehrlich'], 'scene_anchors' => []],
    ]);

    expect($kernel->allWordingMarkers())->toBe(['teuer', 'enttaeuscht', 'nie wieder', 'ehrlich']);
});

test('empathy kernel serializes to array and back', function () {
    $data = [
        'environment' => ['belief' => 'A', 'fear' => 'f', 'longing' => 'l', 'doubt' => 'd', 'wording_markers' => ['w'], 'scene_anchors' => []],
        'experience' => ['belief' => 'B', 'fear' => 'f', 'longing' => 'l', 'doubt' => 'd', 'wording_markers' => ['x'], 'scene_anchors' => []],
        'values' => ['belief' => 'C', 'fear' => 'f', 'longing' => 'l', 'doubt' => 'd', 'wording_markers' => ['y'], 'scene_anchors' => []],
    ];

    $kernel = EmpathyKernel::fromArray($data);
    $restored = EmpathyKernel::fromArray($kernel->toArray());

    expect($restored->toArray())->toBe($data);
});
```

**Step 3: Run tests + Pint + Commit**

```bash
php artisan test --compact tests/Unit/Ai/EmpathyKernelTest.php
vendor/bin/pint --dirty --format agent
git add app/Ai/Support/EmpathyKernel.php tests/Unit/Ai/EmpathyKernelTest.php
git commit -m "feat(support): add EmpathyKernel Value Object for structured fusion triads

Type-safe DTO wrapping fear/longing/doubt/wording_markers/scene_anchors
per layer. Serializable via toArray() for empathy_kernel_snapshot storage.
Constructable from agent output and stored snapshot via fromArray()."
```

---

### Task 6: Build EmpathyContextBuilder service

**Files:**
- Create: `app/Services/EmpathyContextBuilder.php`
- Test: `tests/Unit/Ai/EmpathyContextBuilderTest.php`

**Context:** Transforms an EmpathyMap model into a compact text context string suitable for the EmpathyFusionAgent prompt. Extracts top items and formats them concisely.

**Step 1: Create the service**

```php
<?php

namespace App\Services;

use App\Models\EmpathyMap;

class EmpathyContextBuilder
{
    public function build(EmpathyMap $map): string
    {
        $pains = $map->topItems('pains', 3);
        $gains = $map->topItems('gains', 3);
        $barriers = $map->topItems('barriers', 3);
        $decisionCriteria = $map->topItems('decision_criteria', 3);

        $saysDoes = array_slice($map->textsFrom('says_does'), 0, 5);
        $thinksFeels = array_slice($map->textsFrom('thinks_feels'), 0, 5);

        return implode("\n", array_filter([
            "Persona: {$map->persona_name} ({$map->age_range})",
            "Produkt: {$map->product}",
            "Markt: {$map->market}",
            "Kaufphase: {$map->buying_stage?->label()}",
            "Vertrauen: {$map->trust}/5, Preisfokus: {$map->price_focus}/5, Risikoaversion: {$map->risk_aversion}/5, Beratungsbedarf: {$map->advice_need}/5",
            '',
            'Top Pains: '.implode(' | ', array_map(fn (array $x) => $x['text'] ?? '', $pains)),
            'Top Gains: '.implode(' | ', array_map(fn (array $x) => $x['text'] ?? '', $gains)),
            'Top Barriers: '.implode(' | ', array_map(fn (array $x) => $x['text'] ?? '', $barriers)),
            'Decision Criteria: '.implode(' | ', array_map(fn (array $x) => $x['text'] ?? '', $decisionCriteria)),
            '',
            'Sagt/Macht (Kundensprache): '.implode(' | ', $saysDoes),
            'Denkt/Fuehlt (Kundensprache): '.implode(' | ', $thinksFeels),
        ]));
    }
}
```

**Step 2: Write the test**

```php
<?php

use App\Models\EmpathyMap;
use App\Services\EmpathyContextBuilder;

test('empathy context builder extracts top items and formats context', function () {
    $map = EmpathyMap::factory()->create([
        'persona_name' => 'Thomas Mueller',
        'age_range' => '40-55',
        'product' => 'Cloud-Migration',
        'market' => 'IT-Dienstleistung',
        'trust' => 2,
        'price_focus' => 4,
        'risk_aversion' => 5,
        'advice_need' => 3,
        'pains' => [
            ['text' => 'Angst vor Kontrollverlust', 'evidence' => 'Interviews'],
            ['text' => 'Zu teuer', 'evidence' => 'Survey'],
            ['text' => 'Zu komplex', 'evidence' => 'Feedback'],
        ],
        'gains' => [
            ['text' => 'Ruhe im Betrieb', 'evidence' => 'Interviews'],
            ['text' => 'Weniger Kosten', 'evidence' => 'Survey'],
        ],
        'barriers' => [
            ['text' => 'Unklare Vertraege', 'evidence' => 'Interviews'],
        ],
        'says_does' => [
            ['text' => 'Wir brauchen was Solides'],
            ['text' => 'Hauptsache es laeuft'],
        ],
        'thinks_feels' => [
            ['text' => 'Hoffentlich geht nichts schief'],
        ],
    ]);

    $builder = new EmpathyContextBuilder;
    $result = $builder->build($map);

    expect($result)
        ->toContain('Thomas Mueller')
        ->toContain('40-55')
        ->toContain('Angst vor Kontrollverlust')
        ->toContain('Ruhe im Betrieb')
        ->toContain('Wir brauchen was Solides')
        ->toContain('Hoffentlich geht nichts schief')
        ->toContain('Vertrauen: 2/5');
});
```

**Step 3: Run tests + Pint + Commit**

```bash
php artisan test --compact tests/Unit/Ai/EmpathyContextBuilderTest.php
vendor/bin/pint --dirty --format agent
git add app/Services/EmpathyContextBuilder.php tests/Unit/Ai/EmpathyContextBuilderTest.php
git commit -m "feat(services): add EmpathyContextBuilder for compact map context strings"
```

---

### Task 7: Integrate EmpathyFusion into ScriptOrchestratorAgent

**Files:**
- Modify: `app/Ai/Agents/ScriptOrchestratorAgent.php:29-61` (generate method)
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php:18-21` (constructor + property)
- Modify: `app/Ai/Agents/StageAgent.php:44-79` (scriptContext — add empathy block)
- Test: `tests/Feature/Ai/ScriptOrchestratorAgentTest.php`

**Context:** This is the core integration. The orchestrator calls EmpathyFusionAgent between belief selection and Stage01 generation. The fusion result is passed to Stage01WarmUpAgent as an optional constructor parameter, which then includes it in the prompt context.

**Step 1: Add `?EmpathyKernel $kernel` to Stage01WarmUpAgent constructor**

```php
// Stage01WarmUpAgent.php
use App\Ai\Support\EmpathyKernel;

public function __construct(
    public Script $script,
    public int $exampleCount = 3,
    public ?EmpathyKernel $kernel = null,
) {}
```

**Step 2: Add empathy context block to StageAgent::scriptContext()**

Add a new method `buildEmpathyContext()` to StageAgent and call it from scriptContext():

```php
// StageAgent.php — add after line 78 (before the closing bracket of scriptContext)
// Modify scriptContext() to append empathy context
public function scriptContext(): string
{
    // ... existing code stays the same until line 78 ...

    $base = implode("\n", array_filter([...])); // existing

    $empathy = $this->buildEmpathyContext();

    return $base . ($empathy ? "\n\n" . $empathy : '');
}

protected function buildEmpathyContext(): ?string
{
    $map = $this->script->empathyMap;

    if (! $map) {
        return null;
    }

    $pains = $map->topItems('pains', 3);
    $gains = $map->topItems('gains', 3);
    $barriers = $map->topItems('barriers', 3);

    $customerWording = array_slice(array_merge(
        $map->textsFrom('says_does'),
        $map->textsFrom('thinks_feels')
    ), 0, 10);

    return implode("\n", array_filter([
        'Empathy Map (Kundenprofil):',
        "- Persona: {$map->persona_name} ({$map->age_range})",
        "- Vertrauen: {$map->trust}/5, Preisfokus: {$map->price_focus}/5, Risikoaversion: {$map->risk_aversion}/5, Beratungsbedarf: {$map->advice_need}/5",
        '- Top Pains: ' . implode(' | ', array_map(fn (array $x) => $x['text'] ?? '', $pains)),
        '- Top Gains: ' . implode(' | ', array_map(fn (array $x) => $x['text'] ?? '', $gains)),
        '- Top Barriers/Zweifel: ' . implode(' | ', array_map(fn (array $x) => $x['text'] ?? '', $barriers)),
        $customerWording ? '- Kundensprache: ' . implode(' | ', $customerWording) : null,
    ]));
}
```

**Step 3: Add empathy-triade reasoning step to Stage01WarmUpAgent instructions**

In `Stage01WarmUpAgent::instructions()`, add a new block after the existing Denkschritt section (after line 153) when fusion data is available:

```php
$empathyTriadeStep = '';
if ($this->kernel) {
    $fusionJson = json_encode($this->kernel->toArray(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    $empathyTriadeStep = <<<TRIADE

    ## Empathie-Triaden (PFLICHT — nutze diese als Generierungsgrundlage!)

    Fuer jede Ebene wurde eine Empathie-Triade vorbereitet. Nutze sie als PFLICHT-INPUT:

    {$fusionJson}

    ### Nutzungsregeln:
    0. EMPATHIE-TRIADE pro Ebene: Angst (fear) → Sehnsucht (longing) → Zweifel (doubt).
    1. Nutze 1-2 **wording_markers** aus der Triade im B-Teil WOERTLICH (Kundensprache spiegeln!).
    2. Nutze **longing** als inhaltlichen Kompass fuer den C-Teil (der hoehere Wert).
    3. Nutze mindestens einen **scene_anchor** als Inspiration fuer die filmbare Szene im B-Teil.
    4. Der **doubt** kann als impliziter Unterton im B-Teil mitschwingen (nicht direkt aussprechen).
    TRIADE;
}
```

Include `$empathyTriadeStep` in the return string after the Denkschritt block.

**Step 4: Wire it in ScriptOrchestratorAgent::generate()**

```php
// ScriptOrchestratorAgent.php — modify generate() method
public function generate(Script $script, int $stageNumber, int $exampleCount = 3, ?string $correctionFeedback = null): array
{
    $provider = $script->ai_provider ?: config('ai.default');
    $model = $this->providerService->resolveModel($provider, $script->ai_model);

    $kernel = null;

    if (! $correctionFeedback) {
        $this->enrichBeliefsWithReframeLogic($script, $provider, $model);
        $script->load('beliefs');

        // Empathy Fusion step (K3 fix)
        if ($stageNumber === 1 && $script->empathyMap) {
            $kernel = $this->buildEmpathyFusion($script, $provider, $model);
        }
    }

    $agent = $this->resolveAgent($script, $stageNumber, $exampleCount);

    // Pass EmpathyKernel to Stage01 if available
    if ($agent instanceof Stage01WarmUpAgent && $kernel) {
        $agent = new Stage01WarmUpAgent($script, $exampleCount, kernel: $kernel);
    }

    $promptText = "Generiere die Bausteine fuer Stufe {$stageNumber} basierend auf dem Kontext im System-Prompt.";

    if ($correctionFeedback) {
        $promptText .= "\n\n{$correctionFeedback}";
    }

    $response = $agent->prompt(
        $promptText,
        provider: $provider,
        model: $model,
    );

    $transformed = $agent->transformResponse($response->toArray());

    return [
        'reasoning' => $transformed['reasoning'],
        'blocks' => $transformed['blocks'],
        'usage' => $response->usage,
        'meta' => $response->meta,
        'empathy_kernel' => $kernel, // EmpathyKernel VO or null — for snapshot storage
    ];
}

/**
 * Build empathy triads from the script's empathy map + selected beliefs.
 * Returns an EmpathyKernel Value Object for type-safe access and snapshot storage.
 */
private function buildEmpathyFusion(Script $script, string $provider, string $model): ?\App\Ai\Support\EmpathyKernel
{
    $script->loadMissing('empathyMap');
    $map = $script->empathyMap;

    if (! $map) {
        return null;
    }

    $selectedBeliefs = $this->selectBeliefs($script);
    $contextBuilder = app(\App\Services\EmpathyContextBuilder::class);
    $empathyContext = $contextBuilder->build($map);

    $beliefsByLayer = [];
    foreach ($selectedBeliefs as $layer => $belief) {
        $beliefsByLayer[$layer] = $belief->text;
    }

    $fusionAgent = new \App\Ai\Agents\EmpathyFusionAgent($empathyContext, $beliefsByLayer);

    $response = $fusionAgent->prompt(
        'Baue die Empathy-Triaden fuer jede psychologische Ebene.',
        provider: $provider,
        model: $model,
    );

    return \App\Ai\Support\EmpathyKernel::fromArray($response->toArray());
}
```

**Step 5: Store empathy_kernel_snapshot in GenerateScriptStage job**

In `app/Jobs/GenerateScriptStage.php`, after the `$result = $orchestrator->generate(...)` call, add snapshot storage:

```php
// Store empathy kernel snapshot for deterministic reproducibility
$empathyKernel = $result['empathy_kernel'] ?? null;
if ($empathyKernel instanceof \App\Ai\Support\EmpathyKernel) {
    $this->stage->update(['empathy_kernel_snapshot' => $empathyKernel->toArray()]);
}
```

This should be added inside the `for ($correctionAttempt ...)` loop, right after the `$result = $orchestrator->generate(...)` call (around line 68-73). The snapshot is stored on the first generation attempt. On correction attempts, the kernel is already stored and won't be overwritten (since `$correctionFeedback` is set and `buildEmpathyFusion` is skipped).

**Step 6: Write tests**

```php
test('orchestrator builds empathy fusion when script has empathy map', function () {
    $empathyMap = \App\Models\EmpathyMap::factory()->create();
    $industry = Industry::factory()->create();
    $product = Product::factory()->forIndustry($industry)->create();
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
        'empathy_map_id' => $empathyMap->id,
    ]);
    $belief = Belief::factory()->general()->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);

    \App\Ai\Agents\EmpathyFusionAgent::fake([
        [
            'environment' => [
                'belief' => 'Zu teuer', 'fear' => 'Geldverschwendung', 'longing' => 'Faire Preise',
                'doubt' => 'Lohnt sich das?', 'wording_markers' => ['teuer', 'Geld'],
                'scene_anchors' => [
                    ['ort' => 'Buero', 'handlung' => 'Rechnung pruefen', 'gegenstand' => 'Rechnung'],
                    ['ort' => 'Zuhause', 'handlung' => 'Kontostand checken', 'gegenstand' => 'Online-Banking'],
                ],
            ],
            'experience' => [
                'belief' => 'Zu teuer', 'fear' => 'Wieder draufzahlen', 'longing' => 'Planbare Kosten',
                'doubt' => 'Wird es wieder teurer?', 'wording_markers' => ['draufgezahlt'],
                'scene_anchors' => [
                    ['ort' => 'Buero', 'handlung' => 'Nachkalkulation', 'gegenstand' => 'Spreadsheet'],
                    ['ort' => 'Meeting', 'handlung' => 'Budget verteidigen', 'gegenstand' => 'Flipchart'],
                ],
            ],
            'values' => [
                'belief' => 'Zu teuer', 'fear' => 'Ueber den Tisch gezogen', 'longing' => 'Ehrlichkeit',
                'doubt' => 'Kann man dem vertrauen?', 'wording_markers' => ['ehrlich', 'vertrauen'],
                'scene_anchors' => [
                    ['ort' => 'Besprechungsraum', 'handlung' => 'Vertrag lesen', 'gegenstand' => 'Kleingedrucktes'],
                    ['ort' => 'Zuhause', 'handlung' => 'Partner beraten', 'gegenstand' => 'Angebot auf Tisch'],
                ],
            ],
        ],
    ]);

    Stage01WarmUpAgent::fake([
        ['reasoning' => 'With fusion', 'wirklichkeiten' => [
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'environment', 'is_deduced' => false, 'dornen_vermieden' => ['teuer']],
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'experience', 'is_deduced' => true, 'dornen_vermieden' => ['teuer']],
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'values', 'is_deduced' => true, 'dornen_vermieden' => ['teuer']],
        ]],
    ]);

    $orchestrator = app(ScriptOrchestratorAgent::class);
    $result = $orchestrator->generate($script, 1);

    expect($result['blocks'])->toHaveCount(12);

    \App\Ai\Agents\EmpathyFusionAgent::assertPrompted();
});

test('orchestrator skips empathy fusion when script has no empathy map', function () {
    $industry = Industry::factory()->create();
    $product = Product::factory()->forIndustry($industry)->create();
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
        'empathy_map_id' => null,
    ]);
    $belief = Belief::factory()->general()->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);

    Stage01WarmUpAgent::fake([
        ['reasoning' => 'No fusion', 'wirklichkeiten' => [
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'environment', 'is_deduced' => false, 'dornen_vermieden' => ['teuer']],
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'experience', 'is_deduced' => true, 'dornen_vermieden' => ['teuer']],
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'values', 'is_deduced' => true, 'dornen_vermieden' => ['teuer']],
        ]],
    ]);

    $orchestrator = app(ScriptOrchestratorAgent::class);
    $result = $orchestrator->generate($script, 1);

    expect($result['blocks'])->toHaveCount(12);

    // EmpathyFusionAgent should NOT have been called
    \App\Ai\Agents\EmpathyFusionAgent::assertNotPrompted();
});
```

**Step 7: Run all tests**

Run: `php artisan test --compact tests/Feature/Ai/ScriptOrchestratorAgentTest.php tests/Feature/Ai/EmpathyFusionAgentTest.php tests/Feature/Ai/Stage01WarmUpAgentTest.php`
Expected: All pass

**Step 8: Run Pint + Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Ai/Agents/ScriptOrchestratorAgent.php app/Ai/Agents/Stage01WarmUpAgent.php app/Ai/Agents/StageAgent.php tests/Feature/Ai/ScriptOrchestratorAgentTest.php
git commit -m "feat(pipeline): integrate EmpathyFusion into Stage01 generation pipeline

Orchestrator now calls EmpathyFusionAgent between belief enrichment and
Stage01 generation when a Script has an EmpathyMap linked. Fusion triads
(fear/longing/doubt/wording_markers/scene_anchors) are injected into the
Stage01 prompt as mandatory generation input. Pipeline remains backward-
compatible when no EmpathyMap is linked."
```

---

## Phase 3: Quality Evaluator Enhancement

### Task 8: Add weighted scoring + empathie_treffer criterion to QualityEvaluator (E5)

**Files:**
- Modify: `app/Ai/Agents/QualityEvaluatorAgent.php:158-188` (schema), `app/Ai/Agents/QualityEvaluatorAgent.php:32-148` (instructions)
- Modify: `app/Ai/Agents/QualityEvaluatorAgent.php:195-242` (criteriaForStage)
- Test: `tests/Feature/Ai/HardRejectPackageDTest.php` (verify no regressions)

**Step 1: Add `empathie_treffer` criterion to `criteriaForStage()`**

Add after `ebenen_kalibrierung`:
```php
'empathie_treffer' => [
    'label' => 'Empathie-Treffer',
    'description_1' => 'Keine Kundensprache erkennbar. B-Teil zeigt generische Szenen ohne Persona-Bezug. C-Teil hat keinen Bezug zu Kunden-Sehnsueechten.',
    'description_5' => 'B-Teil spiegelt woertliche Kundenausdruecke. C-Teil adressiert den hoeheren Wert (Sehnsucht) hinter der Angst. Persona ist in den Szenen erkennbar.',
],
```

**Step 2: Add `empathie_treffer` to schema**

In `schema()` method, add to the scores object:
```php
'empathie_treffer' => $schema->integer()->min(1)->max(5)->required(),
```

**Step 3: Change overall calculation to weighted**

In the instructions, replace line 141:

Old: `4. Berechne den Durchschnitt der 9 Kriterien als "overall" Score (auf 1 Dezimalstelle gerundet).`

New:
```
4. Berechne den GEWICHTETEN Durchschnitt als "overall" Score (auf 1 Dezimalstelle gerundet):
   overall = 0.25*gedankenlesen_effekt + 0.15*belief_stimmigkeit + 0.10*natuerlichkeit + 0.10*zielgruppen_passung + 0.10*dramaturgie + 0.10*formeltreue + 0.05*kybernetische_reihenfolge + 0.05*reframe_qualitaet + 0.05*ebenen_kalibrierung + 0.05*empathie_treffer
```

**Step 4: Run existing tests to check for regressions**

Run: `php artisan test --compact tests/Feature/Ai/HardRejectPackageDTest.php`
Expected: Existing tests should be updated if they mock QualityEvaluator responses — add `empathie_treffer` to any mocked score objects.

**Step 5: Run Pint + Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Ai/Agents/QualityEvaluatorAgent.php tests/Feature/Ai/HardRejectPackageDTest.php
git commit -m "feat(evaluator): add weighted scoring with empathie_treffer criterion

gedankenlesen_effekt gets 25% weight as trust-building primary goal.
New empathie_treffer criterion (5%) checks customer language and persona
presence in B-Teil and longing-compass in C-Teil."
```

---

## Phase 4: Verification

### Task 9: Full test suite + Pint

**Step 1: Run full test suite**

Run: `php artisan test --compact`
Expected: All tests pass

**Step 2: Run Pint on all changed files**

Run: `vendor/bin/pint --dirty --format agent`

**Step 3: Verify migration can be rolled back**

Run: `php artisan migrate:rollback --step=1 --no-interaction && php artisan migrate --no-interaction`

**Step 4: Commit any remaining fixes**

```bash
git add -A
git commit -m "chore: final cleanup and pint formatting"
```

---

## File Change Summary

| File | Action | Task |
|------|--------|------|
| `app/Ai/Agents/ReframeLogicAgent.php` | Modify | 1 |
| `app/Ai/Agents/Stage01WarmUpAgent.php` | Modify | 2, 3, 7 |
| `app/Ai/Agents/StageAgent.php` | Modify | 7 |
| `app/Ai/Agents/ScriptOrchestratorAgent.php` | Modify | 7 |
| `app/Ai/Agents/EmpathyFusionAgent.php` | Create | 5 |
| `app/Ai/Agents/QualityEvaluatorAgent.php` | Modify | 8 |
| `app/Ai/Support/EmpathyKernel.php` | Create | 5b |
| `app/Models/Script.php` | Modify | 4 |
| `app/Models/ScriptStage.php` | Modify | 4b |
| `app/Services/EmpathyContextBuilder.php` | Create | 6 |
| `app/Jobs/GenerateScriptStage.php` | Modify | 7 |
| `database/migrations/*_add_empathy_map_id_to_scripts_table.php` | Create | 4 |
| `database/migrations/*_add_empathy_kernel_snapshot_to_script_stages_table.php` | Create | 4b |
| `tests/Feature/Ai/ReframeLogicAgentTest.php` | Modify | 1 |
| `tests/Feature/Ai/Stage01WarmUpAgentTest.php` | Modify | 2, 3 |
| `tests/Feature/Ai/EmpathyFusionAgentTest.php` | Create | 5 |
| `tests/Unit/Ai/EmpathyKernelTest.php` | Create | 5b |
| `tests/Unit/Ai/EmpathyContextBuilderTest.php` | Create | 6 |
| `tests/Feature/Ai/ScriptOrchestratorAgentTest.php` | Modify | 4, 7 |
| `tests/Feature/Ai/HardRejectPackageDTest.php` | Modify | 8 |

---

## Phase 5: Future Enhancements (Deferred — YAGNI)

The following enhancements are documented for future consideration but are NOT part of this implementation. They should only be pursued after the core pipeline proves stable in production.

### Future 1: Benchmark Gold Fixtures with EmpathyMap

**Rationale:** Add `empathy_map_id` to `BenchmarkScenario` so that gold-standard test fixtures include a complete EmpathyMap, enabling end-to-end quality regression testing with empathy context.

**When:** After the pipeline has been running in production for 2-4 weeks and we have real data to validate against.

**Scope:**
- Add `empathy_map_id` nullable FK to `benchmark_scenarios` table
- Create 2-3 gold EmpathyMap fixtures (IT, Handwerk, Beratung) as seeders
- Extend BenchmarkRunner to assert empathy_kernel_snapshot presence and quality

### Future 2: ReframeLogicAgent Temperature Reduction

**Rationale:** Current temperature is 0.65. Reducing to 0.3 would produce more predictable reframe outputs. However, the current temperature is validated by existing production output and reducing it may reduce creative quality.

**Decision:** Keep 0.65 for now. Monitor whether the new Stammtisch-tone few-shots (Task 1) produce sufficiently consistent output. If MBA-tone still leaks occasionally, consider reducing to 0.3-0.4 as a follow-up.

### Future 3: EmpathyMap Auto-Generation from Script Context

**Rationale:** If no EmpathyMap is linked to a Script, automatically generate a lightweight one from industry/product/belief context. This would make the fusion pipeline universally active.

**Decision:** Deferred. The current design correctly treats EmpathyMap as an optional enrichment. Making it mandatory would require a UX flow for creating/selecting empathy maps during script creation.
