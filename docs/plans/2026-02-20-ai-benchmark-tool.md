# AI Benchmark Tool Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Build a benchmark tool that compares AI models side-by-side using predefined sales script scenarios, measuring quality, cost, tokens, and speed.

**Architecture:** Queued jobs per model with Livewire polling for progress. New `BenchmarkScenario`, `BenchmarkRun`, and `BenchmarkResult` models. Scenarios are seeded and editable via CRUD UI. A `BenchmarkQualityChecker` service scores outputs on 5 rule-based criteria.

**Tech Stack:** Laravel 12, Livewire 4, Flux UI Pro, Pest 4, Queue Jobs

**Prerequisite:** Phase 1 (AI Pricing & Token Tracking) must be implemented first — this plan assumes `GenerationLog`, `GenerationType`, and updated `config/ai.php` already exist. If they don't, implement `docs/plans/2026-02-20-ai-pricing-token-tracking.md` first.

---

### Task 1: Create `BenchmarkRunStatus` and `BenchmarkResultStatus` enums

**Files:**
- Create: `app/Enums/BenchmarkRunStatus.php`
- Create: `app/Enums/BenchmarkResultStatus.php`

**Step 1: Create BenchmarkRunStatus enum**

```php
<?php

namespace App\Enums;

enum BenchmarkRunStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Ausstehend',
            self::Running => 'Läuft',
            self::Completed => 'Abgeschlossen',
            self::Failed => 'Fehlgeschlagen',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'zinc',
            self::Running => 'amber',
            self::Completed => 'green',
            self::Failed => 'red',
        };
    }
}
```

**Step 2: Create BenchmarkResultStatus enum**

```php
<?php

namespace App\Enums;

enum BenchmarkResultStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';
    case Error = 'error';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Ausstehend',
            self::Running => 'Läuft',
            self::Completed => 'Abgeschlossen',
            self::Failed => 'Fehlgeschlagen',
            self::Error => 'Fehler',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'zinc',
            self::Running => 'amber',
            self::Completed => 'green',
            self::Failed => 'red',
            self::Error => 'red',
        };
    }
}
```

**Step 3: Commit**

```bash
git add app/Enums/BenchmarkRunStatus.php app/Enums/BenchmarkResultStatus.php
git commit -m "feat: add BenchmarkRunStatus and BenchmarkResultStatus enums"
```

---

### Task 2: Create `BenchmarkScenario` model, migration, and factory

**Files:**
- Create: `app/Models/BenchmarkScenario.php` (via artisan)
- Create: `database/migrations/..._create_benchmark_scenarios_table.php` (via artisan)
- Create: `database/migrations/..._create_belief_benchmark_scenario_table.php` (via artisan)
- Create: `database/factories/BenchmarkScenarioFactory.php` (via artisan)

**Step 1: Generate model with migration and factory**

Run: `php.bat artisan make:model BenchmarkScenario -mf --no-interaction`

**Step 2: Write the migration**

```php
Schema::create('benchmark_scenarios', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->text('description')->nullable();
    $table->foreignId('industry_id')->constrained()->cascadeOnDelete();
    $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
    $table->foreignId('target_audience_id')->nullable()->constrained()->nullOnDelete();
    $table->string('formality')->default('sie');
    $table->string('customer_mood')->default('skeptisch');
    $table->string('speech_type')->default('verkaufsleitfaden_pos');
    $table->unsignedSmallInteger('example_count')->default(3);
    $table->string('example_size')->default('mittel');
    $table->boolean('is_seeded')->default(false);
    $table->timestamps();
});
```

**Step 3: Create the pivot table migration**

Run: `php.bat artisan make:migration create_belief_benchmark_scenario_table --no-interaction`

```php
Schema::create('belief_benchmark_scenario', function (Blueprint $table) {
    $table->foreignId('benchmark_scenario_id')->constrained()->cascadeOnDelete();
    $table->foreignId('belief_id')->constrained()->cascadeOnDelete();
    $table->primary(['benchmark_scenario_id', 'belief_id']);
});
```

**Step 4: Write the model**

```php
<?php

namespace App\Models;

use App\Enums\CustomerMood;
use App\Enums\ExampleSize;
use App\Enums\Formality;
use App\Enums\SpeechType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BenchmarkScenario extends Model
{
    /** @use HasFactory<\Database\Factories\BenchmarkScenarioFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'industry_id',
        'product_id',
        'target_audience_id',
        'formality',
        'customer_mood',
        'speech_type',
        'example_count',
        'example_size',
        'is_seeded',
    ];

    protected function casts(): array
    {
        return [
            'formality' => Formality::class,
            'customer_mood' => CustomerMood::class,
            'speech_type' => SpeechType::class,
            'example_size' => ExampleSize::class,
            'example_count' => 'integer',
            'is_seeded' => 'boolean',
        ];
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function targetAudience(): BelongsTo
    {
        return $this->belongsTo(TargetAudience::class);
    }

    public function beliefs(): BelongsToMany
    {
        return $this->belongsToMany(Belief::class);
    }

    public function runs(): HasMany
    {
        return $this->hasMany(BenchmarkRun::class);
    }
}
```

**Step 5: Write the factory**

```php
<?php

namespace Database\Factories;

use App\Enums\CustomerMood;
use App\Enums\ExampleSize;
use App\Enums\Formality;
use App\Enums\SpeechType;
use App\Models\Industry;
use App\Models\Product;
use App\Models\TargetAudience;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\BenchmarkScenario> */
class BenchmarkScenarioFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'industry_id' => Industry::factory(),
            'product_id' => Product::factory(),
            'target_audience_id' => TargetAudience::factory(),
            'formality' => Formality::Sie,
            'customer_mood' => CustomerMood::Skeptisch,
            'speech_type' => SpeechType::VerkaufsleitfadenPos,
            'example_count' => 3,
            'example_size' => ExampleSize::Mittel,
            'is_seeded' => false,
        ];
    }

    public function seeded(): static
    {
        return $this->state(fn () => ['is_seeded' => true]);
    }
}
```

**Step 6: Run migrations**

Run: `php.bat artisan migrate --no-interaction`

**Step 7: Commit**

```bash
git add app/Models/BenchmarkScenario.php database/migrations/*benchmark_scenarios* database/migrations/*belief_benchmark_scenario* database/factories/BenchmarkScenarioFactory.php
git commit -m "feat: add BenchmarkScenario model with migration and factory"
```

---

### Task 3: Create `BenchmarkRun` and `BenchmarkResult` models, migrations, and factories

**Files:**
- Create: `app/Models/BenchmarkRun.php`
- Create: `app/Models/BenchmarkResult.php`
- Create: migrations for both
- Create: factories for both

**Step 1: Generate BenchmarkRun model**

Run: `php.bat artisan make:model BenchmarkRun -mf --no-interaction`

**Step 2: Write BenchmarkRun migration**

```php
Schema::create('benchmark_runs', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->foreignId('benchmark_scenario_id')->constrained()->cascadeOnDelete();
    $table->string('status')->default('pending');
    $table->timestamps();
});
```

**Step 3: Write BenchmarkRun model**

```php
<?php

namespace App\Models;

use App\Enums\BenchmarkRunStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BenchmarkRun extends Model
{
    /** @use HasFactory<\Database\Factories\BenchmarkRunFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'benchmark_scenario_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => BenchmarkRunStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scenario(): BelongsTo
    {
        return $this->belongsTo(BenchmarkScenario::class, 'benchmark_scenario_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(BenchmarkResult::class);
    }

    public function isFinished(): bool
    {
        return in_array($this->status, [BenchmarkRunStatus::Completed, BenchmarkRunStatus::Failed]);
    }
}
```

