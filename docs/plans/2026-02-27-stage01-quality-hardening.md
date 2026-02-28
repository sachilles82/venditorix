# Stage01 Quality Hardening — Config-SSOT + Missing Checks

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Eliminate the Prompt↔Checker drift that causes "almost premium but inconsistent" output by centralizing all pattern/blacklists into config and adding the missing deterministic checks (C-Schablonen, extended cliches, Dorn-in-B).

**Architecture:** All patterns/blacklists move to `config/venditorix.php` under `wirklichkeit_spec.*`. Both `BenchmarkQualityChecker` and prompt agents (`Stage01WarmUpAgent`, `StageAgent`) read from config only — zero hardcoded lists. New checks (`checkCSchablonen`, extended `checkSceneCliche`, Dorn-in-B) are added with TDD, wired into `validateWirklichkeiten`, and enforced via `enforceHardCaps`.

**Tech Stack:** PHP 8.4, Laravel 12, Pest 4, Laravel AI v0

**Conventions:**
- Test pattern: `new BenchmarkQualityChecker` directly (no DI needed for unit tests)
- Block format: `['block_type' => 'X', 'content' => '...', 'example_index' => N, 'psychological_layer' => '...']`
- Repair hint format: `['check' => string, 'example_index' => int, 'layer' => string, 'hint' => string, 'preserve' => array]`
- Run `vendor/bin/pint --dirty --format agent` after PHP changes
- Run `php artisan test --compact --filter=TestName` for targeted tests

---

## Task 1: Config-SSOT — Centralize All Patterns Into Config

**Files:**
- Modify: `config/venditorix.php` (after line 83, inside `wirklichkeit_spec`)
- Modify: `app/Services/BenchmarkQualityChecker.php` (lines 668-676, 725-729)
- Test: `tests/Unit/Services/BenchmarkQualityCheckerNewChecksTest.php`

**Step 1: Add missing config keys to `config/venditorix.php`**

After line 83 (before the closing `],` of `wirklichkeit_spec`), add:

```php
        // Scene-Klischee-Blacklist fuer B-Teile
        'scene_cliche_patterns' => [
            'wohnzimmer',
            'vertrag auf dem tisch',
            'telefon klingelt',
            'e-mail-postfach quillt ueber',
            'chef ruft an',
            'bildschirm leuchtet',
            'schlaflose naechte',
            'am tisch',
            'auf dem tisch',
            'broschuere',
            'prospekt',
            'kuechentisch',
            'sofa',
            'am schreibtisch',
        ],

        // Akademik-Blacklist fuer C-Teile
        'akademik_blacklist' => [
            'werthaltigkeit', 'souveraenitaet', 'implementierung', 'synergie',
            'paradigma', 'kompetenz', 'transformation', 'exzellenz',
            'potenzial', 'nachhaltigkeit', 'signifikant', 'manifestiert',
            'konsolidierung', 'valorisierung', 'partizipation',
        ],

        // C-Schablonen-Patterns (Regex) — Phrasen die "fast-gut" klingen aber hohl sind
        'c_schablonen_patterns' => [
            'echte\s+\w+\s+(entsteht|zeigt\s+sich|beginnt|waechst)',
            'wahre\s+\w+\s+(entsteht|zeigt\s+sich|beginnt)',
            'bedeutet,?\s+dass',
            'zeigt\s+sich\s+(immer\s+)?(darin|dort|dann)',
            'nur\s+dort\s+(entsteht|beginnt|waechst)',
        ],

        // Verbotene B-Starter-Phrasen (zusaetzlich zu A-Staffelung-Overlap)
        'forbidden_b_starters' => [
            'kennen sie das',
            'kennen sie diesen moment',
            'sie kennen das',
            'sie kennen sicher',
            'man kennt das',
        ],
```

**Step 2: Refactor `checkSceneCliche()` to read from config**

In `app/Services/BenchmarkQualityChecker.php`, replace the hardcoded `$clichePatterns` array at lines 668-676:

