# Multi AI Provider & Model Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Enable users to select AI provider + model per script, configure providers in settings with failover ordering and token pricing, and display generation metadata (provider, model, tokens, cost) on script detail pages.

**Architecture:** Extend `config/ai.php` with provider/model catalog. Two new DB tables (`ai_provider_settings`, `ai_model_prices`) store activation state, failover order, and price overrides. A new `AiProviderService` handles provider resolution, failover, and cost calculation. The Laravel AI SDK's `prompt($prompt, provider: ..., model: ...)` parameters enable runtime provider switching.

**Tech Stack:** Laravel 12, Livewire 4, Flux UI Pro, Laravel AI SDK v0.1.5+, Pest 4, PostgreSQL

---

## Task 1: Extend config/ai.php with Provider/Model Catalog

**Files:**
- Modify: `config/ai.php`
- Modify: `.env.example`

**Step 1: Add model catalog and new providers to config**

Update `config/ai.php` to add `label`, `models` (with pricing), and `default_model` to each provider. Add new providers `mistral` and `qwen` (both use OpenAI-compatible APIs).

```php
// config/ai.php
return [
    'default' => env('AI_PROVIDER', 'deepseek'),
    'default_model' => env('AI_MODEL'),
    'default_for_images' => 'gemini',
    'default_for_audio' => 'openai',
    'default_for_transcription' => 'openai',
    'default_for_embeddings' => 'openai',
    'default_for_reranking' => 'cohere',

    'caching' => [
        'embeddings' => [
            'cache' => false,
            'store' => env('CACHE_STORE', 'database'),
        ],
    ],

    'providers' => [
        'anthropic' => [
            'label' => 'Anthropic',
            'driver' => 'anthropic',
            'key' => env('ANTHROPIC_API_KEY'),
            'default_model' => env('ANTHROPIC_MODEL', 'claude-sonnet-4-5-20250929'),
            'models' => [
                'claude-sonnet-4-5-20250929' => [
                    'label' => 'Claude Sonnet 4.5',
                    'default_input_price_per_1m' => 3.00,
                    'default_output_price_per_1m' => 15.00,
                ],
                'claude-opus-4-20250514' => [
                    'label' => 'Claude Opus 4',
                    'default_input_price_per_1m' => 15.00,
                    'default_output_price_per_1m' => 75.00,
                ],
                'claude-haiku-4-5-20251001' => [
                    'label' => 'Claude Haiku 4.5',
                    'default_input_price_per_1m' => 0.80,
                    'default_output_price_per_1m' => 4.00,
                ],
            ],
        ],

        'openai' => [
            'label' => 'OpenAI',
            'driver' => 'openai',
            'key' => env('OPENAI_API_KEY'),
            'default_model' => env('OPENAI_MODEL', 'gpt-4o'),
            'models' => [
                'gpt-4o' => [
                    'label' => 'GPT-4o',
                    'default_input_price_per_1m' => 2.50,
                    'default_output_price_per_1m' => 10.00,
                ],
                'gpt-4o-mini' => [
                    'label' => 'GPT-4o Mini',
                    'default_input_price_per_1m' => 0.15,
                    'default_output_price_per_1m' => 0.60,
                ],
            ],
        ],

        'deepseek' => [
            'label' => 'DeepSeek',
            'driver' => 'deepseek',
            'key' => env('DEEPSEEK_API_KEY'),
            'default_model' => env('DEEPSEEK_MODEL', 'deepseek-chat'),
            'models' => [
                'deepseek-chat' => [
                    'label' => 'DeepSeek Chat',
                    'default_input_price_per_1m' => 0.14,
                    'default_output_price_per_1m' => 0.28,
                ],
                'deepseek-reasoner' => [
                    'label' => 'DeepSeek Reasoner',
                    'default_input_price_per_1m' => 0.55,
                    'default_output_price_per_1m' => 2.19,
                ],
            ],
        ],

        'gemini' => [
            'label' => 'Google Gemini',
            'driver' => 'gemini',
            'key' => env('GEMINI_API_KEY'),
            'default_model' => env('GEMINI_MODEL', 'gemini-2.0-flash'),
            'models' => [
                'gemini-2.0-flash' => [
                    'label' => 'Gemini 2.0 Flash',
                    'default_input_price_per_1m' => 0.10,
                    'default_output_price_per_1m' => 0.40,
                ],
                'gemini-2.5-pro-preview-06-05' => [
                    'label' => 'Gemini 2.5 Pro',
                    'default_input_price_per_1m' => 1.25,
                    'default_output_price_per_1m' => 10.00,
                ],
            ],
        ],

        'mistral' => [
            'label' => 'Mistral',
            'driver' => 'mistral',
            'key' => env('MISTRAL_API_KEY'),
            'default_model' => env('MISTRAL_MODEL', 'mistral-large-latest'),
            'models' => [
                'mistral-large-latest' => [
                    'label' => 'Mistral Large',
                    'default_input_price_per_1m' => 2.00,
                    'default_output_price_per_1m' => 6.00,
                ],
                'mistral-small-latest' => [
                    'label' => 'Mistral Small',
                    'default_input_price_per_1m' => 0.10,
                    'default_output_price_per_1m' => 0.30,
                ],
            ],
        ],

        'qwen' => [
            'label' => 'Qwen',
            'driver' => 'qwen',
            'key' => env('QWEN_API_KEY'),
            'default_model' => env('QWEN_MODEL', 'qwen-max'),
            'models' => [
                'qwen-max' => [
                    'label' => 'Qwen Max',
                    'default_input_price_per_1m' => 1.60,
                    'default_output_price_per_1m' => 6.40,
                ],
                'qwen-plus' => [
                    'label' => 'Qwen Plus',
                    'default_input_price_per_1m' => 0.40,
                    'default_output_price_per_1m' => 1.20,
                ],
            ],
        ],

        'ollama' => [
            'label' => 'Ollama (Lokal)',
            'driver' => 'ollama',
            'key' => env('OLLAMA_API_KEY', ''),
            'url' => env('OLLAMA_BASE_URL', 'http://localhost:11434'),
            'default_model' => env('OLLAMA_MODEL', 'llama3'),
            'models' => [],
        ],
    ],
];
```

**Step 2: Update .env.example with new API key placeholders**

Add to `.env.example`:
```
MISTRAL_API_KEY=
MISTRAL_MODEL=mistral-large-latest
QWEN_API_KEY=
QWEN_MODEL=qwen-max
GEMINI_MODEL=gemini-2.0-flash
OLLAMA_MODEL=llama3
AI_MODEL=
```

**Step 3: Verify config loads correctly**

Run: `php artisan tinker --execute="dd(array_keys(config('ai.providers')));"`
Expected: `['anthropic', 'openai', 'deepseek', 'gemini', 'mistral', 'qwen', 'ollama']`

**Step 4: Commit**

```bash
git add config/ai.php .env.example
git commit -m "feat: extend ai config with provider model catalog and pricing"
```

---

## Task 2: Create Database Migrations

**Files:**
- Create: `database/migrations/..._create_ai_provider_settings_table.php`
- Create: `database/migrations/..._create_ai_model_prices_table.php`
- Create: `database/migrations/..._add_ai_model_to_scripts_table.php`
- Create: `database/migrations/..._add_ai_tracking_to_script_stages_table.php`

