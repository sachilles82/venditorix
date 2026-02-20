# AI Pricing, Models & Token Tracking — Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Update AI model prices/configs, add generation logging for all AI calls, and display cost info on the script index page.

**Architecture:** Config-only changes for pricing. New `GenerationLog` model + `GenerationType` enum for audit trail. `Show.php` regeneration methods get usage extraction. `Index.php` gets eager-loaded stage aggregation.

**Tech Stack:** Laravel 12, Livewire 4, Flux UI Pro, Pest 4

---

### Task 1: Update `config/ai.php` — Fix prices and add new models

**Files:**
- Modify: `config/ai.php`

**Step 1: Update config file**

Replace the entire `providers` array content with corrected prices and new models:

**OpenAI** — fix `gpt-4o` price (already correct at $2.50/$10.00), remove `gpt-4o-mini`, add new models, change default to `gpt-4.1`:

```php
'openai' => [
    'driver' => 'openai',
    'key' => env('OPENAI_API_KEY'),
    'label' => 'OpenAI',
    'default_model' => env('OPENAI_MODEL', 'gpt-4.1'),
    'models' => [
        'gpt-5.2' => [
            'label' => 'GPT-5.2',
            'default_input_price_per_1m' => 1.75,
            'default_output_price_per_1m' => 14.00,
        ],
        'gpt-5.1' => [
            'label' => 'GPT-5.1',
            'default_input_price_per_1m' => 1.25,
            'default_output_price_per_1m' => 10.00,
        ],
        'gpt-5' => [
            'label' => 'GPT-5',
            'default_input_price_per_1m' => 1.25,
            'default_output_price_per_1m' => 10.00,
        ],
        'gpt-4.1' => [
            'label' => 'GPT-4.1',
            'default_input_price_per_1m' => 2.00,
            'default_output_price_per_1m' => 8.00,
        ],
        'gpt-4o' => [
            'label' => 'GPT-4o',
            'default_input_price_per_1m' => 2.50,
            'default_output_price_per_1m' => 10.00,
        ],
    ],
],
```

**Anthropic** — fix `claude-opus-4` price ($15/$75 → $5/$25), add new models, change default to `claude-sonnet-4-6`:

```php
'anthropic' => [
    'driver' => 'anthropic',
    'key' => env('ANTHROPIC_API_KEY'),
    'label' => 'Anthropic',
    'default_model' => env('ANTHROPIC_MODEL', 'claude-sonnet-4-6'),
    'models' => [
        'claude-opus-4-6' => [
            'label' => 'Claude Opus 4.6',
            'default_input_price_per_1m' => 5.00,
            'default_output_price_per_1m' => 25.00,
        ],
        'claude-sonnet-4-6' => [
            'label' => 'Claude Sonnet 4.6',
            'default_input_price_per_1m' => 3.00,
            'default_output_price_per_1m' => 15.00,
        ],
        'claude-opus-4-5-20251101' => [
            'label' => 'Claude Opus 4.5',
            'default_input_price_per_1m' => 5.00,
            'default_output_price_per_1m' => 25.00,
        ],
        'claude-sonnet-4-5-20250929' => [
            'label' => 'Claude Sonnet 4.5',
            'default_input_price_per_1m' => 3.00,
            'default_output_price_per_1m' => 15.00,
        ],
        'claude-sonnet-4-20250514' => [
            'label' => 'Claude Sonnet 4',
            'default_input_price_per_1m' => 3.00,
            'default_output_price_per_1m' => 15.00,
        ],
        'claude-3-5-sonnet-20241022' => [
            'label' => 'Claude 3.5 Sonnet',
            'default_input_price_per_1m' => 3.00,
            'default_output_price_per_1m' => 15.00,
        ],
        'claude-haiku-4-5-20251001' => [
            'label' => 'Claude Haiku 4.5',
            'default_input_price_per_1m' => 0.80,
            'default_output_price_per_1m' => 4.00,
        ],
    ],
],
```