```php
public function checkSceneCliche(array $blocks): array
{
    $clichePatterns = config('venditorix.wirklichkeit_spec.scene_cliche_patterns', [
        'wohnzimmer', 'vertrag auf dem tisch', 'telefon klingelt',
        'e-mail-postfach quillt ueber', 'chef ruft an',
        'bildschirm leuchtet', 'schlaflose naechte',
    ]);
    // rest of method stays exactly the same from line 678 onward
```

**Step 3: Refactor `checkAkademikInC()` to read from config**

Replace the hardcoded `$blacklist` array at lines 725-729:

```php
public function checkAkademikInC(array $blocks): array
{
    $blacklist = config('venditorix.wirklichkeit_spec.akademik_blacklist', [
        'werthaltigkeit', 'souveraenitaet', 'implementierung', 'synergie',
        'paradigma', 'kompetenz', 'transformation', 'exzellenz',
        'potenzial', 'nachhaltigkeit',
    ]);
    // rest of method stays exactly the same from line 731 onward
```

**Step 4: Write test for config-sourced patterns**

Add to `tests/Unit/Services/BenchmarkQualityCheckerNewChecksTest.php`:

```php
// ==============================
// Config-sourced pattern verification
// ==============================

it('checkSceneCliche detects am_tisch from extended config list', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'B', 'content' => 'sitzen Sie am Tisch und blaettern durch die Unterlagen', 'example_index' => 0, 'psychological_layer' => 'environment', 'meta' => null],
    ];

    $result = $checker->checkSceneCliche($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'][0])->toContain('am tisch');
});

it('checkSceneCliche detects auf_dem_tisch from extended config list', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'B', 'content' => 'liegt das dritte Angebot auf dem Tisch', 'example_index' => 0, 'psychological_layer' => 'environment', 'meta' => null],
    ];

    $result = $checker->checkSceneCliche($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'][0])->toContain('auf dem tisch');
});

it('checkAkademikInC detects signifikant from extended config list', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'C', 'content' => 'weil signifikant bessere Ergebnisse moeglich sind', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkAkademikInC($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'][0])->toContain('signifikant');
});
```

**Step 5: Run tests**

Run: `php artisan test --compact --filter=BenchmarkQualityCheckerNewChecks`
Expected: ALL PASS

**Step 6: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 7: Commit**

```bash
git add config/venditorix.php app/Services/BenchmarkQualityChecker.php tests/Unit/Services/BenchmarkQualityCheckerNewChecksTest.php
git commit -m "refactor: centralize scene_cliche + akademik patterns into config SSOT"
```

---

## Task 2: Add `checkCSchablonen()` — The Biggest Missing Check

**Files:**
- Modify: `app/Services/BenchmarkQualityChecker.php` (add new method after `checkAkademikInC`)
- Modify: `app/Jobs/GenerateScriptStage.php` (line 369, add to checks array)
- Modify: `app/Services/BenchmarkQualityChecker.php` (line 274-284, add to enforceHardCaps natuerlichkeit)
- Test: `tests/Unit/Services/BenchmarkQualityCheckerNewChecksTest.php`

**Step 1: Write failing tests**

Add to `tests/Unit/Services/BenchmarkQualityCheckerNewChecksTest.php`:

