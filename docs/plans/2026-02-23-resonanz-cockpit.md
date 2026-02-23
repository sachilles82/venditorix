# Resonanz-Cockpit (Stufe 1) Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Implement rhythmic length control, visual Resonanz-Cockpit with layer indicators, vague-term radar, and automated resonance certification for Stufe 1.

**Architecture:** SalesTone enum gains `rhythmMap()` to drive per-layer block lengths. QualityEvaluatorAgent certifies blocks post-generation. VagueTerms helper + Alpine.js highlights abstract terms. `example_size` column is removed; `example_count` stays.

**Tech Stack:** Laravel 12, Livewire 4, Flux UI Pro, Pest 4, Alpine.js, Tailwind CSS v4

**Design doc:** `docs/plans/2026-02-23-resonanz-cockpit-design.md`

---

### Task 1: Migration — Add resonance fields to `stage_blocks`

**Files:**
- Create: `database/migrations/YYYY_MM_DD_HHMMSS_add_resonance_fields_to_stage_blocks_table.php`
- Modify: `app/Models/StageBlock.php`
- Test: run migration

**Step 1: Create migration**

Run: `php.bat artisan make:migration add_resonance_fields_to_stage_blocks_table --table=stage_blocks --no-interaction`

**Step 2: Write migration up/down**

```php
public function up(): void
{
    Schema::table('stage_blocks', function (Blueprint $table) {
        $table->boolean('is_resonance_certified')->default(false)->after('is_deduced');
        $table->json('detected_vague_terms')->nullable()->after('is_resonance_certified');
        $table->text('fuchs_ritterschlag')->nullable()->after('detected_vague_terms');
    });
}

public function down(): void
{
    Schema::table('stage_blocks', function (Blueprint $table) {
        $table->dropColumn(['is_resonance_certified', 'detected_vague_terms', 'fuchs_ritterschlag']);
    });
}
```

**Step 3: Update StageBlock model**

In `app/Models/StageBlock.php`:
- Add `'is_resonance_certified'`, `'detected_vague_terms'`, `'fuchs_ritterschlag'` to `$fillable` array (line 14-25)
- Add to `casts()` method (line 27-33):
  ```php
  'is_resonance_certified' => 'boolean',
  'detected_vague_terms' => 'array',
  ```

**Step 4: Run migration**

Run: `php.bat artisan migrate`

**Step 5: Commit**

```bash
git add database/migrations/*resonance_fields* app/Models/StageBlock.php
git commit -m "feat: add resonance certification fields to stage_blocks"
```

---

### Task 2: Migration — Drop `example_size` from `script_stages`

**Files:**
- Create: `database/migrations/YYYY_MM_DD_HHMMSS_drop_example_size_from_script_stages_table.php`
- Modify: `app/Models/ScriptStage.php` (lines 5, 25, 37)
- Modify: `database/factories/ScriptStageFactory.php` (lines 5, 24)

**Step 1: Create migration**

Run: `php.bat artisan make:migration drop_example_size_from_script_stages_table --table=script_stages --no-interaction`

**Step 2: Write migration**

```php
public function up(): void
{
    Schema::table('script_stages', function (Blueprint $table) {
        $table->dropColumn('example_size');
    });
}

public function down(): void
{
    Schema::table('script_stages', function (Blueprint $table) {
        $table->string('example_size')->default('mittel')->after('example_count');
    });
}
```

**Step 3: Update ScriptStage model**

In `app/Models/ScriptStage.php`:
- Remove `use App\Enums\ExampleSize;` import (line 5)
- Remove `'example_size'` from `$fillable` (line 25)
- Remove `'example_size' => ExampleSize::class` from `casts()` (line 37)

**Step 4: Update ScriptStageFactory**

In `database/factories/ScriptStageFactory.php`:
- Remove `use App\Enums\ExampleSize;` import (line 5)
- Remove `'example_size' => ExampleSize::Mittel` from `definition()` (line 24)

**Step 5: Run migration**

Run: `php.bat artisan migrate`

**Step 6: Commit**

```bash
git add database/migrations/*drop_example_size* app/Models/ScriptStage.php database/factories/ScriptStageFactory.php
git commit -m "refactor: drop example_size column from script_stages"
```

