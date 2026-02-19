# Stage01 Reasoning-Step Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Add a reasoning field to the Stage01WarmUpAgent JSON schema so the KI plans its belief-to-dramaturgy mapping before generating blocks, and persist that reasoning in the database.

**Architecture:** Extend the existing structured output schema with a `reasoning` string field. The orchestrator passes the full response (reasoning + blocks) through to the job, which logs and persists the reasoning on the `script_stages` table. No new models or services needed.

**Tech Stack:** Laravel 12, Pest 4, PostgreSQL, Laravel AI Agents

**Design doc:** `docs/plans/2026-02-19-stage01-reasoning-step-design.md`

---

### Task 1: Migration — Add reasoning column to script_stages

**Files:**
- Create: `database/migrations/2026_02_19_XXXXXX_add_reasoning_to_script_stages_table.php`

**Step 1: Create the migration**

Run:
```bash
php artisan make:migration add_reasoning_to_script_stages_table --no-interaction
```

**Step 2: Write the migration**

```php
public function up(): void
{
    Schema::table('script_stages', function (Blueprint $table) {
        $table->text('reasoning')->nullable()->after('generated_text');
    });
}

public function down(): void
{
    Schema::table('script_stages', function (Blueprint $table) {
        $table->dropColumn('reasoning');
    });
}
```

**Step 3: Run the migration**

Run: `php artisan migrate`
Expected: Migration runs successfully, `reasoning` column exists on `script_stages`.

**Step 4: Commit**

```bash
git add database/migrations/*add_reasoning_to_script_stages_table.php
git commit -m "feat: add reasoning column to script_stages table"
```

---

### Task 2: ScriptStage Model — Add reasoning to fillable

**Files:**
- Modify: `app/Models/ScriptStage.php`

**Step 1: Write the failing test**

In `tests/Feature/Jobs/GenerateScriptStageTest.php`, add:

```php
test('job stores reasoning from agent response', function () {
    Stage01WarmUpAgent::fake([
        [
            'reasoning' => 'Belief "Zu teuer" (general) -> leichtes Ja. Tonalitaet: POS + skeptisch.',
            'blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
                ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie erlebt', 'sort_order' => 1],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'dass Anbieter nur an Provision denken', 'sort_order' => 2],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
            ],
        ],
    ]);

    $script = Script::factory()->create();
    $belief = Belief::factory()->general()->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
    ]);

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();

    expect($stage->reasoning)->toBe('Belief "Zu teuer" (general) -> leichtes Ja. Tonalitaet: POS + skeptisch.');
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="job stores reasoning from agent response"`
Expected: FAIL — the `reasoning` field is not being saved yet.

**Step 3: Add reasoning to ScriptStage fillable**

In `app/Models/ScriptStage.php`, add `'reasoning'` to the `$fillable` array:

```php
protected $fillable = [
    'script_id',
    'stage_number',
    'name',
    'generated_text',
    'reasoning',
    'status',
    'example_count',
    'example_size',
];
```

**Step 4: This test still fails** — we need Tasks 3 and 4 to complete the chain. Move on.

---