**Step 4: Write BenchmarkRun factory**

```php
<?php

namespace Database\Factories;

use App\Enums\BenchmarkRunStatus;
use App\Models\BenchmarkScenario;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\BenchmarkRun> */
class BenchmarkRunFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'benchmark_scenario_id' => BenchmarkScenario::factory(),
            'status' => BenchmarkRunStatus::Pending,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn () => ['status' => BenchmarkRunStatus::Completed]);
    }
}
```

**Step 5: Generate BenchmarkResult model**

Run: `php.bat artisan make:model BenchmarkResult -mf --no-interaction`

**Step 6: Write BenchmarkResult migration**

```php
Schema::create('benchmark_results', function (Blueprint $table) {
    $table->id();
    $table->foreignId('benchmark_run_id')->constrained()->cascadeOnDelete();
    $table->string('ai_provider');
    $table->string('ai_model');
    $table->string('status')->default('pending');
    $table->unsignedInteger('prompt_tokens')->default(0);
    $table->unsignedInteger('completion_tokens')->default(0);
    $table->decimal('total_cost', 10, 6)->nullable();
    $table->unsignedInteger('duration_ms')->nullable();
    $table->json('raw_output')->nullable();
    $table->json('generated_blocks')->nullable();
    $table->decimal('quality_score', 3, 1)->nullable();
    $table->json('quality_details')->nullable();
    $table->text('error_message')->nullable();
    $table->timestamps();
});
```

**Step 7: Write BenchmarkResult model**

```php
<?php

namespace App\Models;

use App\Enums\BenchmarkResultStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BenchmarkResult extends Model
{
    /** @use HasFactory<\Database\Factories\BenchmarkResultFactory> */
    use HasFactory;

    protected $fillable = [
        'benchmark_run_id',
        'ai_provider',
        'ai_model',
        'status',
        'prompt_tokens',
        'completion_tokens',
        'total_cost',
        'duration_ms',
        'raw_output',
        'generated_blocks',
        'quality_score',
        'quality_details',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'status' => BenchmarkResultStatus::class,
            'prompt_tokens' => 'integer',
            'completion_tokens' => 'integer',
            'total_cost' => 'decimal:6',
            'duration_ms' => 'integer',
            'raw_output' => 'array',
            'generated_blocks' => 'array',
            'quality_score' => 'decimal:1',
            'quality_details' => 'array',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(BenchmarkRun::class, 'benchmark_run_id');
    }

    public function modelLabel(): string
    {
        return config("ai.providers.{$this->ai_provider}.models.{$this->ai_model}.label", $this->ai_model);
    }

    public function providerLabel(): string
    {
        return config("ai.providers.{$this->ai_provider}.label", $this->ai_provider);
    }
}
```

**Step 8: Write BenchmarkResult factory**

```php
<?php

namespace Database\Factories;

use App\Enums\BenchmarkResultStatus;
use App\Models\BenchmarkRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\BenchmarkResult> */
class BenchmarkResultFactory extends Factory
{
    public function definition(): array
    {
        return [
            'benchmark_run_id' => BenchmarkRun::factory(),
            'ai_provider' => 'deepseek',
            'ai_model' => 'deepseek-chat',
            'status' => BenchmarkResultStatus::Pending,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => BenchmarkResultStatus::Completed,
            'prompt_tokens' => fake()->numberBetween(500, 5000),
            'completion_tokens' => fake()->numberBetween(200, 2000),
            'total_cost' => fake()->randomFloat(6, 0.0001, 0.05),
            'duration_ms' => fake()->numberBetween(1000, 30000),
            'quality_score' => fake()->randomFloat(1, 0, 5),
            'quality_details' => [
                'has_valid_json' => true,
                'has_abcd_structure' => true,
                'formality_consistent' => true,
                'belief_referenced' => true,
                'block_count_correct' => true,
                'score' => 5,
            ],
            'generated_blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Test A'],
                ['block_type' => 'B', 'label' => 'Wahrnehmungsbruecke', 'content' => 'Test B'],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'Test C'],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'Test D'],
            ],
        ]);
    }
}
```

**Step 9: Run migrations**

Run: `php.bat artisan migrate --no-interaction`

**Step 10: Commit**

```bash
git add app/Models/BenchmarkRun.php app/Models/BenchmarkResult.php database/migrations/*benchmark_run* database/migrations/*benchmark_result* database/factories/BenchmarkRunFactory.php database/factories/BenchmarkResultFactory.php
git commit -m "feat: add BenchmarkRun and BenchmarkResult models with migrations and factories"
```

---

### Task 4: Create `BenchmarkQualityChecker` service

**Files:**
- Create: `app/Services/BenchmarkQualityChecker.php`
- Create: `tests/Unit/Services/BenchmarkQualityCheckerTest.php`

**Step 1: Write the failing test**

Run: `php.bat artisan make:test Services/BenchmarkQualityCheckerTest --unit --pest --no-interaction`

```php
<?php

use App\Enums\Formality;
use App\Services\BenchmarkQualityChecker;

it('scores perfect output with 5 points', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Herr Müller, Sie kennen das sicher...'],
        ['block_type' => 'B', 'label' => 'Wahrnehmungsbrücke', 'content' => 'Und wenn Sie dann merken...'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'Viele Kunden sagen, Versicherungsvertreter wechseln ständig...'],
        ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'Kennen Sie das auch so?'],
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Und gerade Sie als Geschäftsführer...'],
        ['block_type' => 'B', 'label' => 'Wahrnehmungsbrücke', 'content' => 'Wenn Sie sich dann überlegen...'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'Oft hört man, im Schadensfall wird nicht gezahlt...'],
        ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'Stimmt das auch für Sie?'],
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Und wenn Sie ehrlich sind...'],
        ['block_type' => 'B', 'label' => 'Wahrnehmungsbrücke', 'content' => 'Dann wissen Sie bestimmt...'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'Das Kleingedruckte macht vielen Sorgen...'],
        ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'Geht Ihnen das auch so?'],
    ];

    $beliefs = [
        'Versicherungsvertreter wechseln ständig, man hat nie einen festen Ansprechpartner',
        'Man zahlt jahrelang ein und im Schadensfall wird nicht gezahlt',
        'Das Kleingedruckte ist immer zu meinem Nachteil',
    ];

    $result = $checker->evaluate($blocks, Formality::Sie, $beliefs, 3);

    expect($result['score'])->toBe(5)
        ->and($result['has_valid_json'])->toBeTrue()
        ->and($result['has_abcd_structure'])->toBeTrue()
        ->and($result['formality_consistent'])->toBeTrue()
        ->and($result['belief_referenced'])->toBeTrue()
        ->and($result['block_count_correct'])->toBeTrue();
});

it('detects missing block types', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Test A'],
        ['block_type' => 'B', 'label' => 'Brücke', 'content' => 'Test B'],
        // Missing C and D
    ];

    $result = $checker->evaluate($blocks, Formality::Sie, ['Some belief'], 3);

    expect($result['has_abcd_structure'])->toBeFalse();
});

it('detects formality inconsistency for Sie', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Du kennst das sicher...'],
        ['block_type' => 'B', 'label' => 'Brücke', 'content' => 'Und wenn du dann merkst...'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'Viele sagen dein Problem...'],
        ['block_type' => 'D', 'label' => 'Tag', 'content' => 'Kennst du das?'],
    ];

    $result = $checker->evaluate($blocks, Formality::Sie, ['belief'], 1);

    expect($result['formality_consistent'])->toBeFalse();
});

it('detects missing belief reference in C blocks', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Herr Müller, Sie kennen das...'],
        ['block_type' => 'B', 'label' => 'Brücke', 'content' => 'Und wenn Sie dann...'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'Das Wetter ist heute schön.'],
        ['block_type' => 'D', 'label' => 'Tag', 'content' => 'Kennen Sie das?'],
    ];

    $beliefs = ['Versicherungsvertreter wechseln ständig und man hat nie einen Ansprechpartner'];

    $result = $checker->evaluate($blocks, Formality::Sie, $beliefs, 1);

    expect($result['belief_referenced'])->toBeFalse();
});

it('detects wrong block count', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Test'],
        ['block_type' => 'B', 'label' => 'Brücke', 'content' => 'Test'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'Belief text here'],
        ['block_type' => 'D', 'label' => 'Tag', 'content' => 'Test'],
    ];

    // Expected 3 examples (12 blocks), got 1 example (4 blocks)
    $result = $checker->evaluate($blocks, Formality::Sie, ['Belief'], 3);

    expect($result['block_count_correct'])->toBeFalse();
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="BenchmarkQualityCheckerTest"`
Expected: FAIL — class does not exist.

