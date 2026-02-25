# Kapitel 14 Integration — Phase 3 Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Rename `ja_zwang` schema key to `gedankenlesen_effekt` across the full stack, add `triggered_need` schema field, and add FUCHS-REJECT #8 (Sicherheits-Gradient-Bruch).

**Architecture:** Schema key rename cascades through QualityEvaluatorAgent, Show.php Livewire component, blade templates, factory, and all test files. New `triggered_need` enum field in schema. New FUCHS-REJECT criterion in instructions.

**Tech Stack:** PHP 8.4, Pest 4, Laravel 12, Livewire 4

**Design Doc:** `docs/plans/2026-02-25-kap14-integration-design.md` (Section 6)

---

## Task 1: Rename ja_zwang to gedankenlesen_effekt in QualityEvaluatorAgent

**Files:**
- Modify: `app/Ai/Agents/QualityEvaluatorAgent.php`
- Modify: `tests/Unit/Ai/Agents/QualityEvaluatorAgentTest.php`

**Step 1: Update tests to expect new key name**

In `tests/Unit/Ai/Agents/QualityEvaluatorAgentTest.php`, the test at line 23 already asserts `->toContain('Gedankenlesen')`. But we need to verify schema key too. Update or add:

```php
it('uses gedankenlesen_effekt schema key instead of ja_zwang', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('gedankenlesen_effekt')
        ->not->toContain("'ja_zwang'");
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="gedankenlesen_effekt schema key"`
Expected: FAIL — instructions still contain ja_zwang

**Step 3: Rename in QualityEvaluatorAgent.php**

In `criteriaForStage()` method (line 185): change key `'ja_zwang'` to `'gedankenlesen_effekt'`.

In `schema()` method (line 156): change `'ja_zwang'` to `'gedankenlesen_effekt'`.

In the certification check in `instructions()` (line 108): change `ja_zwang` to `gedankenlesen_effekt` in the text.

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=QualityEvaluatorAgentTest`
Expected: PASS

**Step 5: Commit**

```bash
git add app/Ai/Agents/QualityEvaluatorAgent.php tests/Unit/Ai/Agents/QualityEvaluatorAgentTest.php
git commit -m "refactor: rename ja_zwang to gedankenlesen_effekt in QualityEvaluatorAgent"
```

---

## Task 2: Add triggered_need to QualityEvaluatorAgent schema

**Files:**
- Modify: `app/Ai/Agents/QualityEvaluatorAgent.php`
- Modify: `tests/Unit/Ai/Agents/QualityEvaluatorAgentTest.php`

**Step 1: Write failing test**

```php
it('includes triggered_need in schema', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '',
        beliefs: [],
        texts: [],
    );

    $schema = $agent->schema(new \Illuminate\JsonSchema\JsonSchemaTypeFactory);

    // triggered_need should be inside each evaluation object
    expect($schema)->toHaveKey('evaluations');
});