### Task 3: Stage01WarmUpAgent — Add reasoning to schema and instructions

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php`
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Write the failing tests**

Add to `tests/Feature/Ai/Stage01WarmUpAgentTest.php`:

```php
test('agent instructions contain reasoning step section', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Denkschritt')
        ->toContain('Belief-Zuordnung')
        ->toContain('reasoning');
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="agent instructions contain reasoning step section"`
Expected: FAIL — instructions don't contain reasoning section yet.

**Step 3: Add reasoning instruction to instructions()**

In `app/Ai/Agents/Stage01WarmUpAgent.php`, add the reasoning section in `instructions()` **before** the `## Deine Aufgabe` section. Insert after the `## VERBOTE` section and before `## Gespraechskontext`:

```php
        ## Denkschritt vor der Generierung (PFLICHT)

        Bevor du die Wirklichkeiten generierst, schreibe im Feld "reasoning" deinen Plan:

        1. **Belief-Zuordnung**: Ordne jeden verfuegbaren Belief einer Dramaturgie-Stufe zu (leichtes Ja / tieferes Ja / verbindendes Ja). Begruende kurz warum.
        2. **Tonalitaet pruefen**: Wie beeinflusst die Kombination aus Gespraechskategorie ({$this->script->speech_type->categoryLabel()}) und emotionalem Zustand ({$mood->label()}) deine Wortwahl?
        3. **Startsequenz-Auswahl**: Welche Startsequenzen passen zur Stimmung und Altersgruppe?
        4. **Bestaetigungstag-Variation**: Plane verschiedene Tags fuer jede Wirklichkeit.

        Generiere die Wirklichkeiten ERST nachdem du den Plan geschrieben hast.
```

**Step 4: Add reasoning to schema()**

In `app/Ai/Agents/Stage01WarmUpAgent.php`, modify `schema()`:

```php
public function schema(JsonSchema $schema): array
{
    return [
        'reasoning' => $schema->string()->required(),
        'blocks' => $schema->array()->items(
            $schema->object([
                'block_type' => $schema->string()->enum(['A', 'B', 'C', 'D'])->required(),
                'label' => $schema->string()->required(),
                'content' => $schema->string()->required(),
                'sort_order' => $schema->integer()->min(0)->required(),
            ])
        )->required(),
    ];
}
```

**Step 5: Add a Dramaturgie-Verweis to the existing Dramaturgie section**

In the `## Dramaturgie der Reihenfolge` section, append after the numbered list:

```
Dokumentiere deine Belief-Zuordnung im "reasoning"-Feld bevor du generierst.
```

**Step 6: Run the new test**

Run: `php artisan test --compact --filter="agent instructions contain reasoning step section"`
Expected: PASS

**Step 7: Run all Stage01 agent tests to check nothing broke**

Run: `php artisan test --compact tests/Feature/Ai/Stage01WarmUpAgentTest.php`
Expected: All tests PASS

**Step 8: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat: add reasoning field to Stage01WarmUpAgent schema and instructions"
```

---

### Task 4: ScriptOrchestratorAgent — Return full response

**Files:**
- Modify: `app/Ai/Agents/ScriptOrchestratorAgent.php`
- Modify: `tests/Feature/Ai/ScriptOrchestratorAgentTest.php`

**Step 1: Write the failing test**

Add to `tests/Feature/Ai/ScriptOrchestratorAgentTest.php`:

```php
test('orchestrator generate returns reasoning and blocks', function () {
    $industry = Industry::factory()->create(['name' => 'Versicherung']);
    $product = Product::factory()->forIndustry($industry)->create(['name' => 'Lebensversicherung']);
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
    ]);
    $belief = Belief::factory()->general()->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);

    Stage01WarmUpAgent::fake([
        [
            'reasoning' => 'Test reasoning plan',
            'blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
                ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie erlebt', 'sort_order' => 1],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'dass Versicherungen zu teuer sind', 'sort_order' => 2],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
            ],
        ],
    ]);

    $orchestrator = new ScriptOrchestratorAgent;
    $result = $orchestrator->generate($script, 1);

    expect($result)->toHaveKeys(['reasoning', 'blocks'])
        ->and($result['reasoning'])->toBe('Test reasoning plan')
        ->and($result['blocks'])->toHaveCount(4);
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="orchestrator generate returns reasoning and blocks"`
Expected: FAIL — `generate()` currently returns only `$response['blocks']`.

**Step 3: Modify generate() to return full response**

In `app/Ai/Agents/ScriptOrchestratorAgent.php`, change `generate()`:

```php
/**
 * @return array{reasoning: string, blocks: array<int, array{block_type: string, label: string, content: string, sort_order: int}>}
 */
public function generate(Script $script, int $stageNumber, int $exampleCount = 3, ExampleSize $exampleSize = ExampleSize::Mittel): array
{
    $agent = $this->resolveAgent($script, $stageNumber, $exampleCount, $exampleSize);

    $response = $agent->prompt(
        "Generiere die Bausteine fuer Stufe {$stageNumber} basierend auf dem Kontext im System-Prompt."
    );

    return [
        'reasoning' => $response['reasoning'],
        'blocks' => $response['blocks'],
    ];
}
```

**Step 4: Update the existing orchestrator test fake response**

In `tests/Feature/Ai/ScriptOrchestratorAgentTest.php`, update the fake in `'orchestrator generate returns blocks array'` to include `reasoning`:

```php
Stage01WarmUpAgent::fake([
    [
        'reasoning' => 'Test reasoning',
        'blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie erlebt', 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'dass Versicherungen zu teuer sind', 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
        ],
    ],
]);
```

Update the assertion in that test from checking `$blocks` directly to:

```php
$result = $orchestrator->generate($script, 1);

expect($result['blocks'])->toBeArray()
    ->toHaveCount(4)
    ->and($result['blocks'][0]['block_type'])->toBe('A')
    ->and($result['blocks'][3]['block_type'])->toBe('D');
