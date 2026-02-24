# Paket C: Die kybernetische Kette — Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Implement 3-Ebenen-Resonanz that automatically calibrates tone per psychological layer (cool/distant for Umwelt, pragmatic/active for Prozess, warm/connecting for Werte).

**Architecture:** New `EbenenResonanz` support class as single source of truth, consumed by `StageAgent` (prompt generation), `QualityEvaluatorAgent` (scoring + REJECT), and tests. Single-prompt approach — all 3 profiles in one system prompt. No orchestration changes.

**Tech Stack:** PHP 8.4, Laravel 12, Pest 4, Laravel AI SDK

**Design Doc:** `docs/plans/2026-02-24-kybernetische-kette-design.md`

---

### Task 1: Create EbenenProfil DTO

**Files:**
- Create: `app/Support/EbenenProfil.php`

**Step 1: Create the DTO via artisan**

Run: `php artisan make:class Support/EbenenProfil --no-interaction`

**Step 2: Write the DTO**

Replace the generated file with:

```php
<?php

namespace App\Support;

readonly class EbenenProfil
{
    /**
     * @param  array<int, string>  $markerWords
     * @param  array<int, string>  $forbiddenWords
     */
    public function __construct(
        public string $tonalitaet,
        public string $leitImpuls,
        public int $maxWordsPerSentence,
        public array $markerWords,
        public array $forbiddenWords,
    ) {}
}
```

**Step 3: Commit**

```bash
git add app/Support/EbenenProfil.php
git commit -m "feat: add EbenenProfil DTO for layer tone calibration"
```

---

### Task 2: Write EbenenResonanz tests (failing)

**Files:**
- Create: `tests/Unit/Support/EbenenResonanzTest.php`

**Convention:** Follow `tests/Unit/Support/FuchsVokabularTest.php` — use `it()` style, no `uses()` needed.

**Step 1: Write all 7 test cases**