```php
// ==============================
// checkCSchablonen
// ==============================

it('passes c_schablonen when C has no template phrases', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'C', 'content' => 'weil Sie dann von Anfang an wissen, was auf Sie zukommt', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkCSchablonen($blocks);

    expect($result['passed'])->toBeTrue()
        ->and($result['violations'])->toBeEmpty();
});

it('fails c_schablonen when C contains echte_X_entsteht', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'C', 'content' => 'weil echte Klarheit nur dort entsteht, wo alle Fakten offen liegen', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkCSchablonen($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'])->toHaveCount(1)
        ->and($result['violations'][0])->toContain('C-Schablone')
        ->and($result['repairs'][0]['check'])->toBe('c_schablonen');
});

it('fails c_schablonen when C contains bedeutet_dass', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'C', 'content' => 'weil echte Werthaltigkeit bedeutet, dass man langfristig denkt', 'example_index' => 0, 'psychological_layer' => 'values'],
    ];

    $result = $checker->checkCSchablonen($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'][0])->toContain('bedeutet');
});

it('fails c_schablonen when C contains zeigt_sich_darin', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'C', 'content' => 'weil echte Geborgenheit sich immer darin zeigt', 'example_index' => 0, 'psychological_layer' => 'values'],
    ];

    $result = $checker->checkCSchablonen($blocks);

    expect($result['passed'])->toBeFalse();
});

it('fails c_schablonen when C contains wahre_X_entsteht', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'C', 'content' => 'weil wahre Souveraenitaet entsteht, wenn man die Fakten kennt', 'example_index' => 0, 'psychological_layer' => 'experience'],
    ];

    $result = $checker->checkCSchablonen($blocks);

    expect($result['passed'])->toBeFalse();
});

it('fails c_schablonen when C contains nur_dort_entsteht', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'C', 'content' => 'da echte Klarheit nur dort entsteht wo Transparenz herrscht', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkCSchablonen($blocks);

    expect($result['passed'])->toBeFalse();
});

it('detects multiple c_schablonen across wirklichkeiten', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'C', 'content' => 'weil echte Klarheit entsteht wenn man vergleicht', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'denn wahre Sicherheit zeigt sich darin wie man plant', 'example_index' => 1, 'psychological_layer' => 'experience'],
        ['block_type' => 'C', 'content' => 'weil Sie dann wissen was auf Sie zukommt', 'example_index' => 2, 'psychological_layer' => 'values'],
    ];

    $result = $checker->checkCSchablonen($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'])->toHaveCount(2);
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter=c_schablonen`
Expected: FAIL — method `checkCSchablonen` does not exist

**Step 3: Implement `checkCSchablonen()`**

Add to `app/Services/BenchmarkQualityChecker.php` after `checkAkademikInC()` (after line 759):

```php
/**
 * Check C blocks for template/schablonen phrases that sound "almost good" but are hollow.
 *
 * @param  array<int, array{block_type: string, content: string, example_index?: int}>  $blocks
 * @return array{passed: bool, violations: array<string>, repairs: array<array{check: string, example_index: int|string, layer: string, hint: string, preserve: array<string>}>}
 */
public function checkCSchablonen(array $blocks): array
{
    $patterns = config('venditorix.wirklichkeit_spec.c_schablonen_patterns', []);

    if (empty($patterns)) {
        return ['passed' => true, 'violations' => [], 'repairs' => []];
    }

    $combinedRegex = '/('.implode('|', $patterns).')/ui';

    $cBlocks = collect($blocks)->where('block_type', 'C');
    $violations = [];
    $repairs = [];

    foreach ($cBlocks as $cBlock) {
        $idx = $cBlock['example_index'] ?? '?';
        $layer = $cBlock['psychological_layer'] ?? 'unknown';

        if (preg_match($combinedRegex, $cBlock['content'], $matches)) {
            $found = mb_strtolower(trim($matches[0]));
            $violations[] = "Wirklichkeit {$idx}: C-Schablone '{$found}' gefunden";
            $repairs[] = [
                'check' => 'c_schablonen',
                'example_index' => $idx,
                'layer' => $layer,
                'hint' => "Ersetze die Schablone '{$found}' durch einen konkreten, alltagssprachlichen Satz ohne abstrakte Formeln.",
                'preserve' => ['longing_hinge_c', 'single_hinge_in_c', 'mirror_token_b'],
            ];
        }
    }

    return [
        'passed' => empty($violations),
        'violations' => $violations,
        'repairs' => $repairs,
    ];
}
```

**Step 4: Run tests to verify they pass**

Run: `php artisan test --compact --filter=c_schablonen`
Expected: ALL PASS

**Step 5: Wire into `validateWirklichkeiten()`**

In `app/Jobs/GenerateScriptStage.php`, add after line 369 (`'akademik_in_c'` check):

```php
            'c_schablonen' => $checker->checkCSchablonen($blocks),
```

**Step 6: Wire into `enforceHardCaps()` natuerlichkeit dimension**

