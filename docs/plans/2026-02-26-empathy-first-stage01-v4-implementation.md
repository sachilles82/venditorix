# Empathy-First Stage01 v4.0 — Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Wire EmpathyMap into Stage01 pipeline via a mandatory, deterministic EmpathyKernel contract with benchmark-safe quality enforcement.

**Architecture:** Vertical Slice approach — 3 slices, each delivering end-to-end value. Slice 1 builds the core pipeline (Kernel VO + Builder + Stage01 integration). Slice 2 adds quality scoring (BeliefResonanceScorer + QualityEvaluator empathy_alignment). Slice 3 adds benchmark fixtures and CI guardrails.

**Tech Stack:** Laravel 12, PHP 8.4, Pest 4, Laravel AI SDK (Prism), Livewire 4

**Design Doc:** `docs/plans/2026-02-26-empathy-first-stage01-v4-design.md`

**Key Conventions:**
- PHP path: `/c/Users/kinaf/.config/herd/bin/php.bat` (use `php.bat` not `php`)
- Tests: `php.bat artisan test --compact --filter="TestName"`
- Pint: `php.bat vendor/bin/pint --dirty --format agent`
- Factories use `fake()` helper, not `$this->faker`
- Models use `casts()` method, not `$casts` property
- All JSON columns cast as `'array'`

---

## Slice 1: Empathy-Kernel → Stage01 → Output

---

### Task 1: Config — `config/venditorix.php`

**Files:**
- Create: `config/venditorix.php`

**Step 1: Create the config file**

```php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Empathy Kernel
    |--------------------------------------------------------------------------
    */

    'empathy_kernel' => [
        'required' => (bool) env('VENDITORIX_EMPATHY_KERNEL_REQUIRED', true),
        'llm_enrichment' => (bool) env('VENDITORIX_EMPATHY_LLM_ENRICHMENT', true),
        'llm_mode' => env('VENDITORIX_EMPATHY_LLM_MODE', 'fallback'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Belief Resonance
    |--------------------------------------------------------------------------
    */

    'belief_resonance' => [
        'scorer' => env('VENDITORIX_BELIEF_SCORER', 'keyword'),
        'top_k' => (int) env('VENDITORIX_BELIEF_TOP_K', 3),
    ],

    /*
    |--------------------------------------------------------------------------
    | Quality Evaluator
    |--------------------------------------------------------------------------
    */

    'evaluator' => [
        'empathy_rejects_hard' => (bool) env('VENDITORIX_EMPATHY_REJECTS_HARD', false),
    ],

];
```

**Step 2: Verify config loads**

Run: `php.bat artisan tinker --execute="dump(config('venditorix.empathy_kernel.required'));"`
Expected: `true`

**Step 3: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 4: Commit**

```
git add config/venditorix.php
git commit -m "feat: add venditorix config with empathy kernel, belief resonance, and evaluator settings"
```

---

### Task 2: Migrations — Database Schema Changes

**Files:**
- Create: `database/migrations/YYYY_MM_DD_HHMMSS_add_empathy_map_id_to_scripts_table.php`
- Create: `database/migrations/YYYY_MM_DD_HHMMSS_add_empathy_kernel_to_script_stages_table.php`
- Create: `database/migrations/YYYY_MM_DD_HHMMSS_add_empathy_kernel_fixture_to_benchmark_scenarios_table.php`

**Step 1: Create migrations via Artisan**

```bash
php.bat artisan make:migration add_empathy_map_id_to_scripts_table --table=scripts --no-interaction
php.bat artisan make:migration add_empathy_kernel_to_script_stages_table --table=script_stages --no-interaction
php.bat artisan make:migration add_empathy_kernel_fixture_to_benchmark_scenarios_table --table=benchmark_scenarios --no-interaction
```

**Step 2: Edit migration 1 — scripts.empathy_map_id**

```php
public function up(): void
{
    Schema::table('scripts', function (Blueprint $table) {
        $table->foreignId('empathy_map_id')
            ->nullable()
            ->after('target_audience_id')
            ->constrained('empathy_maps')
            ->nullOnDelete();
    });
}

public function down(): void
{
    Schema::table('scripts', function (Blueprint $table) {
        $table->dropConstrainedForeignId('empathy_map_id');
    });
}
```

**Step 3: Edit migration 2 — script_stages kernel columns**

```php
public function up(): void
{
    Schema::table('script_stages', function (Blueprint $table) {
        $table->json('empathy_kernel_snapshot')->nullable()->after('total_cost');
        $table->string('empathy_kernel_hash', 64)->nullable()->after('empathy_kernel_snapshot');
    });
}

public function down(): void
{
    Schema::table('script_stages', function (Blueprint $table) {
        $table->dropColumn(['empathy_kernel_snapshot', 'empathy_kernel_hash']);
    });
}
```

**Step 4: Edit migration 3 — benchmark_scenarios fixture**

```php
public function up(): void
{
    Schema::table('benchmark_scenarios', function (Blueprint $table) {
        $table->json('empathy_kernel_fixture')->nullable()->after('is_seeded');
    });
}

public function down(): void
{
    Schema::table('benchmark_scenarios', function (Blueprint $table) {
        $table->dropColumn('empathy_kernel_fixture');
    });
}
```

**Step 5: Run migrations**

Run: `php.bat artisan migrate --no-interaction`
Expected: 3 migrations run successfully

**Step 6: Commit**

```
git add database/migrations/
git commit -m "feat: add empathy_map_id to scripts, kernel snapshot to script_stages, fixture to benchmark_scenarios"
```

---

### Task 3: Model Updates — Relations, Fillable, Casts

**Files:**
- Modify: `app/Models/Script.php`
- Modify: `app/Models/ScriptStage.php`
- Modify: `app/Models/BenchmarkScenario.php`
- Modify: `app/Models/EmpathyMap.php`

**Step 1: Update Script model**

Add `'empathy_map_id'` to `$fillable` array.

Add relation:

