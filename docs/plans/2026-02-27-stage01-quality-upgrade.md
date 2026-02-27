# Stage01 Quality Upgrade Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Make Stage01 output "spuerbar premium" by fixing kernel persistence, belief coverage, language guardrails, reframe logic, and deterministic validators.

**Architecture:** 5 sequential changes: (1) Fix kernel persistence so empathy checks actually run, (2) Split ReframeLogic output to prevent hinge/akademik leaks, (3) Rewrite Stage01 instruction pack with hard constraints, (4) Extend BenchmarkQualityChecker with new deterministic checks, (5) Add 3-slot belief coverage UI with EmpathyMap suggestions.

**Tech Stack:** Laravel 12, Livewire 4, Pest 4, Flux UI Pro, Laravel AI v0

**Design Doc:** `docs/plans/2026-02-27-stage01-quality-upgrade-design.md`

**Cross-Cutting Conventions:**
- **AI::fake() in all tests:** Every test that dispatches GenerateScriptStage or calls agents MUST use `AI::fake()` with deterministic canned responses. No real API calls in tests.
- **Config as Single Source of Truth:** All regex patterns, blacklists, and rule constants live in `config/venditorix.php` under `wirklichkeit_spec.*`. Both prompt builders and checkers read from the same config keys.
- **QualityEvaluatorFactory DI:** Task 2 introduces a factory interface for testable evaluator injection.

---

## Task 1: Fix Kernel Persistence in GenerateScriptStage

**Files:**
- Modify: `app/Jobs/GenerateScriptStage.php:80-102` (after orchestrator run, before validate)
- Modify: `app/Jobs/GenerateScriptStage.php:171-181` (final stage update)
- Test: `tests/Feature/Jobs/GenerateScriptStageTest.php`

**Step 1: Write failing test — kernel snapshot saved after generation**

```php
it('persists empathy kernel snapshot to stage when empathy map is linked', function () {
    AI::fake([
        ScriptOrchestratorAgent::class => AI::response(cannedOrchestratorResult()),
        QualityEvaluatorAgent::class => AI::response(cannedEvaluatorResult()),
    ]);

    $empathyMap = EmpathyMap::factory()->withRichData()->create(['user_id' => $this->user->id]);
    $script = Script::factory()->create([
        'user_id' => $this->user->id,
        'empathy_map_id' => $empathyMap->id,
    ]);
    $stage = ScriptStage::factory()->create(['script_id' => $script->id]);

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();
    expect($stage->empathy_kernel_snapshot)->not->toBeNull()
        ->and($stage->empathy_kernel_hash)->not->toBeNull()
        ->and($stage->empathy_kernel_snapshot)->toHaveKeys(['fears', 'longings', 'mirrorTokens', 'sceneAnchors']);
});
```

> **Note:** Define `cannedOrchestratorResult()` and `cannedEvaluatorResult()` helpers in `tests/Helpers.php` or `tests/Pest.php` — deterministic JSON responses matching the expected agent schemas. Reuse across all pipeline tests.

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="persists empathy kernel snapshot"`
Expected: FAIL — kernel fields remain null

**Step 3: Implement kernel persistence**

In `app/Jobs/GenerateScriptStage.php`, after the orchestrator->generate() call (line ~85) and BEFORE validateWirklichkeiten() (line ~98), add kernel persistence:

```php
// Persist kernel BEFORE validate/certify (Single Source of Truth)
if (isset($result['empathy_kernel'])) {
    $this->stage->update([
        'empathy_kernel_snapshot' => $result['empathy_kernel'],
        'empathy_kernel_hash' => $result['empathy_kernel_hash'],
    ]);
}
```

Also remove redundant kernel fields from the final stage->update() block (line ~171-181) since they are already saved earlier.

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter="persists empathy kernel snapshot"`
Expected: PASS

**Step 5: Write failing test — kernel_missing guardrail**

```php
it('flags kernel_missing in policy audit when empathy map set but kernel is null', function () {
    $empathyMap = EmpathyMap::factory()->create([
        'user_id' => $this->user->id,
        'pains' => [],  // Empty → kernel builder returns empty kernel
        'gains' => [],
    ]);
    $script = Script::factory()->create([
        'user_id' => $this->user->id,
        'empathy_map_id' => $empathyMap->id,
    ]);
    $stage = ScriptStage::factory()->create(['script_id' => $script->id]);

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();
    expect($stage->policy_audit['meta']['kernel_missing'] ?? false)->toBeTrue();
});
```

**Step 6: Implement kernel_missing guardrail**

In `validateWirklichkeiten()` (line ~376), add to the meta array:

```php
'meta' => [
    'spec_version' => config('venditorix.wirklichkeit_spec.version'),
    'hard_mode' => (bool) config('venditorix.wirklichkeit_spec.hard_reject_on_spec_violation'),
    'generated_at' => now()->toIso8601String(),
    'kernel_missing' => $stage->script->empathy_map_id !== null
        && $stage->empathy_kernel_snapshot === null,
],
```

**Step 7: Run tests**

Run: `php artisan test --compact --filter="GenerateScriptStage"`
Expected: ALL PASS

**Step 8: Commit**