In `app/Services/BenchmarkQualityChecker.php`, add `c_schablonen` to the `$natuerlichkeitChecks` array at line 274-278:

```php
$natuerlichkeitChecks = [
    'b_starter_overlap' => 2.0,
    'scene_cliche' => 2.5,
    'akademik_in_c' => 2.0,
    'c_schablonen' => 1.5,
];
```

**Step 7: Write enforceHardCaps test for c_schablonen**

Add to test file:

```php
it('enforces hard cap from policy_audit c_schablonen at 1.5', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero'],
        ['block_type' => 'C', 'content' => 'weil Klarheit zaehlt'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $aiEvaluation = [
        'evaluations' => [['overall' => 4.5, 'scores' => ['formeltreue' => 4.0, 'natuerlichkeit' => 4.0]]],
        'recommends_certification' => true,
    ];

    $policyAudit = [
        'checks' => [
            'c_schablonen' => ['passed' => false, 'violations' => ['C-Schablone'], 'repairs' => []],
        ],
    ];

    $result = $checker->enforceHardCaps($blocks, ['Belief'], $aiEvaluation, $policyAudit);

    expect($result['hard_cap_applied'])->toBeTrue()
        ->and($result['hard_cap_max_score'])->toBe(1.5)
        ->and($result['evaluation']['evaluations'][0]['scores']['natuerlichkeit'])->toBe(1.5);
});
```

**Step 8: Run all new checks tests**

Run: `php artisan test --compact --filter=BenchmarkQualityCheckerNewChecks`
Expected: ALL PASS

**Step 9: Pint + Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Services/BenchmarkQualityChecker.php app/Jobs/GenerateScriptStage.php tests/Unit/Services/BenchmarkQualityCheckerNewChecksTest.php
git commit -m "feat: add checkCSchablonen deterministic check for hollow C-template phrases"
```

---

## Task 3: Add `checkForbiddenBStarters()` — "Kennen Sie das" Guard

**Files:**
- Modify: `app/Services/BenchmarkQualityChecker.php` (add new method)
- Modify: `app/Jobs/GenerateScriptStage.php` (add to checks array)
- Modify: `app/Services/BenchmarkQualityChecker.php` (add to enforceHardCaps)
- Test: `tests/Unit/Services/BenchmarkQualityCheckerNewChecksTest.php`

**Step 1: Write failing tests**

```php
// ==============================
// checkForbiddenBStarters
// ==============================

it('passes forbidden_b_starters when B starts with a scene', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'B', 'content' => 'oeffnen Sie morgens die Logfiles und sehen rote Meldungen', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkForbiddenBStarters($blocks);

    expect($result['passed'])->toBeTrue();
});

it('fails forbidden_b_starters when B starts with kennen_sie_das', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'B', 'content' => 'Kennen Sie das? Sie sitzen abends am Tisch', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkForbiddenBStarters($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'][0])->toContain('kennen sie das')
        ->and($result['repairs'][0]['check'])->toBe('forbidden_b_starters');
});

it('fails forbidden_b_starters when B contains kennen_sie_diesen_moment mid-text', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'B', 'content' => 'Vielleicht kennen Sie diesen Moment: Sie vergleichen Angebote', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkForbiddenBStarters($blocks);

    expect($result['passed'])->toBeFalse();
});

