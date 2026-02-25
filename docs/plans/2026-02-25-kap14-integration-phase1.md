# Kapitel 14 Integration — Phase 1 Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Rewrite the Stufe 1 prompt to integrate Sicherheits-Pacing, Gedankenlesen-Framing, Entscheidungshelfer-Rolle, and Realitaets-Synchronisation — replacing the "Ja-Zwang" paradigm with "Gedankenlesen" throughout.

**Architecture:** Pure prompt-text changes in 3 files (`Stage01WarmUpAgent.php`, `StageAgent.php`, `EbenenResonanz.php`). No new models, enums, migrations, or UI changes. TDD: update tests first, verify they fail, then change prompt text to make them pass.

**Tech Stack:** PHP 8.4, Pest 4, Laravel 12

**Design Doc:** `docs/plans/2026-02-25-kap14-integration-design.md` (Sections 4.1–4.9)

---

## Task 1: Rename "Ja-Zwang" to "Gedankenlesen" in tests

**Files:**
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php:190-197, 791-802`
- Modify: `tests/Unit/Ai/Agents/QualityEvaluatorAgentTest.php:22-23`

**Step 1: Update `test_agent_instructions_contain_ja_zwang_rule` (line 190–197)**

Rename test and change assertion:

```php
test('agent instructions contain gedankenlesen rule', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('Gedankenlesen');
});
```

**Step 2: Update `test_agent_instructions_contain_ja_zwang_self_check_in_reasoning_step` (line 791–802)**

Rename test and change assertions:

```php
test('agent instructions contain gedankenlesen check in reasoning step', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('GEDANKENLESEN-CHECK')
        ->toContain('innerlich nicken')
        ->toContain('Woher weiss der das')
        ->toContain('umformulieren');
});
```

**Step 3: Update QualityEvaluatorAgentTest (line 22–23)**

Change `'Ja-Zwang'` to `'Gedankenlesen'`:

```php
    expect($instructions)
        ->toContain('Gedankenlesen')
        ->toContain('Belief-Stimmigkeit')
```

**Step 4: Run tests to verify they fail**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="gedankenlesen"`

Expected: FAIL (instructions still contain "Ja-Zwang", not "Gedankenlesen")

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="QualityEvaluatorAgentTest"`

Expected: FAIL (instructions still contain "Ja-Zwang")

---

## Task 2: Add test for Psychologisches Fundament

**Files:**
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Add new test after line 197 (after the renamed gedankenlesen rule test)**

```php
test('agent instructions contain psychologisches fundament with weltmodell and realitaets-synchronisation', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Psychologisches Fundament')
        ->toContain('VERTRAUEN')
        ->toContain('Weltmodell')
        ->toContain('Realitaets-Synchronisation')
        ->toContain('Aufwaermphase');
});
```

**Step 2: Run test to verify it fails**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="psychologisches_fundament"`

Expected: FAIL (no Psychologisches Fundament section yet)

---

## Task 3: Add test for Entscheidungshelfer role

**Files:**
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Add new test**

```php
test('agent instructions contain entscheidungshelfer role instead of ja-erzwinger', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Entscheidungshelfer')
        ->toContain('Woher weiss der das')
        ->not->toContain('Ja" beim Kunden erzwingen');
});
```

**Step 2: Run test to verify it fails**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="entscheidungshelfer"`

Expected: FAIL (role still says "Ja erzwingen")

---

## Task 4: Add test for B-Teil/C-Teil zone annotations

**Files:**
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Add new test**

```php
test('agent instructions annotate b-teil as gedankenlesen-zone and c-teil as pacing-zone', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('GEDANKENLESEN-ZONE')
        ->toContain('PACING-ZONE');
});
```

**Step 2: Run test to verify it fails**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="gedankenlesen_zone"`

Expected: FAIL

---

## Task 5: Add test for Sicherheits-Gradient in Kybernetische Kette

**Files:**
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Add new test**

```php
test('agent instructions contain sicherheits-gradient in kybernetische kette', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('KEINE direkte')  // Block 1: no "Sie"
        ->toContain('Sie kennen das vielleicht');  // Block 2: "Sie" erlaubt
});
```

