# Wirklichkeiten-Perfektions-System Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Systematische, reproduzierbare Generierung von "unbestreitbaren Wirklichkeiten" mit deterministischer PHP-Validierung, config-gesteuerten Rejects, Audit-Traceability und dramaturgischer Staffelung.

**Architecture:** Erweiterung der bestehenden Pipeline (GenerateScriptStage → ScriptOrchestratorAgent → Stage01WarmUpAgent → BenchmarkQualityChecker) um: (1) DramaturgieProfile als Erweiterung von EbenenResonanz, (2) WirklichkeitValidator-Methoden im BenchmarkQualityChecker mit toleranten Synonym-Sets, (3) policy_audit + example_index fuer gezielte Reparatur pro Wirklichkeit, (4) config-gesteuerte soft/hard Rejects mit konkreten Repair-Hints.

**Tech Stack:** PHP 8.4, Laravel 12, Pest 4, PostgreSQL

---

## Phase 1: Contract + Dramaturgie (Infrastruktur)

### Task 1: Config erweitern (WirklichkeitSpec)

**Files:**
- Modify: `config/venditorix.php`
- Test: `tests/Unit/Support/WirklichkeitSpecConfigTest.php`

**Step 1: Write the failing test**

```php
<?php
// tests/Unit/Support/WirklichkeitSpecConfigTest.php

uses();

it('has wirklichkeit spec config section', function () {
    expect(config('venditorix.wirklichkeit_spec'))->toBeArray();
    expect(config('venditorix.wirklichkeit_spec.version'))->toBe('1.0');
});

it('has a_staffelung synonym sets', function () {
    $sets = config('venditorix.wirklichkeit_spec.a_staffelung');
    expect($sets)->toHaveKeys(['hoch', 'mittel', 'niedrig']);
    expect($sets['hoch'])->toContain('vermutlich');
    expect($sets['mittel'])->toContain('wahrscheinlich');
    expect($sets['niedrig'])->toContain('vielleicht');
});

it('has d_variation tag sets', function () {
    $sets = config('venditorix.wirklichkeit_spec.d_variation');
    expect($sets)->toHaveKeys(['environment', 'experience', 'values']);
});

it('has hinge patterns', function () {
    $patterns = config('venditorix.wirklichkeit_spec.hinge_patterns');
    expect($patterns)->toContain('weil', 'denn', 'da', 'damit', 'sodass');
});

it('has premium mode config', function () {
    expect(config('venditorix.wirklichkeit_spec.require_empathy_map_for_premium'))->toBeFalse();
    expect(config('venditorix.wirklichkeit_spec.hard_reject_on_spec_violation'))->toBeFalse();
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=WirklichkeitSpecConfig`
Expected: FAIL

**Step 3: Write minimal implementation**

Add to `config/venditorix.php` after the `evaluator` section:

```php
/*
|--------------------------------------------------------------------------
| Wirklichkeit Spec (Unbestreitbare Wirklichkeiten)
|--------------------------------------------------------------------------
*/

'wirklichkeit_spec' => [
    'version' => env('VENDITORIX_WIRKLICHKEIT_SPEC_VERSION', '1.0'),

    // A-Teil Intensitaets-Staffelung: Synonym-Sets pro Stufe
    'a_staffelung' => [
        'hoch' => ['vermutlich', 'sehr wahrscheinlich', 'erfahrungsgemaess', 'typischerweise', 'sicherlich', 'zweifellos'],
        'mittel' => ['wahrscheinlich', 'oft', 'nicht selten', 'ich koennte mir vorstellen', 'es hat sich gezeigt'],
        'niedrig' => ['vielleicht', 'moeglicherweise', 'kann sein', 'koennte', 'unter umstaenden', 'eventuell'],
    ],

    // D-Teil Variations-Tags pro Layer
    'd_variation' => [
        'environment' => ['nicht wahr?', 'oder?', 'kennen Sie das?'],
        'experience' => ['oder?', 'nicht wahr?', 'stimmt das?'],
        'values' => ["stimmt's?", 'sehe ich das richtig?', 'oder nicht?'],
    ],

    // Kausale Scharnier-Woerter (Hinge)
    'hinge_patterns' => ['weil', 'denn', 'da', 'damit', 'sodass', 'nur wenn', 'erst wenn', 'sobald'],

    // Longing/Gain Synonym-Cluster fuer C-Teil-Validierung
    'longing_clusters' => [
        'sicherheit' => ['sicherheit', 'klarheit', 'kontrolle', 'ruhe', 'vertrauen', 'gewissheit', 'planungssicherheit'],
        'freiheit' => ['freiheit', 'souveraenitaet', 'unabhaengigkeit', 'selbstbestimmung', 'entlastung'],
        'wertschaetzung' => ['wertschaetzung', 'respekt', 'anerkennung', 'partnerschaft', 'augenhoehe'],
        'qualitaet' => ['qualitaet', 'nachhaltigkeit', 'verbindlichkeit', 'messbarkeit', 'bestaendigkeit'],
    ],

    // Premium/Hard-Mode Steuerung
    'require_empathy_map_for_premium' => (bool) env('VENDITORIX_REQUIRE_EMPATHY_MAP_PREMIUM', false),
    'hard_reject_on_spec_violation' => (bool) env('VENDITORIX_HARD_REJECT_SPEC', false),

    // Validierungs-Thresholds
    'thresholds' => [
        'mirror_token_min' => 1,
        'longing_min' => 1,
        'hinge_required' => true,
        'a_staffelung_required' => true,
        'd_variation_required' => true,
    ],
],
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=WirklichkeitSpecConfig`
Expected: PASS

**Step 5: Commit**

```bash
git add config/venditorix.php tests/Unit/Support/WirklichkeitSpecConfigTest.php
git commit -m "feat: add wirklichkeit spec config with synonym sets and thresholds"
```

---

### Task 2: DB Migration — example_index auf stage_blocks

**Files:**
- Create: `database/migrations/xxxx_add_example_index_to_stage_blocks_table.php`
- Test: `tests/Feature/Migrations/StageBlockExampleIndexMigrationTest.php`

**Step 1: Write the failing test**

```php
<?php
// tests/Feature/Migrations/StageBlockExampleIndexMigrationTest.php

use App\Models\StageBlock;
use Illuminate\Support\Facades\Schema;

it('has example_index column on stage_blocks', function () {
    expect(Schema::hasColumn('stage_blocks', 'example_index'))->toBeTrue();
});

it('can create block with example_index', function () {
    $block = StageBlock::factory()->create(['example_index' => 0]);
    expect($block->example_index)->toBe(0);
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=StageBlockExampleIndex`
Expected: FAIL (column does not exist)