```bash
git add app/Jobs/GenerateScriptStage.php tests/Feature/Jobs/GenerateScriptStageTest.php
git commit -m "fix: persist empathy kernel snapshot before validate/certify"
```

---

## Task 2: Pass Kernel to QualityEvaluatorAgent via Factory (DI + Testable)

**Files:**
- Create: `app/Ai/Contracts/QualityEvaluatorFactory.php`
- Create: `app/Ai/Factories/DefaultQualityEvaluatorFactory.php`
- Modify: `app/Jobs/GenerateScriptStage.php:229-247` (certifyBlocks uses factory)
- Modify: `app/Providers/AppServiceProvider.php` (bind factory)
- Test: `tests/Feature/Jobs/GenerateScriptStageTest.php`

**Step 1: Create QualityEvaluatorFactory interface**

```php
// app/Ai/Contracts/QualityEvaluatorFactory.php
namespace App\Ai\Contracts;

use App\Ai\Agents\QualityEvaluatorAgent;
use App\Ai\Support\EmpathyKernel;

interface QualityEvaluatorFactory
{
    public function make(
        int $stageNumber,
        string $scenarioContext,
        array $beliefs,
        array $texts,
        ?EmpathyKernel $kernel = null,
    ): QualityEvaluatorAgent;
}
```

**Step 2: Create DefaultQualityEvaluatorFactory**

```php
// app/Ai/Factories/DefaultQualityEvaluatorFactory.php
namespace App\Ai\Factories;

use App\Ai\Agents\QualityEvaluatorAgent;
use App\Ai\Contracts\QualityEvaluatorFactory;
use App\Ai\Support\EmpathyKernel;

final class DefaultQualityEvaluatorFactory implements QualityEvaluatorFactory
{
    public function make(
        int $stageNumber,
        string $scenarioContext,
        array $beliefs,
        array $texts,
        ?EmpathyKernel $kernel = null,
    ): QualityEvaluatorAgent {
        return new QualityEvaluatorAgent($stageNumber, $scenarioContext, $beliefs, $texts, $kernel);
    }
}
```

**Step 3: Bind factory in AppServiceProvider**

```php
$this->app->bind(QualityEvaluatorFactory::class, DefaultQualityEvaluatorFactory::class);
```

**Step 4: Write failing test — evaluator receives kernel via factory spy**

```php
it('passes kernel to quality evaluator when stage has kernel snapshot', function () {
    AI::fake([
        ScriptOrchestratorAgent::class => AI::response(cannedOrchestratorResult()),
    ]);

    $receivedKernel = null;

    app()->bind(QualityEvaluatorFactory::class, function () use (&$receivedKernel) {
        return new class($receivedKernel) implements QualityEvaluatorFactory {
            public function __construct(private mixed &$receivedKernel) {}

            public function make(
                int $stageNumber,
                string $scenarioContext,
                array $beliefs,
                array $texts,
                ?EmpathyKernel $kernel = null,
            ): QualityEvaluatorAgent {
                $this->receivedKernel = $kernel;

                // Return real evaluator with faked AI
                return new QualityEvaluatorAgent($stageNumber, $scenarioContext, $beliefs, $texts, $kernel);
            }
        };
    });

    AI::fake([QualityEvaluatorAgent::class => AI::response(cannedEvaluatorResult())]);

    $empathyMap = EmpathyMap::factory()->withRichData()->create(['user_id' => $this->user->id]);
    $script = Script::factory()->create([
        'user_id' => $this->user->id,
        'empathy_map_id' => $empathyMap->id,
    ]);
    $stage = ScriptStage::factory()->create(['script_id' => $script->id]);

    GenerateScriptStage::dispatchSync($stage);

    expect($receivedKernel)->not->toBeNull()
        ->and($receivedKernel)->toBeInstanceOf(EmpathyKernel::class)
        ->and($receivedKernel->toArray())->toHaveKeys(['fears', 'longings', 'mirrorTokens', 'sceneAnchors']);
});
```

**Step 5: Run test to verify it fails**

Run: `php artisan test --compact --filter="passes kernel to quality evaluator"`
Expected: FAIL — certifyBlocks still uses `new QualityEvaluatorAgent(...)` without kernel

**Step 6: Update certifyBlocks() to use factory + pass kernel**

In `certifyBlocks()` (line ~239):

```php
$kernel = $stage->empathy_kernel_snapshot
    ? EmpathyKernel::fromArray($stage->empathy_kernel_snapshot)
    : null;

$factory = app(QualityEvaluatorFactory::class);
$evaluator = $factory->make(
    stageNumber: $stage->stage_number,
    scenarioContext: app(ScriptOrchestratorAgent::class)
        ->resolveAgent($script, $stage->stage_number, $stage->example_count ?? 3)
        ->scriptContext(),
    beliefs: $script->beliefs->pluck('text')->all(),
    texts: [['id' => 1, 'blocks' => $blocks->map(fn ($b) => [
        'block_type' => $b->block_type,
        'content' => $b->content,
    ])->all()]],
    kernel: $kernel,
);
```

**Step 7: Run tests**

Run: `php artisan test --compact --filter="GenerateScriptStage"`
Expected: ALL PASS

