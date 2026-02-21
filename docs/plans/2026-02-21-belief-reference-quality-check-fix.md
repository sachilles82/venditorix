# Belief Reference Quality Check Fix — Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Fix false-negative "Belief referenziert" quality checks by using the `belief_reference` field in validation (OR-logic with existing content matching).

**Architecture:** Add `belief_reference` to block mapping in `RunBenchmarkModel`, then extend `BenchmarkQualityChecker::checkBeliefReference()` with OR-logic: pass if `belief_reference` OR `content` has >= 3 word overlap with a belief.

**Tech Stack:** PHP 8.4, Laravel 12, Pest 4

---

### Task 1: Add failing test for belief_reference matching

**Files:**
- Modify: `tests/Unit/Services/BenchmarkQualityCheckerTest.php`

**Step 1: Write the failing test**

Add this test at the end of the file. It simulates a model that creatively rephrases the C-block content (no word overlap) but correctly fills `belief_reference` with the original belief text.

```php
it('passes belief check when belief_reference matches even if content does not overlap', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'label' => 'Wahrnehmungsbrücke', 'content' => 'kennen Sie das Gefühl, wenn man'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'das Beste für sein Geld bekommen möchte', 'belief_reference' => 'Qualität stimmt oft nicht mit dem Preis überein'],
        ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'oder?'],
    ];

    $beliefs = ['Qualität stimmt oft nicht mit dem Preis überein'];

    $result = $checker->evaluate($blocks, Formality::Sie, $beliefs, 1);

    expect($result['belief_referenced'])->toBeTrue();
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="passes belief check when belief_reference matches"`

Expected: FAIL — the current `checkBeliefReference` ignores the `belief_reference` field and content has < 3 word overlap with the belief.

---

### Task 2: Implement belief_reference OR-logic in BenchmarkQualityChecker

**Files:**
- Modify: `app/Services/BenchmarkQualityChecker.php` (lines 92-113)

**Step 1: Update `checkBeliefReference` method**

Replace the existing method (lines 92-113) with:

```php
private function checkBeliefReference(array $blocks, array $beliefs): bool
{
    $cBlocks = array_filter($blocks, fn (array $b) => $b['block_type'] === 'C');

    if (empty($cBlocks)) {
        return false;
    }

    // Check 1: belief_reference field (explicit grounding signal)
    foreach ($cBlocks as $block) {
        $ref = $block['belief_reference'] ?? null;
        if ($ref) {
            $refWords = $this->extractMeaningfulWords(mb_strtolower($ref));
            foreach ($beliefs as $belief) {
                $beliefWords = $this->extractMeaningfulWords(mb_strtolower($belief));
                if (count(array_intersect($refWords, $beliefWords)) >= 3) {
                    return true;
                }
            }
        }
    }

    // Check 2: C-block content word overlap (existing fallback)
    $cText = mb_strtolower(implode(' ', array_column($cBlocks, 'content')));
    $cWords = $this->extractMeaningfulWords($cText);

    foreach ($beliefs as $belief) {
        $beliefWords = $this->extractMeaningfulWords(mb_strtolower($belief));

        $overlap = count(array_intersect($cWords, $beliefWords));
        if ($overlap >= 3) {
            return true;
        }
    }

    return false;
}
```

**Step 2: Run the new test to verify it passes**

Run: `php.bat artisan test --compact --filter="passes belief check when belief_reference matches"`

Expected: PASS

**Step 3: Run all BenchmarkQualityChecker tests to verify no regressions**

Run: `php.bat artisan test --compact --filter="BenchmarkQualityCheckerTest"`

Expected: All 6 tests PASS (5 existing + 1 new)

---

### Task 3: Include belief_reference in RunBenchmarkModel block mapping

**Files:**
- Modify: `app/Jobs/RunBenchmarkModel.php` (lines 65-69)

**Step 1: Update the block mapping**

Replace lines 65-69:

```php
$blocks = collect($response['blocks'])->map(fn (array $b) => [
    'block_type' => $b['block_type'],
    'label' => $b['label'],
    'content' => $b['content'],
    'belief_reference' => $b['belief_reference'] ?? null,
])->all();
```

**Step 2: Run all benchmark-related tests**

Run: `php.bat artisan test --compact --filter="Benchmark"`

Expected: All PASS

---

### Task 4: Run Pint and commit

**Step 1: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 2: Commit all changes**

```bash
git add app/Services/BenchmarkQualityChecker.php app/Jobs/RunBenchmarkModel.php tests/Unit/Services/BenchmarkQualityCheckerTest.php
git commit -m "fix: use belief_reference field in quality check (OR-logic)"
```