```php
use App\Models\EmpathyMap;

public function empathyMap(): BelongsTo
{
    return $this->belongsTo(EmpathyMap::class);
}
```

**Step 2: Update ScriptStage model**

Add `'empathy_kernel_snapshot'` and `'empathy_kernel_hash'` to `$fillable`.

Add to `casts()`:

```php
'empathy_kernel_snapshot' => 'array',
```

**Step 3: Update BenchmarkScenario model**

Add `'empathy_kernel_fixture'` to `$fillable`.

Add to `casts()`:

```php
'empathy_kernel_fixture' => 'array',
```

**Step 4: Update EmpathyMap model**

Add inverse relation:

```php
use Illuminate\Database\Eloquent\Relations\HasMany;

public function scripts(): HasMany
{
    return $this->hasMany(\App\Models\Script::class);
}
```

**Step 5: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 6: Run existing tests**

Run: `php.bat artisan test --compact`
Expected: All existing tests pass (no regressions)

**Step 7: Commit**

```
git add app/Models/Script.php app/Models/ScriptStage.php app/Models/BenchmarkScenario.php app/Models/EmpathyMap.php
git commit -m "feat: add empathy relations and kernel snapshot casts to models"
```

---

### Task 4: Factory States

**Files:**
- Modify: `database/factories/ScriptFactory.php`
- Modify: `database/factories/ScriptStageFactory.php`
- Modify: `database/factories/BenchmarkScenarioFactory.php`

**Step 1: Add withEmpathyMap state to ScriptFactory**

```php
use App\Models\EmpathyMap;

public function withEmpathyMap(): static
{
    return $this->state(fn () => [
        'empathy_map_id' => EmpathyMap::factory(),
    ]);
}
```

**Step 2: Add withKernelSnapshot state to ScriptStageFactory**

```php
/**
 * @param  array<string, mixed>  $kernel
 */
public function withKernelSnapshot(array $kernel): static
{
    return $this->state(fn () => [
        'empathy_kernel_snapshot' => $kernel,
        'empathy_kernel_hash' => hash('sha256', json_encode($kernel)),
    ]);
}
```

**Step 3: Add withEmpathyFixture state to BenchmarkScenarioFactory**

```php
/**
 * @param  array<string, mixed>  $kernel
 */
public function withEmpathyFixture(array $kernel): static
{
    return $this->state(fn () => [
        'empathy_kernel_fixture' => $kernel,
    ]);
}
```

**Step 4: Run Pint + tests**

Run: `php.bat vendor/bin/pint --dirty --format agent`
Run: `php.bat artisan test --compact`

**Step 5: Commit**

```
git add database/factories/ScriptFactory.php database/factories/ScriptStageFactory.php database/factories/BenchmarkScenarioFactory.php
git commit -m "feat: add withEmpathyMap, withKernelSnapshot, and withEmpathyFixture factory states"
```

---

### Task 5: EmpathyKernel Value Object

**Files:**
- Create: `app/Ai/Support/EmpathyKernel.php`
- Create: `tests/Unit/EmpathyKernelTest.php`

**Step 1: Write the failing test**

Run: `php.bat artisan make:test EmpathyKernelTest --unit --pest --no-interaction`