**Step 2: Run test to verify it fails**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="sicherheits_gradient"`

Expected: FAIL

---

## Task 6: Add test for Sicherheits-Pacing in EbenenResonanz

**Files:**
- Modify: `tests/Unit/Support/EbenenResonanzTest.php`

**Step 1: Add new test**

```php
it('includes sicherheits-pacing instruction per layer in allLayersPrompt', function () {
    $prompt = EbenenResonanz::allLayersPrompt();

    expect($prompt)
        ->toContain('SICHERHEITS-PACING')
        ->toContain('NUR mit "man"')  // Environment layer
        ->toContain('Direkte, warme');  // Values layer
});
```

**Step 2: Run test to verify it fails**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="sicherheits_pacing"`

Expected: FAIL

---

## Task 7: Add test for updated reasoning chain (8 steps)

**Files:**
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Add new test**

```php
test('agent instructions contain beduerfnis-kompass and sicherheits-gradient-check in reasoning', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('BEDUERFNIS-KOMPASS')
        ->toContain('Grundbeduerfnisse')
        ->toContain('SICHERHEITS-GRADIENT-CHECK');
});
```

**Step 2: Run test to verify it fails**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="beduerfnis_kompass"`

Expected: FAIL

---

## Task 8: Run ALL new/updated tests to confirm they all fail

**Step 1: Run the full test suite for the agent**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="Stage01WarmUpAgentTest"`

Expected: Multiple failures for the new/renamed tests. All OTHER existing tests should still PASS.

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="EbenenResonanzTest"`

Expected: 1 failure (sicherheits_pacing). Other tests PASS.

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="QualityEvaluatorAgentTest"`

Expected: 1 failure (Gedankenlesen). Other tests PASS.

**Step 2: Commit the test changes**

```bash
git add tests/Feature/Ai/Stage01WarmUpAgentTest.php tests/Unit/Support/EbenenResonanzTest.php tests/Unit/Ai/Agents/QualityEvaluatorAgentTest.php
git commit -m "test: add failing tests for Kap. 14 Gedankenlesen integration (Phase 1)"
```

---

## Task 9: Implement Psychologisches Fundament in Stage01WarmUpAgent

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php:28-83`

**Step 1: Add `psychologicalFoundationInstruction()` method**

Add this new private method to `Stage01WarmUpAgent` (after line 206, before `startSequencesForTone`):

```php
private function psychologicalFoundationInstruction(): string
{
    return <<<'FOUNDATION'
    ## Psychologisches Fundament

    Dein einziges Ziel ist VERTRAUEN. Vertrauen entsteht nicht durch Argumente,
    sondern durch das Gefuehl, VERSTANDEN zu werden.

    Jeder Mensch traegt ein eigenes Weltmodell in sich -- geformt aus Erlebnissen,
    Meinungen, Aengsten und Sehnsuechten. Wenn das Weltmodell des Kunden und das
    des Verkaeufers aufeinandertreffen, entsteht in der Ueberlappung eine
    Schnittmenge: der Bereich, in dem beide gleich fuehlen und gleich erleben.
    Je groesser diese Schnittmenge, desto vertrauter erscheint der Verkaeufer.

    Dein Werkzeug ist die "Realitaets-Synchronisation": Du schwingst dich auf die
    Frequenz des Kunden ein, indem du (1) eine allgemein gueltige, unbestreitbare
    Realitaet benennst -- etwas, das keinen Widerspruch erzeugt (Sicherheits-Pacing),
    und (2) eines der fuenf Grundbeduerfnisse triggerst -- Profit, Sicherheit,
    Komfort, Ansehen oder Freude -- damit der Kunde spuert: Dieser Mensch versteht,
    was mir WIRKLICH wichtig ist (Beduerfnisse-Pacing).

    Wie ein Motor braucht ein Mensch eine Aufwaermphase. Wirklichkeit 1 oeffnet die
    Tuer einen Spalt -- halte sie einfach, denn zu viel Naehe wuerde die Tuer
    zuschlagen. Wirklichkeit 2 drueckt die Tuer weiter auf. Wirklichkeit 3 oeffnet
    sie ganz -- sei warm und verbindend.
    FOUNDATION;
}
```

**Step 2: Insert Fundament + rewrite Rolle in `instructions()` (lines 80–83)**

Replace lines 80–83:

```php
        return <<<INSTRUCTIONS
        ## Deine Rolle
        Du bist der "Venditorix Strategie-Fuchs", ein Weltklasse-Experte fuer Verkaufs-Kybernetik.
        Deine Aufgabe: Verwandle negative Kundenbedenken (Beliefs) in "unbestreitbare Wirklichkeiten", die ein unweigerliches "Ja" beim Kunden erzwingen und so massiv Vertrauen (Rapport) aufbauen.