**Step 3: Implement `BenchmarkQualityChecker`**

```php
<?php

namespace App\Services;

use App\Enums\Formality;

class BenchmarkQualityChecker
{
    /** @var array<string> */
    private array $stopWords = ['der', 'die', 'das', 'ein', 'eine', 'und', 'oder', 'ist', 'sind', 'hat', 'haben', 'wird', 'werden', 'zu', 'von', 'mit', 'auf', 'in', 'an', 'für', 'nicht', 'sich', 'es', 'dass', 'auch', 'man', 'noch', 'wie', 'nur', 'aber', 'so', 'bei', 'nach', 'aus', 'wenn', 'dann', 'schon', 'sehr', 'viele', 'immer'];

    /**
     * @param  array<int, array{block_type: string, label: string, content: string}>  $blocks
     * @param  array<string>  $beliefs
     * @return array{has_valid_json: bool, has_abcd_structure: bool, formality_consistent: bool, belief_referenced: bool, block_count_correct: bool, score: int}
     */
    public function evaluate(array $blocks, Formality $formality, array $beliefs, int $expectedExamples): array
    {
        $hasValidJson = $this->checkValidJson($blocks);
        $hasAbcdStructure = $this->checkAbcdStructure($blocks);
        $formalityConsistent = $this->checkFormality($blocks, $formality);
        $beliefReferenced = $this->checkBeliefReference($blocks, $beliefs);
        $blockCountCorrect = $this->checkBlockCount($blocks, $expectedExamples);

        $checks = [$hasValidJson, $hasAbcdStructure, $formalityConsistent, $beliefReferenced, $blockCountCorrect];

        return [
            'has_valid_json' => $hasValidJson,
            'has_abcd_structure' => $hasAbcdStructure,
            'formality_consistent' => $formalityConsistent,
            'belief_referenced' => $beliefReferenced,
            'block_count_correct' => $blockCountCorrect,
            'score' => count(array_filter($checks)),
        ];
    }

    /** @param array<int, array{block_type: string, label: string, content: string}> $blocks */
    private function checkValidJson(array $blocks): bool
    {
        if (empty($blocks)) {
            return false;
        }

        foreach ($blocks as $block) {
            if (! isset($block['block_type'], $block['content'])) {
                return false;
            }
        }

        return true;
    }

    /** @param array<int, array{block_type: string, label: string, content: string}> $blocks */
    private function checkAbcdStructure(array $blocks): bool
    {
        if (count($blocks) < 4) {
            return false;
        }

        // Check that blocks come in A, B, C, D groups
        $types = array_column($blocks, 'block_type');
        $chunks = array_chunk($types, 4);

        foreach ($chunks as $chunk) {
            if ($chunk !== ['A', 'B', 'C', 'D']) {
                return false;
            }
        }

        return true;
    }

    /** @param array<int, array{block_type: string, label: string, content: string}> $blocks */
    private function checkFormality(array $blocks, Formality $formality): bool
    {
        $text = implode(' ', array_column($blocks, 'content'));
        $lower = mb_strtolower($text);

        if ($formality === Formality::Sie) {
            // Should NOT contain informal Du/dein/dir/dich as standalone words
            return ! preg_match('/\b(du|dein|deiner|deinem|deinen|dir|dich)\b/ui', $text);
        }

        // Du formality: should NOT contain formal Sie/Ihnen/Ihr in address context
        // Simple heuristic: look for "Sie" at word boundaries (capital S)
        return ! preg_match('/\b(Sie|Ihnen|Ihrem|Ihres|Ihrer)\b/u', $text);
    }

    /**
     * @param  array<int, array{block_type: string, label: string, content: string}>  $blocks
     * @param  array<string>  $beliefs
     */
    private function checkBeliefReference(array $blocks, array $beliefs): bool
    {
        $cBlocks = array_filter($blocks, fn (array $b) => $b['block_type'] === 'C');

        if (empty($cBlocks)) {
            return false;
        }

        $cText = mb_strtolower(implode(' ', array_column($cBlocks, 'content')));
        $cWords = $this->extractMeaningfulWords($cText);

        foreach ($beliefs as $belief) {
            $beliefWords = $this->extractMeaningfulWords(mb_strtolower($belief));

            $overlap = count(array_intersect($cWords, $beliefWords));
            if ($overlap >= 3) {
                return true;
            }
        }

        return false;
    }

    /** @param array<int, array{block_type: string, label: string, content: string}> $blocks */
    private function checkBlockCount(array $blocks, int $expectedExamples): bool
    {
        return count($blocks) === $expectedExamples * 4;
    }

    /** @return array<string> */
    private function extractMeaningfulWords(string $text): array
    {
        $words = preg_split('/[\s,.\-;:!?()]+/', $text, -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_diff($words ?: [], $this->stopWords));
    }
}
```

**Step 4: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter="BenchmarkQualityCheckerTest"`
Expected: PASS

**Step 5: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 6: Commit**

```bash
git add app/Services/BenchmarkQualityChecker.php tests/Unit/Services/BenchmarkQualityCheckerTest.php
git commit -m "feat: add BenchmarkQualityChecker service with tests"
```

---

### Task 5: Create `RunBenchmarkModel` queue job

**Files:**
- Create: `app/Jobs/RunBenchmarkModel.php`
- Create: `tests/Feature/Jobs/RunBenchmarkModelTest.php`

**Step 1: Write the failing test**

Run: `php.bat artisan make:test Jobs/RunBenchmarkModelTest --pest --no-interaction`

```php
<?php

use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Ai\Agents\StageAgent;
use App\Enums\BenchmarkResultStatus;
use App\Enums\BenchmarkRunStatus;
use App\Jobs\RunBenchmarkModel;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\TargetAudience;

beforeEach(function () {
    $this->industry = Industry::factory()->create();
    $this->product = Product::factory()->create(['industry_id' => $this->industry->id]);
    $this->audience = TargetAudience::factory()->create();
    $this->beliefs = Belief::factory()->count(2)->create();

    $this->scenario = BenchmarkScenario::factory()->create([
        'industry_id' => $this->industry->id,
        'product_id' => $this->product->id,
        'target_audience_id' => $this->audience->id,
    ]);
    $this->scenario->beliefs()->attach($this->beliefs->pluck('id'));

    $this->run = BenchmarkRun::factory()->create([
        'benchmark_scenario_id' => $this->scenario->id,
        'status' => BenchmarkRunStatus::Running,
    ]);

    $this->result = BenchmarkResult::factory()->create([
        'benchmark_run_id' => $this->run->id,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
        'status' => BenchmarkResultStatus::Pending,
    ]);
});