**DeepSeek** — fix prices ($0.14/$0.28 → $0.28/$0.42):

```php
'deepseek-chat' => [
    'label' => 'DeepSeek Chat',
    'default_input_price_per_1m' => 0.28,
    'default_output_price_per_1m' => 0.42,
],
```

**Mistral** — fix large price ($2.00/$6.00 → $0.50/$1.50), replace small with medium:

```php
'mistral' => [
    'driver' => 'mistral',
    'key' => env('MISTRAL_API_KEY'),
    'label' => 'Mistral',
    'default_model' => env('MISTRAL_MODEL', 'mistral-large-latest'),
    'models' => [
        'mistral-large-latest' => [
            'label' => 'Mistral Large 3',
            'default_input_price_per_1m' => 0.50,
            'default_output_price_per_1m' => 1.50,
        ],
        'mistral-medium-3-1-25-08' => [
            'label' => 'Mistral Medium 3.1',
            'default_input_price_per_1m' => 0.40,
            'default_output_price_per_1m' => 2.00,
        ],
    ],
],
```

**Step 2: Verify config loads**

Run: `php.bat artisan tinker --execute="dd(array_keys(config('ai.providers.openai.models')));"`
Expected: Lists gpt-5.2, gpt-5.1, gpt-5, gpt-4.1, gpt-4o

**Step 3: Commit**

```bash
git add config/ai.php
git commit -m "fix: update AI model prices and add new models"
```

---

### Task 2: Create `GenerationType` enum

**Files:**
- Create: `app/Enums/GenerationType.php`

**Step 1: Create the enum**

```php
<?php

namespace App\Enums;

enum GenerationType: string
{
    case Initial = 'initial';
    case StageRegen = 'stage_regen';
    case ExampleRegen = 'example_regen';
    case BlockRegen = 'block_regen';

    public function label(): string
    {
        return match ($this) {
            self::Initial => 'Erstgenerierung',
            self::StageRegen => 'Stufen-Regenerierung',
            self::ExampleRegen => 'Beispiel-Regenerierung',
            self::BlockRegen => 'Baustein-Regenerierung',
        };
    }
}
```

**Step 2: Commit**

```bash
git add app/Enums/GenerationType.php
git commit -m "feat: add GenerationType enum"
```

---

### Task 3: Create `GenerationLog` model, migration, and factory

**Files:**
- Create: `app/Models/GenerationLog.php` (via artisan)
- Create: `database/migrations/..._create_generation_logs_table.php` (via artisan)
- Create: `database/factories/GenerationLogFactory.php` (via artisan)
- Modify: `app/Models/ScriptStage.php:49-52` — add `generationLogs()` relationship

**Step 1: Create model with migration and factory**

Run: `php.bat artisan make:model GenerationLog -mf --no-interaction`

**Step 2: Write the migration**

```php
Schema::create('generation_logs', function (Blueprint $table) {
    $table->id();
    $table->foreignId('script_stage_id')->constrained()->cascadeOnDelete();
    $table->string('generation_type');
    $table->string('ai_provider');
    $table->string('ai_model');
    $table->unsignedInteger('prompt_tokens')->default(0);
    $table->unsignedInteger('completion_tokens')->default(0);
    $table->decimal('total_cost', 10, 6)->nullable();
    $table->unsignedInteger('duration_ms')->nullable();
    $table->timestamps();
});
```

**Step 3: Write the model**

```php
<?php

namespace App\Models;

use App\Enums\GenerationType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GenerationLog extends Model
{
    /** @use HasFactory<\Database\Factories\GenerationLogFactory> */
    use HasFactory;

    protected $fillable = [
        'script_stage_id',
        'generation_type',
        'ai_provider',
        'ai_model',
        'prompt_tokens',
        'completion_tokens',
        'total_cost',
        'duration_ms',
    ];

    protected function casts(): array
    {
        return [
            'generation_type' => GenerationType::class,
            'prompt_tokens' => 'integer',
            'completion_tokens' => 'integer',
            'total_cost' => 'decimal:6',
            'duration_ms' => 'integer',
        ];
    }

    public function scriptStage(): BelongsTo
    {
        return $this->belongsTo(ScriptStage::class);
    }
}
```