```php
<?php

use App\Ai\Support\EmpathyKernel;

test('creates kernel from constructor and serializes to array', function () {
    $kernel = new EmpathyKernel(
        fears: ['Angst vor Fehlentscheidung', 'versteckte Kosten'],
        longings: ['Sicherheit', 'Transparenz'],
        doubts: ['Ist das wirklich das Richtige?'],
        mirrorTokens: ['Provision', 'aufgeschwatzt', 'Vertrauen'],
        sceneAnchors: [
            'environment' => [
                ['ort' => 'Buero', 'handlung' => 'blickt auf Rechnung', 'gegenstand' => 'Rechnung'],
                ['ort' => 'Wohnzimmer', 'handlung' => 'blaettert durch Vertrag', 'gegenstand' => 'Vertrag'],
            ],
            'experience' => [
                ['ort' => 'Konferenzraum', 'handlung' => 'nickt hoeflich', 'gegenstand' => 'PowerPoint'],
                ['ort' => 'Telefon', 'handlung' => 'wartet in Warteschleife', 'gegenstand' => 'Hoerer'],
            ],
            'values' => [
                ['ort' => 'Kueche', 'handlung' => 'liest Kleingedrucktes', 'gegenstand' => 'Vertrag'],
                ['ort' => 'Schreibtisch', 'handlung' => 'rechnet nach', 'gegenstand' => 'Taschenrechner'],
            ],
        ],
        decisionCriteria: ['Preis-Leistung', 'Unabhaengigkeit'],
        throughline: 'Selbstschutz vor Uebervorteiltwerden → Systemmisstrauen gegenueber Beratern → Pruefmassstab: nur messbare Ergebnisse zaehlen',
        sourceMeta: ['empathy_map_id' => 1, 'updated_at' => '2026-02-26', 'kernel_version' => '1.0'],
    );

    $array = $kernel->toArray();

    expect($array)->toHaveKeys([
        'fears', 'longings', 'doubts', 'mirrorTokens', 'sceneAnchors',
        'decisionCriteria', 'throughline', 'sourceMeta',
    ]);
    expect($array['fears'])->toBe(['Angst vor Fehlentscheidung', 'versteckte Kosten']);
});

test('creates kernel from array (roundtrip)', function () {
    $data = [
        'fears' => ['Fehlkauf'],
        'longings' => ['Sicherheit'],
        'doubts' => ['Stimmt das?'],
        'mirrorTokens' => ['teuer', 'Risiko'],
        'sceneAnchors' => [
            'environment' => [],
            'experience' => [],
            'values' => [],
        ],
        'decisionCriteria' => ['Preis'],
        'throughline' => 'Test throughline',
        'sourceMeta' => ['empathy_map_id' => 1, 'updated_at' => '2026-02-26', 'kernel_version' => '1.0'],
    ];

    $kernel = EmpathyKernel::fromArray($data);

    expect($kernel->toArray())->toBe($data);
});

test('hash is deterministic for same data', function () {
    $data = [
        'fears' => ['A'],
        'longings' => ['B'],
        'doubts' => ['C'],
        'mirrorTokens' => ['D'],
        'sceneAnchors' => ['environment' => [], 'experience' => [], 'values' => []],
        'decisionCriteria' => ['E'],
        'throughline' => 'F',
        'sourceMeta' => ['empathy_map_id' => 1, 'updated_at' => '2026-02-26', 'kernel_version' => '1.0'],
    ];

    $kernel1 = EmpathyKernel::fromArray($data);
    $kernel2 = EmpathyKernel::fromArray($data);

    expect($kernel1->hash())->toBe($kernel2->hash());
});

test('hash changes when data changes', function () {
    $data1 = [
        'fears' => ['A'],
        'longings' => ['B'],
        'doubts' => ['C'],
        'mirrorTokens' => ['D'],
        'sceneAnchors' => ['environment' => [], 'experience' => [], 'values' => []],
        'decisionCriteria' => ['E'],
        'throughline' => 'F',
        'sourceMeta' => ['empathy_map_id' => 1, 'updated_at' => '2026-02-26', 'kernel_version' => '1.0'],
    ];
    $data2 = $data1;
    $data2['fears'] = ['X'];

    $kernel1 = EmpathyKernel::fromArray($data1);
    $kernel2 = EmpathyKernel::fromArray($data2);

    expect($kernel1->hash())->not->toBe($kernel2->hash());
});

test('forLayer returns scene anchors for specific layer', function () {
    $kernel = new EmpathyKernel(
        fears: [],
        longings: [],
        doubts: [],
        mirrorTokens: [],
        sceneAnchors: [
            'environment' => [['ort' => 'Buero', 'handlung' => 'tippt', 'gegenstand' => 'Laptop']],
            'experience' => [],
            'values' => [],
        ],
        decisionCriteria: [],
        throughline: '',
        sourceMeta: ['empathy_map_id' => 1, 'updated_at' => '2026-02-26', 'kernel_version' => '1.0'],
    );

    expect($kernel->forLayer('environment'))->toHaveCount(1);
    expect($kernel->forLayer('environment')[0]['ort'])->toBe('Buero');
    expect($kernel->forLayer('values'))->toBeEmpty();
});

test('allWordingMarkers merges mirrorTokens fears and longings', function () {
    $kernel = new EmpathyKernel(
        fears: ['Angst'],
        longings: ['Sicherheit'],
        doubts: [],
        mirrorTokens: ['teuer', 'Risiko'],
        sceneAnchors: ['environment' => [], 'experience' => [], 'values' => []],
        decisionCriteria: [],
        throughline: '',
        sourceMeta: ['empathy_map_id' => 1, 'updated_at' => '2026-02-26', 'kernel_version' => '1.0'],
    );

    $markers = $kernel->allWordingMarkers();

    expect($markers)->toContain('teuer', 'Risiko', 'Angst', 'Sicherheit');
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="EmpathyKernelTest"`
Expected: FAIL — class not found

**Step 3: Write implementation**

Create `app/Ai/Support/EmpathyKernel.php`:

```php
<?php

namespace App\Ai\Support;

final readonly class EmpathyKernel
{
    /**
     * @param  array<int, string>  $fears
     * @param  array<int, string>  $longings
     * @param  array<int, string>  $doubts
     * @param  array<int, string>  $mirrorTokens
     * @param  array{environment: array, experience: array, values: array}  $sceneAnchors
     * @param  array<int, string>  $decisionCriteria
     * @param  array{empathy_map_id: int, updated_at: string, kernel_version: string}  $sourceMeta
     */
    public function __construct(
        public array $fears,
        public array $longings,
        public array $doubts,
        public array $mirrorTokens,
        public array $sceneAnchors,
        public array $decisionCriteria,
        public string $throughline,
        public array $sourceMeta,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            fears: $data['fears'],
            longings: $data['longings'],
            doubts: $data['doubts'],
            mirrorTokens: $data['mirrorTokens'],
            sceneAnchors: $data['sceneAnchors'],
            decisionCriteria: $data['decisionCriteria'],
            throughline: $data['throughline'],
            sourceMeta: $data['sourceMeta'],
        );
    }

    /**
     * @return array<int, array{ort: string, handlung: string, gegenstand: string}>
     */
    public function forLayer(string $layer): array
    {
        return $this->sceneAnchors[$layer] ?? [];
    }

    /**
     * @return array<int, string>
     */
    public function allWordingMarkers(): array
    {
        return array_values(array_unique([
            ...$this->mirrorTokens,
            ...$this->fears,
            ...$this->longings,
        ]));
    }

    public function hash(): string
    {
        return hash('sha256', json_encode($this->toArray()));
    }

    /**
     * @return array{fears: array, longings: array, doubts: array, mirrorTokens: array, sceneAnchors: array, decisionCriteria: array, throughline: string, sourceMeta: array}
     */
    public function toArray(): array
    {
        return [
            'fears' => $this->fears,
            'longings' => $this->longings,
            'doubts' => $this->doubts,
            'mirrorTokens' => $this->mirrorTokens,
            'sceneAnchors' => $this->sceneAnchors,
            'decisionCriteria' => $this->decisionCriteria,
            'throughline' => $this->throughline,
            'sourceMeta' => $this->sourceMeta,
        ];
    }
}
```

**Step 4: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter="EmpathyKernelTest"`
Expected: All 6 tests PASS

**Step 5: Pint + Commit**

```
php.bat vendor/bin/pint --dirty --format agent
git add app/Ai/Support/EmpathyKernel.php tests/Unit/EmpathyKernelTest.php
git commit -m "feat: add EmpathyKernel value object with deterministic hash"
```

---

### Task 6: EmpathyKernelBuilder Service

**Files:**
- Create: `app/Services/EmpathyKernelBuilder.php`
- Create: `tests/Unit/EmpathyKernelBuilderTest.php`

**Step 1: Write the failing test**

Run: `php.bat artisan make:test EmpathyKernelBuilderTest --unit --pest --no-interaction`

```php
<?php