it('generates benchmark result and scores quality', function () {
    $mockUsage = new \stdClass;
    $mockUsage->promptTokens = 1500;
    $mockUsage->completionTokens = 800;

    $mockMeta = new \stdClass;
    $mockMeta->provider = 'deepseek';
    $mockMeta->model = 'deepseek-chat';

    $mockResponse = new \ArrayObject([
        'reasoning' => 'Test reasoning',
        'blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Sie kennen das...', 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmungsbrücke', 'content' => 'Wenn Sie dann...', 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'Test C text', 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'Kennen Sie das?', 'sort_order' => 3],
        ],
    ]);
    $mockResponse->usage = $mockUsage;
    $mockResponse->meta = $mockMeta;

    $mockAgent = Mockery::mock(StageAgent::class);
    $mockAgent->shouldReceive('prompt')->once()->andReturn($mockResponse);

    $orchestrator = Mockery::mock(ScriptOrchestratorAgent::class);
    $orchestrator->shouldReceive('resolveAgent')->once()->andReturn($mockAgent);
    app()->instance(ScriptOrchestratorAgent::class, $orchestrator);

    (new RunBenchmarkModel($this->result, $this->scenario))->handle($orchestrator);

    $this->result->refresh();
    expect($this->result->status)->toBe(BenchmarkResultStatus::Completed)
        ->and($this->result->prompt_tokens)->toBe(1500)
        ->and($this->result->completion_tokens)->toBe(800)
        ->and($this->result->duration_ms)->toBeGreaterThan(0)
        ->and($this->result->generated_blocks)->toBeArray()
        ->and($this->result->quality_score)->not->toBeNull()
        ->and($this->result->quality_details)->toBeArray();
});

it('marks result as error on exception and completes run', function () {
    $orchestrator = Mockery::mock(ScriptOrchestratorAgent::class);
    $orchestrator->shouldReceive('resolveAgent')->once()->andThrow(new RuntimeException('API error'));
    app()->instance(ScriptOrchestratorAgent::class, $orchestrator);

    (new RunBenchmarkModel($this->result, $this->scenario))->handle($orchestrator);

    $this->result->refresh();
    expect($this->result->status)->toBe(BenchmarkResultStatus::Error)
        ->and($this->result->error_message)->toContain('API error');

    $this->run->refresh();
    expect($this->run->status)->toBe(BenchmarkRunStatus::Completed);
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="RunBenchmarkModelTest"`
Expected: FAIL — class does not exist.

**Step 3: Create the job**

Run: `php.bat artisan make:job RunBenchmarkModel --no-interaction`

```php
<?php

namespace App\Jobs;

use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Enums\BenchmarkResultStatus;
use App\Enums\BenchmarkRunStatus;
use App\Enums\SpeechType;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkScenario;
use App\Models\Script;
use App\Services\AiProviderService;
use App\Services\BenchmarkQualityChecker;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class RunBenchmarkModel implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public BenchmarkResult $result,
        public BenchmarkScenario $scenario,
    ) {}

    public function handle(ScriptOrchestratorAgent $orchestrator): void
    {
        $this->result->update(['status' => BenchmarkResultStatus::Running]);
        $this->result->run->update(['status' => BenchmarkRunStatus::Running]);

        try {
            $script = $this->buildTemporaryScript();

            $agent = $orchestrator->resolveAgent(
                $script,
                1,
                $this->scenario->example_count,
                $this->scenario->example_size,
            );

            $start = microtime(true);

            $response = $agent->prompt(
                'Generiere die Bausteine fuer Stufe 1 basierend auf dem Kontext im System-Prompt.',
                provider: $this->result->ai_provider,
                model: $this->result->ai_model,
            );

            $durationMs = (int) ((microtime(true) - $start) * 1000);

            $usage = $response->usage;
            $meta = $response->meta;
            $provider = $meta->provider ?? $this->result->ai_provider;
            $model = $meta->model ?? $this->result->ai_model;

            $providerService = app(AiProviderService::class);
            $cost = $providerService->calculateCost($provider, $model, $usage->promptTokens, $usage->completionTokens);

            $blocks = collect($response['blocks'])->map(fn (array $b) => [
                'block_type' => $b['block_type'],
                'label' => $b['label'],
                'content' => $b['content'],
            ])->all();

            $checker = new BenchmarkQualityChecker;
            $qualityDetails = $checker->evaluate(
                $blocks,
                $this->scenario->formality,
                $this->scenario->beliefs->pluck('text')->all(),
                $this->scenario->example_count,
            );

            $this->result->update([
                'status' => BenchmarkResultStatus::Completed,
                'prompt_tokens' => $usage->promptTokens,
                'completion_tokens' => $usage->completionTokens,
                'total_cost' => $cost,
                'duration_ms' => $durationMs,
                'raw_output' => $response->toArray ?? null,
                'generated_blocks' => $blocks,
                'quality_score' => $qualityDetails['score'],
                'quality_details' => $qualityDetails,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Benchmark model failed', [
                'result_id' => $this->result->id,
                'provider' => $this->result->ai_provider,
                'model' => $this->result->ai_model,
                'error' => $e->getMessage(),
            ]);

            $this->result->update([
                'status' => BenchmarkResultStatus::Error,
                'error_message' => $e->getMessage(),
            ]);
        }

        $this->checkRunCompletion();
    }

    private function buildTemporaryScript(): Script
    {
        $script = new Script;
        $script->id = 0;
        $script->name = "Benchmark: {$this->scenario->name}";
        $script->speech_type = $this->scenario->speech_type;
        $script->formality = $this->scenario->formality;
        $script->customer_mood = $this->scenario->customer_mood;
        $script->industry_id = $this->scenario->industry_id;
        $script->product_id = $this->scenario->product_id;
        $script->target_audience_id = $this->scenario->target_audience_id;
        $script->ai_provider = $this->result->ai_provider;
        $script->ai_model = $this->result->ai_model;

        $script->setRelation('industry', $this->scenario->industry);
        $script->setRelation('product', $this->scenario->product);
        $script->setRelation('targetAudience', $this->scenario->targetAudience);
        $script->setRelation('beliefs', $this->scenario->beliefs);

        return $script;
    }

    private function checkRunCompletion(): void
    {
        $run = $this->result->run;
        $pendingOrRunning = $run->results()
            ->whereIn('status', [BenchmarkResultStatus::Pending, BenchmarkResultStatus::Running])
            ->exists();

        if (! $pendingOrRunning) {
            $allFailed = $run->results()
                ->whereIn('status', [BenchmarkResultStatus::Error, BenchmarkResultStatus::Failed])
                ->count() === $run->results()->count();

            $run->update([
                'status' => $allFailed ? BenchmarkRunStatus::Failed : BenchmarkRunStatus::Completed,
            ]);
        }
    }
}
```

**Step 4: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter="RunBenchmarkModelTest"`
Expected: PASS

**Step 5: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 6: Commit**

```bash
git add app/Jobs/RunBenchmarkModel.php tests/Feature/Jobs/RunBenchmarkModelTest.php
git commit -m "feat: add RunBenchmarkModel queue job with quality scoring"
```

---

### Task 6: Create `BenchmarkScenarioSeeder`