**Step 8: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 9: Commit**

```bash
git add app/Ai/Contracts/QualityEvaluatorFactory.php \
    app/Ai/Factories/DefaultQualityEvaluatorFactory.php \
    app/Jobs/GenerateScriptStage.php \
    app/Providers/AppServiceProvider.php \
    tests/Feature/Jobs/GenerateScriptStageTest.php
git commit -m "feat: inject kernel into evaluator via factory (DI + testable)"
```

---

## Task 3: ReframeLogic Output Split (principle + folk_rule)

**Files:**
- Modify: `app/Ai/Agents/ReframeLogicAgent.php` (schema, messages, instructions)
- Create: migration for `beliefs.positive_reframe_logic` JSON format
- Modify: `app/Models/Belief.php` (add cast to array)
- Modify: `app/Ai/Agents/ScriptOrchestratorAgent.php:40-43` (enrichment check)
- Modify: `app/Ai/Agents/StageAgent.php` (formatLayerBeliefs to use new format)
- Test: `tests/Feature/Ai/ReframeLogicAgentTest.php`
- Test: `tests/Unit/Models/BeliefTest.php`

**Step 1: Write failing test — new schema output**

```php
it('returns principle and folk_rule instead of suggestion', function () {
    AI::fake([
        ReframeLogicAgent::class => AI::response([
            'belief_kern' => 'EIGENNUTZ',
            'gegenteil' => 'Beidseitiger wirtschaftlicher Nutzen',
            'naturgesetz_prinzip' => 'Das Gesetz der fairen Zusammenarbeit',
            'principle' => 'Dauerhafte Geschaeftsbeziehungen basieren auf gegenseitigem Nutzen',
            'folk_rule' => 'Wer fair handelt, mit dem macht man gern wieder Geschaefte',
        ]),
    ]);

    $agent = new ReframeLogicAgent(
        beliefText: 'Verkaeufer wollen nur mein Bestes - mein Geld.',
    );

    $response = $agent->prompt(
        'Generiere die Reframe-Logik.',
        provider: config('ai.default'),
        model: config('ai.providers.' . config('ai.default') . '.default_model'),
    );

    $data = $response->toArray();
    expect($data)->toHaveKeys(['belief_kern', 'gegenteil', 'naturgesetz_prinzip', 'principle', 'folk_rule'])
        ->and($data)->not->toHaveKey('suggestion')
        ->and(str_word_count($data['principle']))->toBeLessThanOrEqual(20)
        ->and(str_word_count($data['folk_rule']))->toBeLessThanOrEqual(20);

    // No hinge words in either output
    $hingePattern = config('venditorix.wirklichkeit_spec.hinge_pattern');
    expect(preg_match($hingePattern, $data['principle']))->toBe(0)
        ->and(preg_match($hingePattern, $data['folk_rule']))->toBe(0);
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="returns principle and folk_rule"`
Expected: FAIL — schema still has `suggestion`

**Step 3: Update ReframeLogicAgent schema**

In `app/Ai/Agents/ReframeLogicAgent.php`, update `schema()` (line ~141):

```php
public function schema(JsonSchema $schema): array
{
    return [
        'belief_kern' => $schema->string()->required(),
        'gegenteil' => $schema->string()->required(),
        'naturgesetz_prinzip' => $schema->string()->required(),
        'principle' => $schema->string()->required(),
        'folk_rule' => $schema->string()->required(),
    ];
}
```

**Step 4: Update ReframeLogicAgent instructions**

Update the system instruction to request `principle` (hinge-free, max 16 words, describes value-lift as state) and `folk_rule` (Stammtisch-German, no akademik words, like a proverb). Add constraints:
- Both MUST NOT contain hinge words — read pattern from `config('venditorix.wirklichkeit_spec.hinge_pattern')`
- `folk_rule` MUST NOT contain Akademik-Blacklist words — read from `config('venditorix.wirklichkeit_spec.akademik_blacklist')`
- Both max 20 words
- `folk_rule` may share max 3 content words with `principle`
- No "C-Schablonen" phrase patterns ("echte X entsteht", "bedeutet, dass") — read from `config('venditorix.wirklichkeit_spec.c_schablonen_patterns')`

**Step 5: Update few-shot examples in messages()**

Update all 3 examples (lines ~112-135) to use `principle` + `folk_rule` instead of `suggestion`. Example:

```php
new Message('assistant', json_encode([
    'belief_kern' => 'EIGENNUTZ',
    'gegenteil' => 'Beidseitiger wirtschaftlicher Nutzen',
    'naturgesetz_prinzip' => 'Das Gesetz der fairen Zusammenarbeit',
    'principle' => 'Dauerhafte Geschaeftsbeziehungen basieren auf gegenseitigem Nutzen',
    'folk_rule' => 'Wer fair handelt, mit dem macht man gern wieder Geschaefte',
])),
```

**Step 6: Run test**

Run: `php artisan test --compact --filter="returns principle and folk_rule"`
Expected: PASS

**Step 7: Create migration for Belief model**

Run: `php artisan make:migration update_beliefs_positive_reframe_logic_to_json --no-interaction`

Migration content:

