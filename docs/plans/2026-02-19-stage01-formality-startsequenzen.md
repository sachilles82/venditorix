# Startsequenzen-Formality-Adaption Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Eliminate the Sie/Du contradiction in Stage01WarmUpAgent by dynamically transforming Sie-Form text to Du-Form when `Formality::Du` is selected.

**Architecture:** A `str_replace` mapping table (`SIE_ZU_DU_MAPPINGS` constant) with a private `adaptFormality()` method in `Stage01WarmUpAgent`. Applied to Startsequenzen in `instructions()`, fallback few-shot examples, and library examples in `messages()`.

**Tech Stack:** PHP 8.4, Laravel 12, Pest 4

**Design doc:** `docs/plans/2026-02-19-stage01-formality-startsequenzen-design.md`

---

### Task 1: Add SIE_ZU_DU_MAPPINGS constant and adaptFormality() method

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php:1-23`
- Test: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Write the failing test**

Add to `tests/Feature/Ai/Stage01WarmUpAgentTest.php`:

```php
test('adaptFormality transforms Sie-Form to Du-Form', function () {
    $script = Script::factory()->create(['formality' => Formality::Du]);
    $agent = new Stage01WarmUpAgent($script);

    $method = new ReflectionMethod($agent, 'adaptFormality');

    expect($method->invoke($agent, 'Haben Sie nicht manchmal auch das Gefuehl, dass ...'))
        ->toBe('Hast du nicht manchmal auch das Gefuehl, dass ...');
    expect($method->invoke($agent, 'Kommt es Ihnen nicht manchmal auch so vor'))
        ->toBe('Kommt es dir nicht manchmal auch so vor');
    expect($method->invoke($agent, 'Sie sind ein Mensch, der sich'))
        ->toBe('Du bist ein Mensch, der sich');
});

test('adaptFormality returns text unchanged for Sie-Form', function () {
    $script = Script::factory()->create(['formality' => Formality::Sie]);
    $agent = new Stage01WarmUpAgent($script);

    $method = new ReflectionMethod($agent, 'adaptFormality');
    $text = 'Haben Sie nicht manchmal auch das Gefuehl, dass ...';

    expect($method->invoke($agent, $text))->toBe($text);
});
```

Add `use ReflectionMethod;` at the top of the test file.

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=adaptFormality`
Expected: FAIL — method `adaptFormality` does not exist

**Step 3: Write minimal implementation**

Add to `app/Ai/Agents/Stage01WarmUpAgent.php` — import `Formality` and add constant + method inside the class, after the constructor:

```php
use App\Enums\Formality;
```

```php
/** @var array<string, string> */
private const SIE_ZU_DU_MAPPINGS = [
    // Specific Startsequenzen patterns (longer matches first)
    'Haben Sie nicht manchmal auch das Gefuehl' => 'Hast du nicht manchmal auch das Gefuehl',
    'Haben Sie nicht auch schon oft daran gedacht' => 'Hast du nicht auch schon oft daran gedacht',
    'haben Sie vermutlich auch' => 'hast du vermutlich auch',
    'haben Sie auch schon mal' => 'hast du auch schon mal',
    'haben Sie sich' => 'hast du dich',
    'Kommt es Ihnen' => 'Kommt es dir',
    'lieber Herr Kunde, ' => '',
    'Sie sind ein Mensch' => 'Du bist ein Mensch',
    'Sie brauchen' => 'Du brauchst',
    'Sie fragen sich' => 'Du fragst dich',
    'Sie denken' => 'Du denkst',
    'Sie verstehen' => 'Du verstehst',
    // General conjunction/preposition + Sie patterns
    'sind Sie' => 'bist du',
    'bevor Sie' => 'bevor du',
    'dass Sie' => 'dass du',
    'weil Sie' => 'weil du',
    'ob Sie' => 'ob du',
    // Dative/possessive
    'was Ihnen' => 'was dir',
];

private function adaptFormality(string $text): string
{
    if ($this->script->formality === Formality::Sie) {
        return $text;
    }

    return str_replace(
        array_keys(self::SIE_ZU_DU_MAPPINGS),
        array_values(self::SIE_ZU_DU_MAPPINGS),
        $text,
    );
}
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=adaptFormality`
Expected: PASS