**Step 4: Write the factory**

```php
<?php

namespace Database\Factories;

use App\Enums\GenerationType;
use App\Models\ScriptStage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\GenerationLog> */
class GenerationLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'script_stage_id' => ScriptStage::factory(),
            'generation_type' => GenerationType::Initial,
            'ai_provider' => 'deepseek',
            'ai_model' => 'deepseek-chat',
            'prompt_tokens' => fake()->numberBetween(500, 5000),
            'completion_tokens' => fake()->numberBetween(200, 2000),
            'total_cost' => fake()->randomFloat(6, 0.0001, 0.05),
            'duration_ms' => fake()->numberBetween(1000, 30000),
        ];
    }
}
```

**Step 5: Add `generationLogs()` relationship to `ScriptStage`**

In `app/Models/ScriptStage.php`, add after `blocks()`:

```php
public function generationLogs(): HasMany
{
    return $this->hasMany(GenerationLog::class);
}
```

Add `use App\Models\GenerationLog;` is NOT needed (Laravel resolves it from the class name).

**Step 6: Run migration**

Run: `php.bat artisan migrate --no-interaction`
Expected: `generation_logs` table created.

**Step 7: Commit**

```bash
git add app/Models/GenerationLog.php database/migrations/*_create_generation_logs_table.php database/factories/GenerationLogFactory.php app/Models/ScriptStage.php
git commit -m "feat: add GenerationLog model with migration and factory"
```

---

### Task 4: Write tests for GenerationLog creation in `GenerateScriptStage` job

**Files:**
- Create: `tests/Feature/Jobs/GenerateScriptStageLoggingTest.php`

**Step 1: Write the failing test**

```php
<?php

use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Enums\GenerationType;
use App\Enums\StageStatus;
use App\Models\GenerationLog;
use App\Models\Script;
use App\Models\ScriptStage;
use App\Jobs\GenerateScriptStage;

beforeEach(function () {
    $this->script = Script::factory()->create(['ai_provider' => 'deepseek', 'ai_model' => 'deepseek-chat']);
    $this->stage = ScriptStage::factory()->create([
        'script_id' => $this->script->id,
        'stage_number' => 1,
    ]);
});

it('creates a generation log entry on successful generation', function () {
    $mockUsage = new \stdClass;
    $mockUsage->promptTokens = 1500;
    $mockUsage->completionTokens = 800;

    $mockMeta = new \stdClass;
    $mockMeta->provider = 'deepseek';
    $mockMeta->model = 'deepseek-chat';

    $orchestrator = Mockery::mock(ScriptOrchestratorAgent::class);
    $orchestrator->shouldReceive('generate')
        ->once()
        ->andReturn([
            'reasoning' => 'Test reasoning',
            'blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Test A', 'sort_order' => 0],
                ['block_type' => 'B', 'label' => 'Wahrnehmungsbruecke', 'content' => 'Test B', 'sort_order' => 1],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'Test C', 'sort_order' => 2],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'Test D', 'sort_order' => 3],
            ],
            'usage' => $mockUsage,
            'meta' => $mockMeta,
        ]);

    app()->instance(ScriptOrchestratorAgent::class, $orchestrator);

    (new GenerateScriptStage($this->stage))->handle($orchestrator);

    expect(GenerationLog::count())->toBe(1);

    $log = GenerationLog::first();
    expect($log->script_stage_id)->toBe($this->stage->id)
        ->and($log->generation_type)->toBe(GenerationType::Initial)
        ->and($log->ai_provider)->toBe('deepseek')
        ->and($log->ai_model)->toBe('deepseek-chat')
        ->and($log->prompt_tokens)->toBe(1500)
        ->and($log->completion_tokens)->toBe(800)
        ->and($log->duration_ms)->toBeGreaterThan(0);
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="GenerateScriptStageLoggingTest"`
Expected: FAIL — `GenerationLog::count()` returns 0 because the job doesn't create logs yet.