```

With:

```php
        $foundation = $this->psychologicalFoundationInstruction();

        return <<<INSTRUCTIONS
        {$foundation}

        ## Deine Rolle
        Du bist der "Venditorix Strategie-Fuchs", ein Weltklasse-Experte fuer Verkaufs-Kybernetik.
        Deine Aufgabe: Verwandle negative Kundenbedenken (Beliefs) in "unbestreitbare Wirklichkeiten",
        die das Erleben des Kunden so praezise spiegeln, dass er denkt: "Woher weiss der das ueber mich?!"
        Du bist dabei kein Aufschwaetzer, sondern ein Entscheidungshelfer -- jemand, der dem Kunden hilft,
        die richtige Wahl zu treffen.
```

**Step 3: Run tests to verify Fundament + Rolle tests pass**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="psychologisches_fundament|entscheidungshelfer"`

Expected: PASS

---

## Task 10: Update Formel-Tabelle with zone annotations

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php:162-165`

**Step 1: Replace the B and C rows in the formula table**

Replace lines 163-164:

```
        | B | Wahrnehmungsbruecke | Filmbare Szene mit sensorischen Ankern (→ siehe KAMERA-REGEL). |
        | C | Volksglaubenssatz | Unbestreitbares Naturgesetz (→ siehe ABSTRAKTIONS-LIFT). MUSS ueber ein kausales Scharnier an B anknuepfen (→ siehe LOGIK-BRUECKE). |
```

With:

```
        | B | Wahrnehmungsbruecke | GEDANKENLESEN-ZONE: Filmbare Szene mit sensorischen Ankern (→ siehe KAMERA-REGEL). Hier spiegelst du KONKRETES Kunden-Erleben. |
        | C | Volksglaubenssatz | PACING-ZONE: Unbestreitbares Naturgesetz (→ siehe ABSTRAKTIONS-LIFT). Hier bleibst du ALLGEMEIN und unbestreitbar. MUSS ueber ein kausales Scharnier an B anknuepfen (→ siehe LOGIK-BRUECKE). |
```

**Step 2: Run test to verify it passes**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="gedankenlesen_zone"`

Expected: PASS

---

## Task 11: Update Kybernetische Kette with Sicherheits-Gradient

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php:110-117`

**Step 1: Replace the Kybernetische Kette table (lines 112-114)**

Replace:

```
        | Block 1 | Umwelt-Ebene | Leichtes Ja — Allgemeine Branchenwahrheit | Umwelt-Beliefs |
        | Block 2 | Erfahrungs-Ebene | Tieferes Ja — "Woher weiss der das?" Gefuehl | Erfahrungs-Beliefs |
        | Block 3 | Werte-Ebene | Verbindendes Ja — Fundament fuer die Zusammenarbeit | Werte-Beliefs |
```

With:

```
        | Block 1 | Umwelt-Ebene | Leichtes Ja — Allgemeine Branchenwahrheit. B-Teil: "man"/"die Branche" — KEINE direkte "Sie"-Ansprache. | Umwelt-Beliefs |
        | Block 2 | Erfahrungs-Ebene | Tieferes Ja — "Woher weiss der das?" Gefuehl. B-Teil: "Sie kennen das vielleicht" erlaubt. | Erfahrungs-Beliefs |
        | Block 3 | Werte-Ebene | Verbindendes Ja — Fundament fuer die Zusammenarbeit. B-Teil: Direkte, warme "Sie"-Ansprache. | Werte-Beliefs |
```

**Step 2: Run test to verify it passes**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="sicherheits_gradient"`

Expected: PASS

---