use App\Models\EmpathyMap;
use App\Services\EmpathyKernelBuilder;

beforeEach(function () {
    $this->builder = new EmpathyKernelBuilder;
});

test('extracts fears from pains and barriers', function () {
    $map = EmpathyMap::factory()->make([
        'user_id' => 1,
        'pains' => [
            ['text' => 'Angst vor Fehlentscheidung', 'evidence' => 'beobachtet', 'priority' => 1],
            ['text' => 'Zeitverlust', 'evidence' => 'annahme', 'priority' => 2],
            ['text' => 'Kontrollverlust', 'evidence' => 'annahme', 'priority' => 3],
            ['text' => 'Extra pain', 'evidence' => 'annahme', 'priority' => 4],
        ],
        'barriers' => [
            ['text' => 'Zu teuer', 'evidence' => 'annahme', 'priority' => 1],
        ],
    ]);

    $kernel = $this->builder->build($map);

    expect($kernel->fears)->toHaveCount(3);
    expect($kernel->fears[0])->toBe('Angst vor Fehlentscheidung');
});

test('extracts longings from gains', function () {
    $map = EmpathyMap::factory()->make([
        'user_id' => 1,
        'gains' => [
            ['text' => 'Sicherheit', 'evidence' => 'beobachtet', 'priority' => 1],
            ['text' => 'Transparenz', 'evidence' => 'annahme', 'priority' => 2],
        ],
    ]);

    $kernel = $this->builder->build($map);

    expect($kernel->longings)->toBe(['Sicherheit', 'Transparenz']);
});

test('extracts doubts from barriers', function () {
    $map = EmpathyMap::factory()->make([
        'user_id' => 1,
        'barriers' => [
            ['text' => 'Ist das wirklich noetig?', 'evidence' => 'annahme', 'priority' => 1],
            ['text' => 'Kann ich dem Anbieter vertrauen?', 'evidence' => 'annahme', 'priority' => 2],
        ],
    ]);

    $kernel = $this->builder->build($map);

    expect($kernel->doubts)->toHaveCount(2);
    expect($kernel->doubts[0])->toBe('Ist das wirklich noetig?');
});

test('extracts mirror tokens from says_does and thinks_feels', function () {
    $map = EmpathyMap::factory()->make([
        'user_id' => 1,
        'says_does' => [
            ['text' => 'vergleicht lange online', 'evidence' => 'beobachtet'],
            ['text' => 'fragt Nachbarn', 'evidence' => 'annahme'],
        ],
        'thinks_feels' => [
            ['text' => 'ich will keinen Fehler machen', 'evidence' => 'wahrscheinlich'],
            ['text' => 'hoffentlich laesst man mich nicht haengen', 'evidence' => 'annahme'],
        ],
    ]);

    $kernel = $this->builder->build($map);

    expect($kernel->mirrorTokens)->not->toBeEmpty();
    expect(count($kernel->mirrorTokens))->toBeGreaterThanOrEqual(4);
});

test('extracts decision criteria', function () {
    $map = EmpathyMap::factory()->make([
        'user_id' => 1,
        'decision_criteria' => [
            ['text' => 'Preis-Leistung', 'evidence' => 'beobachtet'],
            ['text' => 'Referenzen', 'evidence' => 'annahme'],
        ],
    ]);

    $kernel = $this->builder->build($map);

    expect($kernel->decisionCriteria)->toBe(['Preis-Leistung', 'Referenzen']);
});

test('same map produces same hash (determinism)', function () {
    $map = EmpathyMap::factory()->make(['user_id' => 1]);

    $kernel1 = $this->builder->build($map);
    $kernel2 = $this->builder->build($map);

    expect($kernel1->hash())->toBe($kernel2->hash());
});

test('source meta contains empathy map id and version', function () {
    $map = EmpathyMap::factory()->make(['user_id' => 1, 'id' => 42]);

    $kernel = $this->builder->build($map);

    expect($kernel->sourceMeta)->toHaveKey('empathy_map_id');
    expect($kernel->sourceMeta)->toHaveKey('kernel_version');
});

test('builds throughline from fears longings and doubts', function () {
    $map = EmpathyMap::factory()->make([
        'user_id' => 1,
        'pains' => [['text' => 'Kontrollverlust', 'evidence' => 'beobachtet', 'priority' => 1]],
        'gains' => [['text' => 'Planungssicherheit', 'evidence' => 'beobachtet', 'priority' => 1]],
        'barriers' => [['text' => 'Kann ich dem vertrauen?', 'evidence' => 'annahme', 'priority' => 1]],
    ]);

    $kernel = $this->builder->build($map);

    expect($kernel->throughline)->toBeString()->not->toBeEmpty();
});

test('needsLlmEnrichment returns true when scene anchors are incomplete', function () {
    $map = EmpathyMap::factory()->make([
        'user_id' => 1,
        'sees' => [],
        'says_does' => [],
    ]);

    $kernel = $this->builder->build($map);

    expect($this->builder->needsLlmEnrichment($kernel))->toBeTrue();
});

