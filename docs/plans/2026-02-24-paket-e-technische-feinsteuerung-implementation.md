# Paket E: Technische Feinsteuerung — Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Break the AI's "statistical inertia" by making CustomerMood and a new fuchs_intensity parameter radically change generation output through hard formatting constraints, temperature tuning, and high-contrast few-shot examples.

**Architecture:** Enum-Driven Injection. All steering logic lives in enums (`CustomerMood::hardConstraints()`) and support classes (`FuchsIntensitaet::forLevel()`). The `StageAgent` assembles prompts from these building blocks. Two independent axes: Mood controls rhythm/form, Intensity controls psychological depth.

**Tech Stack:** Laravel 12, PHP 8.4, Pest 4, Laravel AI SDK (Promptable, Structured Output)

**Design Doc:** `docs/plans/2026-02-24-paket-e-technische-feinsteuerung-design.md`

---

## Task 1: E1 — Temperature Split

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php:14`
- Modify: `app/Ai/Agents/ReframeLogicAgent.php:14`
- Modify: `app/Ai/Agents/QualityEvaluatorAgent.php:15`
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`
- Modify: `tests/Feature/Ai/ReframeLogicAgentTest.php`

**Step 1: Update temperature attributes**

In `Stage01WarmUpAgent.php` line 14, change:
```php
#[Temperature(0.55)]
```
to:
```php
#[Temperature(0.65)]
```

In `ReframeLogicAgent.php` line 14, change:
```php
#[Temperature(0.4)]
```
to:
```php
#[Temperature(0.65)]
```

In `QualityEvaluatorAgent.php` line 15, change:
```php
#[Temperature(0.3)]
```
to:
```php
#[Temperature(0.2)]
```

**Step 2: Update any tests that assert on temperature values**

Check `tests/Feature/Ai/Stage01WarmUpAgentTest.php` and `tests/Feature/Ai/ReframeLogicAgentTest.php` for hardcoded temperature assertions. Update them to match the new values.

**Step 3: Run tests**

Run: `php.bat artisan test --compact --filter="Stage01WarmUpAgentTest"`
Run: `php.bat artisan test --compact --filter="ReframeLogicAgentTest"`
Run: `php.bat artisan test --compact --filter="QualityEvaluatorAgentTest"`
Expected: All PASS

**Step 4: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php app/Ai/Agents/ReframeLogicAgent.php app/Ai/Agents/QualityEvaluatorAgent.php
git commit -m "feat(E1): temperature split — generators 0.65, evaluator 0.2"
```

---

## Task 2: E2a — MoodConstraints DTO

**Files:**
- Create: `app/Support/MoodConstraints.php`
- Create: `tests/Unit/Support/MoodConstraintsTest.php`

**Step 1: Write the failing test**

Run: `php.bat artisan make:test --pest --unit Support/MoodConstraintsTest`

```php
<?php

use App\Support\MoodConstraints;

it('can be constructed with all properties', function () {
    $constraints = new MoodConstraints(
        maxWordsPerSentence: 8,
        fillerWordAllowance: 0.0,
        tonalityDirective: 'Unbestreitbare Fakten. Keine Floskeln.',
        focusPart: 'C',
    );

    expect($constraints->maxWordsPerSentence)->toBe(8)
        ->and($constraints->fillerWordAllowance)->toBe(0.0)
        ->and($constraints->tonalityDirective)->toBe('Unbestreitbare Fakten. Keine Floskeln.')
        ->and($constraints->focusPart)->toBe('C');
});