```php
public function up(): void
{
    // Column type stays text — we cast in model
    // Add reframe_version tracking
    Schema::table('beliefs', function (Blueprint $table) {
        $table->string('reframe_version')->nullable()->after('positive_reframe_logic');
    });
}

public function down(): void
{
    Schema::table('beliefs', function (Blueprint $table) {
        $table->dropColumn('reframe_version');
    });
}
```

**Step 8: Update Belief model**

In `app/Models/Belief.php`:
- Add `'reframe_version'` to `$fillable`
- Add cast: `'positive_reframe_logic' => 'array'`

**Step 9: Update ScriptOrchestratorAgent enrichment check**

In `enrichBeliefsWithReframeLogic()` (~line 40-43), change empty check to version check:

```php
if (($belief->reframe_version ?? null) !== 'v2') {
    $agent = new ReframeLogicAgent($belief->text, $need);
    $response = $agent->prompt(/* ... */);
    $data = $response->toArray();
    $belief->update([
        'positive_reframe_logic' => [
            'principle' => $data['principle'],
            'folk_rule' => $data['folk_rule'],
            'reframe_version' => 'v2',
        ],
        'reframe_version' => 'v2',
    ]);
}
```

**Step 10: Update StageAgent.formatLayerBeliefs()**

Update to read `principle` and `folk_rule` from the new JSON structure instead of plain string.

**Step 11: Run migration + all tests**

Run: `php artisan migrate && php artisan test --compact --filter="Reframe|Belief"`
Expected: ALL PASS

**Step 12: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 13: Commit**

```bash
git add app/Ai/Agents/ReframeLogicAgent.php app/Models/Belief.php \
    app/Ai/Agents/ScriptOrchestratorAgent.php app/Ai/Agents/StageAgent.php \
    database/migrations/*reframe* tests/
git commit -m "feat: split reframe logic into principle + folk_rule (hinge-free)"
```

---

## Task 4: Stage01 Instruction Pack Rewrite

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php` (messages method ~line 399)
- Modify: `app/Ai/Agents/StageAgent.php` (instruction builders)
- Test: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Write test — prompt contains hard constraints**

```php
it('includes hard constraints in system instruction', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script, 3);

    $messages = collect($agent->messages());
    $systemMessage = $messages->first(fn ($m) => $m->role === 'system');
    $content = $systemMessage->content;

    // Verify structural constraints are present
    expect($content)
        ->toContain('A ist NUR ein Starter')
        ->toContain('B enthält KEIN Scharnierwort')
        ->toContain('C MUSS mit GENAU EINEM Hinge starten')
        ->toContain('VERBOTENE KLISCHEES')
        ->toContain('SELF-CHECK');

    // Verify config-sourced blacklists are injected
    $cliches = config('venditorix.wirklichkeit_spec.scene_cliche_patterns');
    foreach (array_slice($cliches, 0, 2) as $cliche) {
        expect($content)->toContain($cliche);
    }

    $akademik = config('venditorix.wirklichkeit_spec.akademik_blacklist');
    foreach (array_slice($akademik, 0, 2) as $word) {
        expect($content)->toContain($word);
    }
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="includes hard constraints"`
Expected: FAIL

**Step 3: Rewrite Stage01 instruction pack**

Replace the instruction-building section in `Stage01WarmUpAgent::messages()` with the new hard constraints from the design doc. Key sections:
- A: max 1-3 words, only starter
- B: no hinge, no cliche, 1 scene anchor (or micro-detail fallback), 1 mirror token
- C: exactly 1 hinge at start, alltagssprachlich, akademik blacklist, 1 longing per layer (unique across wirklichkeiten)
- D: 1-4 words, varies
- Self-check block (7 points)
- Repair-mode instructions

**Config as Single Source of Truth:** All blacklists and patterns MUST be injected from config:
- `config('venditorix.wirklichkeit_spec.hinge_words')` → for C-hinge list
- `config('venditorix.wirklichkeit_spec.scene_cliche_patterns')` → for B-Klischee Blacklist
- `config('venditorix.wirklichkeit_spec.akademik_blacklist')` → for C-Akademik Blacklist
- `config('venditorix.wirklichkeit_spec.a_starter_words')` → for A-Starter list
- `config('venditorix.wirklichkeit_spec.c_schablonen_patterns')` → for C anti-Schablonen

This ensures prompt builders and BenchmarkQualityChecker read identical rules.

**Step 4: Update schema to include used_scene_anchor and belief_source**

In `schema()` (~line 645), add per wirklichkeit:

```php
'used_scene_anchor' => $schema->object()->nullable(),
'belief_source' => $schema->string()->enum('user_confirmed', 'empathy_suggestion', 'deduced'),
```

**Step 5: Update transformResponse() to pass through new fields**

In `transformResponse()` (~line 686), map `used_scene_anchor` and `belief_source` to block data.

**Step 6: Update few-shot examples**

Ensure at least 2 contrasting examples (different Branche/Kanal), or use StageLibraryExample dynamically. All examples must follow new rules (no hinge in B, C starts with hinge, etc.).

**Step 7: Run test**

Run: `php artisan test --compact --filter="Stage01"`
Expected: ALL PASS

**Step 8: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 9: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php app/Ai/Agents/StageAgent.php tests/
git commit -m "feat: rewrite Stage01 instruction pack with hard language constraints"
```