**Step 5: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat: add SIE_ZU_DU_MAPPINGS constant and adaptFormality method"
```

---

### Task 2: Apply adaptFormality to Startsequenzen in instructions()

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php:30-188` (instructions method)
- Test: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Write the failing test**

```php
test('instructions adapt Startsequenzen to Du-Form when formality is Du', function () {
    $script = Script::factory()->create(['formality' => Formality::Du]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    // These Sie-Form patterns should be replaced
    expect($instructions)
        ->not->toContain('Kommt es Ihnen')
        ->not->toContain('Haben Sie nicht manchmal auch das Gefuehl')
        ->not->toContain('lieber Herr Kunde')
        ->not->toContain('Sie sind ein Mensch')
        ->not->toContain('ob Sie')
        // Du-Form versions should be present
        ->toContain('Kommt es dir')
        ->toContain('Hast du nicht manchmal auch das Gefuehl')
        ->toContain('Du bist ein Mensch');
});

test('instructions keep Sie-Form Startsequenzen when formality is Sie', function () {
    $script = Script::factory()->create(['formality' => Formality::Sie]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Kommt es Ihnen')
        ->toContain('Haben Sie nicht manchmal auch das Gefuehl')
        ->toContain('Sie sind ein Mensch');
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="instructions adapt Startsequenzen"`
Expected: FAIL — instructions still contain Sie-Form when Formality::Du

**Step 3: Modify instructions() to apply adaptFormality**

In `instructions()`, extract the Startsequenzen block into a variable, apply `adaptFormality()`, and interpolate it into the HEREDOC.

Replace the Startsequenzen section (lines 108-149 approximately) by extracting it before the HEREDOC:

```php
public function instructions(): string
{
    $context = $this->scriptContext();
    $audience = $this->script->targetAudience;
    $speechType = $this->script->speech_type;
    $formality = $this->script->formality;
    $mood = $this->script->customer_mood;

    $audienceName = $audience?->name ?? 'unbekannt';
    $roleName = $audience?->role?->label() ?? 'unbekannt';
    $ageGroup = $audience?->age_group?->label() ?? 'unbekannt';

    $speechCategoryTonality = match ($speechType->category()) {
        'telefon' => 'Du bist am Telefon. Der Kunde kann jederzeit auflegen. Komme schnell auf den Punkt. Kurze Saetze. Jedes Wort muss sitzen.',
        'pos' => 'Du befindest dich in einem persoenlichen Gespraech vor Ort. Der Kunde steht vor dir. Sprich direkt und warmherzig. Du hast Zeit fuer ausfuehrlichere Saetze.',
    };

    $startSequenzen = $this->adaptFormality(<<<'SEQ'
        1. Vermutlich
        2. Unter Umstaenden
        3. Moeglicherweise
        4. Vielleicht
        5. Wahrscheinlich
        6. Eventuell
        7. Gegebenenfalls
        8. Kommt es Ihnen nicht manchmal auch so vor, dass ...
        9. Haben Sie nicht manchmal auch das Gefuehl, dass ...
        10. Ich waere jetzt ueberhaupt nicht ueberrascht, wenn ...
        11. Was macht man nicht alles, um ...
        12. Manchmal kommt es einem so vor, als ob ...
        13. Gluecklicherweise hat man die Moeglichkeit, ...
        14. Es ist immer besser, wenn man sich ...
        15. Man kann, lieber Herr Kunde, wenn man den richtigen ...
        16. Es ist gut zu wissen, dass man ...
        17. Ich frage mich, ob Sie ...
        18. Es gibt Menschen, die ...
        19. Sie sind ein Mensch, der sich ...
        20. Haben Sie nicht auch schon oft daran gedacht, dass ...
        21. Man merkt, dass etwas wirklich gut ist, wenn man ...
        22. Kann es sein, dass Sie ...
        23. Ich habe das Gefuehl, dass Sie ...
        24. Sie brauchen mehr/etwas/zusaetzlich XY und Z, bevor Sie ...
        25. Es ist bemerkenswert, wie ...
        26. Sie fragen sich jetzt, wie ...
        27. Sie denken, dass ...
        28. Sie verstehen, was es bedeutet, wenn man ...
        29. Gelegentlich ist man/sind wir Menschen/ist man selbst ...
        30. Es gibt Augenblicke, da denkt man ...
        31. Jeder denkt doch frueher oder spaeter mal darueber nach, dass ...
        32. Als Unternehmer haben Sie vermutlich auch ...
        33. Sehr wahrscheinlich haben Sie auch schon mal ...
        34. Heutzutage muss man immer mehr ...
        35. Heutigentags wird es ja immer schwieriger, die ...
        36. Es hat sich in der Vergangenheit haeufig gezeigt, dass ...
        37. Immer mehr Menschen achten darauf, dass ...
        38. Der Trend zeigt immer deutlicher, dass ...
        39. Kosten senken wird von Jahr zu Jahr wichtiger, ...
        40. Man kann, wenn man will, ...
        41. Man hat ja schon lange erkannt, dass ...
        SEQ);

    return <<<INSTRUCTIONS
    ## Deine Rolle
    ... (rest of HEREDOC unchanged, but replace the inline Startsequenzen block with {$startSequenzen})
    INSTRUCTIONS;
}
```