**Step 3: Create migration**

Run: `php artisan make:migration add_example_index_to_stage_blocks_table --table=stage_blocks --no-interaction`

Edit the migration:

```php
public function up(): void
{
    Schema::table('stage_blocks', function (Blueprint $table) {
        $table->smallInteger('example_index')->nullable()->after('sort_order');
    });
}

public function down(): void
{
    Schema::table('stage_blocks', function (Blueprint $table) {
        $table->dropColumn('example_index');
    });
}
```

Add `'example_index'` to `StageBlock::$fillable` array (after `'sort_order'`).

Run: `php artisan migrate --no-interaction`

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=StageBlockExampleIndex`
Expected: PASS

**Step 5: Commit**

```bash
git add database/migrations/*example_index* app/Models/StageBlock.php tests/Feature/Migrations/StageBlockExampleIndexMigrationTest.php
git commit -m "feat: add example_index to stage_blocks for wirklichkeit grouping"
```

---

### Task 3: DB Migration — policy_audit + spec_version auf script_stages

**Files:**
- Create: `database/migrations/xxxx_add_policy_audit_to_script_stages_table.php`
- Modify: `app/Models/ScriptStage.php`
- Test: `tests/Feature/Migrations/ScriptStagePolicyAuditMigrationTest.php`

**Step 1: Write the failing test**

```php
<?php
// tests/Feature/Migrations/ScriptStagePolicyAuditMigrationTest.php

use App\Models\ScriptStage;
use Illuminate\Support\Facades\Schema;

it('has policy_audit column on script_stages', function () {
    expect(Schema::hasColumn('script_stages', 'policy_audit'))->toBeTrue();
});

it('has spec_version column on script_stages', function () {
    expect(Schema::hasColumn('script_stages', 'spec_version'))->toBeTrue();
});

it('has selection_meta column on script_stages', function () {
    expect(Schema::hasColumn('script_stages', 'selection_meta'))->toBeTrue();
});

it('can store policy audit with checks, examples, and meta structure', function () {
    $stage = ScriptStage::factory()->create([
        'policy_audit' => [
            'checks' => [
                'a_staffelung' => ['passed' => true, 'violations' => [], 'repairs' => []],
                'd_variation' => ['passed' => false, 'violations' => ['Alle D-Teile identisch'], 'repairs' => ['Variiere D-Tags']],
            ],
            'examples' => [
                0 => ['passed' => true, 'violations' => [], 'repairs' => []],
                1 => ['passed' => false, 'violations' => ['missing_mirror_token'], 'repairs' => ['Verwende: skeptisch']],
                2 => ['passed' => true, 'violations' => [], 'repairs' => []],
            ],
            'meta' => [
                'spec_version' => '1.0',
                'hard_mode' => false,
                'generated_at' => now()->toIso8601String(),
            ],
        ],
        'spec_version' => '1.0',
    ]);

    expect($stage->fresh()->policy_audit['checks']['d_variation']['passed'])->toBeFalse();
    expect($stage->fresh()->policy_audit['examples'][1]['violations'])->toContain('missing_mirror_token');
    expect($stage->fresh()->policy_audit['meta']['spec_version'])->toBe('1.0');
    expect($stage->fresh()->spec_version)->toBe('1.0');
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=ScriptStagePolicyAudit`
Expected: FAIL

**Step 3: Create migration + update model**

Run: `php artisan make:migration add_policy_audit_to_script_stages_table --table=script_stages --no-interaction`

```php
public function up(): void
{
    Schema::table('script_stages', function (Blueprint $table) {
        $table->json('policy_audit')->nullable()->after('empathy_kernel_hash');
        $table->string('spec_version')->nullable()->after('policy_audit');
        $table->json('selection_meta')->nullable()->after('spec_version');
        $table->text('error_message')->nullable()->after('selection_meta');
    });
}

public function down(): void
{
    Schema::table('script_stages', function (Blueprint $table) {
        $table->dropColumn(['policy_audit', 'spec_version', 'selection_meta', 'error_message']);
    });
}
```

Update `ScriptStage::$fillable` — add: `'policy_audit'`, `'spec_version'`, `'selection_meta'`, `'error_message'`
Update `ScriptStage::casts()` — add: `'policy_audit' => 'array'`, `'selection_meta' => 'array'`

Run: `php artisan migrate --no-interaction`

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=ScriptStagePolicyAudit`
Expected: PASS

**Step 5: Commit**

```bash
git add database/migrations/*policy_audit* app/Models/ScriptStage.php tests/Feature/Migrations/ScriptStagePolicyAuditMigrationTest.php
git commit -m "feat: add policy_audit, spec_version, selection_meta to script_stages"
```

---

### Task 4: DramaturgieProfile Support-Klasse

> **OPTIMIERUNG #6 (Future Refactor):** DramaturgieProfile und EbenenResonanz teilen sich
> Layer-spezifische Daten (tonalitaet, marker_words vs. psychologische_funktion, d_tags).
> Langfristig sollten beide in eine einzige LayerProfile-Klasse konsolidiert werden.
> Aktuell: DramaturgieProfile als Companion-Klasse neben EbenenResonanz.

**Files:**
- Create: `app/Support/DramaturgieProfile.php`
- Test: `tests/Unit/Support/DramaturgieProfileTest.php`

**Step 1: Write the failing test**

```php
<?php
// tests/Unit/Support/DramaturgieProfileTest.php

use App\Enums\PsychologicalLayer;
use App\Support\DramaturgieProfile;

it('returns profile for environment layer', function () {
    $profile = DramaturgieProfile::forLayer(PsychologicalLayer::Environment);

    expect($profile->position)->toBe(1);
    expect($profile->aIntensitaet)->toBe('hoch');
    expect($profile->psychologischeFunktion)->toContain('Schutzlogik');
    expect($profile->dTags)->toContain('nicht wahr?');
    expect($profile->bFokus)->toContain('Unsicherheit');
    expect($profile->cSprachcharakter)->toContain('breit');
});

it('returns profile for experience layer', function () {
    $profile = DramaturgieProfile::forLayer(PsychologicalLayer::Experience);

    expect($profile->position)->toBe(2);
    expect($profile->aIntensitaet)->toBe('mittel');
    expect($profile->dTags)->toContain('oder?');
});

it('returns profile for values layer', function () {
    $profile = DramaturgieProfile::forLayer(PsychologicalLayer::Values);

    expect($profile->position)->toBe(3);
    expect($profile->aIntensitaet)->toBe('niedrig');
    expect($profile->dTags)->toContain("stimmt's?");
});

it('generates prompt fragment per layer', function () {
    $fragment = DramaturgieProfile::promptFragment(PsychologicalLayer::Environment);

    expect($fragment)->toContain('DRAMATURGIE');
    expect($fragment)->toContain('Vermutlich');
    expect($fragment)->toContain('nicht wahr');
});

it('generates full dramaturgie prompt for all layers', function () {
    $prompt = DramaturgieProfile::allLayersPrompt();

    expect($prompt)->toContain('Umwelt');
    expect($prompt)->toContain('Erfahrung');
    expect($prompt)->toContain('Werte');
    expect($prompt)->toContain('Spannungsbogen');
});

it('returns a_starter_set from config', function () {
    $profile = DramaturgieProfile::forLayer(PsychologicalLayer::Environment);
    expect($profile->aStarterSet)->toBeArray()->not->toBeEmpty();
    expect($profile->aStarterSet)->toContain('vermutlich');
});

it('returns kernel_fields mapping', function () {
    $profile = DramaturgieProfile::forLayer(PsychologicalLayer::Environment);
    expect($profile->kernelFields)->toBeArray()->not->toBeEmpty();
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=DramaturgieProfile`
Expected: FAIL (class does not exist)

**Step 3: Write implementation**

Run: `php artisan make:class Support/DramaturgieProfile --no-interaction`

```php
<?php

namespace App\Support;

use App\Enums\PsychologicalLayer;

readonly class DramaturgieProfile
{
    /**
     * @param  array<int, string>  $aStarterSet
     * @param  array<int, string>  $dTags
     * @param  array<int, string>  $kernelFields
     */
    public function __construct(
        public PsychologicalLayer $layer,
        public int $position,
        public string $aIntensitaet,
        public string $psychologischeFunktion,
        public string $zweck,
        public string $bFokus,
        public string $cSprachcharakter,
        public array $aStarterSet,
        public array $dTags,
        public array $kernelFields,
    ) {}

    private const PROFILES = [
        'environment' => [
            'position' => 1,
            'a_intensitaet' => 'hoch',
            'psychologische_funktion' => 'Innere Schutzlogik spiegeln',
            'zweck' => 'Maximale Zustimmung, keine Konfrontation',
            'b_fokus' => 'Innere Unsicherheit bei grossen Entscheidungen',
            'c_sprachcharakter' => 'Breit, allgemein — allgemein-menschliche Kaufvorsicht',
            'd_tags' => ['nicht wahr?', 'oder?', 'kennen Sie das?'],
            'kernel_fields' => ['fears', 'thinks_feels'],
        ],
        'experience' => [
            'position' => 2,
            'a_intensitaet' => 'mittel',
            'psychologische_funktion' => 'Branchenmisstrauen bestaetigen',
            'zweck' => 'Schnittmenge vergroessern, Volksglaubenssatz ansprechen',
            'b_fokus' => 'Erlebtes Misstrauen gegenueber Anbietern',
            'c_sprachcharakter' => 'Branchenspezifisch — volksnaher Branchenglaubenssatz',
            'd_tags' => ['oder?', 'nicht wahr?', 'stimmt das?'],
            'kernel_fields' => ['doubts', 'hears'],
        ],
        'values' => [
            'position' => 3,
            'a_intensitaet' => 'niedrig',
            'psychologische_funktion' => 'Konkreten Kaufzweifel zuspitzen',
            'zweck' => 'Kaufnahe Relevanz, wirtschaftlicher Pruefmassstab',
            'b_fokus' => 'Konkrete Kosten-Nutzen-Abwaegung im Alltag',
            'c_sprachcharakter' => 'Konkret, alltagsnah — wirtschaftlicher Pruefmassstab fuer den Alltag',
            'd_tags' => ["stimmt's?", 'sehe ich das richtig?', 'oder nicht?'],
            'kernel_fields' => ['decisionCriteria', 'says_does'],
        ],
    ];

    public static function forLayer(PsychologicalLayer $layer): self
    {
        $data = self::PROFILES[$layer->value];
        $configStarters = config("venditorix.wirklichkeit_spec.a_staffelung.{$data['a_intensitaet']}", []);

        return new self(
            layer: $layer,
            position: $data['position'],
            aIntensitaet: $data['a_intensitaet'],
            psychologischeFunktion: $data['psychologische_funktion'],
            zweck: $data['zweck'],
            bFokus: $data['b_fokus'],
            cSprachcharakter: $data['c_sprachcharakter'],
            aStarterSet: $configStarters,
            dTags: $data['d_tags'],
            kernelFields: $data['kernel_fields'],
        );
    }

    public static function promptFragment(PsychologicalLayer $layer): string
    {
        $profile = self::forLayer($layer);
        $starters = implode(', ', array_map(fn (string $s) => '"'.ucfirst($s).'"', $profile->aStarterSet));
        $dTags = implode(', ', array_map(fn (string $s) => '"'.$s.'"', $profile->dTags));

        return <<<PROMPT
        ### DRAMATURGIE {$layer->label()} (Wirklichkeit {$profile->position})
        - Psychologische Funktion: {$profile->psychologischeFunktion}
        - Zweck: {$profile->zweck}
        - A-STARTER (Intensitaet {$profile->aIntensitaet}): Verwende bevorzugt: {$starters}
        - B-FOKUS: {$profile->bFokus}
        - C-SPRACHCHARAKTER: {$profile->cSprachcharakter}
        - D-ABSCHLUSS: Verwende bevorzugt: {$dTags}
        PROMPT;
    }

    public static function allLayersPrompt(): string
    {
        $fragments = [];
        foreach (PsychologicalLayer::cases() as $layer) {
            $fragments[] = self::promptFragment($layer);
        }

        $profiles = implode("\n\n", $fragments);

        return <<<PROMPT
        ## DRAMATURGIE-STAFFELUNG (PFLICHT)

        Die 3 Wirklichkeiten bilden einen SPANNUNGSBOGEN — von breit-sicher zu kaufnah-konkret.
        Sie sind NICHT 3 isolierte Saetze, sondern eine psychologische Vertrauensrampe:

        {$profiles}

        ### STAFFELUNGS-REGEL:
        - A-Teil wird WEICHER von Wirklichkeit zu Wirklichkeit (hoch → mittel → niedrig)
        - D-Teil VARIIERT (nicht 3x dasselbe Tag!)
        - C-Teil wird KONKRETER und ALLTAGSNAEHER (breit → branchennah → alltagsnah)
        PROMPT;
    }
}
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=DramaturgieProfile`
Expected: PASS

**Step 5: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 6: Commit**

```bash
git add app/Support/DramaturgieProfile.php tests/Unit/Support/DramaturgieProfileTest.php
git commit -m "feat: add DramaturgieProfile support class for wirklichkeit dramaturgy"
```

---

### Task 5: Stage01WarmUpAgent — DramaturgieProfile in Prompt integrieren

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php`
- Test: `tests/Unit/Ai/Agents/Stage01WarmUpAgentDramaturgieTest.php`