**Files:**
- Create: `database/seeders/BenchmarkScenarioSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php:23-29` — add seeder to call list

**Step 1: Create the seeder**

Run: `php.bat artisan make:seeder BenchmarkScenarioSeeder --no-interaction`

```php
<?php

namespace Database\Seeders;

use App\Enums\BeliefScope;
use App\Enums\CustomerMood;
use App\Enums\Formality;
use App\Enums\SpeechType;
use App\Models\Belief;
use App\Models\BenchmarkScenario;
use App\Models\Industry;
use App\Models\Product;
use App\Models\TargetAudience;
use Illuminate\Database\Seeder;

class BenchmarkScenarioSeeder extends Seeder
{
    public function run(): void
    {
        $scenarios = [
            [
                'name' => 'Versicherung — Skeptischer Geschäftsführer',
                'description' => 'Klassisches B2B-Szenario: Lebensversicherung verkaufen an skeptischen Geschäftsführer.',
                'industry' => 'Versicherung',
                'product' => 'Lebensversicherung',
                'audience' => 'Geschaeftsfuehrer',
                'formality' => Formality::Sie,
                'customer_mood' => CustomerMood::Skeptisch,
            ],
            [
                'name' => 'Immobilien — Neutraler Privatperson',
                'description' => 'Eigentumswohnung an eine neutrale Privatperson im mittleren Alter.',
                'industry' => 'Immobilien',
                'product' => 'Eigentumswohnung',
                'audience' => 'Privatperson',
                'formality' => Formality::Sie,
                'customer_mood' => CustomerMood::Neutral,
            ],
            [
                'name' => 'Automobil — Skeptischer Angestellter',
                'description' => 'Neuwagen-Verkauf an einen skeptischen Angestellten.',
                'industry' => 'Automobil',
                'product' => 'Neuwagen',
                'audience' => 'Angestellter',
                'formality' => Formality::Sie,
                'customer_mood' => CustomerMood::Skeptisch,
            ],
            [
                'name' => 'Energie — Interessierter Freiberufler',
                'description' => 'Solaranlage an einen interessierten Freiberufler.',
                'industry' => 'Energie',
                'product' => 'Solaranlage',
                'audience' => 'Freiberufler',
                'formality' => Formality::Sie,
                'customer_mood' => CustomerMood::Interessiert,
            ],
            [
                'name' => 'IT — Ablehnende Führungskraft',
                'description' => 'Cloud-Lösung an eine ablehnende Führungskraft.',
                'industry' => 'IT',
                'product' => 'Cloud-Loesung',
                'audience' => 'Fuehrungskraft',
                'formality' => Formality::Sie,
                'customer_mood' => CustomerMood::Ablehnend,
            ],
        ];

        foreach ($scenarios as $data) {
            $industry = Industry::where('name', $data['industry'])->whereNull('user_id')->first();
            $product = $industry ? Product::where('name', $data['product'])->where('industry_id', $industry->id)->whereNull('user_id')->first() : null;
            $audience = TargetAudience::where('name', $data['audience'])->whereNull('user_id')->first();

            if (! $industry) {
                continue;
            }

            $scenario = BenchmarkScenario::firstOrCreate(
                ['name' => $data['name'], 'is_seeded' => true],
                [
                    'description' => $data['description'],
                    'industry_id' => $industry->id,
                    'product_id' => $product?->id,
                    'target_audience_id' => $audience?->id,
                    'formality' => $data['formality'],
                    'customer_mood' => $data['customer_mood'],
                    'speech_type' => SpeechType::VerkaufsleitfadenPos,
                    'example_count' => 3,
                    'is_seeded' => true,
                ],
            );

            // Attach relevant beliefs
            $beliefIds = collect();

            // General beliefs (first 3)
            $beliefIds = $beliefIds->merge(
                Belief::where('scope', BeliefScope::General)->whereNull('user_id')->limit(3)->pluck('id')
            );

            // Industry beliefs (first 2)
            if ($industry) {
                $beliefIds = $beliefIds->merge(
                    Belief::where('scope', BeliefScope::Industry)->where('industry_id', $industry->id)->whereNull('user_id')->limit(2)->pluck('id')
                );
            }

            $scenario->beliefs()->syncWithoutDetaching($beliefIds->all());
        }
    }
}
```

**Step 2: Add to DatabaseSeeder**

In `database/seeders/DatabaseSeeder.php`, add `BenchmarkScenarioSeeder::class` to the call array (after `StageLibraryExampleSeeder::class`).

**Step 3: Run the seeder**

Run: `php.bat artisan db:seed --class=BenchmarkScenarioSeeder --no-interaction`

**Step 4: Commit**

```bash
git add database/seeders/BenchmarkScenarioSeeder.php database/seeders/DatabaseSeeder.php
git commit -m "feat: add BenchmarkScenarioSeeder with 5 predefined scenarios"
```

---

### Task 7: Create routes and `Benchmarks\Index` Livewire component

**Files:**
- Create: `routes/benchmarks.php`
- Modify: `routes/web.php:14` — add `require __DIR__.'/benchmarks.php';`
- Create: `app/Livewire/Benchmarks/Index.php`
- Create: `resources/views/livewire/benchmarks/index.blade.php`
- Modify: `resources/views/layouts/app/sidebar.blade.php:17-19` — add sidebar item
- Create: `tests/Feature/Livewire/Benchmarks/IndexTest.php`

**Step 1: Write the failing test**

Run: `php.bat artisan make:test Livewire/Benchmarks/IndexTest --pest --no-interaction`

```php
<?php

use App\Livewire\Benchmarks\Index;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('renders the benchmarks index page', function () {
    $this->get(route('benchmarks.index'))->assertOk();
});

it('displays benchmark scenarios', function () {
    $scenario = BenchmarkScenario::factory()->create(['name' => 'Test Scenario']);

    Livewire::test(Index::class)
        ->assertSee('Test Scenario');
});

it('displays recent benchmark runs', function () {
    $run = BenchmarkRun::factory()->create(['user_id' => $this->user->id]);

    Livewire::test(Index::class)
        ->assertSee($run->scenario->name);
});

it('can delete a non-seeded scenario', function () {
    $scenario = BenchmarkScenario::factory()->create(['is_seeded' => false]);

    Livewire::test(Index::class)
        ->call('deleteScenario', $scenario->id);

    expect(BenchmarkScenario::find($scenario->id))->toBeNull();
});

it('cannot delete a seeded scenario', function () {
    $scenario = BenchmarkScenario::factory()->create(['is_seeded' => true]);

    Livewire::test(Index::class)
        ->call('deleteScenario', $scenario->id);

    expect(BenchmarkScenario::find($scenario->id))->not->toBeNull();
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="Benchmarks\\\\IndexTest"`
Expected: FAIL — route and component don't exist.

**Step 3: Create the routes file**

Create `routes/benchmarks.php`:

```php
<?php

use App\Livewire\Benchmarks\Create;
use App\Livewire\Benchmarks\Index;
use App\Livewire\Benchmarks\Show;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('benchmarks', Index::class)->name('benchmarks.index');
    Route::livewire('benchmarks/create', Create::class)->name('benchmarks.create');
    Route::livewire('benchmarks/{benchmarkRun}', Show::class)->name('benchmarks.show');
});
```

**Step 4: Register routes in `web.php`**

Add after `require __DIR__.'/scripts.php';`:

```php
require __DIR__.'/benchmarks.php';
```

**Step 5: Create the Livewire component**