In the HEREDOC, replace the entire `### Typ A: Startsequenzen (waehle passende aus)` section (lines 108-149) with:

```
        ### Typ A: Startsequenzen (waehle passende aus)
{$startSequenzen}
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter="instructions adapt Startsequenzen|instructions keep Sie-Form"`
Expected: PASS

**Step 5: Run full Stage01 test suite to check nothing broke**

Run: `php artisan test --compact tests/Feature/Ai/Stage01WarmUpAgentTest.php`
Expected: All tests PASS

**Step 6: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat: apply formality adaption to Startsequenzen in instructions"
```

---

### Task 3: Apply adaptFormality to fallback few-shot examples in messages()

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php:190-233` (messages method)
- Test: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Write the failing test**

```php
test('fallback few-shot examples adapt to Du-Form when formality is Du', function () {
    $script = Script::factory()->create(['formality' => Formality::Du]);
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    // Collect all assistant message content
    $assistantContent = collect($messageArray)
        ->filter(fn (Message $m) => $m->role->value === 'assistant')
        ->map(fn (Message $m) => $m->content)
        ->implode(' ');

    expect($assistantContent)
        ->not->toContain('haben Sie sich')
        ->not->toContain('weil Sie')
        ->not->toContain('sind Sie')
        ->not->toContain('was Ihnen')
        ->toContain('hast du dich')
        ->toContain('weil du')
        ->toContain('bist du')
        ->toContain('was dir');
});

test('fallback few-shot examples keep Sie-Form when formality is Sie', function () {
    $script = Script::factory()->create(['formality' => Formality::Sie]);
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    $assistantContent = collect($messageArray)
        ->filter(fn (Message $m) => $m->role->value === 'assistant')
        ->map(fn (Message $m) => $m->content)
        ->implode(' ');

    expect($assistantContent)
        ->toContain('haben Sie sich')
        ->toContain('was Ihnen');
});
```

