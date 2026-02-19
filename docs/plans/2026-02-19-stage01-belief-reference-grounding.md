# Stage01 belief_reference Grounding Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Add an optional `belief_reference` field to the Stage01WarmUpAgent JSON schema that forces the AI to explicitly name which belief it references in C-blocks, without persisting the field.

**Architecture:** The field is added to the structured output schema (optional, no `->required()`), referenced in the prompt instructions, and demonstrated in few-shot examples. Laravel's mass assignment protection on `StageBlock::$fillable` automatically discards it on save. No DB, model, or pipeline changes needed.

**Tech Stack:** Laravel AI JsonSchema, Pest 4

---

### Task 1: Add belief_reference to schema

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php:235-247`
- Test: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Write the failing test**

Add to `tests/Feature/Ai/Stage01WarmUpAgentTest.php`:

```php
test('agent schema includes optional belief_reference field', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $schema = $agent->schema(app(\Illuminate\Contracts\JsonSchema\JsonSchema::class));

    $schemaArray = $schema['blocks']->toArray();
    $blockProperties = $schemaArray['items']['properties'];

    expect($blockProperties)->toHaveKey('belief_reference');
    expect($blockProperties['belief_reference']['type'])->toBe('string');
    // Must NOT be required — grounding only
    expect($schemaArray['items']['required'] ?? [])->not->toContain('belief_reference');
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="agent schema includes optional belief_reference field"`
Expected: FAIL — `belief_reference` key does not exist in schema properties

**Step 3: Write minimal implementation**

In `app/Ai/Agents/Stage01WarmUpAgent.php`, modify the `schema()` method:

```php
public function schema(JsonSchema $schema): array
{
    return [
        'blocks' => $schema->array()->items(
            $schema->object([
                'block_type' => $schema->string()->enum(['A', 'B', 'C', 'D'])->required(),
                'label' => $schema->string()->required(),
                'content' => $schema->string()->required(),
                'belief_reference' => $schema->string()->description(
                    'Der woertliche Kundenbedenken/Belief auf den sich dieser Block bezieht. Nur fuer block_type C ausfuellen.'
                ),
                'sort_order' => $schema->integer()->min(0)->required(),
            ])
        )->required(),
    ];
}
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter="agent schema includes optional belief_reference field"`
Expected: PASS

**Step 5: Run all Stage01 tests to check for regressions**

Run: `php artisan test --compact tests/Feature/Ai/Stage01WarmUpAgentTest.php`
Expected: All PASS

**Step 6: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat: add optional belief_reference field to Stage01 schema"
```

---

### Task 2: Add belief_reference prompt instruction

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php:174-187` (Qualitaetsregeln block)
- Test: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Write the failing test**

Add to `tests/Feature/Ai/Stage01WarmUpAgentTest.php`:

```php
test('agent instructions contain belief_reference grounding rule', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('belief_reference');
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="agent instructions contain belief_reference grounding rule"`
Expected: FAIL — string does not contain `belief_reference`

**Step 3: Write minimal implementation**

In `app/Ai/Agents/Stage01WarmUpAgent.php`, in the `instructions()` method, add after the line `- Antworte ausschliesslich im strukturierten JSON-Format` (line 184):

```
        - Fuer jeden Block mit block_type "C" MUSS das Feld "belief_reference" den woertlichen Text des verwendeten Kundenbedenken/Beliefs enthalten
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter="agent instructions contain belief_reference grounding rule"`
Expected: PASS

**Step 5: Run all Stage01 tests**

Run: `php artisan test --compact tests/Feature/Ai/Stage01WarmUpAgentTest.php`
Expected: All PASS

**Step 6: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat: add belief_reference grounding rule to Stage01 prompt"
```

---

### Task 3: Add belief_reference to few-shot examples

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php:190-233` (messages method)
- Test: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Write the failing test**

Add to `tests/Feature/Ai/Stage01WarmUpAgentTest.php`:

```php
test('agent fallback few-shot C-blocks contain belief_reference', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    // Check assistant messages contain belief_reference in C-blocks
    $assistantMessages = collect($messageArray)->filter(fn ($m) => $m->role->value === 'assistant');

    $assistantMessages->each(function ($message) {
        $data = json_decode($message->content, true);
        $cBlocks = collect($data['blocks'])->where('block_type', 'C');

        $cBlocks->each(function ($block) {
            expect($block)->toHaveKey('belief_reference');
            expect($block['belief_reference'])->not->toBeEmpty();
        });
    });
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="agent fallback few-shot C-blocks contain belief_reference"`
Expected: FAIL — `belief_reference` key not found in C-blocks

**Step 3: Write minimal implementation**

In `app/Ai/Agents/Stage01WarmUpAgent.php`, update the three static fallback examples in `messages()`. Add `'belief_reference'` to each C-block:

Example 1 (line 215):
```php
['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'einem wirklich guten Angebot sind', 'belief_reference' => 'zu viele schlechte Angebote am Markt', 'sort_order' => 2],
```

Example 2 (line 222):
```php
['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'was Ihnen wirklich wichtig ist', 'belief_reference' => 'Anbieter hoeren nicht zu, machen zu schnell Angebote', 'sort_order' => 2],
```

Example 3 (line 229):
```php
['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'den richtigen Anbieter gefunden zu haben', 'belief_reference' => 'unsicher ob der richtige Partner', 'sort_order' => 2],
```

Also update the **library examples** path (line 204). Since `StageLibraryExample` has no `belief_reference` column, use the `category` field as a reasonable proxy:

```php
['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => $example->block_c, 'belief_reference' => $example->category, 'sort_order' => 2],
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter="agent fallback few-shot C-blocks contain belief_reference"`
Expected: PASS

**Step 5: Run all Stage01 tests**

Run: `php artisan test --compact tests/Feature/Ai/Stage01WarmUpAgentTest.php`
Expected: All PASS

**Step 6: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat: add belief_reference to Stage01 few-shot examples"
```

---

### Task 4: Verify grounding field is silently discarded on save

**Files:**
- Test: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Write the verification test**

This test confirms that `StageBlock::create()` silently ignores the `belief_reference` field (mass assignment protection):

```php
test('belief_reference is silently discarded when saving blocks', function () {
    $stage = \App\Models\ScriptStage::factory()->create();

    $block = $stage->blocks()->create([
        'block_type' => 'C',
        'label' => 'Volksglaubenssatz',
        'content' => 'einem wirklich guten Angebot sind',
        'belief_reference' => 'zu viele schlechte Angebote am Markt',
        'sort_order' => 2,
    ]);

    expect($block->exists)->toBeTrue();
    expect($block->content)->toBe('einem wirklich guten Angebot sind');
    // belief_reference should not be a model attribute
    expect($block->getAttributes())->not->toHaveKey('belief_reference');
});
```

**Step 2: Run the test**

Run: `php artisan test --compact --filter="belief_reference is silently discarded when saving blocks"`
Expected: PASS (this should pass immediately since `$fillable` already excludes it)

**Step 3: Commit**

```bash
git add tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "test: verify belief_reference is discarded on block save"
```

---

### Task 5: Run full test suite and format

**Step 1: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 2: Run full test suite**

Run: `php artisan test --compact`
Expected: All PASS

**Step 3: Final commit if Pint made changes**

```bash
git add -A
git commit -m "style: format code with Pint"
```
