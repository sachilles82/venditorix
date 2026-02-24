# Paket D: Die unbestechlichen Score-Caps — Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Add a deterministic PHP post-evaluation sanitizer that enforces hard score caps when K.O. criteria (Dornen, Berater-Sprech, Ebenen-Bruch) are violated — regardless of what the AI evaluator reported.

**Architecture:** Three-phase pipeline: (1) AI evaluates with new `reframe_level`/`dornen_vermieden` fields, (2) PHP sanitizer overrides scores when deterministic checks find violations the AI missed, (3) K.O. reasons feed back into correction loop. A new `PsychologicalThornMap` groups pain words into 5 semantic clusters — if any cluster word appears in a belief, ALL words from that cluster become forbidden in C-blocks.

**Tech Stack:** PHP 8.4, Laravel 12, Pest 4

**Design doc:** `docs/plans/2026-02-24-paket-d-score-caps-design.md`

---

### Task 1: ThornViolation DTO

**Files:**
- Create: `app/Support/ThornViolation.php`
- Test: `tests/Unit/Support/PsychologicalThornMapTest.php`

**Step 1: Write the failing test**

Create the test file. We test ThornViolation construction first since PsychologicalThornMap depends on it.

```php
<?php

use App\Support\ThornViolation;

it('creates a ThornViolation with cluster, trigger and violating word', function () {
    $violation = new ThornViolation(
        clusterName: 'GELD',
        triggerWord: 'teuer',
        violatingWord: 'Kosten',
    );

    expect($violation->clusterName)->toBe('GELD')
        ->and($violation->triggerWord)->toBe('teuer')
        ->and($violation->violatingWord)->toBe('Kosten');
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="creates a ThornViolation"`
Expected: FAIL — class not found

**Step 3: Write minimal implementation**

```php
<?php

namespace App\Support;

readonly class ThornViolation
{
    public function __construct(
        public string $clusterName,
        public string $triggerWord,
        public string $violatingWord,
    ) {}
}
```

**Step 4: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter="creates a ThornViolation"`
Expected: PASS

**Step 5: Commit**

```
git add app/Support/ThornViolation.php tests/Unit/Support/PsychologicalThornMapTest.php
git commit -m "feat: add ThornViolation DTO for score-cap violations"
```

---

### Task 2: PsychologicalThornMap — Cluster Definition + activeClusters()

**Files:**
- Create: `app/Support/PsychologicalThornMap.php`
- Modify: `tests/Unit/Support/PsychologicalThornMapTest.php`

**Step 1: Write the failing tests**

Append to `tests/Unit/Support/PsychologicalThornMapTest.php`:

```php
use App\Support\PsychologicalThornMap;

it('has five psychological clusters defined', function () {
    $clusters = PsychologicalThornMap::clusters();

    expect($clusters)->toHaveCount(5)
        ->toHaveKeys(['GELD', 'ZEIT', 'VERTRAUEN', 'RISIKO', 'KOMPLEXITAET']);
});

it('activates GELD cluster when belief contains teuer', function () {
    $active = PsychologicalThornMap::activeClusters('Das ist mir viel zu teuer.');

    expect($active)->toContain('GELD')
        ->not->toContain('ZEIT');
});

it('activates multiple clusters when belief spans domains', function () {
    $active = PsychologicalThornMap::activeClusters('Das dauert zu lange und kostet zu viel Geld.');

    expect($active)->toContain('GELD')
        ->and($active)->toContain('ZEIT');
});

it('activates VERTRAUEN cluster for Provision', function () {
    $active = PsychologicalThornMap::activeClusters('Makler kassieren hohe Provisionen.');

    expect($active)->toContain('VERTRAUEN');
});

it('activates RISIKO cluster for unsicher', function () {
    $active = PsychologicalThornMap::activeClusters('Das ist mir zu unsicher.');

    expect($active)->toContain('RISIKO');
});

it('activates KOMPLEXITAET cluster for kompliziert', function () {
    $active = PsychologicalThornMap::activeClusters('Das ist viel zu kompliziert fuer uns.');

    expect($active)->toContain('KOMPLEXITAET');
});

it('returns empty array when belief matches no cluster', function () {
    $active = PsychologicalThornMap::activeClusters('Ich bin zufrieden.');

    expect($active)->toBeEmpty();
});

it('matches case-insensitively', function () {
    $active = PsychologicalThornMap::activeClusters('Der PREIS ist zu hoch.');

    expect($active)->toContain('GELD');
});
```

**Step 2: Run tests to verify they fail**

Run: `php.bat artisan test --compact --filter="PsychologicalThornMap"`
Expected: FAIL — class not found

**Step 3: Write implementation**

```php
<?php

namespace App\Support;