it('is readonly', function () {
    $constraints = new MoodConstraints(
        maxWordsPerSentence: 8,
        fillerWordAllowance: 0.0,
        tonalityDirective: 'Test',
        focusPart: 'C',
    );

    $ref = new ReflectionClass($constraints);
    expect($ref->isReadonly())->toBeTrue();
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="MoodConstraintsTest"`
Expected: FAIL (class not found)

**Step 3: Write minimal implementation**

Create `app/Support/MoodConstraints.php`:

```php
<?php

namespace App\Support;

readonly class MoodConstraints
{
    public function __construct(
        public int $maxWordsPerSentence,
        public float $fillerWordAllowance,
        public string $tonalityDirective,
        public string $focusPart,
    ) {}
}
```

Follow the pattern of `app/Support/EbenenProfil.php` — simple readonly DTO with constructor promotion.

**Step 4: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter="MoodConstraintsTest"`
Expected: PASS

**Step 5: Commit**

```bash
git add app/Support/MoodConstraints.php tests/Unit/Support/MoodConstraintsTest.php
git commit -m "feat(E2): add MoodConstraints DTO"
```

---

## Task 3: E2b — CustomerMood::hardConstraints()

**Files:**
- Modify: `app/Enums/CustomerMood.php`
- Create: `tests/Unit/Enums/CustomerMoodConstraintsTest.php`

**Step 1: Write the failing test**

Run: `php.bat artisan make:test --pest --unit Enums/CustomerMoodConstraintsTest`

```php
<?php

use App\Enums\CustomerMood;
use App\Support\MoodConstraints;

it('returns MoodConstraints for every mood', function (CustomerMood $mood) {
    $constraints = $mood->hardConstraints();

    expect($constraints)->toBeInstanceOf(MoodConstraints::class)
        ->and($constraints->maxWordsPerSentence)->toBeGreaterThan(0)
        ->and($constraints->fillerWordAllowance)->toBeGreaterThanOrEqual(0.0)
        ->and($constraints->fillerWordAllowance)->toBeLessThanOrEqual(1.0)
        ->and($constraints->focusPart)->toBeIn(['A', 'B', 'C', 'D']);
})->with(CustomerMood::cases());

it('enforces strictest constraints for genervt', function () {
    $constraints = CustomerMood::Genervt->hardConstraints();

    expect($constraints->maxWordsPerSentence)->toBe(8)
        ->and($constraints->fillerWordAllowance)->toBe(0.0)
        ->and($constraints->focusPart)->toBe('C');
});

it('enforces most relaxed constraints for aufgeschlossen', function () {
    $constraints = CustomerMood::Aufgeschlossen->hardConstraints();

    expect($constraints->maxWordsPerSentence)->toBe(20)
        ->and($constraints->fillerWordAllowance)->toBe(0.7)
        ->and($constraints->focusPart)->toBe('B');
});

it('enforces sprinter constraints for unter zeitdruck', function () {
    $constraints = CustomerMood::UnterZeitdruck->hardConstraints();

    expect($constraints->maxWordsPerSentence)->toBe(7)
        ->and($constraints->fillerWordAllowance)->toBe(0.0)
        ->and($constraints->focusPart)->toBe('C');
});

it('has shorter max words for genervt than for aufgeschlossen', function () {
    $genervt = CustomerMood::Genervt->hardConstraints();
    $aufgeschlossen = CustomerMood::Aufgeschlossen->hardConstraints();

    expect($genervt->maxWordsPerSentence)->toBeLessThan($aufgeschlossen->maxWordsPerSentence);
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="CustomerMoodConstraintsTest"`
Expected: FAIL (method not found)

**Step 3: Write implementation**

Add to `app/Enums/CustomerMood.php` after the `promptInstruction()` method (after line 51):

```php
use App\Support\MoodConstraints;
```

Add the method:

```php
public function hardConstraints(): MoodConstraints
{
    return match ($this) {
        self::Genervt => new MoodConstraints(
            maxWordsPerSentence: 8,
            fillerWordAllowance: 0.0,
            tonalityDirective: 'DER FEUERLOESCHER: Unbestreitbare Fakten. Keine Floskeln. Sofort zum Schmerzpunkt. Kein Smalltalk, keine Einleitung. Jeder Satz ist ein Hammerschlag.',
            focusPart: 'C',
        ),
        self::Skeptisch => new MoodConstraints(
            maxWordsPerSentence: 12,
            fillerWordAllowance: 0.1,
            tonalityDirective: 'DER BEWEISFUEHRER: Objektiv, distanziert. Truism-Dichte extrem hoch. Jeder Satz muss beweisbar sein. Keine Meinungen — nur Naturgesetze.',
            focusPart: 'C',
        ),
        self::Neugierig => new MoodConstraints(
            maxWordsPerSentence: 15,
            fillerWordAllowance: 0.5,
            tonalityDirective: 'DER VISIONAER: Einladend, aktiv. Bilder im Kopf erzeugen. Spannung aufbauen. Der Kunde soll MEHR wissen wollen.',
            focusPart: 'B',
        ),
        self::Gleichgueltig => new MoodConstraints(
            maxWordsPerSentence: 10,
            fillerWordAllowance: 0.1,
            tonalityDirective: 'DER WECKER: Drastische Bilder eines drohenden Verlusts oder massiven Stillstands in Teil B. Den Schmerz spuerbar machen. Provokanter Einstieg. Der Kunde muss aufwachen.',
            focusPart: 'B',
        ),
        self::Ueberfordert => new MoodConstraints(
            maxWordsPerSentence: 10,
            fillerWordAllowance: 0.2,
            tonalityDirective: 'DER BERGFUEHRER: Einfachste Verben (machen, liegen, sehen). Vermeide Wenn-Dann-Konstruktionen. Nutze klare Ist-Aussagen. Keine Schachtelsaetze. Struktur und Orientierung geben.',
            focusPart: 'A',
        ),
        self::UnterZeitdruck => new MoodConstraints(
            maxWordsPerSentence: 7,
            fillerWordAllowance: 0.0,
            tonalityDirective: 'DER SPRINTER: Loesche Teil B fast vollstaendig. Verbinde A und C direkt. Jedes Wort muss sitzen. Keine Ueberleitung, kein Aufbau — direkt zur Wahrheit.',
            focusPart: 'C',
        ),
        self::Aufgeschlossen => new MoodConstraints(
            maxWordsPerSentence: 20,
            fillerWordAllowance: 0.7,
            tonalityDirective: "DER BEZIEHUNGSBAUER: Narrative Dichte hoch. Erickson'sche Nominalisierungen. Warmherzig, verbindend. Der Kunde soll sich verstanden fuehlen.",
            focusPart: 'B',
        ),
    };
}
```

**Step 4: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter="CustomerMoodConstraintsTest"`
Expected: PASS

**Step 5: Run existing CustomerMood tests**

Run: `php.bat artisan test --compact --filter="CustomerMoodTest"`
Expected: PASS (no regressions)

**Step 6: Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 7: Commit**

```bash
git add app/Enums/CustomerMood.php tests/Unit/Enums/CustomerMoodConstraintsTest.php
git commit -m "feat(E2): add hardConstraints() to CustomerMood enum"
```

---

## Task 4: E2c — StageAgent::moodAmplificationInstruction()

**Files:**
- Modify: `app/Ai/Agents/StageAgent.php`
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Write the failing test**

Add to `tests/Feature/Ai/Stage01WarmUpAgentTest.php`:

```php
it('includes mood amplification instruction in prompt', function () {
    $script = Script::factory()->create(['customer_mood' => CustomerMood::Genervt]);
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('MOOD-AMPLIFICATION')
        ->toContain('FEUERLOESCHER')
        ->toContain('Maximale Satzlaenge: 8 Woerter');
});

it('includes different mood constraints for aufgeschlossen', function () {
    $script = Script::factory()->create(['customer_mood' => CustomerMood::Aufgeschlossen]);
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('MOOD-AMPLIFICATION')
        ->toContain('BEZIEHUNGSBAUER')
        ->toContain('Maximale Satzlaenge: 20 Woerter');
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="includes mood amplification"`
Expected: FAIL

**Step 3: Write implementation**

Add new method to `app/Ai/Agents/StageAgent.php` after `psychologicalLayerInstruction()` (after line 287):

```php
/**
 * Mood-Amplification: Uebersetzt den CustomerMood in harte, unverhandelbare
 * Formatierungs-Befehle (Satzlaenge, Fuellwort-Toleranz, Fokus-Teil).
 */
protected function moodAmplificationInstruction(): string
{
    $constraints = $this->script->customer_mood->hardConstraints();
    $fillerPercent = (int) ($constraints->fillerWordAllowance * 100);

    return <<<RULE
    ## MOOD-AMPLIFICATION — Unverhandelbare Formatierungs-Befehle (PFLICHT)

    Der Kunde ist: {$this->script->customer_mood->label()}.
    Diese Befehle sind NICHT verhandelbar. Sie ueberschreiben alle anderen Laengen-Empfehlungen.

    ### HARTE REGELN:
    - **Maximale Satzlaenge: {$constraints->maxWordsPerSentence} Woerter.** Jeder Satz mit mehr Woertern ist ein FEHLER. Zaehle nach!
    - **Fuellwort-Toleranz: {$fillerPercent}%.** Reduziere Fuellwoerter (also, auch, eigentlich, halt, schon, ja, doch) auf dieses Maximum.
    - **Fokus-Teil: {$constraints->focusPart}.** Investiere die meiste sprachliche Energie in Teil {$constraints->focusPart}. Die anderen Teile duerfen kuerzer ausfallen.

    ### TONALITAET:
    {$constraints->tonalityDirective}
    RULE;
}
```

**Step 4: Inject into Stage01WarmUpAgent::instructions()**

In `app/Ai/Agents/Stage01WarmUpAgent.php`, in the `instructions()` method, add the mood amplification section AFTER the fuchs filter section (line 98 `{$negativbeispiele}`) and BEFORE the size instructions:

Find this block in `instructions()` (around line 98):
```php
        {$negativbeispiele}

        {$sizeInstructions}
```

Replace with:
```php
        {$negativbeispiele}

        {$this->moodAmplificationInstruction()}

        {$sizeInstructions}
```

**Step 5: Run tests**

Run: `php.bat artisan test --compact --filter="Stage01WarmUpAgentTest"`
Expected: PASS

**Step 6: Pint + Commit**

```bash
php.bat vendor/bin/pint --dirty --format agent
git add app/Ai/Agents/StageAgent.php app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat(E2): add moodAmplificationInstruction to StageAgent"
```

---

## Task 5: E4a — IntensityProfile DTO

**Files:**
- Create: `app/Support/IntensityProfile.php`
- Create: `tests/Unit/Support/IntensityProfileTest.php`

**Step 1: Write the failing test**

Run: `php.bat artisan make:test --pest --unit Support/IntensityProfileTest`

```php
<?php

use App\Support\IntensityProfile;

it('can be constructed with all properties', function () {
    $profile = new IntensityProfile(
        level: 5,
        label: 'Radikaler Fuchs',
        nominalisierungsDichte: 0.9,
        kameraRegelSchaerfe: 1.0,
        forcedNominalisierungen: ['Souveraenitaet', 'Handlungsfaehigkeit'],
        additionalForbidden: ['Erfolg', 'Zukunft'],
        promptDirective: 'Maximale Verdichtung.',
    );

    expect($profile->level)->toBe(5)
        ->and($profile->label)->toBe('Radikaler Fuchs')
        ->and($profile->nominalisierungsDichte)->toBe(0.9)
        ->and($profile->kameraRegelSchaerfe)->toBe(1.0)
        ->and($profile->forcedNominalisierungen)->toBe(['Souveraenitaet', 'Handlungsfaehigkeit'])
        ->and($profile->additionalForbidden)->toBe(['Erfolg', 'Zukunft'])
        ->and($profile->promptDirective)->toContain('Maximale Verdichtung');
});

it('is readonly', function () {
    $profile = new IntensityProfile(
        level: 1,
        label: 'Standard-KI',
        nominalisierungsDichte: 0.1,
        kameraRegelSchaerfe: 0.3,
        forcedNominalisierungen: [],
        additionalForbidden: [],
        promptDirective: 'Test',
    );

    $ref = new ReflectionClass($profile);
    expect($ref->isReadonly())->toBeTrue();
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="IntensityProfileTest"`
Expected: FAIL

**Step 3: Write minimal implementation**

Create `app/Support/IntensityProfile.php`:

```php
<?php

namespace App\Support;

readonly class IntensityProfile
{
    /**
     * @param  array<int, string>  $forcedNominalisierungen
     * @param  array<int, string>  $additionalForbidden
     */
    public function __construct(
        public int $level,
        public string $label,
        public float $nominalisierungsDichte,
        public float $kameraRegelSchaerfe,
        public array $forcedNominalisierungen,
        public array $additionalForbidden,
        public string $promptDirective,
    ) {}
}
```

**Step 4: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter="IntensityProfileTest"`
Expected: PASS

**Step 5: Commit**

```bash
git add app/Support/IntensityProfile.php tests/Unit/Support/IntensityProfileTest.php
git commit -m "feat(E4): add IntensityProfile DTO"
```

---

## Task 6: E4b — FuchsIntensitaet Support Class

**Files:**
- Create: `app/Support/FuchsIntensitaet.php`
- Create: `tests/Unit/Support/FuchsIntensitaetTest.php`

**Step 1: Write the failing test**

Run: `php.bat artisan make:test --pest --unit Support/FuchsIntensitaetTest`

```php
<?php

use App\Support\FuchsIntensitaet;
use App\Support\IntensityProfile;

it('returns IntensityProfile for all levels', function (int $level) {
    $profile = FuchsIntensitaet::forLevel($level);

    expect($profile)->toBeInstanceOf(IntensityProfile::class)
        ->and($profile->level)->toBe($level)
        ->and($profile->label)->toBeString()->not->toBeEmpty()
        ->and($profile->nominalisierungsDichte)->toBeGreaterThanOrEqual(0.0)
        ->and($profile->nominalisierungsDichte)->toBeLessThanOrEqual(1.0)
        ->and($profile->kameraRegelSchaerfe)->toBeGreaterThanOrEqual(0.0)
        ->and($profile->kameraRegelSchaerfe)->toBeLessThanOrEqual(1.0);
})->with([1, 2, 3, 4, 5]);

it('increases nominalisierungsDichte with level', function () {
    $level1 = FuchsIntensitaet::forLevel(1);
    $level3 = FuchsIntensitaet::forLevel(3);
    $level5 = FuchsIntensitaet::forLevel(5);

    expect($level1->nominalisierungsDichte)->toBeLessThan($level3->nominalisierungsDichte)
        ->and($level3->nominalisierungsDichte)->toBeLessThan($level5->nominalisierungsDichte);
});

it('increases kameraRegelSchaerfe with level', function () {
    $level1 = FuchsIntensitaet::forLevel(1);
    $level5 = FuchsIntensitaet::forLevel(5);

    expect($level1->kameraRegelSchaerfe)->toBeLessThan($level5->kameraRegelSchaerfe)
        ->and($level5->kameraRegelSchaerfe)->toBe(1.0);
});

it('has no additional forbidden words at levels 1-3', function (int $level) {
    $profile = FuchsIntensitaet::forLevel($level);

    expect($profile->additionalForbidden)->toBeEmpty();
})->with([1, 2, 3]);

it('adds forbidden words at level 4', function () {
    $profile = FuchsIntensitaet::forLevel(4);

    expect($profile->additionalForbidden)
        ->toContain('Loesung')
        ->toContain('Zusammenarbeit')
        ->toContain('Angebot');
});

it('adds more forbidden words at level 5', function () {
    $profile = FuchsIntensitaet::forLevel(5);

    expect($profile->additionalForbidden)
        ->toContain('Erfolg')
        ->toContain('Zukunft')
        ->toContain('Qualitaet')
        ->toContain('Loesung');
});

it('throws for invalid levels', function (int $level) {
    FuchsIntensitaet::forLevel($level);
})->with([0, 6, -1])->throws(InvalidArgumentException::class);

it('has correct labels', function () {
    expect(FuchsIntensitaet::forLevel(1)->label)->toBe('Standard-KI')
        ->and(FuchsIntensitaet::forLevel(3)->label)->toBe('Strategie-Fuchs')
        ->and(FuchsIntensitaet::forLevel(5)->label)->toBe('Radikaler Fuchs');
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="FuchsIntensitaetTest"`
Expected: FAIL

**Step 3: Write implementation**

Create `app/Support/FuchsIntensitaet.php`:

```php
<?php

namespace App\Support;

use InvalidArgumentException;

class FuchsIntensitaet
{
    /**
     * @var array<int, array{label: string, nominalisierungs_dichte: float, kamera_regel_schaerfe: float, forced_nominalisierungen: array<int, string>, additional_forbidden: array<int, string>, prompt_directive: string}>
     */
    private const LEVELS = [
        1 => [
            'label' => 'Standard-KI',
            'nominalisierungs_dichte' => 0.1,
            'kamera_regel_schaerfe' => 0.3,
            'forced_nominalisierungen' => [],
            'additional_forbidden' => [],
            'prompt_directive' => 'Natuerliche Alltagssprache. A+B+C+D Schema einhalten. Keine besonderen Anforderungen an Wortwahl.',
        ],
        2 => [
            'label' => 'Aufmerksamer Fuchs',
            'nominalisierungs_dichte' => 0.3,
            'kamera_regel_schaerfe' => 0.5,
            'forced_nominalisierungen' => [],
            'additional_forbidden' => [],
            'prompt_directive' => 'Bewusster Einsatz von Abstraktions-Lift in Teil C. Vermeide konkrete Zahlen und Features. Beginne, abstrakte Werte-Begriffe einzusetzen.',
        ],
        3 => [
            'label' => 'Strategie-Fuchs',
            'nominalisierungs_dichte' => 0.5,
            'kamera_regel_schaerfe' => 0.6,
            'forced_nominalisierungen' => ['Souveraenitaet', 'Klarheit', 'Handlungsfaehigkeit'],
            'additional_forbidden' => [],
            'prompt_directive' => "Aktiver Einsatz von Erickson'schen Nominalisierungen (Souveraenitaet, Klarheit, Handlungsfaehigkeit). Anti-Akademik-Filter greift voll. Jeder C-Teil muss den Dritter-Person-Test bestehen.",
        ],
        4 => [
            'label' => 'Meister-Fuchs',
            'nominalisierungs_dichte' => 0.7,
            'kamera_regel_schaerfe' => 0.8,
            'forced_nominalisierungen' => ['Souveraenitaet', 'Klarheit', 'Handlungsfaehigkeit', 'Planungssicherheit', 'Werthaltigkeit'],
            'additional_forbidden' => ['Loesung', 'Angebot', 'Ergebnis', 'Vorteil', 'Nutzen', 'Massnahme', 'Zusammenarbeit'],
            'prompt_directive' => "Verschaerfter Wortwahl-Filter: Neben Berater-Sprech sind auch 'mittelgute' Woerter verboten (Loesung, Angebot, Ergebnis → ersetze durch Nominalisierungen). Erickson'sche Satzmuster in Teil B Pflicht. Nutze 'Schulterschluss' oder 'Interessens-Gleichlauf' statt 'Zusammenarbeit'.",
        ],
        5 => [
            'label' => 'Radikaler Fuchs',
            'nominalisierungs_dichte' => 0.9,
            'kamera_regel_schaerfe' => 1.0,
            'forced_nominalisierungen' => ['Souveraenitaet', 'Klarheit', 'Handlungsfaehigkeit', 'Planungssicherheit', 'Werthaltigkeit', 'Bestaendigkeit', 'Markt-Dominanz'],
            'additional_forbidden' => ['Loesung', 'Angebot', 'Ergebnis', 'Vorteil', 'Nutzen', 'Massnahme', 'Zusammenarbeit', 'Moeglichkeit', 'Verbesserung', 'Unterstuetzung', 'Betreuung', 'Leistung', 'Qualitaet', 'Erfolg', 'Zukunft'],
            'prompt_directive' => "Maximale psychologische Verdichtung. Fast jedes Substantiv wird zur Erickson'schen Nominalisierung. Teil C muss auf philosophischem Niveau unbestreitbar sein — PHILOSOPHISCHER ABSTRAKTIONS-CHECK: 'Koennte dieser Satz in einem Philosophie-Buch stehen?' Kamera-Regel extrem: NUR unerwartete, filmbare Bilder in Teil B. Verbot von JEDEM abstrakten Begriff in Teil B. Nutze 'Markt-Dominanz' statt 'Erfolg', 'Bestaendigkeit' statt 'Zukunft'.",
        ],
    ];

    public static function forLevel(int $level): IntensityProfile
    {
        if (! isset(self::LEVELS[$level])) {
            throw new InvalidArgumentException("Fuchs-Intensitaet Level {$level} existiert nicht. Erlaubt: 1-5.");
        }

        $data = self::LEVELS[$level];

        return new IntensityProfile(
            level: $level,
            label: $data['label'],
            nominalisierungsDichte: $data['nominalisierungs_dichte'],
            kameraRegelSchaerfe: $data['kamera_regel_schaerfe'],
            forcedNominalisierungen: $data['forced_nominalisierungen'],
            additionalForbidden: $data['additional_forbidden'],
            promptDirective: $data['prompt_directive'],
        );
    }

    /**
     * Gibt alle Level-Labels zurueck (fuer Wizard-UI).
     *
     * @return array<int, string>
     */
    public static function labels(): array
    {
        return array_map(fn (array $data) => $data['label'], self::LEVELS);
    }
}
```

**Step 4: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter="FuchsIntensitaetTest"`
Expected: PASS

**Step 5: Pint + Commit**

```bash
php.bat vendor/bin/pint --dirty --format agent
git add app/Support/FuchsIntensitaet.php tests/Unit/Support/FuchsIntensitaetTest.php
git commit -m "feat(E4): add FuchsIntensitaet support class with 5 intensity levels"
```

---

## Task 7: E4c — Migration + Script Model Update

**Files:**
- Create: `database/migrations/..._add_fuchs_intensity_to_scripts_table.php`
- Modify: `app/Models/Script.php`
- Modify: `database/factories/ScriptFactory.php`

**Step 1: Create migration**

Run: `php.bat artisan make:migration add_fuchs_intensity_to_scripts_table --table=scripts --no-interaction`

Edit the generated migration:

```php
public function up(): void
{
    Schema::table('scripts', function (Blueprint $table) {
        $table->unsignedTinyInteger('fuchs_intensity')->default(3)->after('sales_tone');
    });
}

public function down(): void
{
    Schema::table('scripts', function (Blueprint $table) {
        $table->dropColumn('fuchs_intensity');
    });
}
```

**Step 2: Update Script model**

In `app/Models/Script.php`, add `'fuchs_intensity'` to the `$fillable` array (after `'sales_tone'` on line 28):

```php
protected $fillable = [
    'user_id',
    'name',
    'speech_type',
    'formality',
    'customer_mood',
    'sales_tone',
    'fuchs_intensity',  // <-- NEW
    'industry_id',
    // ...
];
```

The `casts()` method does NOT need a cast — it's a plain integer.

**Step 3: Update ScriptFactory**

In `database/factories/ScriptFactory.php`, add after the `sales_tone` line (line 29):

```php
'fuchs_intensity' => 3,
```

**Step 4: Run migration**

Run: `php.bat artisan migrate`
Expected: Migrating and success

**Step 5: Run existing tests**

Run: `php.bat artisan test --compact --filter="ScriptTest"`
Run: `php.bat artisan test --compact --filter="CreateTest"`
Expected: PASS

**Step 6: Pint + Commit**

```bash
php.bat vendor/bin/pint --dirty --format agent
git add database/migrations/*add_fuchs_intensity* app/Models/Script.php database/factories/ScriptFactory.php
git commit -m "feat(E4): add fuchs_intensity column to scripts table"
```

---

## Task 8: E4d — StageAgent::intensityInstruction() + antiAkademikFilter Extension

**Files:**
- Modify: `app/Ai/Agents/StageAgent.php`
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Write the failing test**

Add to `tests/Feature/Ai/Stage01WarmUpAgentTest.php`:

```php
it('includes intensity instruction in prompt', function () {
    $script = Script::factory()->create(['fuchs_intensity' => 5]);
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('FUCHS-INTENSITAET')
        ->toContain('Radikaler Fuchs')
        ->toContain('Level 5/5');
});

it('extends anti-akademik filter at intensity 4', function () {
    $script = Script::factory()->create(['fuchs_intensity' => 4]);
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('Loesung')
        ->toContain('Zusammenarbeit');
});

it('does not extend anti-akademik filter at intensity 3', function () {
    $script = Script::factory()->create(['fuchs_intensity' => 3]);
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    // The base forbidden terms should be there
    expect($instructions)->toContain('optimieren');
    // But the Level 4+ terms should NOT appear in the ERWEITERTE section
    expect($instructions)->not->toContain('ERWEITERTE BLACKLIST');
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="includes intensity instruction"`
Expected: FAIL

**Step 3: Write intensityInstruction()**

Add to `app/Ai/Agents/StageAgent.php` after `moodAmplificationInstruction()`:

```php
/**
 * Fuchs-Intensitaet: Steuert die psychologische Verdichtung (Nominalisierungs-Dichte,
 * Wortwahl-Verschaerfung, Kamera-Regel-Schaerfe) basierend auf dem Level 1-5.
 */
protected function intensityInstruction(): string
{
    $level = $this->script->fuchs_intensity ?? 3;
    $profile = FuchsIntensitaet::forLevel($level);
    $nominalisierungen = implode(', ', $profile->forcedNominalisierungen);
    $kameraPercent = (int) ($profile->kameraRegelSchaerfe * 100);

    $instruction = <<<RULE
    ## FUCHS-INTENSITAET — Psychologische Verdichtung (Level {$level}/5: {$profile->label})

    ### VERDICHTUNGS-STUFE:
    {$profile->promptDirective}

    ### NOMINALISIERUNGS-PFLICHT:
    RULE;

    if ($profile->forcedNominalisierungen !== []) {
        $instruction .= "\n    Verwende BEVORZUGT diese Erickson'schen Nominalisierungen: {$nominalisierungen}.";
        $instruction .= "\n    Nominalisierungs-Dichte: Mindestens " . (int) ($profile->nominalisierungsDichte * 100) . '% der Substantive im C-Teil sollen abstrakte Werte-Begriffe sein.';
    }

    $instruction .= "\n\n    ### KAMERA-REGEL-SCHAERFE: {$kameraPercent}%";
    if ($profile->kameraRegelSchaerfe >= 0.8) {
        $instruction .= "\n    Teil B: NUR physisch greifbare, filmbare Bilder. Abstrakte Begriffe in Teil B sind VERBOTEN.";
    }

    return $instruction;
}
```

Add the import at the top of `StageAgent.php`:
```php
use App\Support\FuchsIntensitaet;
```

**Step 4: Extend antiAkademikFilterInstruction()**

Modify `antiAkademikFilterInstruction()` in `app/Ai/Agents/StageAgent.php` to accept an optional intensity level. Replace the existing method signature and add the extension logic at the end:

Change the method signature from:
```php
protected function antiAkademikFilterInstruction(): string
```
to:
```php
protected function antiAkademikFilterInstruction(?int $intensityLevel = null): string
```

At the end of the method (before the closing `RULE;`), add:

```php
        $intensityLevel ??= $this->script->fuchs_intensity ?? 3;

        if ($intensityLevel >= 4) {
            $profile = FuchsIntensitaet::forLevel($intensityLevel);
            if ($profile->additionalForbidden !== []) {
                $extraForbidden = implode(', ', $profile->additionalForbidden);
                $rule .= <<<EXTRA

        ### ERWEITERTE BLACKLIST (Fuchs-Intensitaet Level {$intensityLevel})
        Auf diesem Intensitaets-Level sind zusaetzlich VERBOTEN:
        {$extraForbidden}

        Ersetze diese Woerter durch Erickson'sche Nominalisierungen oder konkrete Fuchs-Sprache.
        EXTRA;
            }
        }

        return $rule;
```

Note: This requires refactoring the return from a heredoc to a variable. Change the method to build `$rule` as a string variable, then append and return.

**Step 5: Inject into Stage01WarmUpAgent::instructions()**

In `app/Ai/Agents/Stage01WarmUpAgent.php`, in `instructions()`, add the intensity instruction BEFORE the mood amplification (as per design: intensity at position 4, mood at position 5):

Find:
```php
        {$negativbeispiele}

        {$this->moodAmplificationInstruction()}
```

Replace with:
```php
        {$negativbeispiele}

        {$this->intensityInstruction()}

        {$this->moodAmplificationInstruction()}
```

Also update the `antiAkademikFilterInstruction()` call to pass the intensity level:

Find:
```php
        {$this->antiAkademikFilterInstruction()}
```

Replace with:
```php
        {$this->antiAkademikFilterInstruction($this->script->fuchs_intensity)}
```

**Step 6: Run tests**

Run: `php.bat artisan test --compact --filter="Stage01WarmUpAgentTest"`
Expected: PASS

**Step 7: Pint + Commit**

```bash
php.bat vendor/bin/pint --dirty --format agent
git add app/Ai/Agents/StageAgent.php app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat(E4): add intensityInstruction and extend anti-akademik filter"
```

---

## Task 9: E4e — Reasoning-Pflicht Erweiterung

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php`
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Write the failing test**

Add to `tests/Feature/Ai/Stage01WarmUpAgentTest.php`:

```php
it('includes warum-kette in reasoning instructions', function () {
    $script = Script::factory()->create();
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('WARUM-KETTE')
        ->toContain('belief_kern')
        ->toContain('gegenteil')
        ->toContain('naturgesetz_prinzip');
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="includes warum-kette"`
Expected: FAIL

**Step 3: Add Warum-Kette to reasoning section**

In `app/Ai/Agents/Stage01WarmUpAgent.php`, in the `instructions()` method, find the reasoning section (around line 117-127). Add point 7 after point 6:

Find the line containing:
```
        6. EBENEN-KALIBRIERUNG & GEFAELLE-CHECK:
```

After the full point 6 text (ending with the Kontrast-Beweis line), add:

```
        7. WARUM-KETTE pro Wirklichkeit:
           belief_kern: [Kern-Schmerz des Beliefs in 1-3 Woertern]
           gegenteil: [Das Gegenteil als Zustand, NICHT als Werbeversprechen]
           naturgesetz_prinzip: [Welches uebergeordnete Wirtschaftsprinzip macht das Gegenteil wahr?]
           → Die Kette ist dein psychologischer Kompass: Erst DENKEN (Kette), dann SCHREIBEN (A+B+C+D).
```

**Step 4: Run tests**

Run: `php.bat artisan test --compact --filter="Stage01WarmUpAgentTest"`
Expected: PASS

**Step 5: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat(E3): add Warum-Kette to reasoning instructions"
```

---

## Task 10: E3a — Fallback-Triade (Few-Shot Rewrite)

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php` (method `fallbackFewShots()`)
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Write the failing test**

Add to `tests/Feature/Ai/Stage01WarmUpAgentTest.php`:

```php
it('has hochkontrast fallback few-shots with warum-kette reasoning', function () {
    $script = Script::factory()->create();
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    // Force fallback by using a speech type with no DB examples
    $ref = new ReflectionMethod($agent, 'fallbackFewShots');
    $messages = $ref->invoke($agent);

    // Should have 3 user/assistant pairs = 6 messages
    expect($messages)->toHaveCount(6);

    // Each assistant message should have structured reasoning with warum-kette
    $assistantMessages = array_filter($messages, fn ($m) => $m->role === 'assistant');
    foreach ($assistantMessages as $msg) {
        $decoded = json_decode($msg->content, true);
        expect($decoded['reasoning'])
            ->toContain('belief_kern')
            ->toContain('gegenteil')
            ->toContain('naturgesetz_prinzip')
            ->toContain('MANGEL')
            ->toContain('BRUECKE');
    }
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="has hochkontrast fallback"`
Expected: FAIL

**Step 3: Rewrite fallbackFewShots()**

Replace the entire `fallbackFewShots()` method in `app/Ai/Agents/Stage01WarmUpAgent.php` with 3 branchenuebergreifende Hochkontrast-Szenarien (IT, Handwerk, Dienstleistung). Each scenario:
- Has a user message with full context (Branche, Beliefs per Layer, Reframe-Logik)
- Has an assistant message with structured `reasoning` containing the Warum-Kette pattern
- Has 3 `wirklichkeiten` (one per layer: environment, experience, values)
- Demonstrates filmbare Kamera-Regel in B-Teil
- Demonstrates Abstraktions-Lift in C-Teil with kausale Scharniere (weil/denn/da)
- Includes `dornen_vermieden` array

The method returns an array of 6 Messages (3 user + 3 assistant pairs).

**Important details:**
- IT/Cloud scenario: "Logfile mit IP-Adressen aus Fernost im Sekundentakt, Server-Luefter auf Hochtouren, rotes Blinken am Monitor"
- Handwerk scenario: "Plastikfolie im Wohnzimmer, Staubschicht auf dem Esstisch, Nachbar guckt ueber den Zaun"
- Dienstleistung scenario: "Dritter Termin, dieselbe PowerPoint-Folie, unbequeme Frage haengt im Raum"

See design doc section "E3: Few-Shot-Praezision" for the full detail of each scenario.

**Step 4: Run tests**

Run: `php.bat artisan test --compact --filter="Stage01WarmUpAgentTest"`
Expected: PASS

**Step 5: Pint + Commit**

```bash
php.bat vendor/bin/pint --dirty --format agent
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat(E3): replace fallback few-shots with Hochkontrast-Triade"
```

---

## Task 11: E3b — DB-Seeder Update

**Files:**
- Modify: `database/seeders/StageLibraryExampleSeeder.php`

**Step 1: Update the seeder**

Rewrite `StageLibraryExampleSeeder` with Hochkontrast-Szenarien:

- Replace all old generic examples
- Minimum 6 examples (2 per layer: environment, experience, values)
- Distribute across IT, Handwerk, Dienstleistung branches
- Every example has `psychological_layer` field
- Every example demonstrates filmbare B-Teil and Abstraktions-Lift C-Teil
- Level-5 examples demonstrate word-avoidance (Erfolg → Markt-Dominanz, Zukunft → Standfestigkeit)

**Step 2: Run the seeder**

Run: `php.bat artisan db:seed --class=StageLibraryExampleSeeder`
Expected: Success

**Step 3: Commit**

```bash
git add database/seeders/StageLibraryExampleSeeder.php
git commit -m "feat(E3): replace seeder with Hochkontrast few-shot examples"
```

---

## Task 12: Wizard-Integration

**Files:**
- Modify: `app/Livewire/Scripts/Create.php`
- Modify: `resources/views/livewire/scripts/create.blade.php`
- Modify: `tests/Feature/Livewire/Scripts/CreateTest.php`

**Step 1: Write the failing test**

Add to `tests/Feature/Livewire/Scripts/CreateTest.php`:

```php
it('stores fuchs_intensity', function () {
    // Follow pattern of existing salesTone/customerMood tests in this file
    // Create a script through the wizard with fuchs_intensity = 4
    // Assert the script was created with fuchs_intensity = 4
});

it('defaults fuchs_intensity to 3', function () {
    // Create a script without explicitly setting fuchs_intensity
    // Assert the script has fuchs_intensity = 3
});

it('validates fuchs_intensity is between 1 and 5', function () {
    // Try to submit with fuchs_intensity = 0 or 6
    // Assert validation error
});
```

**Step 2: Update Livewire component**

In `app/Livewire/Scripts/Create.php`:

Add property (around line 51, after `salesTone`):
```php
public int $fuchsIntensity = 3;
```

Add validation rule (in `generate()` method, after the salesTone rule):
```php
'fuchsIntensity' => ['required', 'integer', 'min:1', 'max:5'],
```

Add to script creation (after `sales_tone` in the create array):
```php
'fuchs_intensity' => $validated['fuchsIntensity'],
```

**Step 3: Update Blade view**

In `resources/views/livewire/scripts/create.blade.php`, after the SalesTone section (around line 160), add a new section for Fuchs-Intensitaet:

Use `@skill('fluxui-development')` and `@skill('livewire-development')` for the correct component syntax. Use a `<flux:radio.group>` or `<flux:select>` with the 5 levels and their labels from `FuchsIntensitaet::labels()`.

**Step 4: Run tests**

Run: `php.bat artisan test --compact --filter="CreateTest"`
Expected: PASS

**Step 5: Pint + Commit**

```bash
php.bat vendor/bin/pint --dirty --format agent
git add app/Livewire/Scripts/Create.php resources/views/livewire/scripts/create.blade.php tests/Feature/Livewire/Scripts/CreateTest.php
git commit -m "feat(E4): add fuchs_intensity to script wizard"
```

---

## Task 13: Kardinal-Tests

**Files:**
- Create: `tests/Feature/Ai/Stage01MoodIntensityTest.php`

**Step 1: Create the test file**

Run: `php.bat artisan make:test --pest Ai/Stage01MoodIntensityTest`

Write the 5 Kardinal-Tests. These test the prompt CONSTRUCTION (not AI output).

```php
<?php

use App\Ai\Agents\Stage01WarmUpAgent;
use App\Enums\CustomerMood;
use App\Enums\SalesTone;
use App\Models\Script;
use App\Support\FuchsIntensitaet;
use App\Support\FuchsVokabular;

// Test 1: Der genervte IT-Leiter
it('builds strict prompt for genervter IT-Leiter at intensity 5', function () {
    $script = Script::factory()->create([
        'customer_mood' => CustomerMood::Genervt,
        'fuchs_intensity' => 5,
    ]);
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    // Mood constraints
    expect($instructions)
        ->toContain('Maximale Satzlaenge: 8 Woerter')
        ->toContain('FEUERLOESCHER')
        ->toContain('Fuellwort-Toleranz: 0%');

    // Intensity constraints
    expect($instructions)
        ->toContain('Radikaler Fuchs')
        ->toContain('Level 5/5')
        ->toContain('Souveraenitaet');

    // Extended blacklist at level 5
    expect($instructions)
        ->toContain('ERWEITERTE BLACKLIST')
        ->toContain('Loesung')
        ->toContain('Erfolg')
        ->toContain('Zukunft');
});

// Test 2: Der ueberforderte Baecker
it('builds gentle prompt for ueberforderten Baecker at intensity 3', function () {
    $script = Script::factory()->create([
        'customer_mood' => CustomerMood::Ueberfordert,
        'fuchs_intensity' => 3,
    ]);
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    // Mood constraints
    expect($instructions)
        ->toContain('Maximale Satzlaenge: 10 Woerter')
        ->toContain('BERGFUEHRER')
        ->toContain('Fokus-Teil: A')
        ->toContain('Ist-Aussagen');

    // Intensity at level 3 - no extended blacklist
    expect($instructions)
        ->toContain('Strategie-Fuchs')
        ->not->toContain('ERWEITERTE BLACKLIST');
});

// Test 3: Die skeptische CFO
it('builds evidence-heavy prompt for skeptische CFO at intensity 4', function () {
    $script = Script::factory()->create([
        'customer_mood' => CustomerMood::Skeptisch,
        'fuchs_intensity' => 4,
    ]);
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    // Mood constraints
    expect($instructions)
        ->toContain('Maximale Satzlaenge: 12 Woerter')
        ->toContain('BEWEISFUEHRER')
        ->toContain('Fokus-Teil: C');

    // Intensity at level 4 - extended blacklist
    expect($instructions)
        ->toContain('Meister-Fuchs')
        ->toContain('ERWEITERTE BLACKLIST')
        ->toContain('Zusammenarbeit');
});

// Test 4: Dornen-Falle (Reject) — tests FuchsVokabular + ThornMap integration
it('includes base forbidden terms in prompt regardless of intensity', function () {
    $script = Script::factory()->create(['fuchs_intensity' => 1]);
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    // Base FuchsVokabular forbidden terms should always be present
    foreach (['optimieren', 'implementieren', 'Synergie', 'Expertise'] as $term) {
        expect($instructions)->toContain($term);
    }
});

// Test 5: Ebenen-Bruch — tests EbenenResonanz integration
it('includes ebenen-kalibrierung with forbidden words per layer', function () {
    $script = Script::factory()->create();
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    // Environment layer must forbid warm words
    expect($instructions)
        ->toContain('EBENEN-KALIBRIERUNG')
        ->toContain('Herzblut')      // forbidden on environment layer
        ->toContain('Verbundenheit')  // forbidden on environment layer
        ->toContain('KONTRAST-PFLICHT');
});
```

**Step 2: Run tests**

Run: `php.bat artisan test --compact --filter="Stage01MoodIntensityTest"`
Expected: All 5 PASS

**Step 3: Commit**

```bash
git add tests/Feature/Ai/Stage01MoodIntensityTest.php
git commit -m "test(E): add 5 Kardinal-Tests for mood and intensity integration"
```

---

## Task 14: Final Verification

**Step 1: Run Pint on all dirty files**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 2: Run full test suite**

Run: `php.bat artisan test --compact`
Expected: All tests PASS

**Step 3: Final commit if Pint made changes**

```bash
git add -A
git commit -m "chore: format code for Paket E"
```