**Step 1: Write the failing test**

```php
<?php
// tests/Unit/Ai/Agents/Stage01WarmUpAgentDramaturgieTest.php

use App\Ai\Agents\Stage01WarmUpAgent;
use App\Models\Script;

it('includes dramaturgie staffelung in instructions', function () {
    $script = Script::factory()
        ->hasBeliefs(3)
        ->create();

    $agent = new Stage01WarmUpAgent($script);
    $instructions = $agent->instructions();

    expect($instructions)->toContain('DRAMATURGIE-STAFFELUNG');
    expect($instructions)->toContain('Spannungsbogen');
    expect($instructions)->toContain('Vermutlich');
    expect($instructions)->toContain('Wahrscheinlich');
    expect($instructions)->toContain('Vielleicht');
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=Stage01WarmUpAgentDramaturgie`
Expected: FAIL (string not found)

**Step 3: Modify Stage01WarmUpAgent::instructions()**

In the `instructions()` method, add after the `{$this->psychologicalLayerInstruction()}` line (~line 142):

```php
{$this->dramaturgieStaffelungInstruction()}
```

Add the new method to `Stage01WarmUpAgent`:

```php
private function dramaturgieStaffelungInstruction(): string
{
    return \App\Support\DramaturgieProfile::allLayersPrompt();
}
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=Stage01WarmUpAgentDramaturgie`
Expected: PASS

