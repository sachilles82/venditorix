# Native KI-Anrede Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** `adaptFormality()` und `SIE_ZU_DU_MAPPINGS` aus Stage01WarmUpAgent entfernen und durch verstaerkte Prompt-Instruktion in der Formality-Enum ersetzen.

**Architecture:** Alle Prompt-Texte (Startsequenzen, Negativbeispiele, Few-Shot-Beispiele) bleiben in der kanonischen Sie-Form. Die KI steuert die Anrede nativ ueber die verstaerkte `promptInstruction()`. Keine Nachbearbeitung der KI-Ausgabe noetig (war auch vorher nicht der Fall).

**Tech Stack:** PHP 8.4, Laravel 12, Pest 4

---

### Task 1: Formality-Enum promptInstruction verstaerken

**Files:**
- Modify: `app/Enums/Formality.php:18-24`
- Test: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Write the failing test**

Bestehenden Test `agent instructions contain formality instruction` (Zeile 270) erweitern:

```php
test('agent instructions contain formality instruction', function () {
    $script = Script::factory()->create([
        'formality' => Formality::Du,
    ]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Du-Form')
        ->toContain('grammatikalische Korrektheit')
        ->toContain('Wechsle unter keinen Umstaenden');
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="agent instructions contain formality instruction"`
Expected: FAIL — `grammatikalische Korrektheit` not found

**Step 3: Implement the Formality-Enum change**

In `app/Enums/Formality.php`, replace `promptInstruction()`:

```php
public function promptInstruction(): string
{
    return match ($this) {
        self::Sie => 'Schreibe alle Ausgaben konsequent in der Sie-Form (Sie, Ihnen, Ihr). '
            . 'Achte auf grammatikalische Korrektheit in allen Kasus (Nominativ, Dativ, Akkusativ). '
            . 'Wechsle unter keinen Umstaenden zur Du-Form.',
        self::Du => 'Schreibe alle Ausgaben konsequent in der Du-Form (du, dir, dein). '
            . 'Achte auf grammatikalische Korrektheit in allen Kasus (Nominativ, Dativ, Akkusativ). '
            . 'Wechsle unter keinen Umstaenden zur Sie-Form. '
            . 'Hinweis: Referenzbeispiele im Prompt koennen in Sie-Form vorliegen — generiere trotzdem ausschliesslich in Du-Form.',
    };
}
```

**Step 4: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter="agent instructions contain formality instruction"`
Expected: PASS

**Step 5: Commit**

```bash
git add app/Enums/Formality.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat: strengthen formality prompt instruction with grammar and switch rules"
```

---

### Task 2: adaptFormality und SIE_ZU_DU_MAPPINGS entfernen

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php`

**Step 1: Entferne `SIE_ZU_DU_MAPPINGS` Konstante**

Loesche Zeilen 18-46 (die gesamte `private const SIE_ZU_DU_MAPPINGS` Array).

**Step 2: Entferne `adaptFormality()` Methode**

Loesche Zeilen 54-65 (die gesamte Methode).

**Step 3: Entferne `$this->adaptFormality()` Aufrufe in `instructions()`**

In der `instructions()` Methode:

- `$startSequenzen = $this->adaptFormality(<<<'SEQ' ... SEQ);` → `$startSequenzen = <<<'SEQ' ... SEQ;`
- `$negativbeispiele = $this->adaptFormality(<<<'NEG' ... NEG);` → `$negativbeispiele = <<<'NEG' ... NEG;`

**Step 4: Entferne `$this->adaptFormality()` Aufrufe in `messages()`**

Ersetze alle `$this->adaptFormality($example->block_X)` durch `$example->block_X` (4 Stellen in der Library-Schleife).

Ersetze alle `$this->adaptFormality('...')` in den Fallback-Beispielen durch den blanken String (6 Stellen).

**Step 5: Run alle Agent-Tests**

Run: `php.bat artisan test --compact --filter="Stage01WarmUpAgentTest"`
Expected: Einige Tests FAIL (die adaptFormality-spezifischen), die meisten PASS.