---

## Task 5: Extend BenchmarkQualityChecker with New Checks

**Files:**
- Modify: `app/Services/BenchmarkQualityChecker.php` (new check methods + enforceHardCaps reads policy_audit)
- Create: migration for `stage_blocks.used_scene_anchor` JSON column
- Modify: `app/Models/StageBlock.php` (add field + cast)
- Test: `tests/Unit/Services/BenchmarkQualityCheckerTest.php`

**Step 0: Create config/venditorix.php with wirklichkeit_spec section**

> **This is the Config Single Source of Truth step.** All patterns/blacklists used by both prompt builders (Task 3, 4) and checkers (Task 5) are defined here ONCE.

```php
// config/venditorix.php — add under 'wirklichkeit_spec' key:
'wirklichkeit_spec' => [
    'version' => '2.0',
    'hard_reject_on_spec_violation' => false,

    // Hinge words — used in B-check (forbidden) and C-check (required at start)
    'hinge_words' => ['weil', 'denn', 'da', 'schliesslich', 'daher', 'deshalb', 'schließlich'],
    'hinge_pattern' => '/\b(weil|denn|da|schliesslich|daher|deshalb|schließlich)\b/i',

    // A-Block starters
    'a_starter_words' => ['Vermutlich', 'Wahrscheinlich', 'Vielleicht'],
    'a_starter_pattern' => '/^(Vermutlich|Wahrscheinlich|Vielleicht|Kennen Sie|Sie kennen)/i',

    // Scene cliche patterns (B-block)
    'scene_cliche_patterns' => ['Wohnzimmer', 'Vertrag liegt', 'Angebote liegen', 'auf dem Tisch', 'am Kuechentisch', 'Küchentisch'],

    // Akademik blacklist (C-block)
    'akademik_blacklist' => ['Werthaltigkeit', 'Souveraenitaet', 'Souveränität', 'Handlungsfaehigkeit', 'Handlungsfähigkeit', 'Operationalisierung', 'Synergie', 'Implementierung', 'Paradigma', 'Dichotomie'],

    // C-Schablonen (forbidden phrase patterns in C and folk_rule)
    'c_schablonen_patterns' => ['echte .+ entsteht', 'bedeutet, dass', 'wahre .+ zeigt sich'],
],
```

**Step 1: Write failing tests for each new check**

> All checker tests are pure unit tests — no AI calls needed, no AI::fake() required.
> Checkers read patterns from `config('venditorix.wirklichkeit_spec.*')`.

```php
it('detects hinge word in B block', function () {
    $checker = app(BenchmarkQualityChecker::class);
    $blocks = [
        ['block_type' => 'B', 'content' => 'stehen Sie da, weil man unsicher ist', 'example_index' => 0],
    ];
    $result = $checker->checkHingeInB($blocks);
    expect($result['passed'])->toBeFalse();
});

it('fails when C has more than one hinge', function () {
    $checker = app(BenchmarkQualityChecker::class);
    $blocks = [
        ['block_type' => 'C', 'content' => 'weil Vertrauen Zeit braucht, denn man ist vorsichtig', 'example_index' => 0],
    ];
    $result = $checker->checkSingleHingeInC($blocks);
    expect($result['passed'])->toBeFalse()
        ->and($result['violations'][0])->toContain('hinge_count');
});

it('fails when C does not start with hinge', function () {
    $checker = app(BenchmarkQualityChecker::class);
    $blocks = [
        ['block_type' => 'C', 'content' => 'Vertrauen braucht Zeit', 'example_index' => 0],
    ];
    $result = $checker->checkCStartsWithHinge($blocks);
    expect($result['passed'])->toBeFalse();
});

it('passes when C starts with exactly one hinge', function () {
    $checker = app(BenchmarkQualityChecker::class);
    $blocks = [
        ['block_type' => 'C', 'content' => 'weil Vertrauen Zeit braucht', 'example_index' => 0],
    ];
    $startResult = $checker->checkCStartsWithHinge($blocks);
    $singleResult = $checker->checkSingleHingeInC($blocks);
    expect($startResult['passed'])->toBeTrue()
        ->and($singleResult['passed'])->toBeTrue();
});

it('detects B starter overlap with A words', function () {
    $checker = app(BenchmarkQualityChecker::class);
    $blocks = [
        ['block_type' => 'B', 'content' => 'Wahrscheinlich kennen Sie das auch', 'example_index' => 0],
    ];
    $result = $checker->checkBStarterOverlap($blocks);
    expect($result['passed'])->toBeFalse();
});

it('detects scene cliche in B without anchor justification', function () {
    $checker = app(BenchmarkQualityChecker::class);
    $blocks = [
        ['block_type' => 'B', 'content' => 'sitzen Sie am Wohnzimmertisch und der Vertrag liegt vor Ihnen', 'example_index' => 0],
    ];
    $result = $checker->checkSceneCliche($blocks, usedAnchors: []);
    expect($result['passed'])->toBeFalse();
});

it('allows scene cliche when used_scene_anchor justifies it', function () {
    $checker = app(BenchmarkQualityChecker::class);
    $blocks = [
        ['block_type' => 'B', 'content' => 'sitzen Sie am Wohnzimmertisch', 'example_index' => 0],
    ];
    $anchors = [0 => ['ort' => 'Wohnzimmer', 'handlung' => 'sitzen', 'gegenstand' => 'Tisch']];
    $result = $checker->checkSceneCliche($blocks, usedAnchors: $anchors);
    expect($result['passed'])->toBeTrue();
});

it('detects akademik words in C block', function () {
    $checker = app(BenchmarkQualityChecker::class);
    $blocks = [
        ['block_type' => 'C', 'content' => 'weil Werthaltigkeit und Souveraenitaet entscheidend sind', 'example_index' => 0],
    ];
    $result = $checker->checkAkademikInC($blocks);
    expect($result['passed'])->toBeFalse();
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter="BenchmarkQualityChecker"`
Expected: FAIL — methods don't exist yet