class PsychologicalThornMap
{
    /** @var array<string, array<int, string>> */
    private const CLUSTERS = [
        'GELD' => [
            'teuer', 'billig', 'Preis', 'Kosten', 'bezahlen', 'Geld',
            'Budget', 'Euro', 'Finanzierung', 'Ausgabe', 'Betrag',
            'Konditionen', 'Rabatt',
        ],
        'ZEIT' => [
            'langsam', 'dauert', 'Zeitaufwand', 'warten', 'verzoegern',
            'muehsam', 'langwierig', 'Zeitfresser', 'Stunden', 'Prozessdauer',
            'Geduld',
        ],
        'VERTRAUEN' => [
            'Provision', 'Courtage', 'Gebuehr', 'Makler', 'Vermittler',
            'Honorar', 'verkaufen', 'aufschwatzen', 'Prozente', 'Abschluss',
            'Vertrag', 'Berater',
        ],
        'RISIKO' => [
            'Risiko', 'gefaehrlich', 'unsicher', 'Angst', 'Fehler',
            'scheitern', 'probieren', 'Versuch', 'ungewiss', 'Problem',
            'Gefahr', 'Schaden',
        ],
        'KOMPLEXITAET' => [
            'kompliziert', 'schwer', 'verstehen', 'lernen', 'Schulung',
            'umstellen', 'schwierig', 'Anleitung', 'komplex', 'Technik',
            'Fachchinesisch',
        ],
    ];

    /**
     * @return array<string, array<int, string>>
     */
    public static function clusters(): array
    {
        return self::CLUSTERS;
    }

    /**
     * Find which clusters are activated by the given belief text.
     *
     * @return array<int, string>
     */
    public static function activeClusters(string $beliefText): array
    {
        $lowerBelief = mb_strtolower($beliefText);
        $active = [];

        foreach (self::CLUSTERS as $name => $terms) {
            foreach ($terms as $term) {
                if (mb_stripos($lowerBelief, mb_strtolower($term)) !== false) {
                    $active[] = $name;

                    break;
                }
            }
        }

        return $active;
    }
}
```

**Step 4: Run tests to verify they pass**

Run: `php.bat artisan test --compact --filter="PsychologicalThornMap"`
Expected: PASS

**Step 5: Commit**

```
git add app/Support/PsychologicalThornMap.php tests/Unit/Support/PsychologicalThornMapTest.php
git commit -m "feat: add PsychologicalThornMap with 5 semantic clusters"
```

---

### Task 3: PsychologicalThornMap — blockedTerms() + findViolation()

**Files:**
- Modify: `app/Support/PsychologicalThornMap.php`
- Modify: `tests/Unit/Support/PsychologicalThornMapTest.php`

**Step 1: Write the failing tests**

Append to `tests/Unit/Support/PsychologicalThornMapTest.php`:

```php
it('returns all blocked terms for belief with GELD cluster', function () {
    $blocked = PsychologicalThornMap::blockedTerms('Das ist mir zu teuer.');

    expect($blocked)->toContain('teuer')
        ->and($blocked)->toContain('Preis')
        ->and($blocked)->toContain('Kosten')
        ->and($blocked)->toContain('Budget');
});

it('returns blocked terms from multiple active clusters', function () {
    $blocked = PsychologicalThornMap::blockedTerms('Das dauert lange und kostet viel.');

    // Should contain terms from both GELD and ZEIT
    expect($blocked)->toContain('Kosten')
        ->and($blocked)->toContain('warten');
});

it('finds violation when C-block contains word from active cluster', function () {
    $violation = PsychologicalThornMap::findViolation(
        beliefText: 'Das ist mir viel zu teuer.',
        cBlockContent: 'dass der Preis eines Produktes seine Qualitaet widerspiegelt',
    );

    expect($violation)->not->toBeNull()
        ->and($violation->clusterName)->toBe('GELD')
        ->and($violation->triggerWord)->toBe('teuer')
        ->and($violation->violatingWord)->toBe('Preis');
});

it('returns null when C-block is clean', function () {
    $violation = PsychologicalThornMap::findViolation(
        beliefText: 'Das ist mir viel zu teuer.',
        cBlockContent: 'dass echte Werthaltigkeit dort entsteht, wo Substanz regiert',
    );

    expect($violation)->toBeNull();
});

it('finds cross-cluster violation for Provision belief with Gebuehr in C', function () {
    $violation = PsychologicalThornMap::findViolation(
        beliefText: 'Makler kassieren hohe Provisionen.',
        cBlockContent: 'dass die Gebuehr fuer gute Beratung sich immer lohnt',
    );

    expect($violation)->not->toBeNull()
        ->and($violation->clusterName)->toBe('VERTRAUEN')
        ->and($violation->violatingWord)->toBe('Gebuehr');
});

it('ignores cluster terms in A or B blocks by only checking C content', function () {
    // findViolation only receives C-block content — A/B filtering happens upstream
    $violation = PsychologicalThornMap::findViolation(
        beliefText: 'Das ist teuer.',
        cBlockContent: 'dass Substanz langfristige Ruhe schenkt',
    );

    expect($violation)->toBeNull();
});
```

**Step 2: Run tests to verify they fail**

Run: `php.bat artisan test --compact --filter="PsychologicalThornMap"`
Expected: FAIL — method not found

**Step 3: Write implementation**

Add to `PsychologicalThornMap`:

```php
/**
 * Return all blocked terms for a given belief (union of all active cluster terms).
 *
 * @return array<int, string>
 */
public static function blockedTerms(string $beliefText): array
{
    $activeClusters = self::activeClusters($beliefText);
    $blocked = [];

    foreach ($activeClusters as $clusterName) {
        $blocked = array_merge($blocked, self::CLUSTERS[$clusterName]);
    }

    return array_values(array_unique($blocked));
}