---

### Task 3: SalesTone Enum — Add `rhythmMap()` and `fuchsName()`

**Files:**
- Modify: `app/Enums/SalesTone.php` (append after line 40)
- Test: `tests/Unit/SalesToneTest.php`

**Step 1: Write the failing test**

Run: `php.bat artisan make:test SalesToneTest --unit --pest --no-interaction`

```php
<?php

use App\Enums\ExampleSize;
use App\Enums\PsychologicalLayer;
use App\Enums\SalesTone;

test('direct tone rhythm map returns kurz for all layers', function () {
    $map = SalesTone::Direct->rhythmMap();

    expect($map[PsychologicalLayer::Environment->value])->toBe(ExampleSize::Kurz)
        ->and($map[PsychologicalLayer::Experience->value])->toBe(ExampleSize::Kurz)
        ->and($map[PsychologicalLayer::Values->value])->toBe(ExampleSize::Kurz);
});

test('balanced tone rhythm map returns mittel/kurz/lang', function () {
    $map = SalesTone::Balanced->rhythmMap();

    expect($map[PsychologicalLayer::Environment->value])->toBe(ExampleSize::Mittel)
        ->and($map[PsychologicalLayer::Experience->value])->toBe(ExampleSize::Kurz)
        ->and($map[PsychologicalLayer::Values->value])->toBe(ExampleSize::Lang);
});

test('empathetic tone rhythm map returns lang/mittel/lang', function () {
    $map = SalesTone::Empathetic->rhythmMap();

    expect($map[PsychologicalLayer::Environment->value])->toBe(ExampleSize::Lang)
        ->and($map[PsychologicalLayer::Experience->value])->toBe(ExampleSize::Mittel)
        ->and($map[PsychologicalLayer::Values->value])->toBe(ExampleSize::Lang);
});

test('analytical tone rhythm map returns mittel/mittel/lang', function () {
    $map = SalesTone::Analytical->rhythmMap();

    expect($map[PsychologicalLayer::Environment->value])->toBe(ExampleSize::Mittel)
        ->and($map[PsychologicalLayer::Experience->value])->toBe(ExampleSize::Mittel)
        ->and($map[PsychologicalLayer::Values->value])->toBe(ExampleSize::Lang);
});

test('each tone has a fuchs name', function () {
    expect(SalesTone::Direct->fuchsName())->toBe('Fuchssprung')
        ->and(SalesTone::Balanced->fuchsName())->toBe('Faehrtenleser')
        ->and(SalesTone::Empathetic->fuchsName())->toBe('Goldener Bau')
        ->and(SalesTone::Analytical->fuchsName())->toBe('Zahlenleser');
});

test('rhythm map returns all three layers', function () {
    foreach (SalesTone::cases() as $tone) {
        $map = $tone->rhythmMap();

        expect($map)->toHaveCount(3)
            ->toHaveKeys([
                PsychologicalLayer::Environment->value,
                PsychologicalLayer::Experience->value,
                PsychologicalLayer::Values->value,
            ]);
    }
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter=SalesToneTest`

Expected: FAIL (method `rhythmMap` does not exist)

**Step 3: Implement rhythmMap() and fuchsName()**

In `app/Enums/SalesTone.php`, add after the `promptInstruction()` method (after line 40):

```php
/**
 * @return array<string, ExampleSize>
 */
public function rhythmMap(): array
{
    return match ($this) {
        self::Direct => [
            PsychologicalLayer::Environment->value => ExampleSize::Kurz,
            PsychologicalLayer::Experience->value => ExampleSize::Kurz,
            PsychologicalLayer::Values->value => ExampleSize::Kurz,
        ],
        self::Balanced => [
            PsychologicalLayer::Environment->value => ExampleSize::Mittel,
            PsychologicalLayer::Experience->value => ExampleSize::Kurz,
            PsychologicalLayer::Values->value => ExampleSize::Lang,
        ],
        self::Empathetic => [
            PsychologicalLayer::Environment->value => ExampleSize::Lang,
            PsychologicalLayer::Experience->value => ExampleSize::Mittel,
            PsychologicalLayer::Values->value => ExampleSize::Lang,
        ],
        self::Analytical => [
            PsychologicalLayer::Environment->value => ExampleSize::Mittel,
            PsychologicalLayer::Experience->value => ExampleSize::Mittel,
            PsychologicalLayer::Values->value => ExampleSize::Lang,
        ],
    };
}

public function fuchsName(): string
{
    return match ($this) {
        self::Direct => 'Fuchssprung',
        self::Balanced => 'Faehrtenleser',
        self::Empathetic => 'Goldener Bau',
        self::Analytical => 'Zahlenleser',
    };
}
```