test('handles empty map fields gracefully', function () {
    $map = EmpathyMap::factory()->make([
        'user_id' => 1,
        'sees' => [],
        'hears' => [],
        'says_does' => [],
        'thinks_feels' => [],
        'pains' => [],
        'gains' => [],
        'barriers' => [],
        'decision_criteria' => [],
    ]);

    $kernel = $this->builder->build($map);

    expect($kernel->fears)->toBeArray();
    expect($kernel->longings)->toBeArray();
    expect($kernel->mirrorTokens)->toBeArray();
    expect($kernel->throughline)->toBeString();
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="EmpathyKernelBuilderTest"`
Expected: FAIL — class not found

**Step 3: Write implementation**

Create `app/Services/EmpathyKernelBuilder.php`. Key logic:

- `extractFears()`: Top 3 from pains (by priority) merged with barriers texts
- `extractLongings()`: Top 3 from gains (by priority)
- `extractDoubts()`: Top 3 from barriers (by priority)
- `extractMirrorTokens()`: All text values from says_does + thinks_feels, split into significant words (filter stopwords), 8-15 tokens
- `extractDecisionCriteria()`: Top 5 texts from decision_criteria
- `extractSceneAnchors()`: Heuristic from sees + says_does, attempt to map to Ort/Handlung/Gegenstand triplets per layer
- `buildThroughline()`: Template: "{fear[0]} → {doubt[0]} → {longing[0]}" as dramaturgy sentence
- `needsLlmEnrichment()`: Check scene_anchors completeness (2 per layer, each with ort+handlung+gegenstand) and throughline quality
- `sourceMeta`: map id, updated_at, kernel_version '1.0'

**Step 4: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter="EmpathyKernelBuilderTest"`
Expected: All tests PASS

**Step 5: Pint + Commit**

```
php.bat vendor/bin/pint --dirty --format agent
git add app/Services/EmpathyKernelBuilder.php tests/Unit/EmpathyKernelBuilderTest.php
git commit -m "feat: add EmpathyKernelBuilder with deterministic extraction from EmpathyMap"
```

---

### Task 7: EmpathyKernelRequiredException

**Files:**
- Create: `app/Exceptions/EmpathyKernelRequiredException.php`

**Step 1: Create exception**

```bash
php.bat artisan make:class Exceptions/EmpathyKernelRequiredException --no-interaction
```

```php
<?php

namespace App\Exceptions;

use RuntimeException;

class EmpathyKernelRequiredException extends RuntimeException {}
```

**Step 2: Pint + Commit**

```
php.bat vendor/bin/pint --dirty --format agent
git add app/Exceptions/EmpathyKernelRequiredException.php
git commit -m "feat: add EmpathyKernelRequiredException"
```

---

### Task 8: EmpathyFusionAgent (LLM Enrichment)

**Files:**
- Create: `app/Ai/Agents/EmpathyFusionAgent.php`

**Step 1: Create agent**

Follows same pattern as existing agents (implements Agent, Conversational, HasStructuredOutput, uses Promptable trait).

- `#[Temperature(0.0)]` — determinism
- `#[Timeout(60)]`
- Constructor takes `string $mapContext` (formatted empathy map text from KernelBuilder)
- `instructions()`: Role as Venditorix scene builder, rules for Kamera-Regel compatible anchors, no MBA-Sprache
- `schema()`: Returns `scene_anchors` (3 layers, each 2 triplets with ort/handlung/gegenstand) + `throughline` string
- `messages()`: Single user message asking to generate scene anchors and throughline

**Step 2: Pint + Commit**

```
php.bat vendor/bin/pint --dirty --format agent
git add app/Ai/Agents/EmpathyFusionAgent.php
git commit -m "feat: add EmpathyFusionAgent for LLM-based scene anchor enrichment"
```

---

### Task 9: ReframeLogicAgent Stil-Tuning

**Files:**
- Modify: `app/Ai/Agents/ReframeLogicAgent.php`

**Step 1: Write test for tag-question absence in few-shots**

Add to `tests/Unit/FewShotSchemaValidationTest.php` (create if not exists):

```php
<?php

use App\Ai\Agents\ReframeLogicAgent;
use App\Enums\CustomerNeed;
use Laravel\Ai\Messages\Message;

test('reframe few-shots contain no tag questions in suggestion', function () {
    $agent = new ReframeLogicAgent('Test belief', CustomerNeed::Sicherheit);
    $messages = iterator_to_array($agent->messages());

    $assistantMessages = array_filter($messages, fn (Message $m) => $m->role === 'assistant');

    foreach ($assistantMessages as $msg) {
        $data = json_decode($msg->content, true);
        if (isset($data['suggestion'])) {
            expect($data['suggestion'])->not->toContain('oder?');
            expect($data['suggestion'])->not->toContain('nicht wahr?');
            expect($data['suggestion'])->not->toContain("stimmts?");
            expect($data['suggestion'])->not->toContain("stimmt's?");
        }
    }
});

test('reframe few-shots contain no MBA terminology', function () {
    $agent = new ReframeLogicAgent('Test belief', CustomerNeed::Sicherheit);
    $messages = iterator_to_array($agent->messages());

    $mbaTerms = ['Mehrwert', 'wertstiftend', 'operative Souveraenitaet', 'Operative Kontinuitaet', 'Handlungsfaehigkeit durch Struktur'];

    $assistantMessages = array_filter($messages, fn (Message $m) => $m->role === 'assistant');

    foreach ($assistantMessages as $msg) {
        $content = $msg->content;
        foreach ($mbaTerms as $term) {
            expect($content)->not->toContain($term, "Found MBA term '{$term}' in few-shot");
        }
    }
});
```

**Step 2: Run test to verify it fails (MBA terms still present)**

Run: `php.bat artisan test --compact --filter="FewShotSchemaValidationTest"`
Expected: FAIL — MBA terms found in current few-shots

**Step 3: Apply changes to ReframeLogicAgent**

1. Change `#[Temperature(0.65)]` to `#[Temperature(0.3)]`
2. Update all 3 few-shot assistant Message JSON payloads (see design doc Section 6.2 for exact replacements)
3. Remove tag questions from all suggestion fields
4. Add tag-question-verbot instruction to `instructions()` method

**Step 4: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter="FewShotSchemaValidationTest"`
Expected: PASS

**Step 5: Run all tests for regression check**

Run: `php.bat artisan test --compact`

**Step 6: Pint + Commit**

```
php.bat vendor/bin/pint --dirty --format agent
git add app/Ai/Agents/ReframeLogicAgent.php tests/Unit/FewShotSchemaValidationTest.php
git commit -m "fix: tune ReframeLogicAgent — lower temp to 0.3, remove MBA tone from few-shots, ban tag questions"
```

---

### Task 10: Few-Shot Schema Fix in Stage01WarmUpAgent

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php`
- Modify: `tests/Unit/FewShotSchemaValidationTest.php`

**Step 1: Add test for schema consistency**

```php
test('stage01 few-shot wirklichkeiten use a/b/c/d keys not a_teil/b_teil', function () {
    $script = \App\Models\Script::factory()->make(['id' => 1]);
    $script->setRelation('beliefs', collect());
    $script->setRelation('industry', \App\Models\Industry::factory()->make());
    $script->setRelation('product', \App\Models\Product::factory()->make());
    $script->setRelation('targetAudience', \App\Models\TargetAudience::factory()->make());

    $agent = new \App\Ai\Agents\Stage01WarmUpAgent($script);
    $messages = iterator_to_array($agent->messages());

    $assistantMessages = array_filter($messages, fn ($m) => $m->role === 'assistant');

    foreach ($assistantMessages as $msg) {
        $data = json_decode($msg->content, true);
        if (isset($data['wirklichkeiten'])) {
            foreach ($data['wirklichkeiten'] as $w) {
                expect($w)->toHaveKeys(['a', 'b', 'c', 'd', 'belief_reference', 'psychological_layer', 'is_deduced', 'dornen_vermieden']);
                expect($w)->not->toHaveKey('a_teil');
                expect($w)->not->toHaveKey('b_teil');
            }
        }
    }
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="stage01 few-shot wirklichkeiten"`
Expected: FAIL — few-shots use `a_teil/b_teil` keys

**Step 3: Update fallback few-shots**

In `fallbackFewShots()`, change all 3 scenarios:
- Rename `a_teil` → `a`, `b_teil` → `b`, `c_teil` → `c`, `d_teil` → `d`
- Add `belief_reference`, `is_deduced`, `dornen_vermieden` to each wirklichkeit

**Step 4: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter="FewShotSchemaValidationTest"`

**Step 5: Pint + Commit**

```
php.bat vendor/bin/pint --dirty --format agent
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Unit/FewShotSchemaValidationTest.php
git commit -m "fix: align Stage01 fallback few-shots with structured output schema (a/b/c/d keys)"
```

---

### Task 11: StageAgent Base — Empathy Zone Design Principle + Kernel Context

**Files:**
- Modify: `app/Ai/Agents/StageAgent.php`

**Step 1: Add empathyZoneDesignPrinzip() method**

After `psychologicalLayerInstruction()`, add:

```php
protected function empathyZoneDesignPrinzip(): string
{
    return <<<'RULE'
    ## DESIGNPRINZIP: B-Zone vs. C-Zone

    B = GEDANKENLESEN-ZONE (maximal kundenspezifisch)
    - Die Szene im B-Teil muss den Kunden in SEINER Welt zeigen
    - Nutze Mirror Tokens (Originalsprache des Kunden) woertlich
    - Zeige das SYMPTOM des Fears/Pain als filmbare Szene
    - Je praeziser die Szene, desto staerker der "Woher weiss der das?"-Effekt

    C = PACING-ZONE (maximal allgemein)
    - Der Volksglaubenssatz im C-Teil muss universell sein
    - Taxifahrer-Test: Wuerde ein Unbeteiligter sofort nicken?
    - Das Longing/Gain schwingt als HOEHERER WERT mit, nicht als Pitch
    - Abstraktions-Lift: Problem-Ebene → Wert-Ebene

    REGEL: Empathy befeuert B. Kybernetik stabilisiert C.
    RULE;
}
```

**Step 2: Add empathyKernelContext() method**

```php
protected function empathyKernelContext(\App\Ai\Support\EmpathyKernel $kernel): string
{
    $fears = implode(', ', $kernel->fears);
    $longings = implode(', ', $kernel->longings);
    $doubts = implode(', ', $kernel->doubts);
    $tokens = implode(', ', $kernel->mirrorTokens);
    $criteria = implode(', ', $kernel->decisionCriteria);

    $anchors = '';
    foreach ($kernel->sceneAnchors as $layer => $items) {
        $anchors .= "\n  {$layer}:";
        foreach ($items as $item) {
            $ort = $item['ort'] ?? '';
            $handlung = $item['handlung'] ?? '';
            $gegenstand = $item['gegenstand'] ?? '';
            $anchors .= "\n    - Ort: {$ort}, Handlung: {$handlung}, Gegenstand: {$gegenstand}";
        }
    }

    return <<<CONTEXT
    ## Kunden-Psychologie (EmpathyKernel)

    Aengste: {$fears}
    Sehnsuechte: {$longings}
    Zweifel: {$doubts}
    Kundensprache (Mirror Tokens): {$tokens}
    Entscheidungskriterien: {$criteria}
    Dramaturgie: {$kernel->throughline}

    Szene-Anker pro Ebene:
    {$anchors}
    CONTEXT;
}
```

**Step 3: Pint + Commit**

```
php.bat vendor/bin/pint --dirty --format agent
git add app/Ai/Agents/StageAgent.php
git commit -m "feat: add empathyZoneDesignPrinzip and empathyKernelContext to StageAgent base"
```

---

### Task 12: Stage01WarmUpAgent — Kernel Integration + Prompt Extensions

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php`

**Step 1: Extend constructor**

```php
public function __construct(
    public Script $script,
    public int $exampleCount = 3,
    public ?\App\Ai\Support\EmpathyKernel $kernel = null,
) {}
```

**Step 2: Add empathyTriadeInstruction() method**

Private method that returns the Triade-Pflicht prompt text. Uses `$this->kernel` to inject mirror tokens and throughline.

**Step 3: Integrate into instructions()**

In the `instructions()` method, after the camera rule instruction call, add:

```php
if ($this->kernel) {
    $instructions .= "\n\n" . $this->empathyZoneDesignPrinzip();
    $instructions .= "\n\n" . $this->empathyKernelContext($this->kernel);
    $instructions .= "\n\n" . $this->empathyTriadeInstruction();
}
```

**Step 4: Extend schema with empathy_triade**

In `schema()`, add to the wirklichkeit object:

```php
'empathy_triade' => $schema->object([
    'fear_used' => $schema->string(),
    'longing_used' => $schema->string(),
    'doubt_used' => $schema->string(),
    'mirror_token_used' => $schema->string(),
])->nullable(),
```

**Step 5: Run all tests**

Run: `php.bat artisan test --compact`
Expected: All tests pass

**Step 6: Pint + Commit**

```
php.bat vendor/bin/pint --dirty --format agent
git add app/Ai/Agents/Stage01WarmUpAgent.php
git commit -m "feat: integrate EmpathyKernel into Stage01 — triade obligation, zone design principle, schema extension"
```

---

### Task 13: ScriptOrchestratorAgent — Pipeline Wiring

**Files:**
- Modify: `app/Ai/Agents/ScriptOrchestratorAgent.php`

**Step 1: Write pipeline contract test**

Create `tests/Feature/EmpathyPipelineContractTest.php`:

```php
<?php

use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Exceptions\EmpathyKernelRequiredException;
use App\Models\EmpathyMap;
use App\Models\Script;
use App\Services\EmpathyKernelBuilder;

test('buildEmpathyKernel returns null when no empathy_map_id', function () {
    $script = Script::factory()->create();

    $orchestrator = app(ScriptOrchestratorAgent::class);

    $method = new ReflectionMethod($orchestrator, 'buildEmpathyKernel');
    $result = $method->invoke($orchestrator, $script);

    expect($result)->toBeNull();
});

test('buildEmpathyKernel returns kernel when empathy_map_id set', function () {
    $map = EmpathyMap::factory()->create();
    $script = Script::factory()->create(['empathy_map_id' => $map->id]);

    $orchestrator = app(ScriptOrchestratorAgent::class);

    $method = new ReflectionMethod($orchestrator, 'buildEmpathyKernel');
    $result = $method->invoke($orchestrator, $script);

    expect($result)->toBeInstanceOf(\App\Ai\Support\EmpathyKernel::class);
});

test('buildEmpathyKernel throws when map deleted and required is true', function () {
    $script = Script::factory()->create(['empathy_map_id' => 99999]);

    config(['venditorix.empathy_kernel.required' => true]);

    $orchestrator = app(ScriptOrchestratorAgent::class);

    $method = new ReflectionMethod($orchestrator, 'buildEmpathyKernel');
    $method->invoke($orchestrator, $script);
})->throws(EmpathyKernelRequiredException::class);

test('buildEmpathyKernel returns null when map deleted and required is false', function () {
    $script = Script::factory()->create(['empathy_map_id' => 99999]);

    config(['venditorix.empathy_kernel.required' => false]);

    $orchestrator = app(ScriptOrchestratorAgent::class);

    $method = new ReflectionMethod($orchestrator, 'buildEmpathyKernel');
    $result = $method->invoke($orchestrator, $script);

    expect($result)->toBeNull();
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="EmpathyPipelineContractTest"`
Expected: FAIL

**Step 3: Update ScriptOrchestratorAgent**

1. Change constructor to accept `EmpathyKernelBuilder` via DI
2. Add `buildEmpathyKernel(Script)` private method (with fail-fast contract)
3. Update `resolveAgent()` to pass kernel
4. Update `generate()` to call buildEmpathyKernel and return kernel data
5. Register in container if needed (likely auto-resolved by Laravel)

**Step 4: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter="EmpathyPipelineContractTest"`
Expected: PASS

**Step 5: Run all tests**

Run: `php.bat artisan test --compact`

**Step 6: Pint + Commit**

```
php.bat vendor/bin/pint --dirty --format agent
git add app/Ai/Agents/ScriptOrchestratorAgent.php tests/Feature/EmpathyPipelineContractTest.php
git commit -m "feat: wire EmpathyKernel into ScriptOrchestratorAgent pipeline with fail-fast contract"
```

---

### Task 14: Slice 1 Integration Test + Review

**Step 1: Run full test suite**

Run: `php.bat artisan test --compact`
Expected: All tests pass

**Step 2: Review all changes**

Run: `git diff main...HEAD --stat`

Verify: No unintended changes, all files match design doc.

**Step 3: Commit any final adjustments**

---

## Slice 2: Quality + Resonanz

---

### Task 15: BeliefResonanceScorer Interface + NullScorer

**Files:**
- Create: `app/Contracts/BeliefResonanceScorer.php`
- Create: `app/Services/Scoring/NullResonanceScorer.php`

**Step 1: Create interface**

```php
<?php

namespace App\Contracts;

use App\Ai\Support\EmpathyKernel;
use App\Models\Belief;
use Illuminate\Support\Collection;

interface BeliefResonanceScorer
{
    /**
     * @param  Collection<int, Belief>  $beliefs
     * @return array{primary: Belief, supporting: array<int, Belief>, scores: array<int, float>}
     */
    public function scoreAndRank(Collection $beliefs, EmpathyKernel $kernel): array;
}
```

**Step 2: Create NullResonanceScorer**

```php
<?php

namespace App\Services\Scoring;

use App\Ai\Support\EmpathyKernel;
use App\Contracts\BeliefResonanceScorer;
use Illuminate\Support\Collection;

class NullResonanceScorer implements BeliefResonanceScorer
{
    public function scoreAndRank(Collection $beliefs, EmpathyKernel $kernel): array
    {
        return [
            'primary' => $beliefs->first(),
            'supporting' => $beliefs->slice(1)->values()->all(),
            'scores' => $beliefs->mapWithKeys(fn ($b) => [$b->id => 0.0])->all(),
        ];
    }
}
```

**Step 3: Pint + Commit**

```
php.bat vendor/bin/pint --dirty --format agent
git add app/Contracts/BeliefResonanceScorer.php app/Services/Scoring/NullResonanceScorer.php
git commit -m "feat: add BeliefResonanceScorer interface and NullResonanceScorer"
```

---

### Task 16: KeywordResonanceScorer

**Files:**
- Create: `app/Services/Scoring/KeywordResonanceScorer.php`
- Create: `tests/Unit/KeywordResonanceScorerTest.php`

**Step 1: Write the failing test**

Test cases:
- Belief with exact mirror token phrase match scores high
- Belief with no overlap scores 0
- Multiple beliefs sorted by score, primary is top-1
- top_k config limits results
- German stopwords are filtered
- Case-insensitive matching

**Step 2: Run test to verify it fails**

**Step 3: Implement KeywordResonanceScorer**

Key implementation details:
- `normalize()`: lowercase, strip punctuation, filter DE stopwords (der/die/das/und/oder/ist/ein/eine/zu/von/mit/auf/fuer/nicht/sich/den/dem/des/dass/wie/auch/noch/nach/bei/wir/sie/ihr/uns)
- Score calculation: weighted sum across kernel fields
- `clamp()` final score to 0.0-1.0
- Respect `config('venditorix.belief_resonance.top_k')`

**Step 4: Run test to verify it passes**

**Step 5: Pint + Commit**

---

### Task 17: Service Provider Binding

**Files:**
- Modify: `app/Providers/AppServiceProvider.php`

**Step 1: Add binding in register()**

```php
use App\Contracts\BeliefResonanceScorer;
use App\Services\Scoring\KeywordResonanceScorer;
use App\Services\Scoring\NullResonanceScorer;

public function register(): void
{
    $this->app->bind(BeliefResonanceScorer::class, function () {
        return match (config('venditorix.belief_resonance.scorer')) {
            'keyword' => new KeywordResonanceScorer(),
            default => new NullResonanceScorer(),
        };
    });
}
```

**Step 2: Pint + Commit**

---

### Task 18: Orchestrator — rankBeliefs() Integration

**Files:**
- Modify: `app/Ai/Agents/ScriptOrchestratorAgent.php`

**Step 1: Add BeliefResonanceScorer to constructor**

**Step 2: Add rankBeliefs() method**

**Step 3: Wire into generate() flow between selectBeliefs and enrichBeliefsWithReframeLogic**

**Step 4: Run tests**

**Step 5: Pint + Commit**

---

### Task 19: QualityEvaluatorAgent — empathy_alignment

**Files:**
- Modify: `app/Ai/Agents/QualityEvaluatorAgent.php`
- Create: `tests/Feature/QualityEvaluatorEmpathyTest.php`

**Step 1: Write test**

Test that when kernel is provided:
- `empathy_alignment` appears in criteria
- Schema includes `empathy_alignment` and `mirror_tokens_found`
- Config `empathy_rejects_hard=true` adds reject rules to prompt
- Config `empathy_rejects_hard=false` does not add reject rules

**Step 2: Implement changes**

1. Add `?EmpathyKernel $kernel = null` to constructor
2. Add `empathyAlignmentInstruction()` method
3. Add `empathyRejectRules()` method (conditionally included)
4. Extend `criteriaForStage()` to include `empathy_alignment` when kernel present
5. Extend `schema()` with nullable `empathy_alignment` and `mirror_tokens_found`
6. Update `instructions()` to include empathy sections when kernel present

**Step 3: Run tests**

**Step 4: Pint + Commit**

---

### Task 20: Orchestrator — Repair Hints

**Files:**
- Modify: `app/Ai/Agents/ScriptOrchestratorAgent.php`

**Step 1: Add repair hint generation**

When correction feedback is being built and kernel is present, add empathy-specific repair hints based on evaluator output.

**Step 2: Run tests + Pint + Commit**

---

## Slice 3: Benchmark-Firewall + Haerten

---

### Task 21: Gold Fixtures

**Files:**
- Create: `database/fixtures/empathy-benchmarks/` directory
- Create: 5 JSON fixture files

**Step 1: Create fixture directory and 5 initial fixtures**

Based on existing seeded data (Versicherung, Immobilien, SaaS, Handwerk, Beratung), create fixtures with:
- Complete EmpathyKernel data
- Beliefs per layer with reframe logic
- Script config
- Expected patterns (mirror_tokens_required, min scores)

**Step 2: Commit**

---

### Task 22: BenchmarkScenario Fixture Integration

**Files:**
- Modify: Benchmark run logic (Livewire component or Job)

**Step 1: When empathy_kernel_fixture is set, build EmpathyKernel from fixture instead of live map**

**Step 2: Test + Commit**

---

### Task 23: Benchmark Regression Test

**Files:**
- Create: `tests/Feature/BenchmarkRegressionTest.php`

**Step 1: Write regression test**

- Loads gold fixtures from `database/fixtures/empathy-benchmarks/`
- Validates fixture JSON structure
- Verifies EmpathyKernel can be built from each fixture
- (API-dependent tests marked with `->group('benchmark')` for separate CI run)

**Step 2: Run + Commit**

---

### Task 24: Final Integration Verification

**Step 1: Run full test suite**

Run: `php.bat artisan test --compact`

**Step 2: Run Pint on all files**

Run: `php.bat vendor/bin/pint --format agent`

**Step 3: Review git log**

Run: `git log --oneline main..HEAD`

Verify: Clean commit history, each commit is atomic and descriptive.

---

## Summary

| Slice | Tasks | New Files | Modified Files |
|-------|-------|-----------|----------------|
| 1 | 1-14 | 7 | 7 |
| 2 | 15-20 | 4 | 3 |
| 3 | 21-24 | 7 | 1 |
| **Total** | **24** | **18** | **11** |

Each task follows TDD: test first → verify failure → implement → verify pass → pint → commit.