```php
<?php

use App\Enums\PsychologicalLayer;
use App\Support\EbenenProfil;
use App\Support\EbenenResonanz;

it('returns profil for each psychological layer', function () {
    foreach (PsychologicalLayer::cases() as $layer) {
        $profil = EbenenResonanz::forLayer($layer);

        expect($profil)->toBeInstanceOf(EbenenProfil::class)
            ->and($profil->tonalitaet)->not->toBeEmpty()
            ->and($profil->leitImpuls)->not->toBeEmpty()
            ->and($profil->maxWordsPerSentence)->toBeGreaterThan(0)
            ->and($profil->markerWords)->not->toBeEmpty()
            ->and($profil->forbiddenWords)->not->toBeEmpty();
    }
});

it('environment has strictest sentence length', function () {
    $environment = EbenenResonanz::forLayer(PsychologicalLayer::Environment);
    $experience = EbenenResonanz::forLayer(PsychologicalLayer::Experience);
    $values = EbenenResonanz::forLayer(PsychologicalLayer::Values);

    expect($environment->maxWordsPerSentence)
        ->toBeLessThan($experience->maxWordsPerSentence)
        ->and($experience->maxWordsPerSentence)
        ->toBeLessThan($values->maxWordsPerSentence);
});

it('marker words of one layer appear in forbidden words of others', function () {
    $environment = EbenenResonanz::forLayer(PsychologicalLayer::Environment);
    $values = EbenenResonanz::forLayer(PsychologicalLayer::Values);

    // Werte-Marker words should be forbidden in Umwelt
    $werteMarkerInUmweltForbidden = array_intersect(
        array_map('mb_strtolower', $values->markerWords),
        array_map('mb_strtolower', $environment->forbiddenWords),
    );
    expect($werteMarkerInUmweltForbidden)->not->toBeEmpty();

    // No layer should forbid its own marker words
    foreach (PsychologicalLayer::cases() as $layer) {
        $profil = EbenenResonanz::forLayer($layer);
        $overlap = array_intersect(
            array_map('mb_strtolower', $profil->markerWords),
            array_map('mb_strtolower', $profil->forbiddenWords),
        );
        expect($overlap)->toBeEmpty("Layer {$layer->value} forbids its own marker words");
    }
});

it('each layer has a leit_impuls as question', function () {
    foreach (PsychologicalLayer::cases() as $layer) {
        $profil = EbenenResonanz::forLayer($layer);

        expect($profil->leitImpuls)
            ->not->toBeEmpty()
            ->toContain('?');
    }
});

it('forbidden words pattern builds valid regex per layer', function () {
    $pattern = EbenenResonanz::forbiddenWordsPattern(PsychologicalLayer::Environment);

    // "Herzblut" is forbidden in environment
    expect(preg_match($pattern, 'Mit Herzblut und Leidenschaft'))->toBe(1);

    // "Markt" is NOT forbidden in environment (it's a marker)
    expect(preg_match($pattern, 'Der Markt zeigt einen klaren Trend'))->toBe(0);

    // Values layer should NOT forbid "Herzblut"
    $valuesPattern = EbenenResonanz::forbiddenWordsPattern(PsychologicalLayer::Values);
    expect(preg_match($valuesPattern, 'Mit Herzblut dabei'))->toBe(0);
});

it('prompt fragment contains tonality and rules per layer', function () {
    $envFragment = EbenenResonanz::promptFragment(PsychologicalLayer::Environment);
    $valFragment = EbenenResonanz::promptFragment(PsychologicalLayer::Values);

    expect($envFragment)
        ->toContain('DISTANZ-MODUS')
        ->toContain('Staccato')
        ->toContain('Herzblut');

    expect($valFragment)
        ->toContain('RESONANZ-MODUS')
        ->toContain('verbindend')
        ->toContain('Souveraenitaet');
});

it('allLayersPrompt contains contrast instruction', function () {
    $prompt = EbenenResonanz::allLayersPrompt();

    expect($prompt)
        ->toContain('EBENEN-KALIBRIERUNG')
        ->toContain('DISTANZ-MODUS')
        ->toContain('AKTIV-MODUS')
        ->toContain('RESONANZ-MODUS')
        ->toContain('KONTRAST-PFLICHT')
        ->toContain('Homogenisierung');
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter="EbenenResonanzTest"`

Expected: FAIL — `EbenenResonanz` class does not exist yet.

---

### Task 3: Implement EbenenResonanz (make tests pass)

**Files:**
- Create: `app/Support/EbenenResonanz.php`

**Step 1: Create the class via artisan**

Run: `php artisan make:class Support/EbenenResonanz --no-interaction`

**Step 2: Write the full implementation**