```php
<?php

namespace App\Livewire\Benchmarks;

use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Index extends Component
{
    #[Computed]
    public function scenarios(): Collection
    {
        return BenchmarkScenario::with(['industry', 'product', 'targetAudience'])
            ->orderByDesc('is_seeded')
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function recentRuns(): Collection
    {
        return BenchmarkRun::with(['scenario', 'results'])
            ->where('user_id', Auth::id())
            ->latest()
            ->limit(20)
            ->get();
    }

    public function deleteScenario(int $id): void
    {
        $scenario = BenchmarkScenario::findOrFail($id);

        if ($scenario->is_seeded) {
            return;
        }

        $scenario->delete();
        unset($this->scenarios);
    }

    public function render(): View
    {
        return view('livewire.benchmarks.index');
    }
}
```

**Step 6: Create the Blade view**

Use @livewire-development and @fluxui-development skills for the template.

Create `resources/views/livewire/benchmarks/index.blade.php`:

```blade
<div>
    {{-- Page Header --}}
    <div class="flex items-start justify-between gap-4">
        <div class="flex items-start gap-4">
            <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-zinc-900 dark:bg-zinc-100">
                <flux:icon.beaker class="size-6 text-white dark:text-zinc-900" />
            </div>
            <div class="min-w-0">
                <flux:heading size="xl">{{ __('AI Benchmarks') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Vergleichen Sie KI-Modelle anhand vordefinierter Verkaufsszenarien.') }}</flux:text>
            </div>
        </div>
        <flux:button variant="primary" :href="route('benchmarks.create')" wire:navigate icon="play">
            {{ __('Benchmark starten') }}
        </flux:button>
    </div>

    <flux:separator class="my-6" />

    {{-- Scenarios Section --}}
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <flux:heading size="lg">{{ __('Szenarien') }}</flux:heading>
            <flux:badge size="sm" color="zinc">{{ $this->scenarios->count() }}</flux:badge>
        </div>
        <flux:text class="mt-1">{{ __('Testszenarien fuer den Modell-Vergleich.') }}</flux:text>
    </div>

    @if($this->scenarios->isEmpty())
        <div class="rounded-xl border-2 border-dashed border-zinc-200 bg-white px-6 py-12 text-center dark:border-zinc-700 dark:bg-zinc-800/50">
            <flux:text>{{ __('Noch keine Szenarien vorhanden. Fuehren Sie den Seeder aus oder erstellen Sie ein neues Szenario.') }}</flux:text>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($this->scenarios as $scenario)
                <div wire:key="scenario-{{ $scenario->id }}" class="group relative rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
                    <div class="flex items-start justify-between gap-2">
                        <flux:heading size="sm" class="line-clamp-1">{{ $scenario->name }}</flux:heading>
                        @if($scenario->is_seeded)
                            <flux:badge size="sm" color="sky">{{ __('Seeded') }}</flux:badge>
                        @else
                            <flux:button size="xs" variant="ghost" icon="trash" wire:click="deleteScenario({{ $scenario->id }})" wire:confirm="{{ __('Szenario wirklich löschen?') }}" />
                        @endif
                    </div>
                    @if($scenario->description)
                        <flux:text class="mt-2 line-clamp-2 text-xs">{{ $scenario->description }}</flux:text>
                    @endif
                    <div class="mt-3 flex flex-wrap gap-1.5">
                        <flux:badge size="sm" color="zinc">{{ $scenario->industry->name }}</flux:badge>
                        @if($scenario->product)
                            <flux:badge size="sm" color="zinc">{{ $scenario->product->name }}</flux:badge>
                        @endif
                        <flux:badge size="sm" color="zinc">{{ $scenario->formality->label() }}</flux:badge>
                        <flux:badge size="sm" color="zinc">{{ $scenario->customer_mood->label() }}</flux:badge>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <flux:separator class="my-8" />

    {{-- Recent Runs Section --}}
    <div class="mb-6">
        <flux:heading size="lg">{{ __('Letzte Benchmark-Läufe') }}</flux:heading>
    </div>

    @if($this->recentRuns->isEmpty())
        <div class="rounded-xl border-2 border-dashed border-zinc-200 bg-white px-6 py-12 text-center dark:border-zinc-700 dark:bg-zinc-800/50">
            <flux:text>{{ __('Noch keine Benchmarks ausgefuehrt.') }}</flux:text>
        </div>
    @else
        <div class="space-y-3">
            @foreach($this->recentRuns as $run)
                <a href="{{ route('benchmarks.show', $run) }}" wire:navigate class="flex items-center justify-between rounded-lg border border-zinc-200 bg-white px-5 py-4 transition-colors hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800 dark:hover:bg-zinc-700/50">
                    <div class="flex items-center gap-4">
                        <flux:badge :color="$run->status->color()" size="sm">{{ $run->status->label() }}</flux:badge>
                        <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $run->scenario->name }}</span>
                        <span class="text-xs text-zinc-500">{{ $run->results->count() }} {{ __('Modelle') }}</span>
                    </div>
                    <flux:text class="text-xs">{{ $run->created_at->diffForHumans() }}</flux:text>
                </a>
            @endforeach
        </div>
    @endif
</div>
```

**Step 7: Add sidebar item**

In `resources/views/layouts/app/sidebar.blade.php`, after the "Meine Scripts" item (line 19):

```blade
<flux:sidebar.item icon="beaker" :href="route('benchmarks.index')" :current="request()->routeIs('benchmarks.*')" wire:navigate>
    {{ __('Benchmarks') }}
</flux:sidebar.item>
```

**Step 8: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter="Benchmarks\\\\IndexTest"`
Expected: PASS

**Step 9: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 10: Commit**

```bash
git add routes/benchmarks.php routes/web.php app/Livewire/Benchmarks/Index.php resources/views/livewire/benchmarks/index.blade.php resources/views/layouts/app/sidebar.blade.php tests/Feature/Livewire/Benchmarks/IndexTest.php
git commit -m "feat: add Benchmarks index page with scenarios list and run history"
```

---

### Task 8: Create `Benchmarks\Create` Livewire component

**Files:**
- Create: `app/Livewire/Benchmarks/Create.php`
- Create: `resources/views/livewire/benchmarks/create.blade.php`
- Create: `tests/Feature/Livewire/Benchmarks/CreateTest.php`

**Step 1: Write the failing test**

```php
<?php

use App\Enums\BenchmarkResultStatus;
use App\Enums\BenchmarkRunStatus;
use App\Jobs\RunBenchmarkModel;
use App\Livewire\Benchmarks\Create;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkScenario;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->scenario = BenchmarkScenario::factory()->create();
});

it('renders the create page', function () {
    $this->get(route('benchmarks.create'))->assertOk();
});

it('dispatches jobs for selected models and redirects', function () {
    Queue::fake();

    Livewire::test(Create::class)
        ->set('scenarioId', $this->scenario->id)
        ->set('selectedModels', ['deepseek:deepseek-chat', 'openai:gpt-4o'])
        ->call('startBenchmark')
        ->assertRedirect();

    expect(BenchmarkRun::count())->toBe(1);
    expect(BenchmarkResult::count())->toBe(2);

    $run = BenchmarkRun::first();
    expect($run->status)->toBe(BenchmarkRunStatus::Pending)
        ->and($run->user_id)->toBe($this->user->id)
        ->and($run->benchmark_scenario_id)->toBe($this->scenario->id);

    Queue::assertPushed(RunBenchmarkModel::class, 2);
});