Add imports at top of file: `use App\Enums\ExampleSize;` and `use App\Enums\PsychologicalLayer;` — but since they're in the same namespace, no import needed.

**Step 4: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter=SalesToneTest`

Expected: PASS (all 6 tests)

**Step 5: Commit**

```bash
git add app/Enums/SalesTone.php tests/Unit/SalesToneTest.php
git commit -m "feat: add rhythmMap() and fuchsName() to SalesTone enum"
```

---

### Task 4: VagueTerms Helper Class

**Files:**
- Create: `app/Support/VagueTerms.php`
- Test: `tests/Unit/VagueTermsTest.php`

**Step 1: Write the failing test**

Run: `php.bat artisan make:test VagueTermsTest --unit --pest --no-interaction`

```php
<?php

use App\Models\StageBlock;
use App\Support\VagueTerms;

test('base terms include common nominalizations', function () {
    $block = new StageBlock;
    $terms = VagueTerms::allForBlock($block);

    expect($terms)
        ->toContain('Qualitaet')
        ->toContain('Service')
        ->toContain('Sicherheit')
        ->toContain('Vertrauen');
});

test('all for block merges ki-detected terms with base terms', function () {
    $block = new StageBlock;
    $block->detected_vague_terms = ['Synergien', 'Mehrwert'];

    $terms = VagueTerms::allForBlock($block);

    expect($terms)
        ->toContain('Synergien')
        ->toContain('Mehrwert')
        ->toContain('Service');
});

test('all for block deduplicates terms', function () {
    $block = new StageBlock;
    $block->detected_vague_terms = ['Service', 'Neuartig'];

    $terms = VagueTerms::allForBlock($block);

    $serviceCount = array_count_values($terms)['Service'] ?? 0;
    expect($serviceCount)->toBe(1);
});