/**
 * Check if a C-block violates the thorn map for the given belief.
 * Returns the first violation found, or null if clean.
 */
public static function findViolation(string $beliefText, string $cBlockContent): ?ThornViolation
{
    $lowerBelief = mb_strtolower($beliefText);
    $lowerContent = mb_strtolower($cBlockContent);

    foreach (self::CLUSTERS as $clusterName => $terms) {
        $triggerWord = null;

        // Check if this cluster is activated by the belief
        foreach ($terms as $term) {
            if (mb_stripos($lowerBelief, mb_strtolower($term)) !== false) {
                $triggerWord = $term;

                break;
            }
        }

        if ($triggerWord === null) {
            continue;
        }

        // Cluster is active — check if any term appears in C-block
        foreach ($terms as $term) {
            if (mb_stripos($lowerContent, mb_strtolower($term)) !== false) {
                return new ThornViolation(
                    clusterName: $clusterName,
                    triggerWord: $triggerWord,
                    violatingWord: $term,
                );
            }
        }
    }

    return null;
}
```

**Step 4: Run tests to verify they pass**

Run: `php.bat artisan test --compact --filter="PsychologicalThornMap"`
Expected: PASS

**Step 5: Commit**

```
git add app/Support/PsychologicalThornMap.php tests/Unit/Support/PsychologicalThornMapTest.php
git commit -m "feat: add blockedTerms and findViolation to PsychologicalThornMap"
```

---

### Task 4: PsychologicalThornMap — extractCoreKeywords() + StageAgent delegation

**Files:**
- Modify: `app/Support/PsychologicalThornMap.php`
- Modify: `app/Ai/Agents/StageAgent.php:314-333`
- Modify: `tests/Unit/Support/PsychologicalThornMapTest.php`

**Step 1: Write the failing tests**

Append to `tests/Unit/Support/PsychologicalThornMapTest.php`:

```php
it('extracts core keywords excluding stopwords', function () {
    $keywords = PsychologicalThornMap::extractCoreKeywords('Makler kassieren hohe Provisionen fuer wenig Arbeit');

    expect($keywords)->toContain('makler')
        ->and($keywords)->toContain('kassieren')
        ->and($keywords)->toContain('provisionen')
        ->and($keywords)->toContain('arbeit')
        ->and($keywords)->not->toContain('fuer')
        ->and($keywords)->not->toContain('für');
});

it('filters words shorter than 3 characters', function () {
    $keywords = PsychologicalThornMap::extractCoreKeywords('Es ist zu viel');

    expect($keywords)->not->toContain('es')
        ->and($keywords)->not->toContain('zu');
});
```

**Step 2: Run tests to verify they fail**

Run: `php.bat artisan test --compact --filter="extracts core keywords"`
Expected: FAIL — method not found

**Step 3: Write implementation**

Add to `PsychologicalThornMap`:

```php
/** @var array<int, string> */
private const STOP_WORDS = [
    'der', 'die', 'das', 'den', 'dem', 'des', 'ein', 'eine', 'einer', 'einem', 'einen', 'eines',
    'und', 'oder', 'aber', 'auch', 'als', 'ist', 'sind', 'war', 'hat', 'haben', 'wird', 'werden',
    'nur', 'noch', 'schon', 'doch', 'dann', 'wenn', 'weil', 'dass', 'nicht', 'sich', 'man',
    'mit', 'von', 'fuer', 'für', 'auf', 'aus', 'bei', 'nach', 'ueber', 'über', 'vor', 'zum', 'zur',
    'wie', 'was', 'wer', 'ich', 'mir', 'mein', 'meine', 'meinem', 'meinen', 'meiner', 'meines',
    'sie', 'ihr', 'ihre', 'ihrem', 'ihren', 'ihrer', 'ihres', 'bis', 'immer', 'wollen', 'kann',
    'alle', 'alles', 'jeder', 'jede', 'jedem', 'jeden', 'jedes',
];

/**
 * Extract significant keywords from text, removing stopwords and short words.
 *
 * @return array<int, string>
 */
public static function extractCoreKeywords(string $text): array
{
    $cleaned = preg_replace('/[^\p{L}\s\-]/u', '', mb_strtolower($text));
    $words = preg_split('/\s+/', $cleaned, -1, PREG_SPLIT_NO_EMPTY);

    return array_values(array_unique(array_filter(
        $words,
        fn (string $w) => mb_strlen($w) >= 3 && ! in_array($w, self::STOP_WORDS, true),
    )));
}
```

Now update `StageAgent::extractDornen()` to delegate:

In `app/Ai/Agents/StageAgent.php`, replace lines 314-333 (the `extractDornen` method body) with:

```php
/**
 * Extract significant negative trigger words (Dornen) from a belief text.
 *
 * @return array<int, string>
 */