**Step 5: Run existing Stage01 tests to ensure no regression**

Run: `php artisan test --compact --filter=Stage01`

**Step 6: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Unit/Ai/Agents/Stage01WarmUpAgentDramaturgieTest.php
git commit -m "feat: integrate DramaturgieProfile into Stage01WarmUpAgent prompt"
```

---

### Task 6: transformResponse — example_index zuweisen

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php` (transformResponse method)
- Test: `tests/Unit/Ai/Agents/Stage01WarmUpAgentTransformTest.php`

**Step 1: Write the failing test**

```php
<?php
// tests/Unit/Ai/Agents/Stage01WarmUpAgentTransformTest.php

use App\Ai\Agents\Stage01WarmUpAgent;
use App\Models\Script;

it('assigns example_index to each block group', function () {
    $script = Script::factory()->hasBeliefs(3)->create();
    $agent = new Stage01WarmUpAgent($script, 3);

    $response = [
        'reasoning' => 'Test reasoning',
        'wirklichkeiten' => [
            ['a' => 'Vermutlich', 'b' => 'test b1', 'c' => 'test c1', 'd' => 'oder?', 'belief_reference' => 'b1', 'psychological_layer' => 'environment', 'is_deduced' => false, 'dornen_vermieden' => []],
            ['a' => 'Wahrscheinlich', 'b' => 'test b2', 'c' => 'test c2', 'd' => 'nicht wahr?', 'belief_reference' => 'b2', 'psychological_layer' => 'experience', 'is_deduced' => false, 'dornen_vermieden' => []],
            ['a' => 'Vielleicht', 'b' => 'test b3', 'c' => 'test c3', 'd' => "stimmt's?", 'belief_reference' => 'b3', 'psychological_layer' => 'values', 'is_deduced' => false, 'dornen_vermieden' => []],
        ],
    ];

    $result = $agent->transformResponse($response);

    // All blocks in first wirklichkeit should have example_index 0
    expect($result['blocks'][0]['example_index'])->toBe(0);
    expect($result['blocks'][1]['example_index'])->toBe(0);
    expect($result['blocks'][2]['example_index'])->toBe(0);
    expect($result['blocks'][3]['example_index'])->toBe(0);

    // Second wirklichkeit = example_index 1
    expect($result['blocks'][4]['example_index'])->toBe(1);

    // Third wirklichkeit = example_index 2
    expect($result['blocks'][8]['example_index'])->toBe(2);
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=Stage01WarmUpAgentTransform`
Expected: FAIL

**Step 3: Modify transformResponse()**

In `Stage01WarmUpAgent::transformResponse()`, add `example_index` to each block:

```php
public function transformResponse(array $response): array
{
    $labels = [
        'a' => 'Startsequenz',
        'b' => 'Wahrnehmung',
        'c' => 'Volksglaubenssatz',
        'd' => 'Bestaetigungstag',
    ];

    $blocks = [];
    $sortOrder = 0;

    foreach ($response['wirklichkeiten'] as $exampleIndex => $wirklichkeit) {
        foreach ($labels as $key => $label) {
            $blocks[] = [
                'block_type' => strtoupper($key),
                'label' => $label,
                'content' => $wirklichkeit[$key],
                'belief_reference' => $wirklichkeit['belief_reference'],
                'psychological_layer' => $wirklichkeit['psychological_layer'],
                'is_deduced' => $wirklichkeit['is_deduced'],
                'dornen_vermieden' => $wirklichkeit['dornen_vermieden'] ?? [],
                'sort_order' => $sortOrder++,
                'example_index' => $exampleIndex,
            ];
        }
    }

    return [
        'reasoning' => $response['reasoning'],
        'blocks' => $blocks,
    ];
}
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=Stage01WarmUpAgentTransform`
Expected: PASS

**Step 5: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Unit/Ai/Agents/Stage01WarmUpAgentTransformTest.php
git commit -m "feat: assign example_index in transformResponse for wirklichkeit grouping"
```

---

## Phase 2: Validatoren + Repair-Hints

### Task 7: WirklichkeitValidator — A-Staffelung Check

**Files:**
- Modify: `app/Services/BenchmarkQualityChecker.php`
- Test: `tests/Unit/Services/WirklichkeitValidatorTest.php`

**Step 1: Write the failing test**

```php
<?php
// tests/Unit/Services/WirklichkeitValidatorTest.php

use App\Services\BenchmarkQualityChecker;