**Step 1: Create ai_provider_settings migration**

Run: `php artisan make:migration create_ai_provider_settings_table --no-interaction`

Edit the generated file:
```php
public function up(): void
{
    Schema::create('ai_provider_settings', function (Blueprint $table) {
        $table->id();
        $table->string('provider_slug')->unique();
        $table->boolean('is_enabled')->default(false);
        $table->string('default_model')->nullable();
        $table->unsignedInteger('sort_order')->default(0);
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('ai_provider_settings');
}
```

**Step 2: Create ai_model_prices migration**

Run: `php artisan make:migration create_ai_model_prices_table --no-interaction`

Edit the generated file:
```php
public function up(): void
{
    Schema::create('ai_model_prices', function (Blueprint $table) {
        $table->id();
        $table->string('provider_slug');
        $table->string('model_slug');
        $table->decimal('input_price_per_1m', 10, 4);
        $table->decimal('output_price_per_1m', 10, 4);
        $table->timestamps();

        $table->unique(['provider_slug', 'model_slug']);
    });
}

public function down(): void
{
    Schema::dropIfExists('ai_model_prices');
}
```

**Step 3: Create scripts ai_model migration**

Run: `php artisan make:migration add_ai_model_to_scripts_table --no-interaction`

Edit the generated file:
```php
public function up(): void
{
    Schema::table('scripts', function (Blueprint $table) {
        $table->string('ai_model')->nullable()->after('ai_provider');
    });
}

public function down(): void
{
    Schema::table('scripts', function (Blueprint $table) {
        $table->dropColumn('ai_model');
    });
}
```

**Step 4: Create script_stages tracking migration**

Run: `php artisan make:migration add_ai_tracking_to_script_stages_table --no-interaction`

Edit the generated file:
```php
public function up(): void
{
    Schema::table('script_stages', function (Blueprint $table) {
        $table->string('ai_provider')->nullable()->after('example_size');
        $table->string('ai_model')->nullable()->after('ai_provider');
        $table->unsignedInteger('prompt_tokens')->default(0)->after('ai_model');
        $table->unsignedInteger('completion_tokens')->default(0)->after('prompt_tokens');
        $table->decimal('total_cost', 10, 6)->nullable()->after('completion_tokens');
    });
}

public function down(): void
{
    Schema::table('script_stages', function (Blueprint $table) {
        $table->dropColumn(['ai_provider', 'ai_model', 'prompt_tokens', 'completion_tokens', 'total_cost']);
    });
}
```

**Step 5: Run migrations**

Run: `php artisan migrate`
Expected: All 4 migrations run successfully.

**Step 6: Commit**

```bash
git add database/migrations/
git commit -m "feat: add migrations for ai provider settings, model prices, and tracking"
```

---

## Task 3: Create AiProviderSetting and AiModelPrice Models

**Files:**
- Create: `app/Models/AiProviderSetting.php` (via artisan)
- Create: `app/Models/AiModelPrice.php` (via artisan)
- Create: `database/factories/AiProviderSettingFactory.php`
- Create: `database/factories/AiModelPriceFactory.php`
- Create: `tests/Feature/Models/AiProviderSettingTest.php`
- Create: `tests/Feature/Models/AiModelPriceTest.php`

**Step 1: Write failing test for AiProviderSetting**

Run: `php artisan make:test Models/AiProviderSettingTest --pest --no-interaction`

```php
<?php

use App\Models\AiProviderSetting;

it('can create an ai provider setting', function () {
    $setting = AiProviderSetting::create([
        'provider_slug' => 'anthropic',
        'is_enabled' => true,
        'default_model' => 'claude-sonnet-4-5-20250929',
        'sort_order' => 1,
    ]);

    expect($setting->provider_slug)->toBe('anthropic')
        ->and($setting->is_enabled)->toBeTrue()
        ->and($setting->default_model)->toBe('claude-sonnet-4-5-20250929')
        ->and($setting->sort_order)->toBe(1);
});

it('has unique provider_slug constraint', function () {
    AiProviderSetting::create(['provider_slug' => 'anthropic', 'is_enabled' => true, 'sort_order' => 1]);

    AiProviderSetting::create(['provider_slug' => 'anthropic', 'is_enabled' => false, 'sort_order' => 2]);
})->throws(\Illuminate\Database\QueryException::class);

it('scopes enabled providers', function () {
    AiProviderSetting::create(['provider_slug' => 'anthropic', 'is_enabled' => true, 'sort_order' => 1]);
    AiProviderSetting::create(['provider_slug' => 'openai', 'is_enabled' => false, 'sort_order' => 2]);

    expect(AiProviderSetting::where('is_enabled', true)->count())->toBe(1);
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=AiProviderSettingTest`
Expected: FAIL (class not found)

**Step 3: Create model and factory**

Run: `php artisan make:model AiProviderSetting --factory --no-interaction`