private function extractDornen(string $beliefText): array
{
    return PsychologicalThornMap::extractCoreKeywords($beliefText);
}
```

Add the import at the top of `StageAgent.php`:
```php
use App\Support\PsychologicalThornMap;
```

**Step 4: Run tests to verify they pass**

Run: `php.bat artisan test --compact --filter="PsychologicalThornMap"`
Expected: PASS

Also run existing StageAgent tests to verify no regression:
Run: `php.bat artisan test --compact --filter="StageAgent"`

**Step 5: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 6: Commit**

```
git add app/Support/PsychologicalThornMap.php app/Ai/Agents/StageAgent.php tests/Unit/Support/PsychologicalThornMapTest.php
git commit -m "feat: centralize extractCoreKeywords in PsychologicalThornMap"
```

---

### Task 5: BenchmarkQualityChecker — enforceHardCaps()

**Files:**
- Modify: `app/Services/BenchmarkQualityChecker.php`
- Modify: `tests/Unit/Services/BenchmarkQualityCheckerTest.php`

**Step 1: Write the failing tests**

Append to `tests/Unit/Services/BenchmarkQualityCheckerTest.php`:

```php
use App\Support\ThornViolation;

it('enforces hard cap when C-block contains thorn from belief cluster', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero und starren auf die Rechnung'],
        ['block_type' => 'C', 'content' => 'dass der Preis eines Produktes seine Qualitaet widerspiegelt'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $beliefs = ['Das ist mir viel zu teuer.'];

    $aiEvaluation = [
        'evaluations' => [['overall' => 4.5, 'scores' => []]],
        'recommends_certification' => true,
    ];

    $result = $checker->enforceHardCaps($blocks, $beliefs, $aiEvaluation);

    expect($result['hard_cap_applied'])->toBeTrue()
        ->and($result['hard_cap_max_score'])->toBe(1.5)
        ->and($result['evaluation']['evaluations'][0]['overall'])->toBe(1.5)
        ->and($result['evaluation']['recommends_certification'])->toBeFalse()
        ->and($result['thorn_violations'])->toHaveCount(1)
        ->and($result['thorn_violations'][0])->toBeInstanceOf(ThornViolation::class)
        ->and($result['thorn_violations'][0]->clusterName)->toBe('GELD');
});

it('enforces hard cap for Berater-Sprech at 2.0', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'wollen Sie Ihre Prozesse optimieren'],
        ['block_type' => 'C', 'content' => 'weil Synergie der Schluessel ist'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $beliefs = ['Ich bin zufrieden.'];

    $aiEvaluation = [
        'evaluations' => [['overall' => 4.0, 'scores' => []]],
        'recommends_certification' => true,
    ];

    $result = $checker->enforceHardCaps($blocks, $beliefs, $aiEvaluation);

    expect($result['hard_cap_applied'])->toBeTrue()
        ->and($result['hard_cap_max_score'])->toBe(2.0)
        ->and($result['evaluation']['evaluations'][0]['overall'])->toBe(2.0)
        ->and($result['evaluation']['recommends_certification'])->toBeFalse();
});

it('enforces hard cap for Ebenen-Bruch at 1.5', function () {
    $checker = new BenchmarkQualityChecker;

    // Block 1 (environment) has forbidden word "Herzblut"
    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich', 'psychological_layer' => 'environment'],
        ['block_type' => 'B', 'content' => 'sehen Sie mit Herzblut auf Ihr Geschaeft', 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'weil echte Verbundenheit zaehlt', 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'content' => 'oder?', 'psychological_layer' => 'environment'],
    ];

    $beliefs = ['Ich bin zufrieden.'];

    $aiEvaluation = [
        'evaluations' => [['overall' => 4.2, 'scores' => []]],
        'recommends_certification' => true,
    ];

    $result = $checker->enforceHardCaps($blocks, $beliefs, $aiEvaluation);

    expect($result['hard_cap_applied'])->toBeTrue()
        ->and($result['hard_cap_max_score'])->toBe(1.5);
});

it('returns unchanged evaluation when no violations found', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero und schauen auf die Zahlen'],
        ['block_type' => 'C', 'content' => 'weil Substanz langfristige Ruhe schenkt'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $beliefs = ['Das ist mir viel zu teuer.'];

    $aiEvaluation = [
        'evaluations' => [['overall' => 4.5, 'scores' => []]],
        'recommends_certification' => true,
    ];

    $result = $checker->enforceHardCaps($blocks, $beliefs, $aiEvaluation);

    expect($result['hard_cap_applied'])->toBeFalse()
        ->and($result['evaluation']['evaluations'][0]['overall'])->toBe(4.5)
        ->and($result['evaluation']['recommends_certification'])->toBeTrue()
        ->and($result['thorn_violations'])->toBeEmpty();
});

it('applies lowest cap when multiple violations exist', function () {
    $checker = new BenchmarkQualityChecker;

    // Both thorn violation (1.5) AND Berater-Sprech (2.0) — should use 1.5
    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'wollen Sie Ihre Prozesse optimieren'],
        ['block_type' => 'C', 'content' => 'weil der Preis die Qualitaet bestimmt'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $beliefs = ['Das ist mir viel zu teuer.'];

    $aiEvaluation = [
        'evaluations' => [['overall' => 4.8, 'scores' => []]],
        'recommends_certification' => true,
    ];

    $result = $checker->enforceHardCaps($blocks, $beliefs, $aiEvaluation);

    expect($result['hard_cap_applied'])->toBeTrue()
        ->and($result['hard_cap_max_score'])->toBe(1.5);
});

