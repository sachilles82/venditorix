# Stage01 Negative Examples Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Add 5 concrete negative examples ("SO NICHT") to the Stage01WarmUpAgent prompt so the LLM learns what bad output looks like.

**Architecture:** Static HEREDOC text block in `instructions()`, inserted after the VERBOTE section and before the Denkschritt section. The block is passed through `adaptFormality()` for Sie/Du consistency.

**Tech Stack:** PHP 8.4, Pest 4, Laravel 12

---

### Task 1: Write failing test — negative examples are present in prompt

**Files:**
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php` (append after line 405, the `belief_reference grounding rule` test)

**Step 1: Write the failing test**

```php
test('agent instructions contain negative examples section', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('SO NICHT')
        ->toContain('zu generisch')
        ->toContain('halluziniert Fakten')
        ->toContain('Schriftsprache')
        ->toContain('Anrede-Wechsel')
        ->toContain('Ja-Zwang');
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="negative examples section"`
Expected: FAIL — none of these strings exist in the prompt yet.

**Step 3: Commit the failing test**

```bash
git add tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "test: add failing test for negative examples in Stage01 prompt"
```

---

### Task 2: Implement the negative examples block

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php` — insert after line 146 (end of VERBOTE), before line 148 (`## Denkschritt`)

**Step 1: Add the negative examples HEREDOC**

Insert a new `$negativbeispiele` variable before the `return <<<INSTRUCTIONS` block (between the `$startSequenzen` assignment ending at line 130 and the `return` at line 132). Then embed `{$negativbeispiele}` in the INSTRUCTIONS heredoc between VERBOTE and Denkschritt.

Add this variable assignment after line 130 (`SEQ);`):

```php
        $negativbeispiele = $this->adaptFormality(<<<'NEG'
        ## Negativbeispiele (SO NICHT generieren!)

        SCHLECHT (zu generisch, kein Bezug zum Belief):
        "Vermutlich haben Sie sich schon oft gefragt, ob es bessere Angebote gibt, oder?"
        → Passt auf jede Branche, greift keinen konkreten Belief auf. Der C-Teil muss sich direkt aus einem bereitgestellten Belief ableiten.

        SCHLECHT (halluziniert Fakten):
        "Vermutlich wissen Sie, dass 73% aller Kunden mit ihrem Anbieter unzufrieden sind, oder?"
        → Erfindet eine Statistik die nicht im Kontext steht. Verwende KEINE Zahlen oder Fakten die nicht geliefert wurden.

        SCHLECHT (steife Schriftsprache):
        "Unter Umstaenden haben Sie die Erfahrung gemacht, dass die Qualitaet der angebotenen Dienstleistungen nicht Ihren Erwartungen entsprach, nicht wahr?"
        → Klingt wie ein Behoerdenbrief. Wirklichkeiten muessen wie gesprochenes Deutsch klingen.

        SCHLECHT (Anrede-Wechsel):
        "Vermutlich hast du dich schon gefragt, ob Sie den richtigen Anbieter haben, oder?"
        → Wechselt mitten im Satz zwischen Du und Sie. Die Anrede-Form muss durchgehend konsistent sein.

        SCHLECHT (kein Ja-Zwang):
        "Moeglicherweise haben Sie schon mal ein Angebot abgelehnt, weil der Preis zu hoch war, stimmt's?"
        → Der Kunde kann hier problemlos mit Nein antworten. Jede Wirklichkeit MUSS so formuliert sein, dass nur Ja als Antwort moeglich ist.
        NEG);
```

Then in the INSTRUCTIONS heredoc, insert `{$negativbeispiele}` between the VERBOTE section (line 146) and the Denkschritt section (line 148). The insertion point is after the line `- Bei Unsicherheit allgemeiner formulieren statt etwas Falsches zu behaupten` and before `## Denkschritt vor der Generierung (PFLICHT)`:

```
        - Bei Unsicherheit allgemeiner formulieren statt etwas Falsches zu behaupten

        {$negativbeispiele}

        ## Denkschritt vor der Generierung (PFLICHT)
```

**Step 2: Run the test from Task 1**

Run: `php artisan test --compact --filter="negative examples section"`
Expected: PASS

**Step 3: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php
git commit -m "feat: add negative examples to Stage01WarmUpAgent prompt"
```

---

### Task 3: Write failing test — Du-Form adaptation of negative examples

**Files:**
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php` (append after the test from Task 1)

**Step 1: Write the failing test**

```php
test('negative examples adapt to Du-Form when formality is Du', function () {
    $script = Script::factory()->create(['formality' => Formality::Du]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    // The Sie-form negative examples should be transformed
    expect($instructions)
        ->toContain('SO NICHT')
        ->not->toContain('haben Sie sich schon oft gefragt')
        ->not->toContain('wissen Sie, dass')
        ->not->toContain('haben Sie die Erfahrung gemacht')
        ->not->toContain('haben Sie schon mal ein Angebot')
        ->toContain('hast du dich schon oft gefragt')
        ->toContain('du gerade');
});
```

**Step 2: Run test to verify it passes**

This test should already pass because the HEREDOC is wrapped in `adaptFormality()`. Run it to confirm.

Run: `php artisan test --compact --filter="negative examples adapt"`
Expected: PASS (already works via `adaptFormality()`)

**Step 3: Write the Sie-Form counterpart test**

```php
test('negative examples keep Sie-Form when formality is Sie', function () {
    $script = Script::factory()->create(['formality' => Formality::Sie]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('SO NICHT')
        ->toContain('haben Sie sich schon oft gefragt')
        ->toContain('wissen Sie, dass');
});
```

**Step 4: Run both formality tests**

Run: `php artisan test --compact --filter="negative examples"`
Expected: All 3 negative example tests PASS

**Step 5: Commit**

```bash
git add tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "test: verify negative examples adapt to formality setting"
```

---

### Task 4: Run full test suite and format

**Step 1: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 2: Run the full Stage01WarmUpAgent test suite**

Run: `php artisan test --compact tests/Feature/Ai/Stage01WarmUpAgentTest.php`
Expected: All tests PASS, no regressions

**Step 3: Final commit if Pint changed anything**

```bash
git add -A
git commit -m "style: apply Pint formatting"
```