Edit `app/Models/AiProviderSetting.php`:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiProviderSetting extends Model
{
    /** @use HasFactory<\Database\Factories\AiProviderSettingFactory> */
    use HasFactory;

    protected $fillable = [
        'provider_slug',
        'is_enabled',
        'default_model',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
```

Edit `database/factories/AiProviderSettingFactory.php`:
```php
<?php

namespace Database\Factories;

use App\Models\AiProviderSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AiProviderSetting> */
class AiProviderSettingFactory extends Factory
{
    protected $model = AiProviderSetting::class;

    public function definition(): array
    {
        return [
            'provider_slug' => fake()->unique()->randomElement(['anthropic', 'openai', 'deepseek', 'gemini', 'mistral', 'qwen']),
            'is_enabled' => true,
            'default_model' => null,
            'sort_order' => 0,
        ];
    }

    public function disabled(): static
    {
        return $this->state(fn () => ['is_enabled' => false]);
    }
}
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=AiProviderSettingTest`
Expected: PASS (3 tests)

**Step 5: Write failing test for AiModelPrice**

Run: `php artisan make:test Models/AiModelPriceTest --pest --no-interaction`

```php
<?php

use App\Models\AiModelPrice;

it('can create an ai model price', function () {
    $price = AiModelPrice::create([
        'provider_slug' => 'anthropic',
        'model_slug' => 'claude-sonnet-4-5-20250929',
        'input_price_per_1m' => 3.0000,
        'output_price_per_1m' => 15.0000,
    ]);

    expect($price->provider_slug)->toBe('anthropic')
        ->and($price->model_slug)->toBe('claude-sonnet-4-5-20250929')
        ->and((float) $price->input_price_per_1m)->toBe(3.0)
        ->and((float) $price->output_price_per_1m)->toBe(15.0);
});

it('enforces unique provider_slug + model_slug', function () {
    AiModelPrice::create([
        'provider_slug' => 'anthropic',
        'model_slug' => 'claude-sonnet-4-5-20250929',
        'input_price_per_1m' => 3.00,
        'output_price_per_1m' => 15.00,
    ]);

    AiModelPrice::create([
        'provider_slug' => 'anthropic',
        'model_slug' => 'claude-sonnet-4-5-20250929',
        'input_price_per_1m' => 5.00,
        'output_price_per_1m' => 20.00,
    ]);
})->throws(\Illuminate\Database\QueryException::class);
```

**Step 6: Run test to verify it fails**

Run: `php artisan test --compact --filter=AiModelPriceTest`
Expected: FAIL (class not found)

**Step 7: Create model and factory**

Run: `php artisan make:model AiModelPrice --factory --no-interaction`

Edit `app/Models/AiModelPrice.php`:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiModelPrice extends Model
{
    /** @use HasFactory<\Database\Factories\AiModelPriceFactory> */
    use HasFactory;

    protected $fillable = [
        'provider_slug',
        'model_slug',
        'input_price_per_1m',
        'output_price_per_1m',
    ];

    protected function casts(): array
    {
        return [
            'input_price_per_1m' => 'decimal:4',
            'output_price_per_1m' => 'decimal:4',
        ];
    }
}
```

Edit `database/factories/AiModelPriceFactory.php`:
```php
<?php

namespace Database\Factories;

use App\Models\AiModelPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AiModelPrice> */
class AiModelPriceFactory extends Factory
{
    protected $model = AiModelPrice::class;

    public function definition(): array
    {
        return [
            'provider_slug' => 'anthropic',
            'model_slug' => 'claude-sonnet-4-5-20250929',
            'input_price_per_1m' => 3.0000,
            'output_price_per_1m' => 15.0000,
        ];
    }
}
```

**Step 8: Run test to verify it passes**

Run: `php artisan test --compact --filter=AiModelPriceTest`
Expected: PASS (2 tests)

**Step 9: Commit**

```bash
git add app/Models/AiProviderSetting.php app/Models/AiModelPrice.php database/factories/AiProviderSettingFactory.php database/factories/AiModelPriceFactory.php tests/Feature/Models/
git commit -m "feat: add AiProviderSetting and AiModelPrice models with factories and tests"
```

---

## Task 4: Update Script and ScriptStage Models

**Files:**
- Modify: `app/Models/Script.php`
- Modify: `app/Models/ScriptStage.php`
- Modify: `database/factories/ScriptFactory.php` (if exists)
- Modify: `database/factories/ScriptStageFactory.php` (if exists)
- Create: `tests/Feature/Models/ScriptAiFieldsTest.php`

**Step 1: Write failing test**

Run: `php artisan make:test Models/ScriptAiFieldsTest --pest --no-interaction`

```php
<?php

use App\Models\Script;
use App\Models\ScriptStage;

it('stores ai_model on script', function () {
    $script = Script::factory()->create([
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-5-20250929',
    ]);

    expect($script->ai_model)->toBe('claude-sonnet-4-5-20250929');
});

it('stores ai tracking data on script stage', function () {
    $stage = ScriptStage::factory()->create([
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-5-20250929',
        'prompt_tokens' => 1234,
        'completion_tokens' => 567,
        'total_cost' => 0.012345,
    ]);

    expect($stage->ai_provider)->toBe('anthropic')
        ->and($stage->ai_model)->toBe('claude-sonnet-4-5-20250929')
        ->and($stage->prompt_tokens)->toBe(1234)
        ->and($stage->completion_tokens)->toBe(567)
        ->and((float) $stage->total_cost)->toBe(0.012345);
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=ScriptAiFieldsTest`
Expected: FAIL (column not in fillable / unknown column)

**Step 3: Update Script model**

Add `'ai_model'` to `$fillable` in `app/Models/Script.php`:
```php
protected $fillable = [
    'user_id',
    'name',
    'speech_type',
    'formality',
    'customer_mood',
    'industry_id',
    'product_id',
    'target_audience_id',
    'status',
    'ai_provider',
    'ai_model',
];
```

**Step 4: Update ScriptStage model**

Add new fields to `$fillable` in `app/Models/ScriptStage.php`:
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
    'ai_provider',
    'ai_model',
    'prompt_tokens',
    'completion_tokens',
    'total_cost',
];
```

Add casts for the new numeric fields:
```php
protected function casts(): array
{
    return [
        'status' => StageStatus::class,
        'example_size' => ExampleSize::class,
        'prompt_tokens' => 'integer',
        'completion_tokens' => 'integer',
        'total_cost' => 'decimal:6',
    ];
}
```

**Step 5: Update factories if needed**

Check existing Script and ScriptStage factories and add the new fields to their `definition()` methods if appropriate (usually as null defaults).

**Step 6: Run test to verify it passes**

Run: `php artisan test --compact --filter=ScriptAiFieldsTest`
Expected: PASS (2 tests)

**Step 7: Run all existing tests to ensure no regressions**

Run: `php artisan test --compact`
Expected: All existing tests still pass.

**Step 8: Commit**

```bash
git add app/Models/Script.php app/Models/ScriptStage.php database/factories/ tests/Feature/Models/ScriptAiFieldsTest.php
git commit -m "feat: add ai_model and tracking fields to Script and ScriptStage models"
```

---

## Task 5: Create AiProviderService

This is the core service that handles provider resolution, availability checks, failover chains, and cost calculation.

**Files:**
- Create: `app/Services/AiProviderService.php`
- Create: `tests/Feature/Services/AiProviderServiceTest.php`

**Step 1: Write failing tests**

Run: `php artisan make:test Services/AiProviderServiceTest --pest --no-interaction`

```php
<?php

use App\Models\AiModelPrice;
use App\Models\AiProviderSetting;
use App\Services\AiProviderService;

beforeEach(function () {
    $this->service = app(AiProviderService::class);
});

it('returns available providers with api keys', function () {
    // Providers are "available" when they have an API key configured
    // This tests the config-based check
    $providers = $this->service->getConfiguredProviders();

    expect($providers)->toBeArray();
    // Each provider should have label, models, has_key
    foreach ($providers as $slug => $provider) {
        expect($provider)->toHaveKeys(['label', 'models', 'has_key']);
    }
});

it('returns active providers from settings', function () {
    AiProviderSetting::create([
        'provider_slug' => 'deepseek',
        'is_enabled' => true,
        'sort_order' => 1,
    ]);
    AiProviderSetting::create([
        'provider_slug' => 'anthropic',
        'is_enabled' => false,
        'sort_order' => 2,
    ]);

    $active = $this->service->getActiveProviders();

    expect($active)->toHaveCount(1)
        ->and($active->first()->provider_slug)->toBe('deepseek');
});

it('returns failover chain ordered by sort_order', function () {
    AiProviderSetting::create(['provider_slug' => 'openai', 'is_enabled' => true, 'sort_order' => 3]);
    AiProviderSetting::create(['provider_slug' => 'deepseek', 'is_enabled' => true, 'sort_order' => 1]);
    AiProviderSetting::create(['provider_slug' => 'anthropic', 'is_enabled' => true, 'sort_order' => 2]);

    $chain = $this->service->getFailoverChain('deepseek');

    // Should return other enabled providers in sort_order, excluding the primary
    expect($chain->pluck('provider_slug')->all())->toBe(['anthropic', 'openai']);
});

it('resolves default model for a provider', function () {
    // No DB override -> falls back to config default_model
    $model = $this->service->resolveModel('deepseek', null);

    expect($model)->toBe('deepseek-chat');
});

it('resolves overridden default model from settings', function () {
    AiProviderSetting::create([
        'provider_slug' => 'deepseek',
        'is_enabled' => true,
        'default_model' => 'deepseek-reasoner',
        'sort_order' => 1,
    ]);

    $model = $this->service->resolveModel('deepseek', null);

    expect($model)->toBe('deepseek-reasoner');
});

it('calculates cost from db prices', function () {
    AiModelPrice::create([
        'provider_slug' => 'anthropic',
        'model_slug' => 'claude-sonnet-4-5-20250929',
        'input_price_per_1m' => 3.0000,
        'output_price_per_1m' => 15.0000,
    ]);

    $cost = $this->service->calculateCost('anthropic', 'claude-sonnet-4-5-20250929', 1000, 500);

    // (1000 / 1_000_000 * 3.0) + (500 / 1_000_000 * 15.0) = 0.003 + 0.0075 = 0.0105
    expect(round($cost, 6))->toBe(0.0105);
});

it('falls back to config prices when no db override', function () {
    $cost = $this->service->calculateCost('anthropic', 'claude-sonnet-4-5-20250929', 1000, 500);

    expect(round($cost, 6))->toBe(0.0105);
});

it('returns default provider and model', function () {
    AiProviderSetting::create([
        'provider_slug' => 'anthropic',
        'is_enabled' => true,
        'sort_order' => 1,
    ]);

    [$provider, $model] = $this->service->getDefault();

    // Falls back to config default since no specific default is set in settings
    expect($provider)->toBe(config('ai.default'));
});

it('returns models for a provider from config', function () {
    $models = $this->service->getModelsForProvider('anthropic');

    expect($models)->toHaveKey('claude-sonnet-4-5-20250929')
        ->and($models['claude-sonnet-4-5-20250929']['label'])->toBe('Claude Sonnet 4.5');
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter=AiProviderServiceTest`
Expected: FAIL (class not found)

**Step 3: Implement AiProviderService**

Create `app/Services/AiProviderService.php`:

```php
<?php

namespace App\Services;

use App\Models\AiModelPrice;
use App\Models\AiProviderSetting;
use Illuminate\Support\Collection;

class AiProviderService
{
    /**
     * Get all providers from config with their availability status.
     *
     * @return array<string, array{label: string, models: array, has_key: bool}>
     */
    public function getConfiguredProviders(): array
    {
        $providers = [];

        foreach (config('ai.providers', []) as $slug => $provider) {
            $providers[$slug] = [
                'label' => $provider['label'] ?? $slug,
                'models' => $provider['models'] ?? [],
                'has_key' => ! empty($provider['key']),
            ];
        }

        return $providers;
    }

    /**
     * Get providers that are enabled in settings AND have an API key.
     *
     * @return Collection<int, AiProviderSetting>
     */
    public function getActiveProviders(): Collection
    {
        return AiProviderSetting::query()
            ->where('is_enabled', true)
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (AiProviderSetting $s) => ! empty(config("ai.providers.{$s->provider_slug}.key")));
    }

    /**
     * Get failover chain: enabled providers excluding the primary, ordered by sort_order.
     *
     * @return Collection<int, AiProviderSetting>
     */
    public function getFailoverChain(string $primaryProvider): Collection
    {
        return $this->getActiveProviders()
            ->where('provider_slug', '!=', $primaryProvider)
            ->values();
    }

    /**
     * Resolve the model to use for a provider.
     * Priority: explicit model > DB override > config default_model.
     */
    public function resolveModel(string $providerSlug, ?string $explicitModel): string
    {
        if ($explicitModel) {
            return $explicitModel;
        }

        $setting = AiProviderSetting::query()
            ->where('provider_slug', $providerSlug)
            ->first();

        if ($setting?->default_model) {
            return $setting->default_model;
        }

        return config("ai.providers.{$providerSlug}.default_model", '');
    }

    /**
     * Get the global default provider and model.
     *
     * @return array{0: string, 1: string}
     */
    public function getDefault(): array
    {
        $provider = config('ai.default', 'deepseek');
        $model = $this->resolveModel($provider, config('ai.default_model'));

        return [$provider, $model];
    }

    /**
     * Get models for a specific provider from config.
     *
     * @return array<string, array{label: string, default_input_price_per_1m: float, default_output_price_per_1m: float}>
     */
    public function getModelsForProvider(string $providerSlug): array
    {
        return config("ai.providers.{$providerSlug}.models", []);
    }

    /**
     * Calculate cost for a generation.
     */
    public function calculateCost(string $providerSlug, string $modelSlug, int $promptTokens, int $completionTokens): float
    {
        $dbPrice = AiModelPrice::query()
            ->where('provider_slug', $providerSlug)
            ->where('model_slug', $modelSlug)
            ->first();

        if ($dbPrice) {
            $inputPrice = (float) $dbPrice->input_price_per_1m;
            $outputPrice = (float) $dbPrice->output_price_per_1m;
        } else {
            $configModels = config("ai.providers.{$providerSlug}.models", []);
            $modelConfig = $configModels[$modelSlug] ?? null;
            $inputPrice = $modelConfig['default_input_price_per_1m'] ?? 0;
            $outputPrice = $modelConfig['default_output_price_per_1m'] ?? 0;
        }

        return ($promptTokens / 1_000_000 * $inputPrice)
             + ($completionTokens / 1_000_000 * $outputPrice);
    }

    /**
     * Check if a provider has an API key configured.
     */
    public function hasApiKey(string $providerSlug): bool
    {
        return ! empty(config("ai.providers.{$providerSlug}.key"));
    }

    /**
     * Check if a provider is activatable (has API key).
     */
    public function isActivatable(string $providerSlug): bool
    {
        // Ollama doesn't need an API key
        if ($providerSlug === 'ollama') {
            return true;
        }

        return $this->hasApiKey($providerSlug);
    }
}
```

**Step 4: Run tests to verify they pass**

Run: `php artisan test --compact --filter=AiProviderServiceTest`
Expected: PASS (all tests)

**Step 5: Commit**

```bash
git add app/Services/AiProviderService.php tests/Feature/Services/AiProviderServiceTest.php
git commit -m "feat: add AiProviderService for provider resolution, failover chain, and cost calculation"
```

---

## Task 6: Update Agent Architecture (Remove Hardcoded Provider)

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php` (remove `#[Provider('deepseek')]`)
- Modify: `app/Ai/Agents/ScriptOrchestratorAgent.php` (pass provider/model, return usage)
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php` (update for dynamic provider)
- Modify: `tests/Feature/Ai/ScriptOrchestratorAgentTest.php`

**Step 1: Write/update failing test for orchestrator returning usage data**

In `tests/Feature/Ai/ScriptOrchestratorAgentTest.php`, add test:

```php
it('returns usage and meta data from generation', function () {
    // Setup: Create script with AI provider
    $script = Script::factory()->create([
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
    ]);

    Stage01WarmUpAgent::fake();

    $orchestrator = app(ScriptOrchestratorAgent::class);
    $result = $orchestrator->generate($script, 1);

    expect($result)->toHaveKeys(['reasoning', 'blocks', 'usage', 'meta']);
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="returns usage and meta data"`
Expected: FAIL (key 'usage' missing)

**Step 3: Remove hardcoded Provider from Stage01WarmUpAgent**

In `app/Ai/Agents/Stage01WarmUpAgent.php`, remove the `#[Provider('deepseek')]` attribute from line 15. Keep `#[Temperature(0.55)]` and `#[Timeout(120)]`.

The provider will now be determined by:
1. `$provider` param passed to `prompt()` (set by orchestrator)
2. Fall back to `config('ai.default')` (via Promptable trait)

**Step 4: Update ScriptOrchestratorAgent to pass provider/model and return usage**

```php
<?php

namespace App\Ai\Agents;

use App\Enums\ExampleSize;
use App\Models\Script;
use App\Services\AiProviderService;
use InvalidArgumentException;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\Usage;

class ScriptOrchestratorAgent
{
    public function __construct(
        private AiProviderService $providerService,
    ) {}

    public function resolveAgent(Script $script, int $stageNumber, int $exampleCount = 3, ExampleSize $exampleSize = ExampleSize::Mittel): StageAgent
    {
        return match ($stageNumber) {
            1 => new Stage01WarmUpAgent($script, $exampleCount, $exampleSize),
            default => throw new InvalidArgumentException(
                "Stage {$stageNumber} agent not implemented yet."
            ),
        };
    }

    /**
     * @return array{reasoning: string, blocks: array<int, array{block_type: string, label: string, content: string, sort_order: int}>, usage: Usage, meta: Meta}
     */
    public function generate(Script $script, int $stageNumber, int $exampleCount = 3, ExampleSize $exampleSize = ExampleSize::Mittel): array
    {
        $agent = $this->resolveAgent($script, $stageNumber, $exampleCount, $exampleSize);

        $provider = $script->ai_provider ?: config('ai.default');
        $model = $this->providerService->resolveModel($provider, $script->ai_model);

        $response = $agent->prompt(
            "Generiere die Bausteine fuer Stufe {$stageNumber} basierend auf dem Kontext im System-Prompt.",
            provider: $provider,
            model: $model,
        );

        return [
            'reasoning' => $response['reasoning'],
            'blocks' => $response['blocks'],
            'usage' => $response->usage,
            'meta' => $response->meta,
        ];
    }
}
```

**Step 5: Update existing Stage01WarmUpAgent tests**

Check `tests/Feature/Ai/Stage01WarmUpAgentTest.php` for any tests that depend on `#[Provider('deepseek')]` and update them. The `fake()` method should still work since it mocks the prompt call regardless of provider.

**Step 6: Run all AI tests**

Run: `php artisan test --compact --filter=Ai`
Expected: All tests pass.

**Step 7: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php app/Ai/Agents/ScriptOrchestratorAgent.php tests/Feature/Ai/
git commit -m "feat: remove hardcoded provider, pass provider/model dynamically to agents"
```

---

## Task 7: Update GenerateScriptStage Job (Failover + Token Tracking)

**Files:**
- Modify: `app/Jobs/GenerateScriptStage.php`
- Create: `tests/Feature/Jobs/GenerateScriptStageFailoverTest.php`

**Step 1: Write failing tests for failover and token tracking**

Run: `php artisan make:test Jobs/GenerateScriptStageFailoverTest --pest --no-interaction`

```php
<?php

use App\Ai\Agents\Stage01WarmUpAgent;
use App\Enums\ScriptStatus;
use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\AiProviderSetting;
use App\Models\Script;
use App\Models\ScriptStage;

it('stores ai provider and model on stage after generation', function () {
    $script = Script::factory()->create([
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
        'status' => ScriptStatus::Generating,
    ]);
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'status' => StageStatus::Pending,
    ]);

    Stage01WarmUpAgent::fake();

    (new GenerateScriptStage($stage))->handle(app(\App\Ai\Agents\ScriptOrchestratorAgent::class));

    $stage->refresh();
    expect($stage->ai_provider)->not->toBeNull()
        ->and($stage->ai_model)->not->toBeNull();
});

it('stores token usage on stage after generation', function () {
    $script = Script::factory()->create([
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
        'status' => ScriptStatus::Generating,
    ]);
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'status' => StageStatus::Pending,
    ]);

    Stage01WarmUpAgent::fake();

    (new GenerateScriptStage($stage))->handle(app(\App\Ai\Agents\ScriptOrchestratorAgent::class));

    $stage->refresh();
    // Fake responses may have 0 tokens, but the fields should be set
    expect($stage->prompt_tokens)->toBeInt()
        ->and($stage->completion_tokens)->toBeInt();
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter=GenerateScriptStageFailover`
Expected: FAIL

**Step 3: Update GenerateScriptStage job**

```php
<?php

namespace App\Jobs;

use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Enums\ExampleSize;
use App\Enums\ScriptStatus;
use App\Enums\StageStatus;
use App\Models\AiProviderSetting;
use App\Models\ScriptStage;
use App\Services\AiProviderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class GenerateScriptStage implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ScriptStage $stage,
    ) {}

    public function handle(ScriptOrchestratorAgent $orchestrator): void
    {
        $script = $this->stage->script;
        $providerService = app(AiProviderService::class);

        $this->stage->update(['status' => StageStatus::Generating]);

        // Build provider attempt list: primary + failover chain
        $primaryProvider = $script->ai_provider ?: config('ai.default');
        $primaryModel = $script->ai_model;

        $attempts = collect([['provider' => $primaryProvider, 'model' => $primaryModel]]);

        $failoverChain = $providerService->getFailoverChain($primaryProvider);
        foreach ($failoverChain as $fallback) {
            $attempts->push([
                'provider' => $fallback->provider_slug,
                'model' => $fallback->default_model,
            ]);
        }

        $lastException = null;

        foreach ($attempts as $attempt) {
            try {
                // Temporarily set the script's provider for this attempt
                $script->ai_provider = $attempt['provider'];
                $script->ai_model = $attempt['model'];

                $result = $orchestrator->generate(
                    $script,
                    $this->stage->stage_number,
                    $this->stage->example_count ?? 3,
                    $this->stage->example_size ?? ExampleSize::Mittel,
                );

                Log::info('Stage reasoning', [
                    'stage_id' => $this->stage->id,
                    'provider' => $attempt['provider'],
                    'reasoning' => $result['reasoning'],
                ]);

                foreach ($result['blocks'] as $blockData) {
                    $this->stage->blocks()->create($blockData);
                }

                $generatedText = $this->stage->blocks()
                    ->orderBy('sort_order')
                    ->pluck('content')
                    ->implode(' ');

                // Calculate cost
                $usage = $result['usage'];
                $meta = $result['meta'];
                $actualProvider = $meta->provider ?? $attempt['provider'];
                $actualModel = $meta->model ?? $attempt['model'] ?? '';
                $cost = $providerService->calculateCost(
                    $actualProvider,
                    $actualModel,
                    $usage->promptTokens,
                    $usage->completionTokens,
                );

                $this->stage->update([
                    'status' => StageStatus::Generated,
                    'generated_text' => $generatedText,
                    'reasoning' => $result['reasoning'],
                    'ai_provider' => $actualProvider,
                    'ai_model' => $actualModel,
                    'prompt_tokens' => $usage->promptTokens,
                    'completion_tokens' => $usage->completionTokens,
                    'total_cost' => $cost,
                ]);

                $allStagesReady = $script->stages()
                    ->whereNotIn('status', [StageStatus::Generated->value, StageStatus::Edited->value])
                    ->doesntExist();

                $script->update([
                    'status' => $allStagesReady ? ScriptStatus::Complete : ScriptStatus::Draft,
                ]);

                return; // Success — exit the loop

            } catch (\Throwable $e) {
                $lastException = $e;

                Log::warning('AI provider failed, attempting failover', [
                    'stage_id' => $this->stage->id,
                    'provider' => $attempt['provider'],
                    'error' => $e->getMessage(),
                ]);

                continue; // Try next provider
            }
        }

        // All attempts failed
        Log::error('Stage generation failed after all providers', [
            'stage_id' => $this->stage->id,
            'error' => $lastException?->getMessage(),
        ]);

        $this->stage->update(['status' => StageStatus::Pending]);
        $script->update(['status' => ScriptStatus::Error]);

        throw $lastException;
    }
}
```

**Step 4: Run tests**

Run: `php artisan test --compact --filter=GenerateScriptStage`
Expected: All tests pass (both new failover tests and existing tests).

**Step 5: Commit**

```bash
git add app/Jobs/GenerateScriptStage.php tests/Feature/Jobs/
git commit -m "feat: add failover logic and token tracking to GenerateScriptStage job"
```

---

## Task 8: Create AI Provider Settings UI

**Files:**
- Create: `app/Livewire/Settings/AiProviders.php`
- Create: `resources/views/livewire/settings/ai-providers.blade.php`
- Modify: `routes/settings.php` (add route)
- Modify: `resources/views/components/settings/layout.blade.php` (add nav item)
- Create: `tests/Feature/Livewire/Settings/AiProvidersTest.php`

**Step 1: Write failing tests**

Run: `php artisan make:test Livewire/Settings/AiProvidersTest --pest --no-interaction`

```php
<?php