it('includes triggered_need instruction in prompt', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('triggered_need')
        ->toContain('profit')
        ->toContain('sicherheit')
        ->toContain('komfort')
        ->toContain('ansehen')
        ->toContain('freude');
});
```

**Step 2: Run tests to verify they fail**

**Step 3: Implement**

In `schema()`: Add `'triggered_need'` field inside each evaluation object:
```php
'triggered_need' => $schema->string()->enum(['profit', 'sicherheit', 'komfort', 'ansehen', 'freude'])->required(),
```

In `instructions()`: Add instruction section after dornen_vermieden/reframe_level section:
```
### triggered_need (enum: profit|sicherheit|komfort|ansehen|freude)
Welches der 5 Grundbeduerfnisse wird durch diese Wirklichkeiten primaer angesprochen?
- profit: Finanzieller Vorteil, ROI, Ersparnis
- sicherheit: Absicherung, Vertrauen, Kontrolle
- komfort: Einfachheit, Entlastung, Bequemlichkeit
- ansehen: Status, Reputation, Anerkennung
- freude: Gutes Gefuehl, Begeisterung, Erfuellung
```

**Step 4: Run tests to verify pass**

**Step 5: Commit**

```bash
git commit -m "feat: add triggered_need enum field to QualityEvaluator schema"
```

---

## Task 3: Add FUCHS-REJECT #8 — Sicherheits-Gradient-Bruch

**Files:**
- Modify: `app/Ai/Agents/QualityEvaluatorAgent.php`
- Modify: `tests/Unit/Ai/Agents/QualityEvaluatorAgentTest.php`

**Step 1: Write failing test**

```php
it('includes sicherheits-gradient-bruch as eighth fuchs-reject criterion', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Sicherheits-Gradient-Bruch')
        ->toContain('Block 1')
        ->toContain('"Sie"')
        ->toContain('"man"');
});
```

**Step 2: Run test to verify it fails**

**Step 3: Implement**

In `instructions()`, add FUCHS-REJECT #8 after #7 (Ebenen-Bruch):

```
8. **Sicherheits-Gradient-Bruch:** Block 1 (Umwelt-Ebene) verwendet im B-Teil direkte "Sie"-Ansprache ODER Block 3 (Werte-Ebene) verwendet nur unpersoenliches "man" statt warmer "Sie"-Ansprache. Der Sicherheits-Gradient (Block 1: "man"/Branche → Block 2: Uebergang → Block 3: persoenliche "Sie") muss eingehalten werden.
→ Punktabzug auf "ebenen_kalibrierung" UND "dramaturgie".
```

**Step 4: Run tests to verify pass**

**Step 5: Commit**

```bash
git commit -m "feat: add FUCHS-REJECT #8 Sicherheits-Gradient-Bruch"
```

---

## Task 4: Cascade rename — Show.php, blade templates, factory

**Files:**
- Modify: `app/Livewire/Benchmarks/Show.php` (line 307)
- Modify: `resources/views/livewire/benchmarks/show.blade.php` (line 12)
- Modify: `resources/views/workflow.blade.php` (lines 275, 1498)
- Modify: `database/factories/BenchmarkEvaluationFactory.php` (line 16)

**Step 1: Rename in all files**

Show.php line 307: `'ja_zwang' => 'Ja-Zwang'` → `'gedankenlesen_effekt' => 'Gedankenlesen-Effekt'`

show.blade.php line 12: `'ja_zwang' => 'Ja-Zwang'` → `'gedankenlesen_effekt' => 'Gedankenlesen-Effekt'`

workflow.blade.php line 275: `'8 Kriterien: ja_zwang, belief_stimmigkeit...'` → `'9 Kriterien: gedankenlesen_effekt, belief_stimmigkeit...'`

workflow.blade.php line 1498: `['ja_zwang', 'Ja-Zwang', 'Erzwingt die Aussage ein Ja?']` → `['gedankenlesen_effekt', 'Gedankenlesen-Effekt', 'Woher weiss der das ueber mich?']`

BenchmarkEvaluationFactory.php line 16: `'ja_zwang'` → `'gedankenlesen_effekt'`

**Step 2: Run tests to catch regressions**

Run: `php artisan test --compact --filter=ShowTest`

**Step 3: Commit**

```bash
git commit -m "refactor: cascade ja_zwang to gedankenlesen_effekt rename across UI and factory"
```

---

## Task 5: Cascade rename — all test files

**Files:**
- Modify: `tests/Feature/Jobs/GenerateScriptStageTest.php` (lines 23, 114)
- Modify: `tests/Feature/Jobs/GenerateScriptStageLoggingTest.php` (line 21)
- Modify: `tests/Feature/Jobs/EvaluateBenchmarkRunTest.php` (lines 57, 70, 103, 126, 127, 162, 163)
- Modify: `tests/Feature/Scripts/FullFlowTest.php` (line 31)
- Modify: `tests/Feature/Livewire/Benchmarks/ShowTest.php` (line 575)

**Step 1: Replace all ja_zwang with gedankenlesen_effekt in test files**

Use replace_all for each file.

Also update the existing test that checks `Ja-Zwang` in Stage01WarmUpAgent — the Phase 1 parenthetical `"Gedankenlesen (statt Ja-Zwang)"` test at line 550 should be updated since `Ja-Zwang` is now fully removed from the codebase.

**Step 2: Run full test suite**

Run: `php artisan test --compact`

**Step 3: Commit**

```bash
git commit -m "test: cascade gedankenlesen_effekt rename across all test files"
```

---

## Task 6: Update Stage01WarmUpAgent — remove Ja-Zwang parenthetical

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php`
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Check and clean up**

In Stage01WarmUpAgent.php line ~218, the quality rule reads:
`"Gedankenlesen (statt Ja-Zwang): Jede Wirklichkeit MUSS..."`

Remove the parenthetical, making it:
`"Gedankenlesen: Jede Wirklichkeit MUSS..."`

Update the test at line ~550 that asserts `->toContain('Ja-Zwang')` (in negative examples section) to no longer expect that string.

**Step 2: Run tests**

Run: `php artisan test --compact --filter=Stage01WarmUpAgentTest`

**Step 3: Commit**

```bash
git commit -m "refactor: remove Ja-Zwang parenthetical from Stage01WarmUpAgent"
```

---

## Task 7: Full regression test + pint

**Step 1: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 2: Run full test suite**

Run: `php artisan test --compact`

**Step 3: Commit if needed**

```bash
git commit -m "style: fix formatting after Phase 3"
```

---

## Summary

| Task | What | Scope |
|------|------|-------|
| 1 | Rename ja_zwang → gedankenlesen_effekt in agent | QualityEvaluatorAgent |
| 2 | Add triggered_need schema field | QualityEvaluatorAgent |
| 3 | Add FUCHS-REJECT #8 | QualityEvaluatorAgent |
| 4 | Cascade rename: UI + factory | Show.php, blades, factory |
| 5 | Cascade rename: tests | 5 test files |
| 6 | Remove Ja-Zwang parenthetical | Stage01WarmUpAgent |
| 7 | Regression + pint | Full suite |