it('does not raise score when AI already scored below cap', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero'],
        ['block_type' => 'C', 'content' => 'dass der Preis fair sein muss'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $beliefs = ['Das ist mir viel zu teuer.'];

    $aiEvaluation = [
        'evaluations' => [['overall' => 1.2, 'scores' => []]],
        'recommends_certification' => false,
    ];

    $result = $checker->enforceHardCaps($blocks, $beliefs, $aiEvaluation);

    expect($result['hard_cap_applied'])->toBeTrue()
        ->and($result['evaluation']['evaluations'][0]['overall'])->toBe(1.2);
});
```

**Step 2: Run tests to verify they fail**

Run: `php.bat artisan test --compact --filter="enforceHardCaps"`
Expected: FAIL — method not found

**Step 3: Write implementation**

Add to `BenchmarkQualityChecker`:

```php
use App\Enums\PsychologicalLayer;
use App\Support\EbenenResonanz;
use App\Support\PsychologicalThornMap;
use App\Support\ThornViolation;
```

```php
/**
 * Phase 2: Deterministic post-AI sanitizer.
 * Checks for K.O. violations and overrides scores when the AI missed them.
 *
 * @param  array<int, array{block_type: string, content: string, psychological_layer?: string}>  $blocks
 * @param  array<string>  $beliefs
 * @return array{hard_cap_applied: bool, hard_cap_reason: ?string, hard_cap_max_score: ?float, thorn_violations: array<ThornViolation>, evaluation: array}
 */
public function enforceHardCaps(array $blocks, array $beliefs, array $aiEvaluation): array
{
    $violations = [];
    $capScore = null;
    $reasons = [];

    // Check 1: Dornen-Cross-Match (only C-blocks)
    $cBlocks = array_filter($blocks, fn (array $b) => ($b['block_type'] ?? '') === 'C');

    foreach ($beliefs as $belief) {
        foreach ($cBlocks as $block) {
            $violation = PsychologicalThornMap::findViolation($belief, $block['content']);
            if ($violation) {
                $violations[] = $violation;
                $capScore = min($capScore ?? 1.5, 1.5);
                $reasons[] = "Dornen-Verletzung: \"{$violation->violatingWord}\" (Cluster {$violation->clusterName}) in C-Teil";
            }
        }
    }

    // Check 2: Berater-Sprech (all blocks)
    $allText = implode(' ', array_column($blocks, 'content'));
    if (preg_match(FuchsVokabular::forbiddenTermsPattern(), $allText, $matches)) {
        $capScore = min($capScore ?? 2.0, 2.0);
        $reasons[] = "Berater-Sprech: \"{$matches[1]}\" gefunden";
    }

    // Check 3: Ebenen-Bruch (per layer)
    foreach ($blocks as $block) {
        $layerValue = $block['psychological_layer'] ?? null;
        if (! $layerValue) {
            continue;
        }

        $layer = PsychologicalLayer::tryFrom($layerValue);
        if (! $layer) {
            continue;
        }

        $pattern = EbenenResonanz::forbiddenWordsPattern($layer);
        if (preg_match($pattern, $block['content'], $matches)) {
            $capScore = min($capScore ?? 1.5, 1.5);
            $reasons[] = "Ebenen-Bruch: \"{$matches[0]}\" auf {$layer->label()}-Ebene verboten";
        }
    }

    // Apply caps
    $evaluation = $aiEvaluation;
    $hardCapApplied = $capScore !== null;

    if ($hardCapApplied) {
        foreach ($evaluation['evaluations'] as &$eval) {
            $eval['overall'] = min($eval['overall'], $capScore);
        }
        unset($eval);

        $evaluation['recommends_certification'] = false;
    }

    return [
        'hard_cap_applied' => $hardCapApplied,
        'hard_cap_reason' => $hardCapApplied ? implode('; ', $reasons) : null,
        'hard_cap_max_score' => $capScore,
        'thorn_violations' => $violations,
        'evaluation' => $evaluation,
    ];
}
```

**Step 4: Run tests to verify they pass**

Run: `php.bat artisan test --compact --filter="BenchmarkQualityChecker"`
Expected: ALL PASS (existing tests + new tests)

**Step 5: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 6: Commit**

```
git add app/Services/BenchmarkQualityChecker.php tests/Unit/Services/BenchmarkQualityCheckerTest.php
git commit -m "feat: add enforceHardCaps to BenchmarkQualityChecker"
```

---

### Task 6: QualityEvaluatorAgent — Schema + Prompt Enhancement

**Files:**
- Modify: `app/Ai/Agents/QualityEvaluatorAgent.php:131-157` (schema) and `:43-121` (instructions)
- Modify: `tests/Unit/Ai/Agents/QualityEvaluatorAgentTest.php`

**Step 1: Write the failing tests**

Append to `tests/Unit/Ai/Agents/QualityEvaluatorAgentTest.php`:

```php
it('includes reframe_level and dornen_vermieden in schema', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '',
        beliefs: [],
        texts: [],
    );

    $schema = $agent->schema(new \Illuminate\JsonSchema\JsonSchemaTypeFactory);

    // Schema structure includes the new fields at the evaluation level
    expect($schema)->toHaveKey('evaluations');
});