```php
<?php

namespace App\Support;

use App\Enums\PsychologicalLayer;

class EbenenResonanz
{
    /**
     * @var array<string, array{tonalitaet: string, leit_impuls: string, max_words_per_sentence: int, marker_words: array<int, string>, forbidden_words: array<int, string>}>
     */
    private const PROFILES = [
        'environment' => [
            'tonalitaet' => 'Der distanzierte Beobachter. Kuehl, sachlich, beilaeufig. Kurze Saetze (Staccato). Keine Wir-Botschaften, kein emotionales Einschleimen.',
            'leit_impuls' => 'Was ist im Markt fuer jeden sichtbar?',
            'max_words_per_sentence' => 12,
            'marker_words' => [
                'Man sieht', 'Der Markt', 'Branche', 'zeigt sich',
                'Trend', 'Man kennt das', 'Es ist kein Geheimnis', 'Beobachtungen',
            ],
            'forbidden_words' => [
                'Herzblut', 'Verbundenheit', 'gemeinsam', 'wir', 'Partnerschaft', 'Seele',
            ],
        ],
        'experience' => [
            'tonalitaet' => 'Der pragmatische Macher. Narrativ, detailliert, bewegungsorientiert. Mittellange Saetze. Handlungsverben dominieren.',
            'leit_impuls' => 'Was passiert konkret im Arbeitsalltag?',
            'max_words_per_sentence' => 20,
            'marker_words' => [
                'anpacken', 'laufen', 'erledigen', 'machen', 'greifen', 'bauen', 'Ablauf',
            ],
            'forbidden_words' => [
                'Der Markt zeigt', 'Statistisch', 'Trend',
            ],
        ],
        'values' => [
            'tonalitaet' => "Der weise Verbuendete. Getragen, emotional verbindend, Wir-Form. Fliessende, laengere Saetze. Werte-Begriffe und Erickson'sche Nominalisierungen.",
            'leit_impuls' => 'Was bedeutet das fuer die Identitaet/Souveraenitaet des Kunden?',
            'max_words_per_sentence' => 25,
            'marker_words' => [
                'Souveraenitaet', 'Freiheit', 'Vertrauen', 'Sicherheit', 'gemeinsam',
            ],
            'forbidden_words' => [
                'Man sieht', 'sachlich', 'nuechterner Blick',
            ],
        ],
    ];

    public static function forLayer(PsychologicalLayer $layer): EbenenProfil
    {
        $data = self::PROFILES[$layer->value];

        return new EbenenProfil(
            tonalitaet: $data['tonalitaet'],
            leitImpuls: $data['leit_impuls'],
            maxWordsPerSentence: $data['max_words_per_sentence'],
            markerWords: $data['marker_words'],
            forbiddenWords: $data['forbidden_words'],
        );
    }

    public static function promptFragment(PsychologicalLayer $layer): string
    {
        $profil = self::forLayer($layer);
        $markers = implode(', ', array_map(fn (string $w) => '"'.$w.'"', $profil->markerWords));
        $forbidden = implode(', ', array_map(fn (string $w) => '"'.$w.'"', $profil->forbiddenWords));
        $modus = match ($layer) {
            PsychologicalLayer::Environment => 'DISTANZ-MODUS',
            PsychologicalLayer::Experience => 'AKTIV-MODUS',
            PsychologicalLayer::Values => 'RESONANZ-MODUS',
        };

        return <<<PROMPT
        ### {$layer->label()} ({$modus})
        - Tonalitaet: {$profil->tonalitaet}
        - Leit-Impuls: "{$profil->leitImpuls}"
        - Satzbau: Maximal ca. {$profil->maxWordsPerSentence} Woerter pro Satz.
        - Anker-Begriffe (bevorzugt verwenden): {$markers}
        - VERBOTEN auf dieser Ebene: {$forbidden}
        PROMPT;
    }

    public static function allLayersPrompt(): string
    {
        $fragments = [];
        foreach (PsychologicalLayer::cases() as $layer) {
            $fragments[] = self::promptFragment($layer);
        }

        $profiles = implode("\n\n", $fragments);

        return <<<PROMPT
        ## EBENEN-KALIBRIERUNG — Die 3-Ebenen-Resonanz (PFLICHT)

        Jede Wirklichkeit operiert auf einer anderen psychologischen Tiefe.
        Der Tonfall MUSS sich mit jeder Ebene veraendern — von eiskalt (Umwelt) ueber pragmatisch (Prozess) zu feurig warm (Werte).

        WARNUNG: Die KI neigt dazu, alle Bloecke gleich klingen zu lassen (Homogenisierung).
        Das ist ein SCHWERER FEHLER! Der Kunde muss das Gefaelle SPUEREN.
        Wenn Block 1 schon "Herzblut" enthaelt oder Block 3 zu sachlich ist, ist die gesamte Kette wertlos.

        {$profiles}

        ### KONTRAST-PFLICHT:
        Block 1 und Block 3 muessen sich wie zwei verschiedene Personen anhoeren.
        Block 1 = Der kuehle Analyst auf dem Podium.
        Block 3 = Der vertraute Mentor beim Kamingespraech.
        Wenn du den Unterschied beim Lesen nicht HOERST, schreibe um!
        PROMPT;
    }

    /**
     * Baut das Regex-Pattern fuer die programmatische Pruefung verbotener Woerter auf einer Ebene.
     */
    public static function forbiddenWordsPattern(PsychologicalLayer $layer): string
    {
        $profil = self::forLayer($layer);
        $escaped = array_map(
            fn (string $term) => preg_quote($term, '/'),
            $profil->forbiddenWords,
        );

        return '/('.implode('|', $escaped).')/ui';
    }
}
```