**Step 3: Implement new check methods**

Add to `app/Services/BenchmarkQualityChecker.php`:

- `checkHingeInB(array $blocks): array` — B blocks must not contain any hinge words
- `checkSingleHingeInC(array $blocks): array` — C blocks must have EXACTLY 1 hinge (not 0, not 2+). This replaces the old `double_hinge` concept — we focus on C only.
- `checkCStartsWithHinge(array $blocks): array` — C blocks must START with a hinge word
- `checkBStarterOverlap(array $blocks): array` — B must not start with A-starter words
- `checkSceneCliche(array $blocks, array $usedAnchors = []): array` — Pattern match cliche blacklist. Cliche is ALLOWED only if `usedAnchors` for that example_index justifies it.
- `checkAkademikInC(array $blocks): array` — Akademik blacklist for C blocks

Each method returns: `['passed' => bool, 'violations' => array, 'repairs' => array]`

**All patterns read from config (Single Source of Truth):**
```php
$hingePattern = config('venditorix.wirklichkeit_spec.hinge_pattern');
$aStarterPattern = config('venditorix.wirklichkeit_spec.a_starter_pattern');
$clichePatterns = config('venditorix.wirklichkeit_spec.scene_cliche_patterns');
$akademikList = config('venditorix.wirklichkeit_spec.akademik_blacklist');
```

No hardcoded regex in checker methods.

**Step 4: Run tests**

Run: `php artisan test --compact --filter="BenchmarkQualityChecker"`
Expected: ALL PASS

**Step 5: Integrate into validateWirklichkeiten()**

In `GenerateScriptStage::validateWirklichkeiten()` (line ~339), add the new checks:

```php
$checks = [
    'a_staffelung' => $checker->checkAStaffelung($blocks),
    'd_variation' => $checker->checkDVariation($blocks),
    'hinge_in_b' => $checker->checkHingeInB($blocks),
    'single_hinge_in_c' => $checker->checkSingleHingeInC($blocks),
    'c_starts_with_hinge' => $checker->checkCStartsWithHinge($blocks),
    'b_starter_overlap' => $checker->checkBStarterOverlap($blocks),
    'scene_cliche' => $checker->checkSceneCliche($blocks, $this->extractUsedAnchors($stage)),
    'akademik_in_c' => $checker->checkAkademikInC($blocks),
];
```

**Step 6: Update enforceHardCaps() to read policy_audit (Single Source of Truth)**

Instead of running separate regex, read check results from `policy_audit.checks`:

```php
// In enforceHardCaps(), after existing checks:
// Single Source of Truth: read from policy_audit, NO separate regex
$policyAudit = $stage->policy_audit ?? [];
$policyChecks = $policyAudit['checks'] ?? [];

$hardCapMap = [
    'hinge_in_b'        => ['cap_field' => 'formeltreue', 'cap_value' => 2.0, 'reason' => 'Hinge in B-Block'],
    'single_hinge_in_c' => ['cap_field' => 'formeltreue', 'cap_value' => 2.0, 'reason' => 'C hat nicht exakt 1 Hinge'],
    'c_starts_with_hinge' => ['cap_field' => 'formeltreue', 'cap_value' => 2.0, 'reason' => 'C startet nicht mit Hinge'],
    'b_starter_overlap' => ['cap_field' => 'natuerlichkeit', 'cap_value' => 2.0, 'reason' => 'B-Starter wiederholt A-Wort'],
    'scene_cliche'      => ['cap_field' => 'natuerlichkeit', 'cap_value' => 2.5, 'reason' => 'Klischee-Szene ohne Anchor'],
    'akademik_in_c'     => ['cap_field' => 'natuerlichkeit', 'cap_value' => 2.0, 'reason' => 'Akademik-Sprache in C'],
];

foreach ($hardCapMap as $checkName => $capConfig) {
    if (! ($policyChecks[$checkName]['passed'] ?? true)) {
        // Apply cap to relevant scoring dimension
        $scores[$capConfig['cap_field']] = min($scores[$capConfig['cap_field']] ?? 5.0, $capConfig['cap_value']);
        $reasons[] = $capConfig['reason'];
    }
}
```

**Step 7: Create migration for used_scene_anchor**

Run: `php artisan make:migration add_used_scene_anchor_to_stage_blocks --no-interaction`