use App\Livewire\Settings\AiProviders;
use App\Models\AiModelPrice;
use App\Models\AiProviderSetting;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('renders the ai providers settings page', function () {
    Livewire::test(AiProviders::class)
        ->assertStatus(200)
        ->assertSee('AI Provider');
});

it('shows all configured providers', function () {
    Livewire::test(AiProviders::class)
        ->assertSee('Anthropic')
        ->assertSee('DeepSeek')
        ->assertSee('OpenAI');
});

it('can toggle a provider', function () {
    Livewire::test(AiProviders::class)
        ->call('toggleProvider', 'deepseek')
        ->assertHasNoErrors();

    expect(AiProviderSetting::where('provider_slug', 'deepseek')->first()->is_enabled)->toBeTrue();
});

it('can disable a provider', function () {
    AiProviderSetting::create(['provider_slug' => 'deepseek', 'is_enabled' => true, 'sort_order' => 1]);

    Livewire::test(AiProviders::class)
        ->call('toggleProvider', 'deepseek')
        ->assertHasNoErrors();

    expect(AiProviderSetting::where('provider_slug', 'deepseek')->first()->is_enabled)->toBeFalse();
});

it('can update sort order', function () {
    AiProviderSetting::create(['provider_slug' => 'deepseek', 'is_enabled' => true, 'sort_order' => 1]);
    AiProviderSetting::create(['provider_slug' => 'anthropic', 'is_enabled' => true, 'sort_order' => 2]);

    Livewire::test(AiProviders::class)
        ->call('updateSortOrder', [
            ['value' => 'anthropic', 'order' => 1],
            ['value' => 'deepseek', 'order' => 2],
        ])
        ->assertHasNoErrors();

    expect(AiProviderSetting::where('provider_slug', 'anthropic')->first()->sort_order)->toBe(1)
        ->and(AiProviderSetting::where('provider_slug', 'deepseek')->first()->sort_order)->toBe(2);
});