**Step 3: Run tests to verify they pass**

Run: `php artisan test --compact --filter="EbenenResonanzTest"`

Expected: 7 tests PASS.

**Step 4: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```bash
git add app/Support/EbenenResonanz.php tests/Unit/Support/EbenenResonanzTest.php
git commit -m "feat: add EbenenResonanz support class with tests"
```

---

### Task 4: Write StageAgent tests for psychologicalLayerInstruction (failing)

**Files:**
- Modify: `tests/Feature/Ai/StageAgentTest.php`

**Convention:** This file uses `test()` style and a `createTestableStageAgent()` helper (line 15-44). The helper creates an anonymous class extending StageAgent and exposes protected methods via public wrappers.

**Step 1: Update the helper to expose the new method**

Add to the anonymous class inside `createTestableStageAgent()` (after `getScriptContext()` at line 41):

```php
        public function getPsychologicalLayerInstruction(): string
        {
            return $this->psychologicalLayerInstruction();
        }
```

**Step 2: Add 2 test cases at the end of the file**

```php
test('psychologicalLayerInstruction returns all three layer profiles', function () {
    $script = Script::factory()->create();
    $script->load('beliefs');

    $agent = createTestableStageAgent($script);
    $instruction = $agent->getPsychologicalLayerInstruction();

    expect($instruction)
        ->toContain('DISTANZ-MODUS')
        ->toContain('AKTIV-MODUS')
        ->toContain('RESONANZ-MODUS')
        ->toContain('EBENEN-KALIBRIERUNG')
        ->toContain('KONTRAST-PFLICHT');
});

test('psychologicalLayerInstruction includes forbidden words from EbenenResonanz', function () {
    $script = Script::factory()->create();
    $script->load('beliefs');

    $agent = createTestableStageAgent($script);
    $instruction = $agent->getPsychologicalLayerInstruction();

    // Environment forbidden words are embedded
    expect($instruction)->toContain('Herzblut');

    // Values marker words are embedded
    expect($instruction)->toContain('Souveraenitaet');

    // Homogenisierung warning is present
    expect($instruction)->toContain('Homogenisierung');
});
```

**Step 3: Run tests to verify they fail**

Run: `php artisan test --compact --filter="psychologicalLayerInstruction"`

Expected: FAIL — method `psychologicalLayerInstruction()` does not exist on StageAgent.

---

### Task 5: Implement psychologicalLayerInstruction in StageAgent (make tests pass)

**Files:**
- Modify: `app/Ai/Agents/StageAgent.php`

**Step 1: Add import at top of file**

Add after the existing `use App\Support\FuchsVokabular;` import:

```php
use App\Support\EbenenResonanz;
```

**Step 2: Add the new method**

Add after `antiAkademikFilterInstruction()` (after line 276):

```php
    /**
     * Ebenen-Kalibrierung: Erzwingt unterschiedliche Tonfaelle pro psychologischer Ebene.
     * Umwelt = kuehl/distanziert, Prozess = pragmatisch/aktiv, Werte = warm/verbindend.
     */
    protected function psychologicalLayerInstruction(): string
    {
        return EbenenResonanz::allLayersPrompt();
    }
```

**Step 3: Run tests to verify they pass**

Run: `php artisan test --compact --filter="psychologicalLayerInstruction"`