**Step 3: Implement — add logging to `GenerateScriptStage` job**

In `app/Jobs/GenerateScriptStage.php`, add after the `$this->stage->update(...)` block (line ~95):

```php
use App\Enums\GenerationType;
use App\Models\GenerationLog;
```

Before the `$result = $orchestrator->generate(...)` call, add:
```php
$start = microtime(true);
```

After the `$this->stage->update(...)` call, add:
```php
GenerationLog::create([
    'script_stage_id' => $this->stage->id,
    'generation_type' => GenerationType::Initial,
    'ai_provider' => $actualProvider,
    'ai_model' => $actualModel,
    'prompt_tokens' => $usage->promptTokens,
    'completion_tokens' => $usage->completionTokens,
    'total_cost' => $cost,
    'duration_ms' => (int) ((microtime(true) - $start) * 1000),
]);
```

**Step 4: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter="GenerateScriptStageLoggingTest"`
Expected: PASS

**Step 5: Run existing tests to ensure no regressions**

Run: `php.bat artisan test --compact --filter="ShowGenerationMetadataTest"`
Expected: PASS

**Step 6: Commit**

```bash
git add app/Jobs/GenerateScriptStage.php tests/Feature/Jobs/GenerateScriptStageLoggingTest.php
git commit -m "feat: log initial generation to generation_logs table"
```

---

### Task 5: Write tests for token tracking in `regenerateBlock()`

**Files:**
- Create: `tests/Feature/Livewire/Scripts/ShowRegenerationTrackingTest.php`

**Step 1: Write the failing test**

This test needs to mock the AI agent. `regenerateBlock()` calls `$agent->prompt()` directly, so we mock the `ScriptOrchestratorAgent::resolveAgent()` to return a mock agent.

```php
<?php

use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Ai\Agents\StageAgent;
use App\Enums\GenerationType;
use App\Enums\StageStatus;
use App\Livewire\Scripts\Show;
use App\Models\GenerationLog;
use App\Models\Script;
use App\Models\ScriptStage;
use App\Models\StageBlock;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    $this->script = Script::factory()->create([
        'user_id' => $this->user->id,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
    ]);
    $this->stage = ScriptStage::factory()->create([
        'script_id' => $this->script->id,
        'stage_number' => 1,
        'status' => StageStatus::Generated,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
        'prompt_tokens' => 1000,
        'completion_tokens' => 500,
        'total_cost' => 0.000490,
    ]);
    $this->block = StageBlock::factory()->create([
        'script_stage_id' => $this->stage->id,
        'block_type' => 'A',
        'label' => 'Startsequenz',
        'content' => 'Original content',
        'sort_order' => 0,
    ]);
});

it('creates generation log and updates stage totals on block regeneration', function () {
    $mockUsage = new \stdClass;
    $mockUsage->promptTokens = 800;
    $mockUsage->completionTokens = 300;

    $mockMeta = new \stdClass;
    $mockMeta->provider = 'deepseek';
    $mockMeta->model = 'deepseek-chat';

    $mockResponse = new \ArrayObject([
        'blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Regenerated content'],
        ],
    ]);
    $mockResponse->usage = $mockUsage;
    $mockResponse->meta = $mockMeta;

    $mockAgent = Mockery::mock(StageAgent::class);
    $mockAgent->shouldReceive('prompt')->once()->andReturn($mockResponse);

    $orchestrator = Mockery::mock(ScriptOrchestratorAgent::class);
    $orchestrator->shouldReceive('resolveAgent')->once()->andReturn($mockAgent);
    app()->instance(ScriptOrchestratorAgent::class, $orchestrator);

    Livewire::test(Show::class, ['script' => $this->script])
        ->call('openStage', $this->stage->id)
        ->call('regenerateBlock', $this->block->id);

    expect(GenerationLog::count())->toBe(1);

    $log = GenerationLog::first();
    expect($log->generation_type)->toBe(GenerationType::BlockRegen)
        ->and($log->prompt_tokens)->toBe(800)
        ->and($log->completion_tokens)->toBe(300);

    $this->stage->refresh();
    expect($this->stage->prompt_tokens)->toBe(1800)
        ->and($this->stage->completion_tokens)->toBe(800);
});