## Task 12: Rewrite Reasoning-Kette (7 → 8 steps)

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php:121-134`

**Step 1: Replace the reasoning steps (lines 123-134)**

Replace:

```
        Bevor du die Wirklichkeiten generierst, schreibe im Feld "reasoning" deinen genauen Plan:
        1. Welche Dornen-Woerter des Beliefs setze ich auf die Blacklist?
        2. Was ist die hoehere Wahrheit (Reframe-Logik) fuer den C-Teil? Wie formuliere ich sie als allgemeingueltiges Naturgesetz (NICHT woertlich kopieren)?
        3. Welches konkrete Szenario (Teil B) mit konkretem Ort, Handlung oder Gegenstand baue ich auf, das genau zu der Altersgruppe ({$ageGroup}) und Rolle ({$roleName}) passt? (Kamera-Regel: Nur filmbare Szenen!)
        4. JA-ZWANG-CHECK: Kann der Kunde auf meine fertige Formulierung mit "Nein" antworten? Wenn ja -> umformulieren! Vermeide Eroeffnungen wie "Haben Sie nicht manchmal das Gefuehl" (= erlaubt "Nein, eigentlich nicht").
        5. BRUECKEN-LOGIK pro Wirklichkeit: "MANGEL in B: [konkreter Mangel]. GESETZ in C: [Naturgesetz]. BRUECKE: [Mangel] beweist [Gesetz]."
        6. EBENEN-KALIBRIERUNG & GEFAELLE-CHECK: Pruefe fuer jede Wirklichkeit: Entspricht der Tonfall exakt dem Layer? (Block 1: Kuehl/Distanz, Block 2: Aktiv/Macher, Block 3: Warm/Resonanz). Kontrast-Beweis: Erklaere kurz, wie du sicherstellst, dass Block 3 emotional spuerbar 'naeher' am Kunden ist als Block 1 (z.B. durch Erickson'sche Nominalisierungen vs. Marktfakten).
        7. WARUM-KETTE pro Wirklichkeit:
           belief_kern: [Kern-Schmerz des Beliefs in 1-3 Woertern]
           gegenteil: [Das Gegenteil als Zustand, NICHT als Werbeversprechen]
           naturgesetz_prinzip: [Welches uebergeordnete Wirtschaftsprinzip macht das Gegenteil wahr?]
           → Die Kette ist dein psychologischer Kompass: Erst DENKEN (Kette), dann SCHREIBEN (A+B+C+D).
```

With:

```
        Bevor du die Wirklichkeiten generierst, schreibe im Feld "reasoning" deinen genauen Plan:
        1. BEDUERFNIS-KOMPASS: Welches der 5 Grundbeduerfnisse (Profit, Sicherheit, Komfort, Ansehen, Freude) steckt hinter diesem Belief? Dies steuert die Richtung des C-Teils.
        2. Welche Dornen-Woerter des Beliefs setze ich auf die Blacklist?
        3. Was ist die hoehere Wahrheit (Reframe-Logik) fuer den C-Teil? Wie formuliere ich sie als allgemeingueltiges Naturgesetz -- gefiltert durch das erkannte Grundbeduerfnis (NICHT woertlich kopieren)?
           WARUM-KETTE: belief_kern → gegenteil → naturgesetz_prinzip (Erst DENKEN, dann SCHREIBEN)
        4. Welches konkrete Szenario (Teil B) mit konkretem Ort, Handlung oder Gegenstand baue ich auf, das genau zu der Altersgruppe ({$ageGroup}) und Rolle ({$roleName}) passt? (Kamera-Regel: Nur filmbare Szenen!)
        5. GEDANKENLESEN-CHECK: Wuerde der Kunde bei dieser Formulierung innerlich nicken und denken "Woher weiss der das?"? Wenn nein → umformulieren! Eine Binsenweisheit, der niemand widerspricht, reicht NICHT — der Kunde muss sich ERKANNT fuehlen.
        6. BRUECKEN-LOGIK pro Wirklichkeit: "MANGEL in B: [konkreter Mangel]. GESETZ in C: [Naturgesetz]. BRUECKE: [Mangel] beweist [Gesetz]."
        7. SICHERHEITS-GRADIENT-CHECK: Block 1 = "man"/Branche (KEINE "Sie"-Ansprache)? Block 2 = Uebergang ("Sie vielleicht")? Block 3 = persoenliche "Sie"-Ansprache? Wenn der Gradient verletzt ist → anpassen!
        8. EBENEN-KALIBRIERUNG & GEFAELLE-CHECK: Pruefe fuer jede Wirklichkeit: Entspricht der Tonfall exakt dem Layer? (Block 1: Kuehl/Distanz, Block 2: Aktiv/Macher, Block 3: Warm/Resonanz). Kontrast-Beweis: Erklaere kurz, wie du sicherstellst, dass Block 3 emotional spuerbar 'naeher' am Kunden ist als Block 1 (z.B. durch Erickson'sche Nominalisierungen vs. Marktfakten).
```

**Step 2: Run test to verify it passes**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="beduerfnis_kompass|gedankenlesen"`

Expected: PASS

---

## Task 13: Update Qualitaetsregeln

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php:201`

**Step 1: Replace the Ja-Zwang quality rule (line 201)**

Replace:

```
        - Ja-Zwang: Jede Frage MUSS so formuliert sein, dass der Kunde nur "Ja" sagen kann.
```

With:

```
        - Gedankenlesen: Jede Wirklichkeit MUSS so formuliert sein, dass der Kunde innerlich nickt und denkt "Woher weiss der das?" -- nicht bloss hoeflich zustimmt, sondern sich ERKANNT fuehlt.
```

**Step 2: Run the renamed gedankenlesen rule test**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="gedankenlesen_rule"`

Expected: PASS

---

## Task 14: Update StageAgent Reframe-Label

**Files:**
- Modify: `app/Ai/Agents/StageAgent.php:381`

**Step 1: Replace "ZWINGENDE REFRAME-LOGIK" (line 381)**

Replace:

```php
                $line .= "\n   -> ZWINGENDE REFRAME-LOGIK (Nur dies fuer Teil C nutzen): \"{$belief->positive_reframe_logic}\"";
```

With:

```php
                $line .= "\n   -> RICHTUNGS-IMPULS (Kompass fuer Teil C, nicht woertlich uebernehmen): \"{$belief->positive_reframe_logic}\"";
```

**Step 2: Run stage agent tests to ensure nothing breaks**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="StageAgentTest"`

Expected: ALL PASS (no test asserted "ZWINGENDE REFRAME-LOGIK" text)

---

## Task 15: Add Sicherheits-Pacing to EbenenResonanz

**Files:**
- Modify: `app/Support/EbenenResonanz.php:62-81`

**Step 1: Add Sicherheits-Pacing line to `promptFragment()` method**

Replace the `promptFragment()` method (lines 62-81):

```php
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

    $sicherheitsPacing = match ($layer) {
        PsychologicalLayer::Environment => 'SICHERHEITS-PACING: Adressierung im B-Teil NUR mit "man", "die Branche", "in der Branche". KEINE "Sie"- oder "Ihr"-Ansprache im B-Teil.',
        PsychologicalLayer::Experience => 'SICHERHEITS-PACING: "Sie kennen das vielleicht" und "Sie haben sicher auch schon" sind erlaubt. Mischung aus "man" und "Sie".',
        PsychologicalLayer::Values => 'SICHERHEITS-PACING: Direkte, warme "Sie"-Ansprache. Persoenlich und verbindend.',
    };

    return <<<PROMPT
    ### {$layer->label()} ({$modus})
    - Tonalitaet: {$profil->tonalitaet}
    - Leit-Impuls: "{$profil->leitImpuls}"
    - Satzbau: Maximal ca. {$profil->maxWordsPerSentence} Woerter pro Satz.
    - Anker-Begriffe (bevorzugt verwenden): {$markers}
    - VERBOTEN auf dieser Ebene: {$forbidden}
    - {$sicherheitsPacing}
    PROMPT;
}
```

**Step 2: Run test to verify it passes**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="EbenenResonanzTest"`

Expected: ALL PASS (including the new sicherheits_pacing test)

---

## Task 16: Update Few-Shot Block 1 B-Teile to "man" pattern

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php:394-512` (fallbackFewShots)

**Step 1: Update Scenario 1 (IT/Cloud) Block 1 B-Teil (line 398-399)**

Replace:

```php
'b_teil' => 'haben Sie auch schon einmal morgens das Logfile geoeffnet und gesehen, wie IP-Adressen aus Fernost im Sekundentakt auftauchen, waehrend der Server-Luefter auf Hochtouren laeuft und am Monitor eine rote Warnung nach der anderen aufblinkt, da',
```

With:

```php
'b_teil' => 'kennt man das in der IT nur zu gut: Man oeffnet morgens das Logfile und sieht, wie IP-Adressen aus Fernost im Sekundentakt auftauchen, waehrend der Server-Luefter auf Hochtouren laeuft und am Monitor eine rote Warnung nach der anderen aufblinkt, da',
```

**Step 2: Update Scenario 2 (Handwerk) Block 1 B-Teil (line 445)**

Replace:

```php
'b_teil' => 'kennen Sie das auch: Plastikfolie ueber dem Sofa, eine feine Staubschicht auf dem Esstisch und der Nachbar, der ueber den Zaun guckt und fragt, wann es denn endlich fertig wird, da',
```

With:

```php
'b_teil' => 'kennt man das im Handwerk nur zu gut: Plastikfolie ueber dem Sofa, eine feine Staubschicht auf dem Esstisch und der Nachbar, der ueber den Zaun guckt und fragt, wann es denn endlich fertig wird, da',
```

**Step 3: Update Scenario 3 (Beratung) Block 1 B-Teil (line 492)**

Replace:

```php
'b_teil' => 'kennen Sie diesen Moment im dritten Meeting, wenn dieselbe PowerPoint-Folie aufleuchtet, eine unbequeme Frage im Raum haengt und niemand sie ausspricht, da',
```

With:

```php
'b_teil' => 'kennt man das in der Beratungsbranche nur zu gut: Im dritten Meeting leuchtet dieselbe PowerPoint-Folie auf, eine unbequeme Frage haengt im Raum und niemand spricht sie aus, da',
```

**Step 4: Run fallback few-shot tests to verify nothing breaks**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="fallback"`

Expected: ALL PASS

---

## Task 17: Update Few-Shot reasoning chains

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php:394, 441, 488` (reasoning fields in fallbackFewShots)

**Step 1: Update Scenario 1 (IT/Cloud) reasoning (line 394)**

Add BEDUERFNIS-KOMPASS and GEDANKENLESEN-CHECK to the beginning and middle of the reasoning string. Replace `WARUM-KETTE Wirklichkeit 1` prefix with `BEDUERFNIS-KOMPASS: Sicherheit (Kontrollverlust → Wunsch nach Kontrolle)\n\nWARUM-KETTE Wirklichkeit 1`. Add `SICHERHEITS-GRADIENT-CHECK: Block 1 = "man"/Branche ✓` and `GEDANKENLESEN-CHECK: Wuerde ein IT-Leiter innerlich nicken? Logfile, IP-Adressen, rote Warnungen — ja, das kennt er. ✓` at the end of the reasoning string.

**Step 2: Update Scenario 2 and 3 reasoning similarly**

Same pattern: Add BEDUERFNIS-KOMPASS, GEDANKENLESEN-CHECK, SICHERHEITS-GRADIENT-CHECK references.

**Step 3: Run tests**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="hochkontrast_fallback|warum_kette"`

Expected: ALL PASS (test checks for `belief_kern`, `gegenteil`, `naturgesetz_prinzip`, `MANGEL`, `BRUECKE` — all still present)

---

## Task 18: Update QualityEvaluatorAgent "Ja-Zwang" → "Gedankenlesen"

**Files:**
- Modify: `app/Ai/Agents/QualityEvaluatorAgent.php`

**Step 1: Find and replace "Ja-Zwang" with "Gedankenlesen" in the instructions and schema**

Search for all occurrences of `Ja-Zwang` and `ja_zwang` in the file:
- In instructions text: Replace evaluation criterion description
- In schema: Replace `'ja_zwang'` key with `'gedankenlesen_effekt'`

Note: Check if the `ja_zwang` key is referenced anywhere else in the codebase (e.g., in benchmark comparison views, evaluation rendering, etc.) and update those references too.

**Step 2: Run QualityEvaluatorAgent tests**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="QualityEvaluatorAgentTest"`

Expected: ALL PASS

---

## Task 19: Run full test suite and fix any regressions

**Step 1: Run the entire test suite**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact`

Expected: ALL PASS. If any test fails, investigate and fix before committing.

Likely tests to check closely:
- `test_agent_instructions_contain_quality_rule_about_emotional_depth` — may assert "Ja-Zwang" somewhere
- `test_agent_instructions_contain_reasoning_step_section` — checks for "Denkschritt" and "Dornen-Woerter" (should still pass)
- `it_has_hochkontrast_fallback_few_shots_with_warum_kette_reasoning` — checks reasoning contains `belief_kern` etc. (should still pass)

**Step 2: Run Pint formatter**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat vendor/bin/pint --dirty --format agent`

Expected: No formatting issues, or auto-fixed.

**Step 3: Commit the implementation**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php app/Ai/Agents/StageAgent.php app/Support/EbenenResonanz.php app/Ai/Agents/QualityEvaluatorAgent.php
git commit -m "feat: integrate Kap. 14 Gedankenlesen paradigm into Stufe 1 prompts (Phase 1)

Replace Ja-Zwang with Gedankenlesen-Check, add Psychologisches Fundament
(Weltmodell, Realitaets-Synchronisation, Entscheidungshelfer), implement
Sicherheits-Gradient in EbenenResonanz, annotate B-Teil as Gedankenlesen-Zone
and C-Teil as Pacing-Zone, add Beduerfnis-Kompass to reasoning chain."
```

---

## Task 20: Manual verification with Benchmark run

**Step 1: Run a Benchmark with the Automobil scenario**

Use the application UI to run a benchmark with the "Automobil — Skeptischer Privatkunde" scenario.

**Step 2: Verify in the output:**

- [ ] Block 1 B-Teil uses "man"/"die Branche" (NOT "Sie")
- [ ] Block 2 B-Teil uses "Sie vielleicht" or similar transition
- [ ] Block 3 B-Teil uses direct "Sie" address
- [ ] C-Teile are allgemein/unbestreitbar (Pacing-Zone)
- [ ] Reasoning contains BEDUERFNIS-KOMPASS step
- [ ] Reasoning contains GEDANKENLESEN-CHECK step
- [ ] Reasoning contains SICHERHEITS-GRADIENT-CHECK step
- [ ] No "Ja-Zwang" or "Ja erzwingen" in any output

If the output quality is satisfactory, Phase 1 is complete.

---

## Summary of all changes

| File | Lines | Change |
|------|-------|--------|
| `Stage01WarmUpAgent.php` | 80-83 | + Fundament method call, rewrite Rolle |
| `Stage01WarmUpAgent.php` | 112-114 | + Sicherheits-Gradient in Kette |
| `Stage01WarmUpAgent.php` | 123-134 | Reasoning 7→8 steps, Gedankenlesen-Check |
| `Stage01WarmUpAgent.php` | 163-164 | B=Gedankenlesen-Zone, C=Pacing-Zone |
| `Stage01WarmUpAgent.php` | 201 | Ja-Zwang → Gedankenlesen quality rule |
| `Stage01WarmUpAgent.php` | 206+ | + `psychologicalFoundationInstruction()` method |
| `Stage01WarmUpAgent.php` | 394-512 | Block 1 B-Teile + reasoning chains |
| `StageAgent.php` | 381 | ZWINGENDE → RICHTUNGS-IMPULS |
| `EbenenResonanz.php` | 62-81 | + Sicherheits-Pacing in `promptFragment()` |
| `QualityEvaluatorAgent.php` | multiple | ja_zwang → gedankenlesen_effekt |
| `Stage01WarmUpAgentTest.php` | 190-197, 791-802 | Rename Ja-Zwang tests |
| `Stage01WarmUpAgentTest.php` | new | 5 new tests for Kap. 14 concepts |
| `EbenenResonanzTest.php` | new | 1 new Sicherheits-Pacing test |
| `QualityEvaluatorAgentTest.php` | 22-23 | Ja-Zwang → Gedankenlesen |