Expected: 2 tests PASS.

**Step 4: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```bash
git add app/Ai/Agents/StageAgent.php tests/Feature/Ai/StageAgentTest.php
git commit -m "feat: add psychologicalLayerInstruction to StageAgent"
```

---

### Task 6: Write Stage01WarmUpAgent tests for ebenen-kalibrierung (failing)

**Files:**
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Convention:** This file uses `test()` style.

**Step 1: Add 2 test cases at the end of the file**

```php
test('agent instructions include ebenen-kalibrierung section', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('EBENEN-KALIBRIERUNG')
        ->toContain('DISTANZ-MODUS')
        ->toContain('AKTIV-MODUS')
        ->toContain('RESONANZ-MODUS')
        ->toContain('KONTRAST-PFLICHT')
        ->toContain('Homogenisierung');
});

test('agent instructions include gefaelle-check in reasoning step', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('EBENEN-KALIBRIERUNG & GEFAELLE-CHECK')
        ->toContain('Kontrast-Beweis');
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter="ebenen-kalibrierung"` and `php artisan test --compact --filter="gefaelle-check"`

Expected: FAIL — the instructions don't contain these sections yet.

---

### Task 7: Integrate ebenen-kalibrierung in Stage01WarmUpAgent (make tests pass)

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php`

**Step 1: Insert `{$this->psychologicalLayerInstruction()}` in instructions()**

In the `instructions()` method, find the Kybernetische Kette section (around line 102-113) and the Denkschritt section (around line 115). Insert the new instruction between them.

Find this block (around line 113-115):

```
        Jeder Block greift genau einen Belief der jeweiligen Ebene auf.
        Die Reihenfolge ist FEST — von aussen (Umwelt) nach innen (Werte).

        ## Denkschritt vor der Generierung (PFLICHT)
```

Replace with:

```
        Jeder Block greift genau einen Belief der jeweiligen Ebene auf.
        Die Reihenfolge ist FEST — von aussen (Umwelt) nach innen (Werte).

        {$this->psychologicalLayerInstruction()}

        ## Denkschritt vor der Generierung (PFLICHT)
```

**Step 2: Add 6th reasoning point**

Find the existing reasoning points (around line 122, after point 5 `BRUECKEN-LOGIK`):

```
        5. BRUECKEN-LOGIK pro Wirklichkeit: "MANGEL in B: [konkreter Mangel]. GESETZ in C: [Naturgesetz]. BRUECKE: [Mangel] beweist [Gesetz]."