it('requires scenario and at least one model', function () {
    Livewire::test(Create::class)
        ->set('scenarioId', null)
        ->set('selectedModels', [])
        ->call('startBenchmark')
        ->assertHasErrors(['scenarioId', 'selectedModels']);
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="Benchmarks\\\\CreateTest"`
Expected: FAIL

**Step 3: Create the component**

```php
<?php

namespace App\Livewire\Benchmarks;

use App\Enums\BenchmarkResultStatus;
use App\Enums\BenchmarkRunStatus;
use App\Jobs\RunBenchmarkModel;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use App\Services\AiProviderService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Create extends Component
{
    public ?int $scenarioId = null;

    /** @var array<int, string> Format: "provider:model" */
    public array $selectedModels = [];

    /** @return Collection<int, BenchmarkScenario> */
    #[Computed]
    public function scenarios(): Collection
    {
        return BenchmarkScenario::with(['industry'])->orderBy('name')->get();
    }

    /**
     * @return array<string, array{label: string, models: array<string, string>}>
     */
    #[Computed]
    public function availableProviders(): array
    {
        $service = app(AiProviderService::class);
        $providers = [];

        foreach ($service->getActiveProviders() as $setting) {
            $config = config("ai.providers.{$setting->provider_slug}");
            if (! $config) {
                continue;
            }

            $models = [];
            foreach ($config['models'] ?? [] as $modelSlug => $modelConfig) {
                $models["{$setting->provider_slug}:{$modelSlug}"] = $modelConfig['label'] ?? $modelSlug;
            }

            $providers[$setting->provider_slug] = [
                'label' => $config['label'] ?? $setting->provider_slug,
                'models' => $models,
            ];
        }

        return $providers;
    }

    public function toggleModel(string $key): void
    {
        if (in_array($key, $this->selectedModels)) {
            $this->selectedModels = array_values(array_filter(
                $this->selectedModels,
                fn (string $k) => $k !== $key,
            ));
        } else {
            $this->selectedModels[] = $key;
        }
    }

    public function startBenchmark(): void
    {
        $this->validate([
            'scenarioId' => ['required', 'integer', 'exists:benchmark_scenarios,id'],
            'selectedModels' => ['required', 'array', 'min:1'],
            'selectedModels.*' => ['string'],
        ]);

        $scenario = BenchmarkScenario::with(['beliefs', 'industry', 'product', 'targetAudience'])->findOrFail($this->scenarioId);

        $run = BenchmarkRun::create([
            'user_id' => Auth::id(),
            'benchmark_scenario_id' => $scenario->id,
            'status' => BenchmarkRunStatus::Pending,
        ]);

        foreach ($this->selectedModels as $modelKey) {
            [$provider, $model] = explode(':', $modelKey, 2);

            $result = BenchmarkResult::create([
                'benchmark_run_id' => $run->id,
                'ai_provider' => $provider,
                'ai_model' => $model,
                'status' => BenchmarkResultStatus::Pending,
            ]);

            RunBenchmarkModel::dispatch($result, $scenario);
        }

        $this->redirect(route('benchmarks.show', $run), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.benchmarks.create');
    }
}
```

**Step 4: Create the Blade view**

Create `resources/views/livewire/benchmarks/create.blade.php`:

```blade
<div>
    {{-- Breadcrumbs --}}
    <flux:breadcrumbs class="mb-6">
        <flux:breadcrumbs.item :href="route('benchmarks.index')" wire:navigate>{{ __('Benchmarks') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ __('Neuer Benchmark') }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    <flux:heading size="xl">{{ __('Benchmark konfigurieren') }}</flux:heading>
    <flux:text class="mt-1 mb-8">{{ __('Wählen Sie ein Szenario und die Modelle, die verglichen werden sollen.') }}</flux:text>

    <div class="max-w-3xl space-y-8">
        {{-- Scenario Selection --}}
        <div>
            <flux:select wire:model="scenarioId" label="{{ __('Szenario') }}" placeholder="{{ __('Szenario auswählen...') }}">
                @foreach($this->scenarios as $scenario)
                    <flux:select.option :value="$scenario->id">
                        {{ $scenario->name }} ({{ $scenario->industry->name }})
                    </flux:select.option>
                @endforeach
            </flux:select>
            @error('scenarioId') <flux:text class="mt-1 text-sm text-red-500">{{ $message }}</flux:text> @enderror
        </div>

        {{-- Model Selection --}}
        <div>
            <flux:heading size="sm" class="mb-3">{{ __('Modelle auswählen') }}</flux:heading>
            @error('selectedModels') <flux:text class="mb-3 text-sm text-red-500">{{ $message }}</flux:text> @enderror

            <div class="space-y-4">
                @foreach($this->availableProviders as $providerSlug => $provider)
                    <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-800">
                        <flux:heading size="sm" class="mb-3">{{ $provider['label'] }}</flux:heading>
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach($provider['models'] as $key => $label)
                                <label class="flex cursor-pointer items-center gap-3 rounded-lg border px-4 py-3 transition-colors {{ in_array($key, $selectedModels) ? 'border-zinc-900 bg-zinc-50 dark:border-zinc-400 dark:bg-zinc-700/50' : 'border-zinc-200 hover:border-zinc-300 dark:border-zinc-700 dark:hover:border-zinc-600' }}">
                                    <flux:checkbox wire:click="toggleModel('{{ $key }}')" :checked="in_array($key, $selectedModels)" />
                                    <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Start Button --}}
        <div class="flex items-center gap-4">
            <flux:button variant="primary" wire:click="startBenchmark" icon="play">
                {{ __('Benchmark starten') }} ({{ count($selectedModels) }} {{ __('Modelle') }})
            </flux:button>
            <flux:button variant="ghost" :href="route('benchmarks.index')" wire:navigate>
                {{ __('Abbrechen') }}
            </flux:button>
        </div>
    </div>
</div>
```

**Step 5: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter="Benchmarks\\\\CreateTest"`
Expected: PASS

**Step 6: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 7: Commit**

```bash
git add app/Livewire/Benchmarks/Create.php resources/views/livewire/benchmarks/create.blade.php tests/Feature/Livewire/Benchmarks/CreateTest.php
git commit -m "feat: add Benchmarks create page with scenario and model selection"
```

---

### Task 9: Create `Benchmarks\Show` Livewire component

**Files:**
- Create: `app/Livewire/Benchmarks/Show.php`
- Create: `resources/views/livewire/benchmarks/show.blade.php`
- Create: `tests/Feature/Livewire/Benchmarks/ShowTest.php`

**Step 1: Write the failing test**

```php
<?php

use App\Enums\BenchmarkResultStatus;
use App\Enums\BenchmarkRunStatus;
use App\Livewire\Benchmarks\Show;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('renders the show page for own run', function () {
    $run = BenchmarkRun::factory()->create(['user_id' => $this->user->id]);

    $this->get(route('benchmarks.show', $run))->assertOk();
});

it('denies access to other users run', function () {
    $run = BenchmarkRun::factory()->create();

    $this->get(route('benchmarks.show', $run))->assertForbidden();
});

it('displays completed results with metrics', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
    $result = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
        'prompt_tokens' => 1500,
        'completion_tokens' => 800,
        'duration_ms' => 5000,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSee('DeepSeek Chat')
        ->assertSee('1.500')
        ->assertSee('800');
});

it('polls while run is in progress', function () {
    $run = BenchmarkRun::factory()->create([
        'user_id' => $this->user->id,
        'status' => BenchmarkRunStatus::Running,
    ]);
    BenchmarkResult::factory()->create([
        'benchmark_run_id' => $run->id,
        'status' => BenchmarkResultStatus::Running,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSee('Läuft');
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="Benchmarks\\\\ShowTest"`
Expected: FAIL

**Step 3: Create the component**

```php
<?php

namespace App\Livewire\Benchmarks;

use App\Models\BenchmarkRun;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Show extends Component
{
    public BenchmarkRun $benchmarkRun;

    public function mount(BenchmarkRun $benchmarkRun): void
    {
        abort_unless($benchmarkRun->user_id === Auth::id(), 403);
        $this->benchmarkRun = $benchmarkRun->load(['scenario.industry', 'scenario.product', 'results']);
    }

    #[Computed]
    public function results(): Collection
    {
        return $this->benchmarkRun->results()->orderBy('ai_provider')->orderBy('ai_model')->get();
    }

    public function render(): View
    {
        return view('livewire.benchmarks.show');
    }
}
```

**Step 4: Create the Blade view**

Create `resources/views/livewire/benchmarks/show.blade.php`:

```blade
@php
    $isRunning = !$benchmarkRun->isFinished();
@endphp

<div @if($isRunning) wire:poll.2s @endif>
    {{-- Breadcrumbs --}}
    <flux:breadcrumbs class="mb-6">
        <flux:breadcrumbs.item :href="route('benchmarks.index')" wire:navigate>{{ __('Benchmarks') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ $benchmarkRun->scenario->name }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    {{-- Header --}}
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-3">
                <flux:heading size="xl" class="truncate">{{ $benchmarkRun->scenario->name }}</flux:heading>
                <flux:badge :color="$benchmarkRun->status->color()" size="sm" class="shrink-0">
                    {{ $benchmarkRun->status->label() }}
                </flux:badge>
            </div>
            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                <flux:text>{{ $benchmarkRun->scenario->industry->name }}</flux:text>
                @if($benchmarkRun->scenario->product)
                    <flux:text>{{ $benchmarkRun->scenario->product->name }}</flux:text>
                @endif
                <flux:text>{{ $benchmarkRun->created_at->format('d.m.Y H:i') }}</flux:text>
            </div>
        </div>
    </div>

    <flux:separator class="my-6" />

    {{-- Results Grid --}}
    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @foreach($this->results as $result)
            <div wire:key="result-{{ $result->id }}" class="flex flex-col rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
                {{-- Card Header --}}
                <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-4 dark:border-zinc-700">
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $result->modelLabel() }}</div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $result->providerLabel() }}</div>
                    </div>
                    <flux:badge :color="$result->status->color()" size="sm">
                        {{ $result->status->label() }}
                    </flux:badge>
                </div>

                @if($result->status->value === 'completed')
                    {{-- Metrics --}}
                    <div class="grid grid-cols-3 gap-px border-b border-zinc-100 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800/50">
                        <div class="bg-white px-3 py-3 text-center dark:bg-zinc-800">
                            <div class="text-xs text-zinc-500">{{ __('Tokens') }}</div>
                            <div class="mt-0.5 text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ number_format($result->prompt_tokens + $result->completion_tokens, 0, ',', '.') }}</div>
                        </div>
                        <div class="bg-white px-3 py-3 text-center dark:bg-zinc-800">
                            <div class="text-xs text-zinc-500">{{ __('Kosten') }}</div>
                            <div class="mt-0.5 text-sm font-semibold text-zinc-900 dark:text-zinc-100">${{ number_format($result->total_cost, 4, ',', '.') }}</div>
                        </div>
                        <div class="bg-white px-3 py-3 text-center dark:bg-zinc-800">
                            <div class="text-xs text-zinc-500">{{ __('Dauer') }}</div>
                            <div class="mt-0.5 text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ number_format($result->duration_ms / 1000, 1, ',', '.') }}s</div>
                        </div>
                    </div>

                    {{-- Quality Score --}}
                    @if($result->quality_details)
                        <div class="border-b border-zinc-100 px-5 py-3 dark:border-zinc-700">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-medium text-zinc-500">{{ __('Qualität') }}</span>
                                <span @class([
                                    'text-sm font-bold',
                                    'text-green-600' => $result->quality_score >= 4,
                                    'text-amber-600' => $result->quality_score >= 2 && $result->quality_score < 4,
                                    'text-red-600' => $result->quality_score < 2,
                                ])>{{ $result->quality_score }}/5</span>
                            </div>
                            <div class="mt-2 space-y-1">
                                @foreach([
                                    'has_valid_json' => 'JSON valide',
                                    'has_abcd_structure' => 'A+B+C+D Struktur',
                                    'formality_consistent' => 'Anrede konsistent',
                                    'belief_referenced' => 'Belief referenziert',
                                    'block_count_correct' => 'Block-Anzahl korrekt',
                                ] as $key => $label)
                                    <div class="flex items-center gap-2 text-xs">
                                        @if($result->quality_details[$key] ?? false)
                                            <flux:icon.check class="size-3.5 text-green-500" />
                                        @else
                                            <flux:icon.x-mark class="size-3.5 text-red-500" />
                                        @endif
                                        <span class="text-zinc-600 dark:text-zinc-400">{{ $label }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Generated Blocks --}}
                    @if($result->generated_blocks)
                        <div class="flex-1 space-y-2 px-5 py-4">
                            @foreach($result->generated_blocks as $block)
                                <div class="flex items-start gap-2">
                                    <span @class([
                                        'mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-md text-[10px] font-bold',
                                        'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300' => $block['block_type'] === 'A',
                                        'bg-teal-100 text-teal-700 dark:bg-teal-900/40 dark:text-teal-300' => $block['block_type'] === 'B',
                                        'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300' => $block['block_type'] === 'C',
                                        'bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-300' => $block['block_type'] === 'D',
                                    ])>{{ $block['block_type'] }}</span>
                                    <flux:text class="text-xs leading-relaxed">{{ $block['content'] }}</flux:text>
                                </div>
                            @endforeach
                        </div>
                    @endif

                @elseif($result->status->value === 'running')
                    <div class="flex flex-1 items-center justify-center py-12">
                        <div class="text-center">
                            <flux:icon.arrow-path class="mx-auto size-6 animate-spin text-amber-500" />
                            <flux:text class="mt-2 text-sm">{{ __('Wird generiert...') }}</flux:text>
                        </div>
                    </div>

                @elseif($result->status->value === 'error')
                    <div class="flex flex-1 items-center justify-center px-5 py-12">
                        <div class="text-center">
                            <flux:icon.exclamation-triangle class="mx-auto size-6 text-red-500" />
                            <flux:text class="mt-2 text-sm text-red-600">{{ $result->error_message }}</flux:text>
                        </div>
                    </div>

                @else
                    <div class="flex flex-1 items-center justify-center py-12">
                        <flux:text class="text-sm text-zinc-400">{{ __('Ausstehend...') }}</flux:text>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>
```

**Step 5: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter="Benchmarks\\\\ShowTest"`
Expected: PASS

**Step 6: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 7: Commit**

```bash
git add app/Livewire/Benchmarks/Show.php resources/views/livewire/benchmarks/show.blade.php tests/Feature/Livewire/Benchmarks/ShowTest.php
git commit -m "feat: add Benchmarks show page with result cards, metrics, and quality scores"
```

---

### Task 10: Final verification

**Files:** None

**Step 1: Run full test suite**

Run: `php.bat artisan test --compact`
Expected: All tests pass.

**Step 2: Run Pint on all files**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 3: Verify routes**

Run: `php.bat artisan route:list --path=benchmark`
Expected: Lists benchmarks.index, benchmarks.create, benchmarks.show

**Step 4: Final commit if needed**

```bash
git add -A
git commit -m "style: apply Pint formatting"
```