it('can save model prices', function () {
    Livewire::test(AiProviders::class)
        ->call('saveModelPrice', 'anthropic', 'claude-sonnet-4-5-20250929', '5.00', '20.00')
        ->assertHasNoErrors();

    $price = AiModelPrice::where('provider_slug', 'anthropic')
        ->where('model_slug', 'claude-sonnet-4-5-20250929')
        ->first();

    expect($price)->not->toBeNull()
        ->and((float) $price->input_price_per_1m)->toBe(5.0)
        ->and((float) $price->output_price_per_1m)->toBe(20.0);
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter=AiProvidersTest`
Expected: FAIL (class not found)

**Step 3: Create Livewire component**

Run: `php artisan make:livewire Settings/AiProviders --no-interaction`

Edit `app/Livewire/Settings/AiProviders.php`:

```php
<?php

namespace App\Livewire\Settings;

use App\Models\AiModelPrice;
use App\Models\AiProviderSetting;
use App\Services\AiProviderService;
use Livewire\Attributes\Computed;
use Livewire\Component;

class AiProviders extends Component
{
    public ?string $editingProvider = null;

    #[Computed]
    public function providers(): array
    {
        $service = app(AiProviderService::class);
        $configured = $service->getConfiguredProviders();
        $settings = AiProviderSetting::all()->keyBy('provider_slug');
        $prices = AiModelPrice::all()->groupBy('provider_slug');

        $result = [];
        foreach ($configured as $slug => $provider) {
            $setting = $settings->get($slug);
            $providerPrices = $prices->get($slug, collect())->keyBy('model_slug');

            $models = [];
            foreach ($provider['models'] as $modelSlug => $modelConfig) {
                $dbPrice = $providerPrices->get($modelSlug);
                $models[$modelSlug] = [
                    'label' => $modelConfig['label'],
                    'input_price' => $dbPrice ? (float) $dbPrice->input_price_per_1m : $modelConfig['default_input_price_per_1m'],
                    'output_price' => $dbPrice ? (float) $dbPrice->output_price_per_1m : $modelConfig['default_output_price_per_1m'],
                    'has_db_override' => $dbPrice !== null,
                ];
            }

            $result[$slug] = [
                'slug' => $slug,
                'label' => $provider['label'],
                'has_key' => $provider['has_key'],
                'is_enabled' => $setting?->is_enabled ?? false,
                'default_model' => $setting?->default_model ?? config("ai.providers.{$slug}.default_model"),
                'sort_order' => $setting?->sort_order ?? 99,
                'models' => $models,
                'activatable' => $service->isActivatable($slug),
            ];
        }

        // Sort by sort_order
        uasort($result, fn ($a, $b) => $a['sort_order'] <=> $b['sort_order']);

        return $result;
    }

    #[Computed]
    public function activeProviders(): array
    {
        return array_filter($this->providers, fn ($p) => $p['is_enabled']);
    }

    public function toggleProvider(string $slug): void
    {
        $setting = AiProviderSetting::firstOrCreate(
            ['provider_slug' => $slug],
            ['sort_order' => AiProviderSetting::max('sort_order') + 1],
        );

        $setting->update(['is_enabled' => ! $setting->is_enabled]);
        unset($this->providers, $this->activeProviders);
    }

    public function updateSortOrder(array $order): void
    {
        foreach ($order as $item) {
            AiProviderSetting::updateOrCreate(
                ['provider_slug' => $item['value']],
                ['sort_order' => $item['order']],
            );
        }

        unset($this->providers);
    }

    public function setDefaultModel(string $providerSlug, string $modelSlug): void
    {
        AiProviderSetting::updateOrCreate(
            ['provider_slug' => $providerSlug],
            ['default_model' => $modelSlug],
        );

        unset($this->providers);
    }

    public function saveModelPrice(string $providerSlug, string $modelSlug, string $inputPrice, string $outputPrice): void
    {
        AiModelPrice::updateOrCreate(
            ['provider_slug' => $providerSlug, 'model_slug' => $modelSlug],
            ['input_price_per_1m' => $inputPrice, 'output_price_per_1m' => $outputPrice],
        );

        unset($this->providers);
    }

    public function render()
    {
        return view('livewire.settings.ai-providers');
    }
}
```

**Step 4: Create the Blade view**

Create `resources/views/livewire/settings/ai-providers.blade.php`. This view should use the `<x-settings.layout>` component pattern from the Theme settings. Build using Flux UI components:
- `<flux:switch>` for provider toggles
- `<flux:select>` for default model dropdowns
- `<flux:input>` for price editing
- `<flux:card>` for provider cards
- `<flux:modal>` for price editing modal
- `wire:sort` for drag & drop ordering (same pattern as the stage example groups)

@tailwindcss-development @fluxui-development @livewire-development skills should be invoked for the exact component syntax.

**Step 5: Add route**

In `routes/settings.php`, add inside the `auth, verified` group:
```php
Route::livewire('settings/ai-providers', AiProviders::class)->name('ai-providers.edit');
```

Add the import at the top:
```php
use App\Livewire\Settings\AiProviders;
```

**Step 6: Add nav item to settings layout**

In `resources/views/components/settings/layout.blade.php`, add after the Theme nav item:
```blade
<flux:navlist.item :href="route('ai-providers.edit')" wire:navigate>{{ __('AI Provider') }}</flux:navlist.item>
```

**Step 7: Run tests**

Run: `php artisan test --compact --filter=AiProvidersTest`
Expected: All tests pass.

**Step 8: Commit**

```bash
git add app/Livewire/Settings/AiProviders.php resources/views/livewire/settings/ai-providers.blade.php routes/settings.php resources/views/components/settings/layout.blade.php tests/Feature/Livewire/Settings/AiProvidersTest.php
git commit -m "feat: add AI Provider settings page with toggle, sort, and price editing"
```

---

## Task 9: Add Provider/Model Selection to Script Creation

**Files:**
- Modify: `app/Livewire/Scripts/Create.php`
- Modify: `resources/views/livewire/scripts/create.blade.php`
- Create: `tests/Feature/Livewire/Scripts/CreateProviderSelectionTest.php`

**Step 1: Write failing test**

Run: `php artisan make:test Livewire/Scripts/CreateProviderSelectionTest --pest --no-interaction`

```php
<?php

use App\Livewire\Scripts\Create;
use App\Models\AiProviderSetting;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Script;
use App\Models\TargetAudience;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->industry = Industry::factory()->create(['user_id' => $this->user->id]);
    $this->product = Product::factory()->create(['industry_id' => $this->industry->id, 'user_id' => $this->user->id]);
    $this->targetAudience = TargetAudience::factory()->create(['user_id' => $this->user->id]);
    $this->belief = Belief::factory()->create(['user_id' => $this->user->id]);
});