```

Add after it:

```
        6. EBENEN-KALIBRIERUNG & GEFAELLE-CHECK: Pruefe fuer jede Wirklichkeit: Entspricht der Tonfall exakt dem Layer? (Block 1: Kuehl/Distanz, Block 2: Aktiv/Macher, Block 3: Warm/Resonanz). Kontrast-Beweis: Erklaere kurz, wie du sicherstellst, dass Block 3 emotional spuerbar 'naeher' am Kunden ist als Block 1 (z.B. durch Erickson'sche Nominalisierungen vs. Marktfakten).
```

**Step 3: Run tests to verify they pass**

Run: `php artisan test --compact --filter="Stage01WarmUpAgentTest"`

Expected: ALL tests PASS (existing + 2 new).

**Step 4: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat: integrate ebenen-kalibrierung in Stage01WarmUpAgent prompt"
```

---

### Task 8: Write QualityEvaluatorAgent tests for 9th criterion + REJECT #7 (failing)

**Files:**
- Modify: `tests/Unit/Ai/Agents/QualityEvaluatorAgentTest.php`

**Convention:** This file uses `it()` style.

**Step 1: Add 4 test cases at the end of the file**

```php
it('includes ebenen_kalibrierung as ninth criterion', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Ebenen-Kalibrierung')
        ->toContain('ebenen_kalibrierung')
        ->toContain('Gefaelle')
        ->toContain('DISTANZ-MODUS')
        ->toContain('RESONANZ-MODUS');
});

it('includes ebenen-bruch as seventh fuchs-reject criterion', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Ebenen-Bruch')
        ->toContain('1.5')
        ->toContain('Herzblut')
        ->toContain('Dornen-Verletzung');
});

it('includes ebenen_kalibrierung in schema scores', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '',
        beliefs: [],
        texts: [],
    );

    $schema = $agent->schema(new \Illuminate\JsonSchema\JsonSchemaTypeFactory);

    // The schema should include the new field in evaluations
    expect($schema)->toHaveKey('evaluations');
});

it('includes reasoning-glaubwuerdigkeit check in instructions', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Kontrast-Beweis')
        ->toContain('formeltreue');
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter="QualityEvaluatorAgentTest"`

Expected: 4 new tests FAIL — criteria and REJECT not yet added.

---

### Task 9: Implement QualityEvaluatorAgent changes (make tests pass)

**Files:**
- Modify: `app/Ai/Agents/QualityEvaluatorAgent.php`

**Step 1: Add import**

Add at top of file:

```php
use App\Support\EbenenResonanz;
```

**Step 2: Add 9th criterion to `criteriaForStage()`**

In the `criteriaForStage()` method (line 151-195), add after the `reframe_qualitaet` entry (before the closing `];`):

```php
            'ebenen_kalibrierung' => [
                'label' => 'Ebenen-Kalibrierung',
                'description_1' => 'Alle Bloecke klingen identisch. Kein hoerbares Gefaelle. Umwelt nutzt Werte-Sprache ("Herzblut", "Verbundenheit") oder Werte nutzt kuehle Marktsprache ("Der Markt zeigt", "Statistisch"). Monotoner Einheitsbrei.',
                'description_5' => 'Klares 3-Stufen-Gefaelle: Umwelt = kuehler Beobachter (Staccato, Marktfakten). Prozess = pragmatischer Macher (Handlungsverben, Ablauf). Werte = weiser Verbuendeter (Nominalisierungen, Wir-Form). Das Temperatur-Gefaelle ist beim Lesen spuerbar.',
            ],
```

**Step 3: Add `ebenen_kalibrierung` to schema**

In the `schema()` method, find the `scores` object definition (around line 127-137). Add the new field after `reframe_qualitaet`:

```php
                        'ebenen_kalibrierung' => $schema->integer()->min(1)->max(5)->required(),
```

**Step 4: Add FUCHS-REJECT #7 to `instructions()`**

In the `instructions()` method, find the FUCHS-REJECT section. After REJECT #6 (Berater-Sprech, around line 74), add:

```php
        7. **Ebenen-Bruch:** Das Temperatur-Gefaelle ist gebrochen:
        - Block 1 (Umwelt) enthaelt bereits Wir-Botschaften oder tiefe emotionale Anker ("Herzblut", "Verbundenheit") → Zu frueh zu nah. Der Kunde riecht den Verkaeufer.
        - Block 3 (Werte) nutzt kuehle Marktsprache oder technische Fakten ("Der Markt zeigt", "Statistisch") → Zu sachlich am Herz. Keine Resonanz moeglich.
        - Das Gefaelle kehrt sich um: Der Text wird zum Ende hin KAELTER statt waermer.
        → overall_score GEDECKELT auf maximal 1.5. Wird gleichwertig zu einer Dornen-Verletzung (REJECT #1) behandelt.
```

**Step 5: Add Ebenen-Kalibrierung context from EbenenResonanz**

In the `instructions()` method, after the FUCHS-REJECT section and before the `## Resonanz-Zertifizierung` section, add:

```php
        ## Ebenen-Kalibrierung Referenz

        {$this->ebenenKalibrierungContext()}
```

And add a new private method to the class:

```php
    private function ebenenKalibrierungContext(): string
    {
        return EbenenResonanz::allLayersPrompt();
    }
```

**Step 6: Add Reasoning-Glaubwuerdigkeit check**

In the `instructions()` method, in the `## Bewertungsanweisungen` section (around line 97-109), add a new point after 2c:

```
        2d. Pruefe die REASONING-GLAUBWUERDIGKEIT: Hat der Generator seinen eigenen Kontrast-Beweis aus dem Denkschritt im Text auch wirklich eingeloest? Wenn er im Reasoning schreibt, er nutzt Staccato-Saetze in Block 1, aber der Text besteht aus 30-Wort-Schachtelsaetzen, ist das ein Punktabzug bei "formeltreue". Der Kontrast-Beweis muss sich im Ergebnis widerspiegeln.
```

**Step 7: Update overall calculation instruction**

In the instructions, find the line about calculating the overall score (point 4, around line 103):

```
        4. Berechne den Durchschnitt der 8 Kriterien als "overall" Score (auf 1 Dezimalstelle gerundet).
```

Replace `8` with `9`:

```
        4. Berechne den Durchschnitt der 9 Kriterien als "overall" Score (auf 1 Dezimalstelle gerundet).
```

**Step 8: Run tests to verify they pass**

Run: `php artisan test --compact --filter="QualityEvaluatorAgentTest"`

Expected: ALL tests PASS (existing + 4 new).

**Step 9: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 10: Commit**

```bash
git add app/Ai/Agents/QualityEvaluatorAgent.php tests/Unit/Ai/Agents/QualityEvaluatorAgentTest.php
git commit -m "feat: add ebenen_kalibrierung criterion and FUCHS-REJECT #7 to evaluator"
```

---

### Task 10: Update existing test expectations + full suite run

**Files:**
- Modify: `tests/Unit/Ai/Agents/QualityEvaluatorAgentTest.php` (line 80-91)

**Step 1: Update the "has 8 criteria in schema" test**

The test at line 80 checks for 8 criteria. It now needs to account for 9. Read the test and update accordingly — the test at line 80 currently just checks that `evaluations` key exists, so it may pass without changes. Verify by running.

**Step 2: Run the full test suite for all affected files**

Run: `php artisan test --compact --filter="EbenenResonanzTest"`
Run: `php artisan test --compact --filter="StageAgentTest"`
Run: `php artisan test --compact --filter="Stage01WarmUpAgentTest"`
Run: `php artisan test --compact --filter="QualityEvaluatorAgentTest"`

Expected: ALL tests PASS.

**Step 3: Run full suite to check for regressions**

Run: `php artisan test --compact`

Expected: No regressions. All existing tests still PASS.

**Step 4: Run Pint on all changed files**

Run: `vendor/bin/pint --dirty --format agent`

**Step 5: Final commit if any fixups needed**

```bash
git add -A
git commit -m "chore: fixup tests and formatting for Paket C"
```

---

## Summary of all files

| File | Action | Task |
|------|--------|------|
| `app/Support/EbenenProfil.php` | Create | 1 |
| `app/Support/EbenenResonanz.php` | Create | 3 |
| `tests/Unit/Support/EbenenResonanzTest.php` | Create | 2 |
| `app/Ai/Agents/StageAgent.php` | Modify: add `psychologicalLayerInstruction()` | 5 |
| `tests/Feature/Ai/StageAgentTest.php` | Modify: add helper method + 2 tests | 4 |
| `app/Ai/Agents/Stage01WarmUpAgent.php` | Modify: insert in `instructions()` + reasoning point 6 | 7 |
| `tests/Feature/Ai/Stage01WarmUpAgentTest.php` | Modify: add 2 tests | 6 |
| `app/Ai/Agents/QualityEvaluatorAgent.php` | Modify: 9th criterion + REJECT #7 + schema + reasoning check | 9 |
| `tests/Unit/Ai/Agents/QualityEvaluatorAgentTest.php` | Modify: add 4 tests | 8 |