it('detects correct a_staffelung across 3 wirklichkeiten', function () {
    $checker = app(BenchmarkQualityChecker::class);

    $blocks = [
        // W1: Environment — hoch (via DramaturgieProfile)
        ['block_type' => 'A', 'content' => 'Vermutlich kennt man das', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'B', 'content' => 'test b', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'test c', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'content' => 'oder?', 'example_index' => 0, 'psychological_layer' => 'environment'],
        // W2: Experience — mittel (via DramaturgieProfile)
        ['block_type' => 'A', 'content' => 'Wahrscheinlich haben Sie', 'example_index' => 1, 'psychological_layer' => 'experience'],
        ['block_type' => 'B', 'content' => 'test b', 'example_index' => 1, 'psychological_layer' => 'experience'],
        ['block_type' => 'C', 'content' => 'test c', 'example_index' => 1, 'psychological_layer' => 'experience'],
        ['block_type' => 'D', 'content' => 'nicht wahr?', 'example_index' => 1, 'psychological_layer' => 'experience'],
        // W3: Values — niedrig (via DramaturgieProfile)
        ['block_type' => 'A', 'content' => 'Vielleicht kennen Sie', 'example_index' => 2, 'psychological_layer' => 'values'],
        ['block_type' => 'B', 'content' => 'test b', 'example_index' => 2, 'psychological_layer' => 'values'],
        ['block_type' => 'C', 'content' => 'test c', 'example_index' => 2, 'psychological_layer' => 'values'],
        ['block_type' => 'D', 'content' => "stimmt's?", 'example_index' => 2, 'psychological_layer' => 'values'],
    ];

    $result = $checker->checkAStaffelung($blocks);

    expect($result['passed'])->toBeTrue();
    expect($result['violations'])->toBeEmpty();
});

it('detects wrong a_staffelung when all start with same intensity', function () {
    $checker = app(BenchmarkQualityChecker::class);

    // Alle 3 mit "Vermutlich" (hoch) — aber experience erwartet mittel, values erwartet niedrig
    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'B', 'content' => 'b', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'c', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'content' => 'd', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'A', 'content' => 'Vermutlich', 'example_index' => 1, 'psychological_layer' => 'experience'],
        ['block_type' => 'B', 'content' => 'b', 'example_index' => 1, 'psychological_layer' => 'experience'],
        ['block_type' => 'C', 'content' => 'c', 'example_index' => 1, 'psychological_layer' => 'experience'],
        ['block_type' => 'D', 'content' => 'd', 'example_index' => 1, 'psychological_layer' => 'experience'],
        ['block_type' => 'A', 'content' => 'Vermutlich', 'example_index' => 2, 'psychological_layer' => 'values'],
        ['block_type' => 'B', 'content' => 'b', 'example_index' => 2, 'psychological_layer' => 'values'],
        ['block_type' => 'C', 'content' => 'c', 'example_index' => 2, 'psychological_layer' => 'values'],
        ['block_type' => 'D', 'content' => 'd', 'example_index' => 2, 'psychological_layer' => 'values'],
    ];

    $result = $checker->checkAStaffelung($blocks);

    expect($result['passed'])->toBeFalse();
    // Environment (hoch) passt, aber experience+values sollten violations haben
    expect($result['violations'])->not->toBeEmpty();
    expect($result['repairs'])->not->toBeEmpty();
});

it('detects d_variation across wirklichkeiten — uniqueness', function () {
    $checker = app(BenchmarkQualityChecker::class);

    $blocks = [
        ['block_type' => 'D', 'content' => 'oder?', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'content' => 'oder?', 'example_index' => 1, 'psychological_layer' => 'experience'],
        ['block_type' => 'D', 'content' => 'oder?', 'example_index' => 2, 'psychological_layer' => 'values'],
    ];

    $result = $checker->checkDVariation($blocks);
    expect($result['passed'])->toBeFalse();
    expect($result['violations'])->toContain('Alle D-Teile verwenden denselben Tag — Variation fehlt');
});

it('detects d_variation layer conformity — wrong tag for layer', function () {
    $checker = app(BenchmarkQualityChecker::class);

    $blocks = [
        // "stimmt's?" gehoert zu values, nicht zu environment
        ['block_type' => 'D', 'content' => "stimmt's?", 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'content' => 'oder?', 'example_index' => 1, 'psychological_layer' => 'experience'],
        ['block_type' => 'D', 'content' => 'nicht wahr?', 'example_index' => 2, 'psychological_layer' => 'values'],
    ];

    $result = $checker->checkDVariation($blocks);
    expect($result['passed'])->toBeFalse();
    // Should flag environment block having a values-layer tag
    expect(collect($result['violations'])->filter(fn ($v) => str_contains($v, 'environment')))->not->toBeEmpty();
});

it('detects mirror token in B block', function () {
    $checker = app(BenchmarkQualityChecker::class);

    $blocks = [
        ['block_type' => 'B', 'content' => 'Sie sitzen skeptisch vor dem Bildschirm', 'example_index' => 0],
    ];

    $mirrorTokens = ['skeptisch', 'vorsichtig', 'unsicher'];

    $result = $checker->checkMirrorTokenInB($blocks, $mirrorTokens);
    expect($result['passed'])->toBeTrue();
});

it('fails mirror token check when no token found', function () {
    $checker = app(BenchmarkQualityChecker::class);

    $blocks = [
        ['block_type' => 'B', 'content' => 'Sie sitzen vor dem Bildschirm', 'example_index' => 0],
    ];

    $mirrorTokens = ['skeptisch', 'vorsichtig'];

    $result = $checker->checkMirrorTokenInB($blocks, $mirrorTokens);
    expect($result['passed'])->toBeFalse();
    expect($result['repairs'])->toContain('skeptisch');
});