```php
Schema::table('stage_blocks', function (Blueprint $table) {
    $table->json('used_scene_anchor')->nullable()->after('psychological_layer');
    $table->string('belief_source')->nullable()->after('is_deduced');
});
```

**Step 8: Update StageBlock model**

Add `'used_scene_anchor'` and `'belief_source'` to `$fillable` and cast `used_scene_anchor` as `array`.

**Step 9: Run migration + all tests**

Run: `php artisan migrate && php artisan test --compact`
Expected: ALL PASS

**Step 10: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 11: Commit**

```bash
git add app/Services/BenchmarkQualityChecker.php app/Jobs/GenerateScriptStage.php \
    app/Models/StageBlock.php database/migrations/*scene_anchor* tests/
git commit -m "feat: add deterministic language checks (hinge, cliche, akademik, overlap)"
```

---

## Task 6: 3-Slot Belief Coverage UI

**Files:**
- Modify: `app/Livewire/Scripts/Create.php` (properties, methods, generate validation)
- Modify: `resources/views/livewire/scripts/create.blade.php` (3-slot UI)
- Create: `app/Services/EmpathyBeliefSuggester.php`
- Test: `tests/Feature/Livewire/Scripts/CreateTest.php`
- Test: `tests/Unit/Services/EmpathyBeliefSuggesterTest.php`

> **IMPORTANT:** Before modifying the Blade view, activate `fluxui-development` and `livewire-development` skills.
> Before modifying Create.php Livewire component, activate `livewire-development` skill.
> Before styling, activate `tailwindcss-development` skill.
> Use `search-docs` for Flux UI Pro components and Livewire 4 patterns.

**Step 1: Write test — EmpathyBeliefSuggester returns 3 layer suggestions**

```php
it('suggests one belief per layer from empathy map data', function () {
    $map = EmpathyMap::factory()->create([
        'pains' => [['text' => 'Zu viele Anbieter', 'priority' => 1]],
        'barriers' => [['text' => 'Angst vor Fehlkauf', 'priority' => 1]],
        'gains' => [['text' => 'Sicherheit beim Kauf', 'priority' => 1]],
        'sees' => [['text' => 'Vergleichsportale']],
        'hears' => [['text' => 'Freunde warnen vor Verkaeufern']],
        'decision_criteria' => [['text' => 'Langlebigkeit', 'priority' => 1]],
    ]);

    $suggester = new EmpathyBeliefSuggester();
    $suggestions = $suggester->suggest($map);

    expect($suggestions)->toHaveKeys(['environment', 'experience', 'values'])
        ->and($suggestions['environment'])->toBeString()->not->toBeEmpty()
        ->and($suggestions['experience'])->toBeString()->not->toBeEmpty()
        ->and($suggestions['values'])->toBeString()->not->toBeEmpty();
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="suggests one belief per layer"`
Expected: FAIL — class doesn't exist

**Step 3: Create EmpathyBeliefSuggester service**

Run: `php artisan make:class Services/EmpathyBeliefSuggester --no-interaction`

Implement rule-based extraction (no LLM):
- Environment: top-priority pain + sees data → "Kunden sehen/erleben: [pain]"
- Experience: top-priority barrier + hears data → "Kunden befuerchten: [barrier]"
- Values: top-priority gain + decision_criteria → "Kunden wollen: [gain]"

**Step 4: Run test**

Run: `php artisan test --compact --filter="EmpathyBeliefSuggester"`
Expected: PASS

**Step 5: Write Livewire test — 3 belief slots with suggestion**

> Livewire UI tests don't call AI agents, so no AI::fake() needed here.

```php
it('shows 3 belief layer slots with suggestion buttons when empathy map linked', function () {
    $empathyMap = EmpathyMap::factory()->create([
        'user_id' => $this->user->id,
        'pains' => [['text' => 'Zu viele Anbieter', 'priority' => 1]],
        'barriers' => [['text' => 'Angst vor Fehlkauf', 'priority' => 1]],
        'gains' => [['text' => 'Sicherheit', 'priority' => 1]],
    ]);

    Livewire::actingAs($this->user)
        ->test(Create::class)
        ->set('empathyMapId', $empathyMap->id)
        ->assertSee('Umwelt-Belief')
        ->assertSee('Erfahrungs-Belief')
        ->assertSee('Werte-Belief')
        ->assertSee('Vorschlag aus EmpathyMap');
});
```

**Step 6: Implement Livewire changes**

In `Scripts/Create.php`:
- Add properties: `$environmentBeliefId`, `$experienceBeliefId`, `$valuesBeliefId`
- Add method: `suggestBeliefForLayer(string $layer)` — calls EmpathyBeliefSuggester, creates/links Belief
- Update `generate()` validation: soft warning if < 3 layers covered
- Pass `belief_source` metadata through to orchestrator

**Step 7: Update Blade view**

Replace flat belief chip list with 3 layer-slot cards (Environment, Experience, Values). Each card:
- Shows currently selected belief
- "Vorschlag aus EmpathyMap" button (if empathyMapId set and slot empty)
- Dropdown to select from Library beliefs (filtered by layer)
- "Neu erstellen" modal (existing functionality)