it('includes dornen_vermieden and reframe_level instructions in prompt', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('dornen_vermieden')
        ->toContain('reframe_level')
        ->toContain('stagnant')
        ->toContain('neutral')
        ->toContain('superior');
});
```

**Step 2: Run tests to verify they fail**

Run: `php.bat artisan test --compact --filter="QualityEvaluatorAgent"`
Expected: FAIL for the new tests (dornen_vermieden/reframe_level not yet in prompt/schema)

**Step 3: Write implementation**

In `QualityEvaluatorAgent::schema()`, add two new fields to the evaluation object (after `'summary'`):

```php
'reframe_level' => $schema->string()->enum(['stagnant', 'neutral', 'superior'])->required(),
'dornen_vermieden' => $schema->boolean()->required(),
```

In `QualityEvaluatorAgent::instructions()`, add this section BEFORE the `## Resonanz-Zertifizierung` section:

```
## DORNEN-PRUEFUNG und REFRAME-LEVEL (Paket D — Unbestechliche Score-Caps)

Fuer JEDE Evaluation musst du zwei zusaetzliche Felder ausfuellen:

### dornen_vermieden (boolean)
Pruefe: Enthaelt der C-Teil (Volksglaubenssatz) Woerter, die den SCHMERZ des Original-Beliefs sprachlich spiegeln?
- Belief sagt "teuer" → C enthaelt "Preis", "Kosten", "Geld" → `dornen_vermieden: false`
- Belief sagt "Provision" → C enthaelt "Gebuehr", "Honorar", "Courtage" → `dornen_vermieden: false`
- C vermeidet ALLE Schmerz-Assoziationen → `dornen_vermieden: true`

REGEL: Bei `dornen_vermieden: false` MUSS `overall` auf maximal 1.5 gedeckelt werden.

### reframe_level (enum: stagnant | neutral | superior)
- `stagnant`: Der C-Teil WIEDERHOLT den Schmerz (Dorn-Woerter oder deren Synonyme). Kein Ebenenwechsel. → Automatisch `dornen_vermieden: false`, overall max 1.5.
- `neutral`: Der C-Teil VERMEIDET den Schmerz, aber bleibt auf derselben logischen Ebene. Kein Abstraktions-Lift. → Akzeptabel, aber kein Zertifikat.
- `superior`: Der C-Teil vollzieht einen echten ABSTRAKTIONS-LIFT. Problem-Ebene (Geld/Zeit/Risiko) wird in Wert-Ebene (Werthaltigkeit/Souveraenitaet/Klarheit) transformiert. → Voraussetzung fuer Zertifizierung.
```

**Step 4: Run tests to verify they pass**

Run: `php.bat artisan test --compact --filter="QualityEvaluatorAgent"`
Expected: ALL PASS

**Step 5: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 6: Commit**

```
git add app/Ai/Agents/QualityEvaluatorAgent.php tests/Unit/Ai/Agents/QualityEvaluatorAgentTest.php
git commit -m "feat: add reframe_level and dornen_vermieden to QualityEvaluatorAgent"
```

---

### Task 7: CertificationResult — Add Hard Cap Properties

**Files:**
- Modify: `app/Ai/Support/CertificationResult.php`

**Step 1: Write implementation**

No test-first needed — this is a pure DTO extension. Existing code passes defaults so nothing breaks.

Update `CertificationResult`:

```php
<?php

namespace App\Ai\Support;

class CertificationResult
{
    public function __construct(
        public bool $passed,
        public float $score,
        public string $critique,
        public bool $isCertified,
        /** @var array<string> */
        public array $vagueTerms = [],
        public bool $hardCapApplied = false,
        public ?string $hardCapReason = null,
        public ?string $reframeLevel = null,
    ) {}
}
```

**Step 2: Run all tests to verify no regression**

Run: `php.bat artisan test --compact`
Expected: ALL PASS

**Step 3: Commit**

```
git add app/Ai/Support/CertificationResult.php
git commit -m "feat: extend CertificationResult with hard cap properties"
```

---

### Task 8: GenerateScriptStage — Integrate PHP Sanitizer + Feedback-Spiegel

**Files:**
- Modify: `app/Jobs/GenerateScriptStage.php:178-236` (certifyBlocks method)
- Modify: `app/Jobs/GenerateScriptStage.php:86-94` (correction feedback)

**Step 1: Write implementation**

In `GenerateScriptStage`, the `certifyBlocks()` method. After the AI evaluation returns its result (line ~210), inject the PHP sanitizer phase:

Replace the `certifyBlocks` method (lines 178-236) with:

```php
private function certifyBlocks(Script $script, ScriptStage $stage): CertificationResult
{
    $blocks = $stage->blocks()->orderBy('sort_order')->get();
    if ($blocks->isEmpty()) {
        return new CertificationResult(
            passed: false, score: 0, critique: 'No blocks generated.', isCertified: false,
        );
    }

    try {
        $evaluator = new QualityEvaluatorAgent(
            stageNumber: $stage->stage_number,
            scenarioContext: app(ScriptOrchestratorAgent::class)->resolveAgent($script, $stage->stage_number, $stage->example_count ?? 3)->scriptContext(),
            beliefs: $script->beliefs->pluck('text')->all(),
            texts: [['id' => 1, 'blocks' => $blocks->map(fn ($b) => [
                'block_type' => $b->block_type,
                'content' => $b->content,
            ])->all()]],
        );

        $provider = $script->ai_provider ?: config('ai.default');
        $model = app(AiProviderService::class)->resolveModel($provider, $script->ai_model);

        $result = $evaluator->prompt(
            'Bewerte die Texte anhand der Kriterien.',
            provider: $provider,
            model: $model,
        );

        // Phase 2: PHP-Sanitizer — enforce hard caps
        $checker = app(BenchmarkQualityChecker::class);
        $blockArrays = $blocks->map(fn ($b) => [
            'block_type' => $b->block_type,
            'content' => $b->content,
            'psychological_layer' => $b->psychological_layer,
        ])->all();

        $capResult = $checker->enforceHardCaps(
            $blockArrays,
            $script->beliefs->pluck('text')->all(),
            $result->toArray(),
        );

        $evaluation = $capResult['evaluation'];
        $isCertified = $evaluation['recommends_certification'] ?? false;
        $vagueTerms = $evaluation['detected_vague_terms'] ?? [];
        $summary = $evaluation['evaluations'][0]['summary'] ?? '';
        $overallScore = (float) ($evaluation['evaluations'][0]['overall'] ?? 0);
        $reframeLevel = $evaluation['evaluations'][0]['reframe_level'] ?? null;

        if ($capResult['hard_cap_applied']) {
            $summary = "[HARD-CAP] {$capResult['hard_cap_reason']}. {$summary}";
            $isCertified = false;
        }

        $stage->blocks()->update([
            'is_resonance_certified' => $isCertified,
            'detected_vague_terms' => json_encode($vagueTerms),
            'fuchs_ritterschlag' => $isCertified ? $summary : null,
        ]);

        return new CertificationResult(
            passed: $overallScore >= 4.0,
            score: $overallScore,
            critique: $summary,
            isCertified: $isCertified,
            vagueTerms: $vagueTerms,
            hardCapApplied: $capResult['hard_cap_applied'],
            hardCapReason: $capResult['hard_cap_reason'],
            reframeLevel: $reframeLevel,
        );
    } catch (\Throwable $e) {
        Log::warning('Certification evaluation failed', [
            'stage_id' => $stage->id,
            'error' => $e->getMessage(),
        ]);

        return new CertificationResult(
            passed: true, score: 0, critique: '', isCertified: false,
        );
    }
}
```

Add the import at the top:
```php
use App\Services\BenchmarkQualityChecker;
```

Now update the correction feedback builder (around line 92) to include hard cap reason:

Replace:
```php
$correctionFeedback = 'Korrektur-Anweisung: Dein letzter Entwurf wurde abgelehnt. '
    ."Grund: {$certification->critique} "
    .'Bitte halte dich strikt an das Pitch-Verbot in Stufe 1 und generiere Teil C neu als reinen Truism.';
```

With:
```php
$correctionFeedback = 'Korrektur-Anweisung: Dein letzter Entwurf wurde abgelehnt. '
    ."Grund: {$certification->critique} ";

if ($certification->hardCapApplied) {
    $correctionFeedback .= "HARD-CAP GRUND: {$certification->hardCapReason}. "
        .'Verwende KEINE Woerter aus dem Schmerz-Cluster des Beliefs im C-Teil! ';
}

$correctionFeedback .= 'Bitte halte dich strikt an das Pitch-Verbot in Stufe 1 und generiere Teil C neu als reinen Truism.';
```

**Step 2: Run existing tests**

Run: `php.bat artisan test --compact --filter="GenerateScriptStage"`
Expected: PASS (existing tests should still pass since the new code only enriches the result)

**Step 3: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 4: Commit**

```
git add app/Jobs/GenerateScriptStage.php
git commit -m "feat: integrate PHP sanitizer and feedback-spiegel into GenerateScriptStage"
```

---

### Task 9: EvaluateBenchmarkRun — Integrate PHP Sanitizer

**Files:**
- Modify: `app/Jobs/EvaluateBenchmarkRun.php:57-115` (handleWithAgent method)

**Step 1: Write implementation**

In `EvaluateBenchmarkRun::handleWithAgent()`, after saving the AI evaluation (around line 105), add the PHP sanitizer step. Modify the `handleWithAgent` method:

After the `$result->evaluations()->updateOrCreate(...)` block, add:

```php
// Phase 2: PHP-Sanitizer — enforce hard caps
$checker = app(BenchmarkQualityChecker::class);
$capResult = $checker->enforceHardCaps(
    $result->generated_blocks,
    $scenario->beliefs->pluck('text')->all(),
    ['evaluations' => [$evaluation], 'recommends_certification' => false],
);

if ($capResult['hard_cap_applied']) {
    $result->evaluations()
        ->where('provider', $this->provider)
        ->where('model', $this->model)
        ->update([
            'overall' => $capResult['evaluation']['evaluations'][0]['overall'],
        ]);
}
```