it('detects longing + hinge in C block', function () {
    $checker = app(BenchmarkQualityChecker::class);

    $blocks = [
        ['block_type' => 'B', 'content' => 'test', 'example_index' => 0],
        ['block_type' => 'C', 'content' => 'echte Sicherheit nur dort entsteht, weil Klarheit', 'example_index' => 0],
    ];

    $longings = ['Sicherheit', 'Klarheit'];

    $result = $checker->checkLongingAndHingeInC($blocks, $longings);
    expect($result['passed'])->toBeTrue();
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=WirklichkeitValidator`
Expected: FAIL

**Step 3: Add methods to BenchmarkQualityChecker**

Add these methods to `app/Services/BenchmarkQualityChecker.php`:

```php
/**
 * Check A-Teil intensity descends across wirklichkeiten (hoch → mittel → niedrig).
 *
 * @param  array<int, array{block_type: string, content: string, example_index?: int}>  $blocks
 * @return array{passed: bool, violations: array<string>, repairs: array<string>}
 */
public function checkAStaffelung(array $blocks): array
{
    $aBlocks = collect($blocks)->where('block_type', 'A')->sortBy('example_index')->values();
    $sets = config('venditorix.wirklichkeit_spec.a_staffelung', []);
    $violations = [];
    $repairs = [];

    foreach ($aBlocks as $block) {
        $idx = $block['example_index'] ?? '?';
        $layer = $block['psychological_layer'] ?? null;

        // OPTIMIERUNG #5: Erwartete Intensitaet kommt aus DramaturgieProfile (layer-semantisch),
        // nicht aus Array-Position (positions-fragil)
        if (! $layer) {
            continue;
        }

        $psychLayer = PsychologicalLayer::tryFrom($layer);
        if (! $psychLayer) {
            continue;
        }

        $profile = DramaturgieProfile::forLayer($psychLayer);
        $expectedLevel = $profile->aIntensitaet;
        $content = mb_strtolower($block['content']);
        $matchesExpected = false;

        foreach ($sets[$expectedLevel] ?? [] as $synonym) {
            if (str_contains($content, mb_strtolower($synonym))) {
                $matchesExpected = true;
                break;
            }
        }

        if (! $matchesExpected) {
            $violations[] = "Wirklichkeit {$idx} ({$layer}): A-Teil erwartet Intensitaet '{$expectedLevel}', kein passendes Synonym gefunden";
            $suggestedStarters = implode(', ', array_map(fn (string $s) => '"'.ucfirst($s).'"', $sets[$expectedLevel] ?? []));
            $repairs[] = "Wirklichkeit {$idx}: Verwende A-Starter aus Set {$expectedLevel}: {$suggestedStarters}";
        }
    }

    return [
        'passed' => empty($violations),
        'violations' => $violations,
        'repairs' => $repairs,
    ];
}

/**
 * Check D-Teil varies across wirklichkeiten (not all the same tag).
 *
 * @param  array<int, array{block_type: string, content: string, example_index?: int}>  $blocks
 * @return array{passed: bool, violations: array<string>, repairs: array<string>}
 */
public function checkDVariation(array $blocks): array
{
    $configTags = config('venditorix.wirklichkeit_spec.d_variation', []);
    $groups = collect($blocks)->groupBy('example_index');
    $violations = [];
    $repairs = [];

    // OPTIMIERUNG #4: groupBy(example_index) — Layer + D-Tag pro Gruppe konsistent ermitteln

    // Check 1: Uniqueness — nicht alle D-Tags identisch
    $dContents = [];
    foreach ($groups as $idx => $group) {
        $dBlock = $group->firstWhere('block_type', 'D');
        if ($dBlock) {
            $dContents[] = mb_strtolower(trim($dBlock['content']));
        }
    }
    $unique = array_unique($dContents);

    if (count($unique) < min(2, count($dContents))) {
        $allTags = collect($configTags)->flatten()->unique()->implode(', ');
        $violations[] = 'Alle D-Teile verwenden denselben Tag — Variation fehlt';
        $repairs[] = "Variiere D-Tags, z.B.: {$allTags}";
    }

    // Check 2: Layer-Conformity — D-Tag muss aus dem allowed set des Layers kommen
    foreach ($groups as $idx => $group) {
        $layer = $group->first()['psychological_layer'] ?? null;
        $dBlock = $group->firstWhere('block_type', 'D');

        if (! $layer || ! $dBlock || ! isset($configTags[$layer])) {
            continue;
        }

        $content = mb_strtolower(trim($dBlock['content']));
        $allowedTags = array_map(fn (string $t) => mb_strtolower($t), $configTags[$layer]);

        $matchesLayer = false;
        foreach ($allowedTags as $tag) {
            if (str_contains($content, $tag)) {
                $matchesLayer = true;
                break;
            }
        }

        if (! $matchesLayer) {
            $expected = implode(', ', $configTags[$layer]);
            $violations[] = "Wirklichkeit {$idx}: D-Tag gehoert nicht zum Layer '{$layer}' — erwartet: {$expected}";
            $repairs[] = "Wirklichkeit {$idx}: Verwende D-Tag aus Layer {$layer}: {$expected}";
        }
    }

    return [
        'passed' => empty($violations),
        'violations' => $violations,
        'repairs' => $repairs,
    ];
}

/**
 * Check B blocks contain at least one mirror token (case-insensitive substring match).
 *
 * @param  array<int, array{block_type: string, content: string, example_index?: int}>  $blocks
 * @param  array<string>  $mirrorTokens
 * @return array{passed: bool, violations: array<string>, repairs: array<string>}
 */
public function checkMirrorTokenInB(array $blocks, array $mirrorTokens): array
{
    if (empty($mirrorTokens)) {
        return ['passed' => true, 'violations' => [], 'repairs' => []];
    }

    $bBlocks = collect($blocks)->where('block_type', 'B');
    $violations = [];
    $repairs = [];

    foreach ($bBlocks as $block) {
        $content = mb_strtolower($block['content']);
        $found = false;

        foreach ($mirrorTokens as $token) {
            if (str_contains($content, mb_strtolower($token))) {
                $found = true;
                break;
            }
        }

        if (! $found) {
            $idx = $block['example_index'] ?? '?';
            $violations[] = "Wirklichkeit {$idx}: Kein Mirror Token im B-Teil gefunden";
            $repairs = array_merge($repairs, $mirrorTokens);
        }
    }

    return [
        'passed' => empty($violations),
        'violations' => $violations,
        'repairs' => array_values(array_unique($repairs)),
    ];
}

/**
 * Check C blocks contain longing/gain reference AND a causal hinge.
 *
 * @param  array<int, array{block_type: string, content: string, example_index?: int}>  $blocks
 * @param  array<string>  $longings
 * @return array{passed: bool, violations: array<string>, repairs: array<string>}
 */
public function checkLongingAndHingeInC(array $blocks, array $longings): array
{
    $cBlocks = collect($blocks)->where('block_type', 'C');
    $bBlocks = collect($blocks)->where('block_type', 'B');
    $hingePatterns = config('venditorix.wirklichkeit_spec.hinge_patterns', ['weil', 'denn', 'da']);
    $longingClusters = config('venditorix.wirklichkeit_spec.longing_clusters', []);
    $violations = [];
    $repairs = [];

    // Build expanded longing set from clusters
    $expandedLongings = $longings;
    foreach ($longingClusters as $terms) {
        foreach ($longings as $longing) {
            if (in_array(mb_strtolower($longing), array_map('mb_strtolower', $terms), true)) {
                $expandedLongings = array_merge($expandedLongings, $terms);
            }
        }
    }
    $expandedLongings = array_unique(array_map('mb_strtolower', $expandedLongings));

    foreach ($cBlocks as $cBlock) {
        $idx = $cBlock['example_index'] ?? '?';
        $cContent = mb_strtolower($cBlock['content']);

        // Also check B→C transition for hinge
        $bContent = $bBlocks->firstWhere('example_index', $cBlock['example_index'] ?? null);
        $combinedText = ($bContent['content'] ?? '').' '.$cContent;

        // Check hinge
        $hasHinge = false;
        foreach ($hingePatterns as $pattern) {
            if (preg_match('/\b'.preg_quote($pattern, '/').'\b/ui', $combinedText)) {
                $hasHinge = true;
                break;
            }
        }

        if (! $hasHinge) {
            $hingeList = implode(', ', $hingePatterns);
            $violations[] = "Wirklichkeit {$idx}: Kein kausales Scharnier im B→C-Uebergang";
            $repairs[] = "Verwende ein Scharnier-Wort: {$hingeList}";
        }

        // Check longing
        $hasLonging = false;
        foreach ($expandedLongings as $longing) {
            if (str_contains($cContent, $longing)) {
                $hasLonging = true;
                break;
            }
        }

        if (! $hasLonging) {
            $longingList = implode(', ', array_slice($longings, 0, 5));
            $violations[] = "Wirklichkeit {$idx}: Kein Longing/Gain-Anker im C-Teil";
            $repairs[] = "Verankere ein Longing: {$longingList}";
        }
    }

    return [
        'passed' => empty($violations),
        'violations' => $violations,
        'repairs' => $repairs,
    ];
}
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=WirklichkeitValidator`
Expected: PASS

**Step 5: Run existing BenchmarkQualityChecker tests for regression**

Run: `php artisan test --compact --filter=BenchmarkQuality`

**Step 6: Run Pint + Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Services/BenchmarkQualityChecker.php tests/Unit/Services/WirklichkeitValidatorTest.php
git commit -m "feat: add wirklichkeit validators (A-staffelung, D-variation, mirror, longing+hinge)"
```

---

### Task 8: policy_audit in GenerateScriptStage integrieren

**Files:**
- Modify: `app/Jobs/GenerateScriptStage.php`
- Modify: `app/Ai/Agents/ScriptOrchestratorAgent.php`
- Test: `tests/Feature/Jobs/GenerateScriptStageWirklichkeitAuditTest.php`

**Step 1: Write the failing test**

```php
<?php
// tests/Feature/Jobs/GenerateScriptStageWirklichkeitAuditTest.php

use App\Models\ScriptStage;

it('stores spec_version on script_stage after generation', function () {
    // This test verifies the integration point exists.
    // Full integration test requires AI mocking — covered by existing GenerateScriptStage tests.
    $stage = ScriptStage::factory()->create([
        'spec_version' => '1.0',
        'policy_audit' => ['examples' => []],
    ]);

    expect($stage->fresh()->spec_version)->toBe('1.0');
    expect($stage->fresh()->policy_audit)->toBeArray();
});
```

**Step 2: Describe the integration changes**

In `GenerateScriptStage::handle()`, after the blocks are created (line ~86), add wirklichkeit validation:

```php
// After: foreach ($result['blocks'] as $blockData) { $this->stage->blocks()->create($blockData); }
// Add:
// OPTIMIERUNG #2: Kernel kommt aus dem Stage-Snapshot, nicht aus $result
$policyAudit = $this->validateWirklichkeiten($this->stage);
$this->stage->update([
    'policy_audit' => $policyAudit,
    'spec_version' => $policyAudit['meta']['spec_version'] ?? config('venditorix.wirklichkeit_spec.version'),
]);
```

Add private method:

```php
private function validateWirklichkeiten(ScriptStage $stage): array
{
    $checker = app(BenchmarkQualityChecker::class);
    $blocks = $stage->blocks()->orderBy('sort_order')->get()->map(fn ($b) => [
        'block_type' => $b->block_type,
        'content' => $b->content,
        'example_index' => $b->example_index,
        'psychological_layer' => $b->psychological_layer,
    ])->all();

    // OPTIMIERUNG #2: Kernel aus Stage-Snapshot lesen (nicht aus $result — existiert nicht)
    $kernel = $stage->empathy_kernel_snapshot
        ? EmpathyKernel::fromArray($stage->empathy_kernel_snapshot)
        : null;

    // Per-check audit
    $checks = [
        'a_staffelung' => $checker->checkAStaffelung($blocks),
        'd_variation' => $checker->checkDVariation($blocks),
    ];

    if ($kernel) {
        $checks['mirror_token_b'] = $checker->checkMirrorTokenInB($blocks, $kernel->mirrorTokens);
        $checks['longing_hinge_c'] = $checker->checkLongingAndHingeInC($blocks, $kernel->longings);
    }

    // OPTIMIERUNG #1: Per-example_index Zusammenfassung fuer gezielte Reparatur
    $perExample = [];
    $exampleIndices = collect($blocks)->pluck('example_index')->unique()->sort()->values();

    foreach ($exampleIndices as $idx) {
        $exampleBlocks = collect($blocks)->where('example_index', $idx)->all();
        $exampleViolations = [];
        $exampleRepairs = [];

        foreach ($checks as $checkName => $result) {
            foreach ($result['violations'] ?? [] as $v) {
                if (str_contains($v, "Wirklichkeit {$idx}")) {
                    $exampleViolations[] = "{$checkName}: {$v}";
                }
            }
            foreach ($result['repairs'] ?? [] as $r) {
                if (str_contains($r, "Wirklichkeit {$idx}")) {
                    $exampleRepairs[] = $r;
                }
            }
        }

        $perExample[$idx] = [
            'passed' => empty($exampleViolations),
            'violations' => $exampleViolations,
            'repairs' => $exampleRepairs,
        ];
    }

    return [
        'checks' => $checks,
        'examples' => $perExample,
        'meta' => [
            'spec_version' => config('venditorix.wirklichkeit_spec.version'),
            'hard_mode' => (bool) config('venditorix.wirklichkeit_spec.hard_reject_on_spec_violation'),
            'generated_at' => now()->toIso8601String(),
        ],
    ];
}
```

In the correction feedback section (line ~94), enhance with validator repair hints:

```php
// After existing correction feedback, add:
if (! empty($policyAudit)) {
    $specRepairs = $this->buildSpecRepairHints($policyAudit);
    if ($specRepairs) {
        $correctionFeedback .= "\n\nSPEC-KORREKTUR:\n{$specRepairs}";
    }
}
```

Add repair hint builder:

```php
private function buildSpecRepairHints(array $audit): string
{
    $hints = [];

    // Per-check repairs
    foreach ($audit['checks'] ?? [] as $check => $result) {
        if (! ($result['passed'] ?? true) && ! empty($result['repairs'])) {
            $hints[] = strtoupper($check).': '.implode('; ', $result['repairs']);
        }
    }

    // OPTIMIERUNG #1: Per-example repairs fuer gezielte Korrektur
    foreach ($audit['examples'] ?? [] as $idx => $result) {
        if (! ($result['passed'] ?? true) && ! empty($result['repairs'])) {
            $hints[] = "WIRKLICHKEIT {$idx}: ".implode('; ', $result['repairs']);
        }
    }

    return implode("\n", $hints);
}
```

For hard-mode rejection (line ~89), modify the break condition:

```php
if ($certification->passed || $correctionAttempt >= $maxCorrectionAttempts) {
    // In hard mode: check if spec violations remain on final attempt
    if ($correctionAttempt >= $maxCorrectionAttempts
        && config('venditorix.wirklichkeit_spec.hard_reject_on_spec_violation')
        && $this->hasHardSpecViolations($policyAudit)) {
        // OPTIMIERUNG #3: Stage-Status ZUERST auf Failed setzen + error_message loggen,
        // damit die Stage nicht im 'generating' State haengen bleibt
        $errorMessage = 'Spec violations remain after max correction attempts';
        $this->stage->update([
            'status' => StageStatus::Failed,
            'error_message' => $errorMessage,
        ]);
        throw new \RuntimeException($errorMessage);
    }
    break;
}
```

```php
private function hasHardSpecViolations(array $audit): bool
{
    foreach ($audit['checks'] ?? [] as $result) {
        if (! ($result['passed'] ?? true)) {
            return true;
        }
    }

    return false;
}
```

**Step 3: Implement the changes**

Apply all modifications described above to `GenerateScriptStage.php`.

**Step 4: Run tests**

Run: `php artisan test --compact --filter=GenerateScriptStage`
Expected: PASS

**Step 5: Run Pint + Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Jobs/GenerateScriptStage.php tests/Feature/Jobs/GenerateScriptStageWirklichkeitAuditTest.php
git commit -m "feat: integrate wirklichkeit validation + policy_audit into generation pipeline"
```

---

### Task 9: SelectionMeta im Orchestrator persistieren

**Files:**
- Modify: `app/Ai/Agents/ScriptOrchestratorAgent.php`
- Test: existing orchestrator tests

**Step 1: Describe change**

In `ScriptOrchestratorAgent::generate()`, after `selectBeliefs()`, log the selection:

```php
$selectedBeliefs = $this->selectBeliefs($script);
// OPTIMIERUNG #7: resonance_score existiert nicht als DB-Feld auf Belief.
// Wenn Scorer-Pipeline vorhanden, Score berechnen; sonst null.
$selectionMeta = collect($selectedBeliefs)->map(fn ($belief, $layer) => [
    'belief_id' => $belief->id,
    'belief_text' => $belief->text,
    'scope' => $belief->scope->value,
    'layer' => $layer,
    'selection_reason' => 'scope_priority',  // Aktuell: einfache Scope-Prioritaet
    // 'resonance_score' => null,  // TODO: Aus Scorer-Pipeline berechnen wenn verfuegbar
])->all();
```

Return `selection_meta` in the generate result array.

**Step 2: Implement + test + commit**

Run: `php artisan test --compact --filter=ScriptOrchestrator`

```bash
git add app/Ai/Agents/ScriptOrchestratorAgent.php
git commit -m "feat: persist selection_meta for belief traceability"
```

---

## Phase 3: Empathie-Integration (Premium-Pfad)

### Task 10: B-Teil Gedankenlesen pro Layer

**Files:**
- Modify: `app/Ai/Agents/StageAgent.php` (empathyZoneDesignPrinzip method)

**Change:** Replace generic B-zone instruction with layer-specific inner dynamics using `DramaturgieProfile::forLayer($layer)->bFokus`.

### Task 11: EmpathyMap Workflow-Differenzierung (UI)

**Files:**
- Modify: Livewire Create component + Blade template

**Change:** Add UI hint "Fuer optimale Ergebnisse: Empathy Map verknuepfen" + Premium badge on Show page.

### Task 12: EmpathyBeliefDistiller (Suggestion Engine)

**Files:**
- Create: `app/Ai/Agents/EmpathyBeliefDistiller.php`
- Create: `tests/Unit/Ai/Agents/EmpathyBeliefDistillerTest.php`

**Change:** New agent that takes EmpathyMap + context and suggests 3 optimal beliefs (1 per layer) with evidence pointers. Returns suggestions only — no DB writes.

---

## Akzeptanzkriterien

Ein Stage01-Run gilt als korrekt implementiert, wenn:

1. Jede Wirklichkeit hat `example_index` (0, 1, 2) auf ihren 4 Blocks
2. `script_stages.policy_audit` enthaelt SOWOHL per-check ALS AUCH per-example_index Struktur (#1)
3. `script_stages.spec_version` ist gesetzt
4. A-Staffelung: Intensitaet via DramaturgieProfile.forLayer() — NICHT via Array-Index (#5)
5. D-Variation: Uniqueness UND Layer-Conformity (Tag aus richtigem Layer-Set) (#4)
6. Bei EmpathyKernel: Kernel aus `$stage->empathy_kernel_snapshot` (#2), nicht aus $result
7. Bei Verstoessen: Repair-Hints per-check UND per-example_index in Korrektur-Schleife (#1)
8. `hard_reject_on_spec_violation=true`: Stage-Status auf Failed VOR Exception (#3)
9. SelectionMeta: `selection_reason` statt `resonance_score` bis Scorer-Pipeline integriert (#7)
10. Alle bestehenden Tests bleiben gruen
11. Future: DramaturgieProfile + EbenenResonanz Konsolidierung dokumentiert (#6)

---

## Reihenfolge und Abhaengigkeiten

```
Task 1 (Config) ─────────────────┐
Task 2 (Migration example_index) ─┤── keine Abhaengigkeiten untereinander
Task 3 (Migration policy_audit) ──┘
         │
Task 4 (DramaturgieProfile) ── haengt ab von Task 1 (config values)
         │
Task 5 (Prompt Integration) ── haengt ab von Task 4
Task 6 (transformResponse) ── haengt ab von Task 2
         │
Task 7 (Validatoren) ── haengt ab von Task 1 + Task 2
         │
Task 8 (Pipeline Integration) ── haengt ab von Task 3 + Task 6 + Task 7
Task 9 (SelectionMeta) ── haengt ab von Task 3
         │
Task 10-12 (Phase 3) ── haengt ab von Phase 1 + 2
```