**Step 6: Commit (WIP)**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php
git commit -m "refactor: remove adaptFormality and SIE_ZU_DU_MAPPINGS from Stage01WarmUpAgent"
```

---

### Task 3: Tests anpassen

**Files:**
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Tests zu LOESCHEN** (testen entfernte Funktionalitaet):

1. `adaptFormality transforms Sie-Form to Du-Form` (Zeile 374)
2. `adaptFormality returns text unchanged for Sie-Form` (Zeile 388)

**Tests zu UMSCHREIBEN** (Startsequenzen/Beispiele sind jetzt immer in Sie-Form):

3. `instructions adapt Startsequenzen to Du-Form when formality is Du` (Zeile 419) → Umkehren: Pruefen dass Startsequenzen IMMER in Sie-Form stehen, unabhaengig von Formality:

```php
test('instructions contain Startsequenzen in canonical Sie-Form regardless of formality', function () {
    $script = Script::factory()->create(['formality' => Formality::Du]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Kommt es Ihnen')
        ->toContain('Haben Sie nicht manchmal auch das Gefuehl')
        ->toContain('Sie sind ein Mensch');
});
```

4. `fallback few-shot examples adapt to Du-Form when formality is Du` (Zeile 469) → Umschreiben: Pruefen dass Sie-Form erhalten bleibt:

```php
test('fallback few-shot examples use canonical Sie-Form regardless of formality', function () {
    $script = Script::factory()->create(['formality' => Formality::Du]);
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    $assistantContent = collect($messageArray)
        ->filter(fn (Message $m) => $m->role->value === 'assistant')
        ->map(fn (Message $m) => $m->content)
        ->implode(' ');

    expect($assistantContent)
        ->toContain('haben Sie sich');
});
```

5. `library few-shot examples adapt to Du-Form when formality is Du` (Zeile 509) → Umschreiben: Pruefen dass Library-Beispiele unveraendert durchgereicht werden:

```php
test('library few-shot examples use original form regardless of formality', function () {
    $this->seed(StageLibraryExampleSeeder::class);
    $script = Script::factory()->create(['formality' => Formality::Du]);
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    // Library examples should be passed through without formality adaptation
    $assistantMessages = collect($messageArray)
        ->filter(fn (Message $m) => $m->role->value === 'assistant');

    expect($assistantMessages)->not->toBeEmpty();
});
```

6. `negative examples adapt to Du-Form when formality is Du` (Zeile 562) → Umschreiben: Pruefen dass Negativbeispiele immer in Sie-Form stehen:

```php
test('negative examples use canonical Sie-Form regardless of formality', function () {
    $script = Script::factory()->create(['formality' => Formality::Du]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('SO NICHT')
        ->toContain('haben Sie sich schon oft gefragt')
        ->toContain('wissen Sie, dass');
});
```

**Tests die UNVERAENDERT bleiben** (pruefen Sie-Form-Beibehaltung):

7. `instructions keep Sie-Form Startsequenzen when formality is Sie` (Zeile 457) — bleibt
8. `fallback few-shot examples keep Sie-Form when formality is Sie` (Zeile 492) — bleibt
9. `negative examples keep Sie-Form when formality is Sie` (Zeile 579) — bleibt

**Step 1: Alle Test-Aenderungen durchfuehren**

Loesche Tests 1-2, schreibe Tests 3-6 um wie oben beschrieben.

**Step 2: Run alle Agent-Tests**

Run: `php.bat artisan test --compact --filter="Stage01WarmUpAgentTest"`
Expected: ALL PASS

**Step 3: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 4: Commit**

```bash
git add tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "test: adapt Stage01WarmUpAgent tests for native formality handling"
```

---

### Task 4: Gesamttest und finaler Check

**Step 1: Gesamte Testsuite fuer den Agent**

Run: `php.bat artisan test --compact --filter="Stage01WarmUpAgentTest"`
Expected: ALL PASS

**Step 2: Pint auf alle geaenderten Dateien**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 3: Finaler Commit (falls Pint Aenderungen gemacht hat)**

```bash
git add -A
git commit -m "style: apply pint formatting"
```