Use Flux UI Pro components: `<flux:card>`, `<flux:select>`, `<flux:button>`, `<flux:badge>`.

**Step 8: Run Livewire tests**

Run: `php artisan test --compact --filter="Scripts\\\\Create"`
Expected: ALL PASS

**Step 9: Build frontend**

Run: `npm run build`

**Step 10: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 11: Commit**

```bash
git add app/Services/EmpathyBeliefSuggester.php app/Livewire/Scripts/Create.php \
    resources/views/livewire/scripts/create.blade.php tests/
git commit -m "feat: add 3-slot belief coverage UI with empathy map suggestions"
```

---

## Task 7: Integration Test — Full Pipeline End-to-End

**Files:**
- Test: `tests/Feature/Pipeline/Stage01QualityUpgradeTest.php`

**Step 1: Write comprehensive integration test**

> Uses AI::fake() with canned responses that simulate a compliant Stage01 output.
> Verifies the full pipeline: kernel persistence → evaluator checks → policy_audit → hard caps.

```php
it('generates premium quality output with kernel, 3-layer beliefs, and passing checks', function () {
    // Canned responses: orchestrator returns valid ABCD blocks + kernel,
    // evaluator returns passing scores
    AI::fake([
        ScriptOrchestratorAgent::class => AI::response(cannedOrchestratorResult()),
        QualityEvaluatorAgent::class => AI::response(cannedEvaluatorResult()),
        ReframeLogicAgent::class => AI::response(cannedReframeResult()),
    ]);

    $empathyMap = EmpathyMap::factory()->withRichData()->create(['user_id' => $this->user->id]);
    $industry = Industry::factory()->create(['user_id' => $this->user->id]);
    $product = Product::factory()->create(['user_id' => $this->user->id, 'industry_id' => $industry->id]);

    // Create 3 beliefs (one per layer) with v2 reframe logic
    $envBelief = Belief::factory()->create([
        'psychological_layer' => PsychologicalLayer::Environment,
        'user_id' => $this->user->id,
        'reframe_version' => 'v2',
        'positive_reframe_logic' => ['principle' => 'Test principle', 'folk_rule' => 'Test folk rule'],
    ]);
    $expBelief = Belief::factory()->create([
        'psychological_layer' => PsychologicalLayer::Experience,
        'user_id' => $this->user->id,
        'reframe_version' => 'v2',
        'positive_reframe_logic' => ['principle' => 'Test principle 2', 'folk_rule' => 'Test folk rule 2'],
    ]);
    $valBelief = Belief::factory()->create([
        'psychological_layer' => PsychologicalLayer::Values,
        'user_id' => $this->user->id,
        'reframe_version' => 'v2',
        'positive_reframe_logic' => ['principle' => 'Test principle 3', 'folk_rule' => 'Test folk rule 3'],
    ]);

    $script = Script::factory()->create([
        'user_id' => $this->user->id,
        'industry_id' => $industry->id,
        'product_id' => $product->id,
        'empathy_map_id' => $empathyMap->id,
    ]);
    $script->beliefs()->sync([$envBelief->id, $expBelief->id, $valBelief->id]);

    $stage = ScriptStage::factory()->create(['script_id' => $script->id]);

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();

    // Kernel is persisted
    expect($stage->empathy_kernel_snapshot)->not->toBeNull();
    expect($stage->empathy_kernel_hash)->not->toBeNull();

    // Policy audit has all checks (renamed: single_hinge_in_c instead of double_hinge)
    $checks = $stage->policy_audit['checks'] ?? [];
    expect($checks)->toHaveKeys([
        'a_staffelung', 'd_variation',
        'mirror_token_b', 'longing_hinge_c',
        'hinge_in_b', 'single_hinge_in_c', 'c_starts_with_hinge',
        'b_starter_overlap', 'akademik_in_c',
    ]);

    // No hard spec violations
    expect($stage->policy_audit['meta']['kernel_missing'] ?? false)->toBeFalse();

    // Blocks have belief_source
    $blocks = $stage->blocks;
    expect($blocks->where('is_deduced', true)->count())->toBe(0);
});
```

> **Note:** `cannedOrchestratorResult()`, `cannedEvaluatorResult()`, `cannedReframeResult()` are shared helpers defined in `tests/Helpers.php`. Each returns a deterministic JSON structure matching the agent's expected schema, including valid ABCD blocks with no hinge in B, exactly 1 hinge at C start, no cliches, no akademik words.

**Step 2: Run test**

Run: `php artisan test --compact --filter="generates premium quality"`
Expected: PASS (if all previous tasks are correct)

**Step 3: Commit**

```bash
git add tests/Feature/Pipeline/Stage01QualityUpgradeTest.php
git commit -m "test: add end-to-end integration test for Stage01 quality upgrade"
```

---

## Task 8: Run Full Test Suite + Pint

**Step 1: Run full test suite**

Run: `php artisan test --compact`
Expected: ALL PASS

**Step 2: Run Pint on all dirty files**

Run: `vendor/bin/pint --dirty --format agent`

**Step 3: Final commit if Pint made changes**

```bash
git add -u
git commit -m "style: format code with Pint"
```