it('shows provider and model dropdowns', function () {
    AiProviderSetting::create(['provider_slug' => 'deepseek', 'is_enabled' => true, 'sort_order' => 1]);

    Livewire::test(Create::class)
        ->assertSee('Provider')
        ->assertSee('Model');
});

it('stores selected provider and model on script', function () {
    AiProviderSetting::create(['provider_slug' => 'deepseek', 'is_enabled' => true, 'sort_order' => 1]);

    Livewire::test(Create::class)
        ->set('name', 'Test Script')
        ->set('speechType', 'nk-pos')
        ->set('formality', 'sie')
        ->set('customerMood', 'skeptisch')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('selectedBeliefIds', [$this->belief->id])
        ->set('aiProvider', 'deepseek')
        ->set('aiModel', 'deepseek-chat')
        ->call('generate');

    $script = Script::latest()->first();
    expect($script->ai_provider)->toBe('deepseek')
        ->and($script->ai_model)->toBe('deepseek-chat');
});

it('updates available models when provider changes', function () {
    Livewire::test(Create::class)
        ->set('aiProvider', 'anthropic')
        ->assertSet('aiModel', null); // Resets model on provider change
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter=CreateProviderSelectionTest`
Expected: FAIL

**Step 3: Update Create component**

Add new properties and logic to `app/Livewire/Scripts/Create.php`:

Add properties:
```php
public ?string $aiProvider = null;
public ?string $aiModel = null;
```

Add `mount()` to set defaults:
```php
public function mount(): void
{
    $service = app(\App\Services\AiProviderService::class);
    [$defaultProvider, $defaultModel] = $service->getDefault();
    $this->aiProvider = $defaultProvider;
    $this->aiModel = $defaultModel;
}
```

Add computed property for available providers:
```php
#[Computed]
public function availableProviders(): array
{
    $service = app(\App\Services\AiProviderService::class);
    $active = $service->getActiveProviders();
    $result = [];
    foreach ($active as $setting) {
        $config = config("ai.providers.{$setting->provider_slug}");
        if ($config) {
            $result[$setting->provider_slug] = $config['label'] ?? $setting->provider_slug;
        }
    }
    return $result;
}
```

Add computed property for available models:
```php
#[Computed]
public function availableModels(): array
{
    if (! $this->aiProvider) {
        return [];
    }
    $service = app(\App\Services\AiProviderService::class);
    $models = $service->getModelsForProvider($this->aiProvider);
    $result = [];
    foreach ($models as $slug => $config) {
        $result[$slug] = $config['label'];
    }
    return $result;
}
```

Add provider change handler:
```php
public function updatedAiProvider(): void
{
    $this->aiModel = null;
    unset($this->availableModels);
}
```

Update `generate()` method — change line 305 from:
```php
'ai_provider' => config('ai.default'),
```
to:
```php
'ai_provider' => $this->aiProvider ?: config('ai.default'),
'ai_model' => $this->aiModel,
```

Add validation rules for the new fields:
```php
'aiProvider' => ['nullable', 'string'],
'aiModel' => ['nullable', 'string'],
```

**Step 4: Update Create Blade view**

In `resources/views/livewire/scripts/create.blade.php`, add provider/model dropdowns inside Section 6 ("Generierungseinstellungen"), before the existing exampleCount/exampleSize selects:

```blade
<div class="grid gap-4 sm:grid-cols-2">
    <flux:select wire:model.live="aiProvider" :label="__('Provider')">
        @foreach($this->availableProviders as $slug => $label)
            <flux:select.option :value="$slug">{{ $label }}</flux:select.option>
        @endforeach
    </flux:select>

    <flux:select wire:model="aiModel" :label="__('Model')">
        @foreach($this->availableModels as $slug => $label)
            <flux:select.option :value="$slug">{{ $label }}</flux:select.option>
        @endforeach
    </flux:select>
</div>
```

**Step 5: Run tests**

Run: `php artisan test --compact --filter=CreateProviderSelectionTest`
Expected: All tests pass.

**Step 6: Run all Script tests**

Run: `php artisan test --compact --filter=Scripts`
Expected: All existing tests still pass.

**Step 7: Commit**

```bash
git add app/Livewire/Scripts/Create.php resources/views/livewire/scripts/create.blade.php tests/Feature/Livewire/Scripts/CreateProviderSelectionTest.php
git commit -m "feat: add provider and model selection to script creation form"
```

---

## Task 10: Update Script Show Page (Display Generation Metadata)

**Files:**
- Modify: `resources/views/livewire/scripts/show.blade.php`
- Create: `tests/Feature/Livewire/Scripts/ShowGenerationMetadataTest.php`

**Step 1: Write failing test**

Run: `php artisan make:test Livewire/Scripts/ShowGenerationMetadataTest --pest --no-interaction`

```php
<?php

use App\Livewire\Scripts\Show;
use App\Models\Script;
use App\Models\ScriptStage;
use App\Models\StageBlock;
use App\Models\User;
use Livewire\Livewire;

it('displays generation metadata in stage flyout', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $script = Script::factory()->create(['user_id' => $user->id]);
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'status' => 'generated',
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-5-20250929',
        'prompt_tokens' => 1234,
        'completion_tokens' => 567,
        'total_cost' => 0.012345,
    ]);
    StageBlock::factory()->create(['script_stage_id' => $stage->id]);

    Livewire::test(Show::class, ['script' => $script])
        ->call('openStage', $stage->id)
        ->assertSee('Claude Sonnet 4.5')
        ->assertSee('1.234')
        ->assertSee('567');
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=ShowGenerationMetadataTest`
Expected: FAIL

**Step 3: Update Show Blade view**

In `resources/views/livewire/scripts/show.blade.php`, add a metadata section inside the stage flyout, after the example groups and before the footer/actions. This should display:
- Provider label + Model label (resolved from config)
- Token counts (formatted with number_format for readability)
- Cost (formatted as USD)

Only show this section when `$this->selectedStage->ai_provider` is not null.

```blade
@if($this->selectedStage->ai_provider)
    <div class="border-t border-zinc-100 px-1 py-4 dark:border-zinc-700/80">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-zinc-500 dark:text-zinc-400">
            <span>
                {{ __('Generiert mit') }}:
                <span class="font-medium text-zinc-700 dark:text-zinc-300">
                    {{ config("ai.providers.{$this->selectedStage->ai_provider}.models.{$this->selectedStage->ai_model}.label", $this->selectedStage->ai_model) }}
                </span>
                <span class="text-zinc-400 dark:text-zinc-500">
                    ({{ config("ai.providers.{$this->selectedStage->ai_provider}.label", $this->selectedStage->ai_provider) }})
                </span>
            </span>
            <span>{{ __('Tokens') }}: {{ number_format($this->selectedStage->prompt_tokens, 0, ',', '.') }} Input / {{ number_format($this->selectedStage->completion_tokens, 0, ',', '.') }} Output</span>
            @if($this->selectedStage->total_cost)
                <span>{{ __('Kosten') }}: ${{ number_format($this->selectedStage->total_cost, 4) }}</span>
            @endif
        </div>
    </div>
@endif
```

**Step 4: Run tests**

Run: `php artisan test --compact --filter=ShowGenerationMetadataTest`
Expected: PASS

**Step 5: Commit**

```bash
git add resources/views/livewire/scripts/show.blade.php tests/Feature/Livewire/Scripts/ShowGenerationMetadataTest.php
git commit -m "feat: display generation metadata (provider, model, tokens, cost) on script show page"
```

---

## Task 11: Update Show Component for Provider-Aware Regeneration

**Files:**
- Modify: `app/Livewire/Scripts/Show.php`
- Modify existing tests in `tests/Feature/Livewire/Scripts/`

**Step 1: Update regenerateExample and regenerateBlock to pass provider/model**

In `app/Livewire/Scripts/Show.php`, update `regenerateExample()` and `regenerateBlock()` to pass the script's `ai_provider` and `ai_model` to the `$agent->prompt()` call:

In `regenerateExample()` (around line 176):
```php
$response = $agent->prompt(
    "Schreibe die folgenden Bausteine eines Beispiels neu. Aktuelle Bausteine: {$currentText}. Generiere neue, verbesserte Versionen.",
    provider: $this->script->ai_provider ?: config('ai.default'),
    model: $this->script->ai_model,
);
```

In `regenerateBlock()` (around line 281):
```php
$response = $agent->prompt(
    "Schreibe den folgenden Baustein neu. Baustein-Typ: {$block->block_type} ({$block->label}). Bisheriger Text: \"{$block->content}\". Generiere eine neue, verbesserte Version.",
    provider: $this->script->ai_provider ?: config('ai.default'),
    model: $this->script->ai_model,
);
```

**Step 2: Run existing Show tests**

Run: `php artisan test --compact --filter=Show`
Expected: All existing tests still pass.

**Step 3: Commit**

```bash
git add app/Livewire/Scripts/Show.php
git commit -m "feat: pass script provider/model to regeneration calls"
```

---

## Task 12: Run Pint and Full Test Suite

**Step 1: Run Pint code formatter**

Run: `vendor/bin/pint --dirty --format agent`
Expected: No formatting issues, or issues auto-fixed.

**Step 2: Run full test suite**

Run: `php artisan test --compact`
Expected: All tests pass.

**Step 3: Fix any failures, re-run**

If any tests fail, fix them and re-run.

**Step 4: Final commit if Pint made changes**

```bash
git add -A
git commit -m "style: apply pint formatting"
```

---

## Summary of All Files

### New Files
- `app/Models/AiProviderSetting.php`
- `app/Models/AiModelPrice.php`
- `app/Services/AiProviderService.php`
- `app/Livewire/Settings/AiProviders.php`
- `resources/views/livewire/settings/ai-providers.blade.php`
- `database/factories/AiProviderSettingFactory.php`
- `database/factories/AiModelPriceFactory.php`
- `database/migrations/..._create_ai_provider_settings_table.php`
- `database/migrations/..._create_ai_model_prices_table.php`
- `database/migrations/..._add_ai_model_to_scripts_table.php`
- `database/migrations/..._add_ai_tracking_to_script_stages_table.php`
- `tests/Feature/Models/AiProviderSettingTest.php`
- `tests/Feature/Models/AiModelPriceTest.php`
- `tests/Feature/Models/ScriptAiFieldsTest.php`
- `tests/Feature/Services/AiProviderServiceTest.php`
- `tests/Feature/Livewire/Settings/AiProvidersTest.php`
- `tests/Feature/Livewire/Scripts/CreateProviderSelectionTest.php`
- `tests/Feature/Livewire/Scripts/ShowGenerationMetadataTest.php`
- `tests/Feature/Jobs/GenerateScriptStageFailoverTest.php`

### Modified Files
- `config/ai.php`
- `.env.example`
- `app/Models/Script.php`
- `app/Models/ScriptStage.php`
- `app/Ai/Agents/Stage01WarmUpAgent.php`
- `app/Ai/Agents/ScriptOrchestratorAgent.php`
- `app/Jobs/GenerateScriptStage.php`
- `app/Livewire/Scripts/Create.php`
- `app/Livewire/Scripts/Show.php`
- `resources/views/livewire/scripts/create.blade.php`
- `resources/views/livewire/scripts/show.blade.php`
- `routes/settings.php`
- `resources/views/components/settings/layout.blade.php`