test('all for block handles null detected_vague_terms', function () {
    $block = new StageBlock;
    $block->detected_vague_terms = null;

    $terms = VagueTerms::allForBlock($block);

    expect($terms)->not->toBeEmpty();
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter=VagueTermsTest`

Expected: FAIL (class `App\Support\VagueTerms` not found)

**Step 3: Create VagueTerms class**

Create `app/Support/VagueTerms.php`:

```php
<?php

namespace App\Support;

use App\Models\StageBlock;

class VagueTerms
{
    /** @var array<int, string> */
    private const BASE_TERMS = [
        'Qualitaet', 'Service', 'Sicherheit', 'Vertrauen',
        'Zuverlaessigkeit', 'Kompetenz', 'Erfahrung', 'Flexibilitaet',
        'Innovation', 'Nachhaltigkeit', 'Partnerschaft', 'Mehrwert',
        'Zufriedenheit', 'Professionalitaet', 'Transparenz',
        'zeitnah', 'schnell', 'guenstig', 'hochwertig', 'optimal',
    ];

    /** @return array<int, string> */
    public static function allForBlock(StageBlock $block): array
    {
        return array_values(array_unique(array_merge(
            self::BASE_TERMS,
            $block->detected_vague_terms ?? [],
        )));
    }
}
```

**Step 4: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter=VagueTermsTest`

Expected: PASS (all 4 tests)

**Step 5: Commit**

```bash
git add app/Support/VagueTerms.php tests/Unit/VagueTermsTest.php
git commit -m "feat: add VagueTerms helper for abstract term detection"
```

---

### Task 5: Stage01WarmUpAgent — Remove `$exampleSize`, add rhythm mapping

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php` (lines 5, 20, 71-72, 134)
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php` (lines 5, 133-158, 647-666)

**Step 1: Update tests — remove exampleSize, add rhythm mapping tests**

In `tests/Feature/Ai/Stage01WarmUpAgentTest.php`:

Remove or rewrite these tests:
- Line 142-148: `agent instructions contain size-specific instructions for kurz` — rewrite to test rhythm map instruction
- Line 151-157: `agent instructions contain size-specific instructions for lang` — rewrite
- Line 647-653: `agent instructions include structural size instructions for kurz` — rewrite
- Line 656-666: `agent instructions include structural size instructions for lang` — rewrite

Remove `ExampleSize` import (line 5).

Replace the 4 removed tests with:

```php
test('agent instructions contain rhythm-mapped size instructions per layer', function () {
    $script = Script::factory()->create(['sales_tone' => SalesTone::Balanced]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    // Balanced = Mittel/Kurz/Lang
    expect($instructions)
        ->toContain('Umwelt-Ebene')
        ->toContain('Erfahrungs-Ebene')
        ->toContain('Werte-Ebene');
});

test('agent instructions for direct tone contain kurz instructions for all layers', function () {
    $script = Script::factory()->create(['sales_tone' => SalesTone::Direct]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('KURZ');
});

test('agent instructions for empathetic tone contain lang instructions', function () {
    $script = Script::factory()->create(['sales_tone' => SalesTone::Empathetic]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('LANG');
});
```

Update the exampleCount test (line 133-139) — remove `exampleSize` named param if present. Constructor signature is now `new Stage01WarmUpAgent($script, exampleCount: 4)` — this stays as-is since `exampleCount` is kept.

**Step 2: Run tests to verify they fail**

Run: `php.bat artisan test --compact --filter=Stage01WarmUpAgentTest`

Expected: FAIL (constructor parameter changes)

**Step 3: Modify Stage01WarmUpAgent**

In `app/Ai/Agents/Stage01WarmUpAgent.php`:

- Remove `use App\Enums\ExampleSize;` import (line 5)
- Remove `public ExampleSize $exampleSize = ExampleSize::Mittel` from constructor (line 20)
- Replace `$sizeInstruction = $this->exampleSize->promptInstruction();` (line 71) with rhythm-mapped instructions:

```php
$rhythmMap = $this->script->sales_tone->rhythmMap();
$sizeInstructions = '';
$layers = [
    PsychologicalLayer::Environment => 'Umwelt-Ebene (Block 1)',
    PsychologicalLayer::Experience => 'Erfahrungs-Ebene (Block 2)',
    PsychologicalLayer::Values => 'Werte-Ebene (Block 3)',
];
foreach ($layers as $layer => $label) {
    $size = $rhythmMap[$layer->value];
    $sizeInstructions .= "\n### {$label}: {$size->label()}\n{$size->promptInstruction()}\n";
}
```

- In the instructions heredoc, replace `{$sizeInstruction}` with `{$sizeInstructions}` (around line 92)

**Step 4: Run tests to verify they pass**

Run: `php.bat artisan test --compact --filter=Stage01WarmUpAgentTest`

Expected: PASS

**Step 5: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat: replace fixed exampleSize with rhythm-mapped sizes per layer"
```

---

### Task 6: ScriptOrchestratorAgent — Remove `$exampleSize`, add belief selection

**Files:**
- Modify: `app/Ai/Agents/ScriptOrchestratorAgent.php` (lines 5, 16, 19, 29, 31)

**Step 1: Remove `$exampleSize` parameter from methods**

In `app/Ai/Agents/ScriptOrchestratorAgent.php`:
- Remove `use App\Enums\ExampleSize;` import (line 5)
- `resolveAgent()` (line 16): remove `ExampleSize $exampleSize = ExampleSize::Mittel` parameter. Keep `$exampleCount = 3`.
- Line 19: change `new Stage01WarmUpAgent($script, $exampleCount, $exampleSize)` to `new Stage01WarmUpAgent($script, $exampleCount)`
- `generate()` (line 29): remove `ExampleSize $exampleSize = ExampleSize::Mittel` parameter. Keep `$exampleCount = 3`.
- Line 31: change `$this->resolveAgent($script, $stageNumber, $exampleCount, $exampleSize)` to `$this->resolveAgent($script, $stageNumber, $exampleCount)`

**Step 2: Add belief selection method**

Add to `ScriptOrchestratorAgent` after `generate()`:

```php
/**
 * Select exactly one belief per PsychologicalLayer, prioritizing relevance.
 *
 * @return array<string, \App\Models\Belief>
 */
public function selectBeliefs(Script $script): array
{
    $beliefs = $script->beliefs;
    $selected = [];

    foreach (PsychologicalLayer::cases() as $layer) {
        $layerBeliefs = $beliefs->where('psychological_layer', $layer);

        // Priority: product-specific > industry-specific > general
        $best = $layerBeliefs->sortBy(function ($belief) {
            return match ($belief->scope->value) {
                'product' => 0,
                'industry' => 1,
                'general' => 2,
            };
        })->first();

        if ($best) {
            $selected[$layer->value] = $best;
        }
    }

    return $selected;
}
```

Add imports: `use App\Enums\PsychologicalLayer;` and `use App\Models\Script;` (Script may already be imported).

**Step 3: Run existing tests**

Run: `php.bat artisan test --compact --filter=Stage01WarmUpAgentTest`

Expected: PASS (agent constructor still works)

**Step 4: Commit**

```bash
git add app/Ai/Agents/ScriptOrchestratorAgent.php
git commit -m "refactor: remove exampleSize from orchestrator, add belief selection"
```

---

### Task 7: QualityEvaluatorAgent — Add certification + vague terms

**Files:**
- Modify: `app/Ai/Agents/QualityEvaluatorAgent.php` (schema method lines 98-121, instructions method lines 42-88)

**Step 1: Extend JSON schema**

In `app/Ai/Agents/QualityEvaluatorAgent.php`, in the `schema()` method (line 98), add after the `'ranking'` field:

```php
'recommends_certification' => $schema->boolean()->required(),
'detected_vague_terms' => $schema->array()->items($schema->string())->required(),
'syntax_valid' => $schema->boolean()->required(),
```

**Step 2: Extend instructions**

In the `instructions()` method, add before the `## Zu bewertende Texte` section:

```
## Resonanz-Zertifizierung

Empfehle eine Zertifizierung (`recommends_certification: true`) NUR wenn ALLE folgenden Bedingungen erfuellt sind:
- Durchschnittlicher overall_score >= 4.5
- syntax_valid ist true (jeder Block folgt exakt der A+B+C+D Formel)
- Kein Einzelscore (ja_zwang, belief_stimmigkeit, etc.) liegt unter 4.0

Setze `syntax_valid` auf true, wenn JEDE Wirklichkeit korrekt der A+B+C+D Formel folgt.

## Begriffs-Radar

Erkenne abstrakte Nominalisierungen und vage Begriffe im Text. Typische Beispiele: "Qualitaet", "Service", "Sicherheit", "Innovation", "Nachhaltigkeit", "zeitnah".
Gib alle erkannten vagen Begriffe im Feld `detected_vague_terms` als Array zurueck.
Diese werden spaeter in Stufe 5 (Konkretisierung) hinterfragt.
```

**Step 3: Run existing tests**

Run: `php.bat artisan test --compact --filter=QualityEvaluator`

Expected: PASS (or adapt if existing tests check schema structure)

**Step 4: Commit**

```bash
git add app/Ai/Agents/QualityEvaluatorAgent.php
git commit -m "feat: add certification recommendation and vague terms to evaluator"
```

---

### Task 8: GenerateScriptStage Job — Remove `example_size`, add certification flow

**Files:**
- Modify: `app/Jobs/GenerateScriptStage.php` (lines 7, 60-61, 69-71)

**Step 1: Remove `example_size` references**

In `app/Jobs/GenerateScriptStage.php`:
- Remove `use App\Enums\ExampleSize;` import (line 7)
- Line 60: change `$this->stage->example_count ?? 3,` to just `$this->stage->example_count ?? 3,` (keep this)
- Line 61: remove `$this->stage->example_size ?? ExampleSize::Mittel,` (the second argument)

**Step 2: Add certification flow after block creation**

After the block creation loop (after line 71: `$this->stage->blocks()->create($blockData);`), add the certification step:

```php
// Run quality evaluation for certification
$this->certifyBlocks($script, $this->stage);
```

Add the `certifyBlocks` private method:

```php
private function certifyBlocks(Script $script, ScriptStage $stage): void
{
    $blocks = $stage->blocks()->orderBy('sort_order')->get();
    if ($blocks->isEmpty()) {
        return;
    }

    try {
        $evaluator = new \App\Ai\Agents\QualityEvaluatorAgent(
            stageNumber: $stage->stage_number,
            scenarioContext: (new \App\Ai\Agents\Stage01WarmUpAgent($script, $stage->example_count ?? 3))->scriptContext(),
            beliefs: $script->beliefs->pluck('text')->all(),
            texts: [['id' => 1, 'blocks' => $blocks->map(fn ($b) => [
                'block_type' => $b->block_type,
                'content' => $b->content,
            ])->all()]],
        );

        $provider = $script->ai_provider ?: config('ai.default');
        $model = app(\App\Services\AiProviderService::class)->resolveModel($provider, $script->ai_model);

        $result = $evaluator->prompt(
            'Bewerte die Texte anhand der Kriterien.',
            provider: $provider,
            model: $model,
        );

        $isCertified = $result['recommends_certification'] ?? false;
        $vagueTerms = $result['detected_vague_terms'] ?? [];
        $summary = $result['evaluations'][0]['summary'] ?? null;

        $stage->blocks()->update([
            'is_resonance_certified' => $isCertified,
            'detected_vague_terms' => json_encode($vagueTerms),
            'fuchs_ritterschlag' => $isCertified ? $summary : null,
        ]);
    } catch (\Throwable $e) {
        Log::warning('Certification evaluation failed', [
            'stage_id' => $stage->id,
            'error' => $e->getMessage(),
        ]);
    }
}
```

**Step 3: Run existing tests**

Run: `php.bat artisan test --compact --filter=GenerateScriptStage`

Expected: PASS

**Step 4: Commit**

```bash
git add app/Jobs/GenerateScriptStage.php
git commit -m "feat: add post-generation certification flow, remove example_size"
```

---

### Task 9: Scripts\Show Livewire Component — Remove `example_size`, add `toggleCertification`

**Files:**
- Modify: `app/Livewire/Scripts/Show.php` (lines 6, 162-181, 288-295, 319-335)

**Step 1: Remove ExampleSize references**

In `app/Livewire/Scripts/Show.php`:
- Remove `use App\Enums\ExampleSize;` import (line 6)
- `regenerateExample()` (line 162): remove `string $size = 'mittel'` parameter and `ExampleSize::from($size)` line. The method should call the agent without `$exampleSize`.
- Line 174: change `$firstBlock->stage->update(['example_size' => $exampleSize]);` — remove this line
- Lines 180-181: remove `$exampleSize` from `resolveAgent()` call
- `regenerateBlock()` (line 285): remove `ExampleSize::Mittel` from `resolveAgent()` call (line 293)
- `regenerateStage()` (line 319): remove `string $size = 'mittel'` parameter and `ExampleSize::from($size)`. Remove `'example_size' => $exampleSize` from stage update.

**Step 2: Add `toggleCertification` action**

Add to `Scripts\Show` component:

```php
public function toggleCertification(int $exampleIndex): void
{
    $group = collect($this->exampleGroups)->firstWhere('index', $exampleIndex);
    if (! $group) {
        return;
    }

    $firstBlock = $group['blocks']->first();
    abort_unless($firstBlock->stage->script_id === $this->script->id, 403);

    $newValue = ! $firstBlock->is_resonance_certified;

    foreach ($group['blocks'] as $block) {
        $block->update(['is_resonance_certified' => $newValue]);
    }

    $this->clearComputedCaches();
}
```

**Step 3: Update `exampleGroups` computed to include certification status**

In the `exampleGroups()` method (line 96-118), add to the group array:

```php
'isCertified' => $blocks->first()->is_resonance_certified ?? false,
```

**Step 4: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```bash
git add app/Livewire/Scripts/Show.php
git commit -m "feat: add toggleCertification, remove example_size from Show component"
```

---

### Task 10: Scripts\Create and Scripts\Edit — Remove `example_size`

**Files:**
- Modify: `app/Livewire/Scripts/Create.php` (lines 72, 380, 406)
- Modify: `app/Livewire/Scripts/Edit.php` (lines 47, 98, 340)

**Step 1: Update Scripts\Create**

In `app/Livewire/Scripts/Create.php`:
- Remove `public string $exampleSize = 'mittel';` property (line 72)
- Remove `'exampleSize' => ['required', 'string', 'in:kurz,mittel,lang'],` validation rule (line 380)
- Remove `'example_size' => $validated['exampleSize'],` from stage creation (line 406)

**Step 2: Update Scripts\Edit**

In `app/Livewire/Scripts/Edit.php`:
- Remove `public string $exampleSize = 'mittel';` property (line 47)
- Remove `$this->exampleSize = $latestStage?->example_size?->value ?? 'mittel';` from mount() (line 98)
- Remove `'exampleSize' => ['required', 'string', 'in:kurz,mittel,lang'],` validation rule (line 340)

**Step 3: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 4: Commit**

```bash
git add app/Livewire/Scripts/Create.php app/Livewire/Scripts/Edit.php
git commit -m "refactor: remove exampleSize from Create and Edit components"
```

---

### Task 11: Blade Views — Remove `exampleSize` selects, simplify regenerate buttons

**Files:**
- Modify: `resources/views/livewire/scripts/create.blade.php` (around line 232)
- Modify: `resources/views/livewire/scripts/edit.blade.php` (around line 192-196)
- Modify: `resources/views/livewire/scripts/show.blade.php` (lines 321-329, 381-388)

**Step 1: Remove exampleSize select from create view**

In `resources/views/livewire/scripts/create.blade.php`:
- Remove the `<flux:select wire:model="exampleSize"...>` block (around line 232-237)

**Step 2: Remove exampleSize select from edit view**

In `resources/views/livewire/scripts/edit.blade.php`:
- Remove the `<flux:select wire:model="exampleSize"...>` block (around line 192-196)

**Step 3: Simplify regenerate buttons in show view**

In `resources/views/livewire/scripts/show.blade.php`:

Replace the per-example regenerate dropdown (lines 321-329) with a single button:

```blade
<flux:button size="xs" variant="ghost" icon="arrow-path"
    wire:click="regenerateExample({{ $group['index'] }})"
    wire:confirm="{{ __('Dieses Beispiel wirklich neu generieren?') }}">
    {{ __('Regenerieren') }}
</flux:button>
```

Replace the stage-wide regenerate dropdown (lines 381-388) with a single button:

```blade
<flux:button size="sm" variant="danger" icon="arrow-path"
    wire:click="regenerateStage"
    wire:confirm="{{ __('Die komplette Stufe wirklich neu generieren? Alle Bausteine werden ersetzt.') }}">
    {{ __('Komplett neu generieren') }}
</flux:button>
```

**Step 4: Commit**

```bash
git add resources/views/livewire/scripts/create.blade.php resources/views/livewire/scripts/edit.blade.php resources/views/livewire/scripts/show.blade.php
git commit -m "refactor: remove exampleSize from views, simplify regenerate buttons"
```

---

### Task 12: Resonanz-Cockpit UI — Layer indicators + certification glow + badge

**Files:**
- Modify: `resources/views/livewire/scripts/show.blade.php` (example group card, lines 160-339)

**Step 1: Add layer-colored border to example group cards**

In `resources/views/livewire/scripts/show.blade.php`, replace the example group card's outer div (line 160) with layer-aware borders:

The current card wrapper class is on the `<div class="divide-y divide-zinc-100 overflow-hidden rounded-md bg-white shadow-sm ...">` element.

Add conditional `border-l-4` + glow:

```blade
<div @class([
    'divide-y divide-zinc-100 overflow-hidden rounded-md bg-white shadow-sm outline -outline-offset-1 outline-zinc-200/80 dark:divide-zinc-700/80 dark:bg-zinc-800/50 dark:shadow-zinc-950/10 dark:outline-white/10',
    'border-l-4 border-sky-500' => $group['layer'] === \App\Enums\PsychologicalLayer::Environment,
    'border-l-4 border-orange-500' => $group['layer'] === \App\Enums\PsychologicalLayer::Experience,
    'border-l-4 border-amber-500' => $group['layer'] === \App\Enums\PsychologicalLayer::Values,
    'bg-amber-50/50 shadow-md shadow-amber-200/30 dark:bg-amber-900/10 dark:shadow-amber-500/10' => ($group['layer'] === \App\Enums\PsychologicalLayer::Values) && ($group['isCertified'] ?? false),
])>
```

**Step 2: Add certification badge + toggle to card header**

In the card header (line 162-178), add after the existing badges and before the `@if($group['hasUserEdits'])` section:

```blade
<div class="flex items-center gap-2">
    @if($group['hasUserEdits'])
        <flux:badge color="sky" size="sm" icon="pencil-square">{{ __('Bearbeitet') }}</flux:badge>
    @endif
    <button
        type="button"
        wire:click="toggleCertification({{ $group['index'] }})"
        @class([
            'flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium transition-all',
            'bg-amber-100 text-amber-700 hover:bg-amber-200 dark:bg-amber-900/40 dark:text-amber-300' => $group['isCertified'] ?? false,
            'bg-zinc-100 text-zinc-400 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-500' => ! ($group['isCertified'] ?? false),
        ])
        title="{{ ($group['isCertified'] ?? false) ? __('Zertifizierung entziehen') : __('Du markierst diese Faehrte als meisterhaft. Waidmannsheil!') }}"
    >
        <span>🏅</span>
    </button>
</div>
```

Remove the old `@if($group['hasUserEdits'])` block that was in the same position (it's now inside the new div).

**Step 3: Run `npm run build` to verify frontend compiles**

Run: `npm run build`

**Step 4: Commit**

```bash
git add resources/views/livewire/scripts/show.blade.php
git commit -m "feat: add layer indicators, certification glow, and toggle badge"
```

---

### Task 13: Begriffs-Radar — Alpine.js highlighting in show.blade.php

**Files:**
- Modify: `resources/views/livewire/scripts/show.blade.php` (block content area, around line 299-311)
- Modify: `app/Livewire/Scripts/Show.php` (add vagueTerms to exampleGroups)

**Step 1: Add vague terms data to exampleGroups**

In `app/Livewire/Scripts/Show.php`, in the `exampleGroups()` method, add to the group array:

```php
'vagueTerms' => \App\Support\VagueTerms::allForBlock($firstBlock),
```

**Step 2: Modify block content rendering for vague term highlighting**

In the show.blade.php, wrap the block content `<p>` element (around line 303-310) with Alpine.js vague term highlighting.

Update the x-data on the block container (line 193) to include vague terms:

```blade
x-data="{
    editing: false,
    originalContent: '',
    vagueTerms: @js($group['vagueTerms'] ?? []),
    // ... existing methods ...
    highlightVagueTerms(el) {
        if (this.editing) return;
        const text = el.innerText;
        if (!this.vagueTerms.length) return;
        const pattern = new RegExp('\\b(' + this.vagueTerms.join('|') + ')\\b', 'gi');
        el.innerHTML = text.replace(pattern, '<span class=\"underline decoration-wavy decoration-yellow-400 cursor-help\" title=\"Achtung: Abstrakter Begriff. In Stufe 5 (Konkretisierung) hinterfragen!\">$1</span>');
    },
}"
x-init="$nextTick(() => highlightVagueTerms($refs.content))"
```

Note: The `highlightVagueTerms` method must NOT run when in editing mode (contenteditable strips HTML). It should re-apply after saving. Add to the `save()` method:

```js
save() {
    // ... existing save logic ...
    this.$nextTick(() => this.highlightVagueTerms(this.$refs.content));
}
```

**Step 3: Commit**

```bash
git add app/Livewire/Scripts/Show.php resources/views/livewire/scripts/show.blade.php
git commit -m "feat: add vague term radar with Alpine.js highlighting"
```

---

### Task 14: Run all tests + Pint

**Step 1: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 2: Run all tests**

Run: `php.bat artisan test --compact`

**Step 3: Fix any failures**

Address any test failures from the changes above.

**Step 4: Final commit**

```bash
git add -A
git commit -m "chore: fix formatting and test adjustments"
```