Add `use Laravel\Ai\Messages\Message;` to test imports if not already present.

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="fallback few-shot examples adapt"`
Expected: FAIL — content still contains Sie-Form

**Step 3: Apply adaptFormality to fallback example blocks**

In `messages()`, wrap each block content string with `$this->adaptFormality()`. In the fallback return block (lines 210-232):

```php
return [
    new Message('user', 'Generiere unbestreitbare Wirklichkeiten fuer einen Anbieter, der Produkte an Kunden verkauft. Die Kunden haben Bedenken: zu viele schlechte Angebote am Markt.'),
    new Message('assistant', json_encode(['blocks' => [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
        ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => $this->adaptFormality('haben Sie sich an uns gewandt, weil Sie auf der Suche nach'), 'sort_order' => 1],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'einem wirklich guten Angebot sind', 'sort_order' => 2],
        ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
    ]])),
    new Message('user', 'Generiere unbestreitbare Wirklichkeiten fuer einen Dienstleister. Die Kunden haben Bedenken: Anbieter hoeren nicht zu, machen zu schnell Angebote.'),
    new Message('assistant', json_encode(['blocks' => [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Eventuell', 'sort_order' => 0],
        ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => $this->adaptFormality('sind Sie ja schon einmal auf den einen oder anderen Anbieter gestossen, der viel zu schnell ein Angebot unterbreitet, ohne sich vorher genau im Klaren zu sein,'), 'sort_order' => 1],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => $this->adaptFormality('was Ihnen wirklich wichtig ist'), 'sort_order' => 2],
        ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'sehe ich das richtig?', 'sort_order' => 3],
    ]])),
    new Message('user', 'Generiere unbestreitbare Wirklichkeiten fuer einen Berater. Die Kunden haben Bedenken: unsicher ob der richtige Partner.'),
    new Message('assistant', json_encode(['blocks' => [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Ich waere jetzt ueberhaupt nicht ueberrascht, wenn', 'sort_order' => 0],
        ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => $this->adaptFormality('Sie gerade aus diesen Gruenden besonders sicher sein moechten,'), 'sort_order' => 1],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'den richtigen Anbieter gefunden zu haben', 'sort_order' => 2],
        ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'nicht wahr?', 'sort_order' => 3],
    ]])),
];
```

Note: Only blocks that contain Sie/Ihnen need wrapping. Blocks with neutral content (like block_type A "Vermutlich", "Eventuell") stay unwrapped.

Also note for Example 3 block_b: `'Sie gerade aus diesen Gruenden...'` — the pattern `'sind Sie'` won't catch this. We need to check if the existing mappings cover it. Looking at the mappings: none match "Sie gerade" directly. We need to add one additional mapping:

```php
'Sie gerade' => 'du gerade',
```

Add this to `SIE_ZU_DU_MAPPINGS` in the "General conjunction/preposition + Sie patterns" section.

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter="fallback few-shot examples"`
Expected: PASS

**Step 5: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat: apply formality adaption to fallback few-shot examples"
```

---

### Task 4: Apply adaptFormality to library few-shot examples in messages()

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php:190-208` (library examples section of messages)
- Test: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Write the failing test**

```php
test('library few-shot examples adapt to Du-Form when formality is Du', function () {
    $this->seed(StageLibraryExampleSeeder::class);
    $script = Script::factory()->create(['formality' => Formality::Du]);
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    // Get all assistant messages
    $assistantMessages = collect($messageArray)
        ->filter(fn (Message $m) => $m->role->value === 'assistant');

    // Each assistant message's JSON should have adaptFormality applied
    $assistantMessages->each(function (Message $m) {
        $data = json_decode($m->content, true);
        foreach ($data['blocks'] as $block) {
            expect($block['content'])
                ->not->toContain('Kommt es Ihnen')
                ->not->toContain('Haben Sie nicht manchmal');
        }
    });
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="library few-shot examples adapt"`
Expected: FAIL (if seeded library examples contain Sie-Form text) or PASS (if they don't — in which case the test validates the pipeline works)

**Step 3: Apply adaptFormality to library example blocks**

In `messages()`, wrap each library example block content with `$this->adaptFormality()`:

```php
if ($libraryExamples->isNotEmpty()) {
    return $libraryExamples->flatMap(fn (StageLibraryExample $example) => [
        new Message('user', "Generiere eine unbestreitbare Wirklichkeit zum Thema: {$example->category}"),
        new Message('assistant', json_encode(['blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => $this->adaptFormality($example->block_a), 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => $this->adaptFormality($example->block_b), 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => $this->adaptFormality($example->block_c), 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => $this->adaptFormality($example->block_d ?? ''), 'sort_order' => 3],
        ]])),
    ])->all();
}
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter="library few-shot examples adapt"`
Expected: PASS

**Step 5: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat: apply formality adaption to library few-shot examples"
```

---

### Task 5: Final verification and cleanup

**Step 1: Run full test suite for Stage01WarmUpAgent**

Run: `php artisan test --compact tests/Feature/Ai/Stage01WarmUpAgentTest.php`
Expected: All tests PASS

**Step 2: Run full test suite for StageAgent (parent)**

Run: `php artisan test --compact tests/Feature/Ai/StageAgentTest.php`
Expected: All tests PASS

**Step 3: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`
Expected: No issues or auto-fixed

**Step 4: Commit any Pint fixes**

```bash
git add -A && git commit -m "style: fix formatting"
```

(Only if Pint made changes)