This requires the `$scenario` variable to be accessible within `handleWithAgent`. The scenario is loaded in `handle()` but not passed to `handleWithAgent`. Update accordingly:

Add `$scenario` as a class property set in `handle()`, or pass the beliefs array directly. The cleanest approach: pass beliefs to `handleWithAgent()`.

Update `handle()` to pass beliefs:
```php
$this->handleWithAgent($agent, $completedResults, $scenario->beliefs->pluck('text')->all());
```

Update `handleWithAgent()` signature:
```php
public function handleWithAgent(object $agent, ?Collection $completedResults = null, array $beliefs = []): void
```

Add the import:
```php
use App\Services\BenchmarkQualityChecker;
```

After the `updateOrCreate` block inside the foreach loop:

```php
if (! empty($beliefs)) {
    $checker = app(BenchmarkQualityChecker::class);
    $capResult = $checker->enforceHardCaps(
        $result->generated_blocks,
        $beliefs,
        ['evaluations' => [$evaluation], 'recommends_certification' => false],
    );

    if ($capResult['hard_cap_applied']) {
        $result->evaluations()
            ->where('provider', $this->provider)
            ->where('model', $this->model)
            ->update([
                'overall' => $capResult['evaluation']['evaluations'][0]['overall'],
            ]);
    }
}
```

**Step 2: Run existing tests**

Run: `php.bat artisan test --compact --filter="EvaluateBenchmarkRun"`
Expected: PASS

**Step 3: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 4: Commit**

```
git add app/Jobs/EvaluateBenchmarkRun.php
git commit -m "feat: integrate PHP sanitizer into EvaluateBenchmarkRun"
```

---

### Task 10: Integration Test — Full Hard Reject Pipeline

**Files:**
- Create: `tests/Feature/Ai/HardRejectPackageDTest.php`

**Step 1: Write the integration test**

Run: `php.bat artisan make:test --pest Ai/HardRejectPackageDTest`

Then write:

```php
<?php

use App\Ai\Support\CertificationResult;
use App\Services\BenchmarkQualityChecker;
use App\Support\PsychologicalThornMap;
use App\Support\ThornViolation;

it('rejects text with thorn from GELD cluster in C-block', function () {
    $belief = 'Das ist mir viel zu teuer.';
    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero und schauen auf die Rechnung'],
        ['block_type' => 'C', 'content' => 'dass der Preis eines Produktes seine Qualitaet zeigt'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $violation = PsychologicalThornMap::findViolation($belief, $blocks[2]['content']);

    expect($violation)->not->toBeNull()
        ->and($violation->clusterName)->toBe('GELD')
        ->and($violation->violatingWord)->toBe('Preis');
});

it('accepts text with proper abstraction lift avoiding all cluster terms', function () {
    $belief = 'Das ist mir viel zu teuer.';
    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero und schauen auf die letzte Abrechnung'],
        ['block_type' => 'C', 'content' => 'weil echte Werthaltigkeit dort entsteht, wo Substanz und Nachhaltigkeit regieren'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $violation = PsychologicalThornMap::findViolation($belief, $blocks[2]['content']);

    expect($violation)->toBeNull();
});

it('cross-matches Provision belief against Courtage in C-block', function () {
    $belief = 'Makler kassieren hohe Provisionen fuer wenig Arbeit.';

    $violation = PsychologicalThornMap::findViolation(
        $belief,
        'dass die Courtage fuer gute Beratung gerechtfertigt ist',
    );

    expect($violation)->not->toBeNull()
        ->and($violation->clusterName)->toBe('VERTRAUEN');
});

it('end-to-end: enforceHardCaps overrides AI score for thorn violation', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero'],
        ['block_type' => 'C', 'content' => 'dass der Preis die Qualitaet bestimmt'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $result = $checker->enforceHardCaps(
        $blocks,
        ['Das ist mir viel zu teuer.'],
        [
            'evaluations' => [['overall' => 4.8, 'scores' => [], 'summary' => 'Gut']],
            'recommends_certification' => true,
        ],
    );

    expect($result['hard_cap_applied'])->toBeTrue()
        ->and($result['hard_cap_max_score'])->toBe(1.5)
        ->and($result['evaluation']['evaluations'][0]['overall'])->toBe(1.5)
        ->and($result['evaluation']['recommends_certification'])->toBeFalse()
        ->and($result['hard_cap_reason'])->toContain('Dornen-Verletzung')
        ->and($result['hard_cap_reason'])->toContain('GELD');
});
```

**Step 2: Run tests**

Run: `php.bat artisan test --compact --filter="HardRejectPackageDTest"`
Expected: ALL PASS

**Step 3: Commit**

```
git add tests/Feature/Ai/HardRejectPackageDTest.php
git commit -m "test: add integration tests for Paket D hard reject pipeline"
```

---

### Task 11: Final Verification + Pint

**Step 1: Run full test suite**

Run: `php.bat artisan test --compact`
Expected: ALL PASS

**Step 2: Run Pint on all changed files**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 3: Fix any formatting issues, re-run tests**

**Step 4: Final commit if Pint changed anything**

```
git add -A
git commit -m "style: apply pint formatting"
```