it('creates generation log on example regeneration', function () {
    // Create full example (4 blocks A-D)
    StageBlock::factory()->create(['script_stage_id' => $this->stage->id, 'block_type' => 'B', 'label' => 'Wahrnehmungsbruecke', 'content' => 'B', 'sort_order' => 1]);
    StageBlock::factory()->create(['script_stage_id' => $this->stage->id, 'block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'C', 'sort_order' => 2]);
    StageBlock::factory()->create(['script_stage_id' => $this->stage->id, 'block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'D', 'sort_order' => 3]);

    $mockUsage = new \stdClass;
    $mockUsage->promptTokens = 1200;
    $mockUsage->completionTokens = 600;

    $mockMeta = new \stdClass;
    $mockMeta->provider = 'deepseek';
    $mockMeta->model = 'deepseek-chat';

    $mockResponse = new \ArrayObject([
        'blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'New A'],
            ['block_type' => 'B', 'label' => 'Wahrnehmungsbruecke', 'content' => 'New B'],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'New C'],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'New D'],
        ],
    ]);
    $mockResponse->usage = $mockUsage;
    $mockResponse->meta = $mockMeta;

    $mockAgent = Mockery::mock(StageAgent::class);
    $mockAgent->shouldReceive('prompt')->once()->andReturn($mockResponse);

    $orchestrator = Mockery::mock(ScriptOrchestratorAgent::class);
    $orchestrator->shouldReceive('resolveAgent')->once()->andReturn($mockAgent);
    app()->instance(ScriptOrchestratorAgent::class, $orchestrator);

    Livewire::test(Show::class, ['script' => $this->script])
        ->call('openStage', $this->stage->id)
        ->call('regenerateExample', 0, 'mittel');

    expect(GenerationLog::count())->toBe(1);

    $log = GenerationLog::first();
    expect($log->generation_type)->toBe(GenerationType::ExampleRegen)
        ->and($log->prompt_tokens)->toBe(1200)
        ->and($log->completion_tokens)->toBe(600);
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="ShowRegenerationTrackingTest"`
Expected: FAIL — no generation logs created.

**Step 3: Implement — add tracking to `regenerateBlock()` in `Show.php`**

Add imports at top of `app/Livewire/Scripts/Show.php`:
```php
use App\Enums\GenerationType;
use App\Models\GenerationLog;
use App\Services\AiProviderService;
```

Replace the `regenerateBlock()` method body:

```php
public function regenerateBlock(int $blockId): void
{
    $block = $this->findAuthorizedBlock($blockId);

    $orchestrator = app(ScriptOrchestratorAgent::class);
    $agent = $orchestrator->resolveAgent(
        $this->script,
        $block->stage->stage_number,
        $block->stage->example_count ?? 3,
        $block->stage->example_size ?? ExampleSize::Mittel,
    );

    $start = microtime(true);

    $response = $agent->prompt(
        "Schreibe den folgenden Baustein neu. Baustein-Typ: {$block->block_type} ({$block->label}). Bisheriger Text: \"{$block->content}\". Generiere eine neue, verbesserte Version.",
        provider: $this->script->ai_provider ?: config('ai.default'),
        model: $this->script->ai_model,
    );

    $this->logGeneration($block->stage, $response, GenerationType::BlockRegen, $start);

    $blocks = $response['blocks'];
    $matchingBlock = collect($blocks)->firstWhere('block_type', $block->block_type);

    $block->update([
        'content' => $matchingBlock ? $matchingBlock['content'] : $blocks[0]['content'],
        'is_user_edited' => false,
    ]);

    $this->syncGeneratedText($block->stage);
    $this->clearComputedCaches();
}
```

**Step 4: Implement — add tracking to `regenerateExample()` in `Show.php`**

Replace the `regenerateExample()` method body:

```php
public function regenerateExample(int $exampleIndex, string $size = 'mittel'): void
{
    $exampleSize = ExampleSize::from($size);

    $group = collect($this->exampleGroups)->firstWhere('index', $exampleIndex);
    if (! $group) {
        return;
    }

    $firstBlock = $group['blocks']->first();
    abort_unless($firstBlock->stage->script_id === $this->script->id, 403);

    $firstBlock->stage->update(['example_size' => $exampleSize]);

    $orchestrator = app(ScriptOrchestratorAgent::class);
    $agent = $orchestrator->resolveAgent(
        $this->script,
        $firstBlock->stage->stage_number,
        $firstBlock->stage->example_count ?? 3,
        $exampleSize,
    );

    $currentText = $group['blocks']->map(fn (StageBlock $b) => "{$b->block_type} ({$b->label}): \"{$b->content}\"")->implode(', ');

    $start = microtime(true);

    $response = $agent->prompt(
        "Schreibe die folgenden Bausteine eines Beispiels neu. Aktuelle Bausteine: {$currentText}. Generiere neue, verbesserte Versionen.",
        provider: $this->script->ai_provider ?: config('ai.default'),
        model: $this->script->ai_model,
    );

    $this->logGeneration($firstBlock->stage, $response, GenerationType::ExampleRegen, $start);

    $blocks = $response['blocks'];
    foreach ($group['blocks'] as $block) {
        $matchingBlock = collect($blocks)->firstWhere('block_type', $block->block_type);
        $block->update([
            'content' => $matchingBlock ? $matchingBlock['content'] : $block->content,
            'is_user_edited' => false,
            'original_content' => null,
        ]);
    }

    $this->syncGeneratedText($firstBlock->stage);
    $this->clearComputedCaches();
}
```

**Step 5: Add the shared `logGeneration()` private method**

Add to `Show.php` after `clearComputedCaches()`:

```php
private function logGeneration(ScriptStage $stage, mixed $response, GenerationType $type, float $start): void
{
    $usage = $response->usage;
    $meta = $response->meta;
    $provider = $meta->provider ?? $this->script->ai_provider ?? config('ai.default');
    $model = $meta->model ?? $this->script->ai_model ?? '';
    $durationMs = (int) ((microtime(true) - $start) * 1000);

    $providerService = app(AiProviderService::class);
    $cost = $providerService->calculateCost($provider, $model, $usage->promptTokens, $usage->completionTokens);

    GenerationLog::create([
        'script_stage_id' => $stage->id,
        'generation_type' => $type,
        'ai_provider' => $provider,
        'ai_model' => $model,
        'prompt_tokens' => $usage->promptTokens,
        'completion_tokens' => $usage->completionTokens,
        'total_cost' => $cost,
        'duration_ms' => $durationMs,
    ]);

    $stage->increment('prompt_tokens', $usage->promptTokens);
    $stage->increment('completion_tokens', $usage->completionTokens);
    $stage->update(['total_cost' => ($stage->fresh()->total_cost ?? 0) + $cost]);
}
```

**Step 6: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter="ShowRegenerationTrackingTest"`
Expected: PASS

**Step 7: Run all related tests**

Run: `php.bat artisan test --compact --filter="ShowGenerationMetadataTest"`
Expected: PASS

**Step 8: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 9: Commit**

```bash
git add app/Livewire/Scripts/Show.php tests/Feature/Livewire/Scripts/ShowRegenerationTrackingTest.php
git commit -m "feat: track tokens and costs for block/example regenerations"
```

---

### Task 6: Write tests for script index KI info display

**Files:**
- Create: `tests/Feature/Livewire/Scripts/IndexAiInfoTest.php`

**Step 1: Write the failing test**

```php
<?php

use App\Enums\StageStatus;
use App\Livewire\Scripts\Index;
use App\Models\Script;
use App\Models\ScriptStage;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('displays AI provider, model and total cost on script card', function () {
    $script = Script::factory()->create([
        'user_id' => $this->user->id,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
    ]);
    ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'status' => StageStatus::Generated,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
        'prompt_tokens' => 2000,
        'completion_tokens' => 800,
        'total_cost' => 0.000896,
    ]);

    Livewire::test(Index::class)
        ->assertSee('DeepSeek')
        ->assertSee('DeepSeek Chat')
        ->assertSee('$0,0009');
});

it('does not display AI info when script has no ai_provider', function () {
    Script::factory()->create([
        'user_id' => $this->user->id,
        'ai_provider' => null,
    ]);

    Livewire::test(Index::class)
        ->assertDontSee('Kosten');
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="IndexAiInfoTest"`
Expected: FAIL — Index doesn't display AI info yet.

**Step 3: Implement — update `Index.php`**

In `app/Livewire/Scripts/Index.php`, modify the `scripts()` computed property to eager-load stages:

```php
#[Computed]
public function scripts()
{
    return Auth::user()->scripts()->with(['industry', 'product', 'targetAudience', 'stages'])->latest()->get();
}
```

**Step 4: Implement — update `index.blade.php`**

In `resources/views/livewire/scripts/index.blade.php`, add a new `<div>` block after the "Erstellt" row (after line 94, before `</dl>`):

```blade
@if($script->ai_provider)
    <div class="flex justify-between gap-x-4 py-3">
        <dt class="text-zinc-500 dark:text-zinc-400">{{ __('KI') }}</dt>
        <dd class="truncate text-right text-zinc-700 dark:text-zinc-300">
            <span class="font-medium">{{ config("ai.providers.{$script->ai_provider}.label", $script->ai_provider) }}</span>
            <span class="text-zinc-400 dark:text-zinc-500">&middot;</span>
            {{ config("ai.providers.{$script->ai_provider}.models.{$script->ai_model}.label", $script->ai_model) }}
            @php($totalCost = $script->stages->sum('total_cost'))
            @if($totalCost > 0)
                <span class="text-zinc-400 dark:text-zinc-500">&middot;</span>
                <span>{{ __('Kosten') }}: ${{ number_format($totalCost, 4, ',', '.') }}</span>
            @endif
        </dd>
    </div>
@endif
```

**Step 5: Run test to verify it passes**

Run: `php.bat artisan test --compact --filter="IndexAiInfoTest"`
Expected: PASS

**Step 6: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 7: Commit**

```bash
git add app/Livewire/Scripts/Index.php resources/views/livewire/scripts/index.blade.php tests/Feature/Livewire/Scripts/IndexAiInfoTest.php
git commit -m "feat: display AI provider, model and cost on script index cards"
```

---

### Task 7: Update test for new Anthropic model IDs in `ShowGenerationMetadataTest`

**Files:**
- Modify: `tests/Feature/Livewire/Scripts/ShowGenerationMetadataTest.php`

**Step 1: Check if existing test still passes with updated config**

The test at line 23 uses `'ai_model' => 'claude-sonnet-4-5-20250929'` which still exists in config. It should still pass.

Run: `php.bat artisan test --compact --filter="ShowGenerationMetadataTest"`
Expected: PASS (model still in config)

**Step 2: Commit if changes needed, or skip**

No changes expected — this is a verification step.

---

### Task 8: Final verification — run all tests

**Files:** None

**Step 1: Run full test suite**

Run: `php.bat artisan test --compact`
Expected: All tests pass.

**Step 2: Run Pint on all dirty files**

Run: `php.bat vendor/bin/pint --dirty --format agent`
Expected: No formatting issues, or auto-fixed.

**Step 3: Final commit if Pint made changes**

```bash
git add -A
git commit -m "style: apply Pint formatting"
```
