# Stage01 B-Teil Technique Catalog Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Replace the under-specified 5-word B-Teil section in Stage01WarmUpAgent's prompt with a structured technique catalog of 6 named techniques, each with examples and context hints.

**Architecture:** Single-file prompt change in `Stage01WarmUpAgent::instructions()` replacing the `### Typ B` block (~6 lines) with a ~25 line technique catalog. One test updated, one test added. No model/migration/frontend changes.

**Tech Stack:** PHP 8.4, Laravel 12, Pest 4

---

### Task 1: Update B-Teil test to expect new technique catalog

**Files:**
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php:65-77`

**Step 1: Rewrite the existing B-Teil test**

Replace the test `agent instructions contain type B perception verbs` (lines 65-77) with a test that checks for the new structure:

```php
test('agent instructions contain B-Teil technique catalog', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Wahrnehmungsbruecke')
        ->toContain('Erfahrungsfrage')
        ->toContain('Emotionaler Zustand')
        ->toContain('Szenario-Aufbau')
        ->toContain('Charakter-Attribution')
        ->toContain('Bedingungs-Bruecke')
        ->toContain('Kontext-Bruecke')
        ->toContain('Wahrnehmungsverb');
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="B-Teil technique catalog"`
Expected: FAIL — the current prompt still has the old `Wahrnehmungsverben` block.

---

### Task 2: Replace B-Teil block in prompt

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php:151-156`

**Step 1: Replace the Typ B block**

Replace lines 151-156 (the old `### Typ B: Wahrnehmungsverben` block):

```
        ### Typ B: Wahrnehmungsverben (baue eines ein)
        - gesehen
        - erlebt
        - gehoert
        - gefuehlt
        - Gedanken machen
```

With the new technique catalog:

```
        ### Typ B: Wahrnehmungsbruecke (der kreative Kern)

        Der B-Teil verbindet die Startsequenz (A) mit dem Volksglaubenssatz (C).
        Er ist NICHT nur ein einzelnes Verb — er baut eine emotionale Szene auf,
        die den Kunden in eine nachfuehlbare Erfahrung hineinzieht.

        Waehle eine der folgenden Techniken passend zum Kontext:

        1. **Erfahrungsfrage** — Fragt nach einer konkreten Vergangenheitserfahrung des Kunden.
           Beispiel: "haben Sie hierzu bereits ... [C]"
           Passt besonders bei: skeptischen oder erfahrenen Kunden

        2. **Emotionaler Zustand** — Spiegelt ein aktuelles Gefuehl oder einen Wunsch des Kunden.
           Beispiel: "sind Sie schon neugierig, ... [C]"
           Passt besonders bei: neugierigen oder aufgeschlossenen Kunden

        3. **Szenario-Aufbau** — Baut eine nachfuehlbare Szene auf, in der sich der Kunde wiedererkennt.
           Beispiel: "man hin und wieder von Verkaeufern angesprochen wird, ... [C]"
           Passt besonders bei: genervten oder ueberforderten Kunden

        4. **Charakter-Attribution** — Schreibt dem Kunden eine positive Eigenschaft zu.
           Beispiel: "sich gerne ueberzeugen laesst, wenn ... [C]"
           Passt besonders bei: Entscheidern und selbstbewussten Zielgruppen

        5. **Bedingungs-Bruecke** — Stellt eine Wenn-Bedingung auf die zum Glaubenssatz fuehrt.
           Beispiel: "man den richtigen Partner hat, ... [C]"
           Passt besonders bei: Partnerschaften, langfristigen Entscheidungen

        6. **Kontext-Bruecke** — Verbindet direkt mit einem Wert oder einer Motivation des Kunden.
           Beispiel: "fuer sein hart verdientes Geld auch wirklich ... [C]"
           Passt besonders bei: preisbewussten oder qualitaetsorientierten Kunden

        Kombiniere die Technik mit einem Wahrnehmungsverb (gesehen, erlebt, gehoert, gefuehlt,
        Gedanken gemacht) wo es natuerlich passt — aber erzwinge es nicht.
        Variiere die Techniken ueber die Wirklichkeiten hinweg.
```

**Step 2: Also update the formula table description for B (line 97)**

Replace:
```
        | B | Wahrnehmung / Gefuehl / Taetigkeit | Ein Verb des Wahrnehmens oder Erlebens |
```

With:
```
        | B | Wahrnehmungsbruecke | Baut eine emotionale Szene zwischen A und C auf |
```

**Step 3: Run the new test to verify it passes**

Run: `php artisan test --compact --filter="B-Teil technique catalog"`
Expected: PASS

**Step 4: Run all Stage01WarmUpAgent tests**

Run: `php artisan test --compact --filter="Stage01WarmUpAgentTest"`
Expected: All pass. The `syntax formula A+B+C+D` test (line 35) checks for `Wahrnehmung` which is still present in the formula table as `Wahrnehmungsbruecke`.

---

### Task 3: Run Pint and commit

**Step 1: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 2: Run full test suite for stage01**

Run: `php artisan test --compact --filter="Stage01"`
Expected: All tests pass.

**Step 3: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat: replace B-Teil perception verbs with structured technique catalog in Stage01WarmUpAgent"
```