```

**Step 5: Run all orchestrator tests**

Run: `php artisan test --compact tests/Feature/Ai/ScriptOrchestratorAgentTest.php`
Expected: All PASS

**Step 6: Commit**

```bash
git add app/Ai/Agents/ScriptOrchestratorAgent.php tests/Feature/Ai/ScriptOrchestratorAgentTest.php
git commit -m "feat: return reasoning and blocks from ScriptOrchestratorAgent::generate()"
```

---

### Task 5: GenerateScriptStage Job — Log and persist reasoning

**Files:**
- Modify: `app/Jobs/GenerateScriptStage.php`
- Modify: `tests/Feature/Jobs/GenerateScriptStageTest.php`

**Step 1: Update the job to handle reasoning**

In `app/Jobs/GenerateScriptStage.php`, modify `handle()`:

```php
public function handle(ScriptOrchestratorAgent $orchestrator): void
{
    $script = $this->stage->script;

    $this->stage->update(['status' => StageStatus::Generating]);

    try {
        $result = $orchestrator->generate(
            $script,
            $this->stage->stage_number,
            $this->stage->example_count ?? 3,
            $this->stage->example_size ?? ExampleSize::Mittel,
        );

        Log::info('Stage reasoning', [
            'stage_id' => $this->stage->id,
            'reasoning' => $result['reasoning'],
        ]);

        foreach ($result['blocks'] as $blockData) {
            $this->stage->blocks()->create($blockData);
        }

        $generatedText = $this->stage->blocks()
            ->orderBy('sort_order')
            ->pluck('content')
            ->implode(' ');

        $this->stage->update([
            'status' => StageStatus::Generated,
            'generated_text' => $generatedText,
            'reasoning' => $result['reasoning'],
        ]);

        $allStagesReady = $script->stages()
            ->whereNotIn('status', [StageStatus::Generated->value, StageStatus::Edited->value])
            ->doesntExist();

        $script->update([
            'status' => $allStagesReady ? ScriptStatus::Complete : ScriptStatus::Draft,
        ]);
    } catch (\Throwable $e) {
        Log::error('Stage generation failed', [
            'stage_id' => $this->stage->id,
            'error' => $e->getMessage(),
        ]);

        $this->stage->update(['status' => StageStatus::Pending]);
        $script->update(['status' => ScriptStatus::Error]);

        throw $e;
    }
}
```

**Step 2: Update all existing fake responses in GenerateScriptStageTest**

Every `Stage01WarmUpAgent::fake()` call in `tests/Feature/Jobs/GenerateScriptStageTest.php` must include `'reasoning' => '...'` in the response array. Add `'reasoning' => 'Test reasoning'` to all three test fakes.

**Step 3: Run the reasoning persistence test from Task 2**

Run: `php artisan test --compact --filter="job stores reasoning from agent response"`
Expected: PASS

**Step 4: Run all GenerateScriptStage tests**

Run: `php artisan test --compact tests/Feature/Jobs/GenerateScriptStageTest.php`
Expected: All PASS

**Step 5: Commit**

```bash
git add app/Jobs/GenerateScriptStage.php app/Models/ScriptStage.php tests/Feature/Jobs/GenerateScriptStageTest.php
git commit -m "feat: log and persist reasoning from agent response in GenerateScriptStage job"
```

---

### Task 6: Update FullFlowTest and remaining test fakes

**Files:**
- Modify: `tests/Feature/Scripts/FullFlowTest.php`

**Step 1: Update all fake responses in FullFlowTest**

Every `Stage01WarmUpAgent::fake()` call must include `'reasoning' => '...'`. Add `'reasoning' => 'Test reasoning'` to all fakes in this file.

**Step 2: Run FullFlowTest**

Run: `php artisan test --compact tests/Feature/Scripts/FullFlowTest.php`
Expected: All PASS

**Step 3: Run the full test suite**

Run: `php artisan test --compact`
Expected: All tests PASS

**Step 4: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```bash
git add tests/Feature/Scripts/FullFlowTest.php
git commit -m "test: update FullFlowTest fakes with reasoning field"
```

---

### Task 7: Final verification

**Step 1: Run full test suite**

Run: `php artisan test --compact`
Expected: All tests PASS, no failures.

**Step 2: Run Pint on all changed files**

Run: `vendor/bin/pint --dirty --format agent`
Expected: No formatting issues or auto-fixed.

**Step 3: Verify migration is clean**

Run: `php artisan migrate:fresh --seed`
Expected: All migrations run, reasoning column exists.