it('fails forbidden_b_starters when B contains sie_kennen_das', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'B', 'content' => 'Sie kennen das sicher: abends liegt der dritte Prospekt auf dem Tisch', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkForbiddenBStarters($blocks);

    expect($result['passed'])->toBeFalse();
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter=forbidden_b_starters`
Expected: FAIL

**Step 3: Implement `checkForbiddenBStarters()`**

Add to `BenchmarkQualityChecker.php` after `checkBStarterOverlap()`:

```php
/**
 * Check B blocks for forbidden starter phrases (e.g. "Kennen Sie das").
 * These are empathy-faking phrases that break immersion.
 *
 * @param  array<int, array{block_type: string, content: string, example_index?: int}>  $blocks
 * @return array{passed: bool, violations: array<string>, repairs: array<array{check: string, example_index: int|string, layer: string, hint: string, preserve: array<string>}>}
 */
public function checkForbiddenBStarters(array $blocks): array
{
    $forbidden = config('venditorix.wirklichkeit_spec.forbidden_b_starters', []);

    if (empty($forbidden)) {
        return ['passed' => true, 'violations' => [], 'repairs' => []];
    }

    $bBlocks = collect($blocks)->where('block_type', 'B');
    $violations = [];
    $repairs = [];

    foreach ($bBlocks as $bBlock) {
        $idx = $bBlock['example_index'] ?? '?';
        $layer = $bBlock['psychological_layer'] ?? 'unknown';
        $contentLower = mb_strtolower($bBlock['content']);

        foreach ($forbidden as $phrase) {
            if (str_contains($contentLower, $phrase)) {
                $violations[] = "Wirklichkeit {$idx}: B-Teil enthaelt verbotene Phrase '{$phrase}'";
                $repairs[] = [
                    'check' => 'forbidden_b_starters',
                    'example_index' => $idx,
                    'layer' => $layer,
                    'hint' => "Entferne '{$phrase}' und starte B direkt mit einer konkreten Szene/Handlung.",
                    'preserve' => ['mirror_token_b', 'a_staffelung', 'layer_dramaturgie'],
                ];

                break;
            }
        }
    }

    return [
        'passed' => empty($violations),
        'violations' => $violations,
        'repairs' => $repairs,
    ];
}
```

**Step 4: Run tests**

Run: `php artisan test --compact --filter=forbidden_b_starters`
Expected: ALL PASS

**Step 5: Wire into `validateWirklichkeiten()` and `enforceHardCaps()`**

In `GenerateScriptStage.php` `validateWirklichkeiten()`, add after `b_starter_overlap`:

```php
            'forbidden_b_starters' => $checker->checkForbiddenBStarters($blocks),
```

In `BenchmarkQualityChecker.php` `enforceHardCaps()`, add to `$natuerlichkeitChecks`:

```php
$natuerlichkeitChecks = [
    'b_starter_overlap' => 2.0,
    'scene_cliche' => 2.5,
    'akademik_in_c' => 2.0,
    'c_schablonen' => 1.5,
    'forbidden_b_starters' => 2.0,
];
```

**Step 6: Run all tests + Pint + Commit**

```bash
php artisan test --compact --filter=BenchmarkQualityCheckerNewChecks
vendor/bin/pint --dirty --format agent
git add config/venditorix.php app/Services/BenchmarkQualityChecker.php app/Jobs/GenerateScriptStage.php tests/Unit/Services/BenchmarkQualityCheckerNewChecksTest.php
git commit -m "feat: add checkForbiddenBStarters to catch 'Kennen Sie das' empathy-faking patterns"
```

---

## Task 4: Entkopple `checkLongingAndHingeInC()` — Remove B→C Combined Hinge

**Files:**
- Modify: `app/Services/BenchmarkQualityChecker.php` (lines 446-501)
- Modify: `tests/Unit/Services/BenchmarkQualityCheckerNewChecksTest.php`
- Existing test: `tests/Unit/Services/BenchmarkQualityCheckerTest.php` (may need updating)

**Step 1: Write test for new longing-only behavior**

```php
// ==============================
// checkLongingInC (refactored from checkLongingAndHingeInC)
// ==============================

it('checkLongingAndHingeInC checks longing only in C content, not B+C combined', function () {
    $checker = new BenchmarkQualityChecker;

    // C has longing "klarheit" but hinge is only in B (not C)
    // Old behavior: PASS (because B+C combined has hinge)
    // New behavior: Should still PASS for longing check (hinge is handled by separate checks)
    $blocks = [
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero weil die Zahlen stimmen', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'Klarheit entsteht nur wenn man hinschaut', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $longings = ['klarheit', 'sicherheit'];

    $result = $checker->checkLongingAndHingeInC($blocks, $longings);

    // Should pass: longing "klarheit" IS in C
    // Hinge check is now irrelevant here (handled by single_hinge_in_c, c_starts_with_hinge)
    expect($result['passed'])->toBeTrue();
});

it('checkLongingAndHingeInC fails when C has no longing', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'B', 'content' => 'oeffnen Sie das Logfile', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'weil man dann weiss wo es hakt', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $longings = ['klarheit', 'sicherheit'];

    $result = $checker->checkLongingAndHingeInC($blocks, $longings);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'][0])->toContain('Longing');
});
```

**Step 2: Run tests to verify behavior**

Run: `php artisan test --compact --filter=checkLongingAndHingeInC`
Expected: First test may FAIL (old code checks hinge in B+C combined)

**Step 3: Refactor `checkLongingAndHingeInC()` to longing-only**

Replace lines 446-501 in `BenchmarkQualityChecker.php`:

```php
/**
 * Check C blocks contain longing/gain reference.
 * NOTE: Hinge checking is handled exclusively by checkSingleHingeInC(),
 * checkCStartsWithHinge(), and checkHingeInB(). This method only checks longing.
 *
 * @param  array<int, array{block_type: string, content: string, example_index?: int}>  $blocks
 * @param  array<string>  $longings
 * @return array{passed: bool, violations: array<string>, repairs: array<string>}
 */
public function checkLongingAndHingeInC(array $blocks, array $longings): array
{
    $cBlocks = collect($blocks)->where('block_type', 'C');
    $longingClusters = config('venditorix.wirklichkeit_spec.longing_clusters', []);
    $violations = [];
    $repairs = [];

    // Build expanded longing set from clusters
    $normalizedLongings = collect($longings)->map(fn (string $l) => mb_strtolower($l));
    $expandedLongings = collect($longingClusters)
        ->filter(fn (array $terms) => $normalizedLongings->intersect(
            collect($terms)->map(fn (string $t) => mb_strtolower($t))
        )->isNotEmpty())
        ->flatten()
        ->merge($longings)
        ->map(fn (string $l) => mb_strtolower($l))
        ->unique()
        ->values()
        ->all();

    foreach ($cBlocks as $cBlock) {
        $idx = $cBlock['example_index'] ?? '?';
        $cContent = mb_strtolower($cBlock['content']);

        // Check longing only (no hinge — that's handled by dedicated checks)
        if (! $this->containsAnyToken($cContent, $expandedLongings)) {
            $longingList = implode(', ', array_slice($longings, 0, 5));
            $violations[] = "Wirklichkeit {$idx}: Kein Longing/Gain-Anker im C-Teil";
            $repairs[] = "Verankere ein Longing: {$longingList}";
        }
    }

    return [
        'passed' => empty($violations),
        'violations' => $violations,
        'repairs' => $repairs,
    ];
}
```

**Step 4: Run ALL tests (existing + new)**

Run: `php artisan test --compact --filter=BenchmarkQualityChecker`
Expected: ALL PASS (check that existing tests in `BenchmarkQualityCheckerTest.php` still pass)

**Step 5: Pint + Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Services/BenchmarkQualityChecker.php tests/Unit/Services/BenchmarkQualityCheckerNewChecksTest.php
git commit -m "refactor: decouple longing check from hinge — hinge handled by dedicated checks only"
```

---

## Task 5: Extend Dorn-Check to B-Blocks

**Files:**
- Modify: `app/Services/BenchmarkQualityChecker.php` (line 224 in `enforceHardCaps()`)
- Test: `tests/Unit/Services/BenchmarkQualityCheckerNewChecksTest.php`

**Step 1: Write failing test**

```php
// ==============================
// Dorn-Check in B-blocks
// ==============================

it('detects thorn violation in B block not just C', function () {
    $checker = new BenchmarkQualityChecker;

    // "verkaufen" is in VERTRAUEN cluster — if belief references trust,
    // having "verkaufen" in B is a Dorn
    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'denkt man sofort: Der will nur verkaufen', 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'weil Vertrauen zaehlt', 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $beliefs = ['Viele Kunden haben Angst vor Provision und versteckten Gebuehren'];

    $aiEvaluation = [
        'evaluations' => [['overall' => 4.5, 'scores' => []]],
        'recommends_certification' => true,
    ];

    $result = $checker->enforceHardCaps($blocks, $beliefs, $aiEvaluation);

    expect($result['hard_cap_applied'])->toBeTrue()
        ->and($result['hard_cap_reason'])->toContain('Dornen-Verletzung');
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=thorn_violation_in_B`
Expected: FAIL (current code only checks C-blocks)

**Step 3: Extend Dorn-Check to B+C blocks**

In `app/Services/BenchmarkQualityChecker.php`, replace line 224:

```php
// Check 1: Dornen-Cross-Match (B + C blocks)
$bcBlocks = array_filter($blocks, fn (array $b) => in_array($b['block_type'] ?? '', ['B', 'C']));
```

Also update the reason message at line 232 to include block type:

```php
$blockType = $block['block_type'] ?? '?';
$reasons[] = "Dornen-Verletzung: \"{$violation->violatingWord}\" (Cluster {$violation->clusterName}) in {$blockType}-Teil";
```

And update the foreach to use `$bcBlocks` instead of `$cBlocks`:

```php
foreach ($beliefs as $belief) {
    foreach ($bcBlocks as $block) {
        $violation = PsychologicalThornMap::findViolation($belief, $block['content']);
        if ($violation) {
            $violations[] = $violation;
            $this->lowerCap($capScore, 1.5);
            $blockType = $block['block_type'] ?? '?';
            $reasons[] = "Dornen-Verletzung: \"{$violation->violatingWord}\" (Cluster {$violation->clusterName}) in {$blockType}-Teil";
        }
    }
}
```

**Step 4: Run tests**

Run: `php artisan test --compact --filter=BenchmarkQualityChecker`
Expected: ALL PASS (including existing C-only thorn tests)

**Step 5: Pint + Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Services/BenchmarkQualityChecker.php tests/Unit/Services/BenchmarkQualityCheckerNewChecksTest.php
git commit -m "fix: extend Dorn-Check to B-blocks — thorns in B also kill rapport"
```

---

## Task 6: Prompt Few-Shot Negativbeispiele

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php` (inside `blockHardConstraints()`)

**Step 1: Read current `blockHardConstraints()` method**

Read `app/Ai/Agents/Stage01WarmUpAgent.php` lines 299-342 to see the exact current text.

**Step 2: Add few-shot BAD→GOOD examples to `blockHardConstraints()`**

At the end of the `blockHardConstraints()` return string (before the final closing quote), append:

```php
// Add after the D-Block constraints section, before the method's return closing

$fewShotExamples = <<<'EXAMPLES'

=== NEGATIVBEISPIELE (BAD → GOOD) ===
Diese Beispiele zeigen haeufige Fehler und wie man sie korrigiert:

BAD C: "weil echte Klarheit nur dort entsteht, wo alle Fakten offen liegen"
GOOD C: "weil Sie dann von Anfang an wissen, was auf Sie zukommt"
GRUND: "echte X entsteht" ist eine C-Schablone. Ersetze durch konkreten Nutzen.

BAD C: "denn echte Souveraenitaet entsteht nur dort, wo Transparenz herrscht"
GOOD C: "denn wer alle Zahlen kennt, entscheidet ruhiger"
GRUND: "Souveraenitaet" ist Akademik-Sprache + C-Schablone.

BAD B: "Kennen Sie das? Sie sitzen abends am Tisch und vergleichen Angebote"
GOOD B: "liegt das dritte Vergleichsangebot neben der Kaffeetasse — und die Zahlen widersprechen sich"
GRUND: "Kennen Sie das" ist verboten in B. "am Tisch" ist Klischee. B startet direkt mit Szene.

BAD B: "sitzen Sie abends am Tisch, weil die Entscheidung ansteht"
GOOD B: "liegt der Leasingvertrag neben dem Taschenrechner — und eine Zahl stimmt nicht"
GRUND: Kein Scharnier in B! "am Tisch" ist Klischee. Nutze branchenspezifische Details.
EXAMPLES;

return $constraints . $fewShotExamples;
```

Note: Integrate this into the existing `blockHardConstraints()` method. The exact integration point depends on the current structure — append `$fewShotExamples` to the existing return value.

**Step 3: No automated test needed** (prompt content is tested via integration/output quality, not unit tests)

**Step 4: Pint + Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Ai/Agents/Stage01WarmUpAgent.php
git commit -m "feat: add few-shot BAD→GOOD examples to Stage01 prompt for C-Schablonen and B-Klischee"
```

---

## Task 7: Final Integration Test + Verify All Checks Wired

**Files:**
- Test: `tests/Feature/Jobs/GenerateScriptStageTest.php` (verify new checks appear in policy_audit)

**Step 1: Write integration test**

Add to `tests/Feature/Jobs/GenerateScriptStageTest.php`:

```php
it('policy_audit includes all new checks after validation', function () {
    // This test verifies that validateWirklichkeiten runs all checks
    // including the newly added ones

    // Setup: Create a stage with blocks that trigger violations
    $script = Script::factory()
        ->has(Belief::factory()->environment()->count(1))
        ->create();

    $stage = $script->stages()->create([
        'stage_number' => 1,
        'example_count' => 1,
        'status' => StageStatus::Pending,
    ]);

    // Create blocks with known violations
    $stage->blocks()->createMany([
        ['block_type' => 'A', 'content' => 'Vermutlich', 'sort_order' => 0, 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'B', 'content' => 'Kennen Sie das? Sie sitzen am Tisch', 'sort_order' => 1, 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'weil echte Klarheit nur dort entsteht wo man hinschaut', 'sort_order' => 2, 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'content' => 'oder?', 'sort_order' => 3, 'example_index' => 0, 'psychological_layer' => 'environment'],
    ]);

    // Call validateWirklichkeiten via reflection
    $job = new GenerateScriptStage($stage);
    $method = new \ReflectionMethod($job, 'validateWirklichkeiten');
    $method->setAccessible(true);
    $audit = $method->invoke($job, $stage);

    // Verify all expected checks are present
    expect($audit['checks'])->toHaveKeys([
        'a_staffelung',
        'd_variation',
        'single_hinge_in_c',
        'hinge_in_b',
        'c_starts_with_hinge',
        'b_starter_overlap',
        'scene_cliche',
        'akademik_in_c',
        'c_schablonen',
        'forbidden_b_starters',
    ]);

    // Verify our new checks caught the violations
    expect($audit['checks']['c_schablonen']['passed'])->toBeFalse()
        ->and($audit['checks']['forbidden_b_starters']['passed'])->toBeFalse()
        ->and($audit['checks']['scene_cliche']['passed'])->toBeFalse();
});
```

**Step 2: Run the integration test**

Run: `php artisan test --compact --filter=policy_audit_includes_all_new_checks`
Expected: PASS

**Step 3: Run full test suite**

Run: `php artisan test --compact`
Expected: ALL PASS

**Step 4: Final Pint + Commit**

```bash
vendor/bin/pint --dirty --format agent
git add tests/Feature/Jobs/GenerateScriptStageTest.php
git commit -m "test: add integration test verifying all new checks wired into policy_audit"
```

---

## Summary: What This Plan Achieves

| Check | Before | After |
|-------|--------|-------|
| C-Schablone "echte X entsteht" | No check | `checkCSchablonen()` → hard cap 1.5 |
| "am Tisch" / "auf dem Tisch" | Not in list | Extended `scene_cliche_patterns` in config |
| "Kennen Sie das" in B | Only if starts with A-starter | `checkForbiddenBStarters()` → hard cap 2.0 |
| Dorn in B-Block | Not checked (only C) | Extended to B+C |
| Akademik extended | 10 words hardcoded | 15 words from config |
| Prompt drift | Hardcoded lists in checker | Config SSOT for all patterns |
| Prompt effectiveness | Abstract verbots only | 4 BAD→GOOD few-shot examples |
| Longing+Hinge coupling | B→C combined check | Longing-only (hinge via dedicated checks) |
