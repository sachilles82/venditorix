# OpenRouter Price Fetching — Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Add a "Preise aktualisieren" button that fetches real-time model prices from the OpenRouter API and saves them to the `ai_model_prices` DB table.

**Architecture:** Synchronous service method `AiProviderService::fetchPricesFromOpenRouter()` called from a Livewire action. Each model in `config/ai.php` gets an `openrouter_id` field for reverse-lookup matching. Prices stored: prompt, completion, cache_read, cache_write.

**Tech Stack:** Laravel 12, Livewire 4, Flux UI Pro v2, Pest 4, PostgreSQL

**Environment notes:**
- PHP: `/c/Users/kinaf/.config/herd/bin/php.bat` (use `php.bat` not `php`)
- Pint: `php.bat vendor/bin/pint --dirty --format agent`
- Tests: `php.bat artisan test --compact --filter="TestName"`

---

### Task 1: Add `openrouter_id` to config models

**Files:**
- Modify: `config/ai.php`

**Step 1: Add `openrouter_id` to every model entry**

Add `'openrouter_id' => '...'` as the second key (after `label`) in each model array. Use these confirmed/conventional OpenRouter IDs:

```php
// anthropic
'claude-opus-4-6' => [
    'label' => 'Claude Opus 4.6',
    'openrouter_id' => 'anthropic/claude-opus-4.6',
    // ...rest unchanged
],
'claude-sonnet-4-6' => [
    'label' => 'Claude Sonnet 4.6',
    'openrouter_id' => 'anthropic/claude-sonnet-4.6',
    // ...
],
'claude-opus-4-5-20251101' => [
    'label' => 'Claude Opus 4.5',
    'openrouter_id' => 'anthropic/claude-opus-4.5',
    // ...
],
'claude-sonnet-4-5-20250929' => [
    'label' => 'Claude Sonnet 4.5',
    'openrouter_id' => 'anthropic/claude-sonnet-4.5',
    // ...
],
'claude-sonnet-4-20250514' => [
    'label' => 'Claude Sonnet 4',
    'openrouter_id' => 'anthropic/claude-sonnet-4',
    // ...
],
'claude-3-5-sonnet-20241022' => [
    'label' => 'Claude 3.5 Sonnet',
    'openrouter_id' => 'anthropic/claude-3.5-sonnet',
    // ...
],
'claude-haiku-4-5-20251001' => [
    'label' => 'Claude Haiku 4.5',
    'openrouter_id' => 'anthropic/claude-haiku-4.5',
    // ...
],

// deepseek
'deepseek-chat' => [
    'label' => 'DeepSeek Chat',
    'openrouter_id' => 'deepseek/deepseek-chat',
    // ...
],
'deepseek-reasoner' => [
    'label' => 'DeepSeek Reasoner',
    'openrouter_id' => 'deepseek/deepseek-r1',
    // ...
],

// gemini
'gemini-2.0-flash' => [
    'label' => 'Gemini 2.0 Flash',
    'openrouter_id' => 'google/gemini-2.0-flash-001',
    // ...
],
'gemini-2.5-pro-preview-06-05' => [
    'label' => 'Gemini 2.5 Pro',
    'openrouter_id' => 'google/gemini-2.5-pro-preview',
    // ...
],

// openai
'gpt-5.2' => [
    'label' => 'GPT-5.2',
    'openrouter_id' => 'openai/gpt-5.2',
    // ...
],
'gpt-5.1' => [
    'label' => 'GPT-5.1',
    'openrouter_id' => 'openai/gpt-5.1',
    // ...
],
'gpt-5' => [
    'label' => 'GPT-5',
    'openrouter_id' => 'openai/gpt-5',
    // ...
],
'gpt-4.1' => [
    'label' => 'GPT-4.1',
    'openrouter_id' => 'openai/gpt-4.1',
    // ...
],
'gpt-4o' => [
    'label' => 'GPT-4o',
    'openrouter_id' => 'openai/gpt-4o',
    // ...
],

// mistral
'mistral-large-latest' => [
    'label' => 'Mistral Large 3',
    'openrouter_id' => 'mistralai/mistral-large-2512',
    // ...
],
'mistral-medium-3-1-25-08' => [
    'label' => 'Mistral Medium 3.1',
    'openrouter_id' => 'mistralai/mistral-medium-latest',
    // ...
],
```

> Note: Some OpenRouter IDs are inferred from naming conventions. Models not found on OpenRouter will simply not match and keep their hardcoded defaults — this is by design.

**Step 2: Commit**

```bash
git add config/ai.php
git commit -m "feat: add openrouter_id to all model entries in config"
```

---

### Task 2: Migration + Model for cache price columns

**Files:**
- Create: `database/migrations/YYYY_MM_DD_HHMMSS_add_cache_prices_to_ai_model_prices_table.php`
- Modify: `app/Models/AiModelPrice.php`

**Step 1: Create the migration**

```bash
php.bat artisan make:migration add_cache_prices_to_ai_model_prices_table --table=ai_model_prices --no-interaction
```

**Step 2: Write the migration**

```php
public function up(): void
{
    Schema::table('ai_model_prices', function (Blueprint $table) {
        $table->decimal('cache_read_price_per_1m', 10, 4)->nullable()->after('output_price_per_1m');
        $table->decimal('cache_write_price_per_1m', 10, 4)->nullable()->after('cache_read_price_per_1m');
    });
}

public function down(): void
{
    Schema::table('ai_model_prices', function (Blueprint $table) {
        $table->dropColumn(['cache_read_price_per_1m', 'cache_write_price_per_1m']);
    });
}
```

**Step 3: Run the migration**

```bash
php.bat artisan migrate --no-interaction
```

**Step 4: Update AiModelPrice model**

In `app/Models/AiModelPrice.php`, add the new fields to `$fillable` and `casts()`:

```php
protected $fillable = [
    'provider_slug',
    'model_slug',
    'input_price_per_1m',
    'output_price_per_1m',
    'cache_read_price_per_1m',
    'cache_write_price_per_1m',
];

protected function casts(): array
{
    return [
        'input_price_per_1m' => 'decimal:4',
        'output_price_per_1m' => 'decimal:4',
        'cache_read_price_per_1m' => 'decimal:4',
        'cache_write_price_per_1m' => 'decimal:4',
    ];
}
```

**Step 5: Commit**

```bash
git add database/migrations/*add_cache_prices* app/Models/AiModelPrice.php
git commit -m "feat: add cache price columns to ai_model_prices"
```

---

### Task 3: Service method — write failing tests first

**Files:**
- Create: `tests/Feature/Services/FetchOpenRouterPricesTest.php`

**Step 1: Create the test file**

```bash
php.bat artisan make:test Services/FetchOpenRouterPricesTest --pest --no-interaction
```

**Step 2: Write the tests**

The tests use `Http::fake()` to mock OpenRouter. Config is overridden to a minimal set with known `openrouter_id` values.

```php
<?php

use App\Models\AiModelPrice;
use App\Services\AiProviderService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config()->set('ai.providers', [
        'anthropic' => [
            'driver' => 'anthropic',
            'key' => 'test-key',
            'label' => 'Anthropic',
            'default_model' => 'claude-sonnet-4-6',
            'models' => [
                'claude-sonnet-4-6' => [
                    'label' => 'Claude Sonnet 4.6',
                    'openrouter_id' => 'anthropic/claude-sonnet-4.6',
                    'default_input_price_per_1m' => 3.00,
                    'default_output_price_per_1m' => 15.00,
                ],
            ],
        ],
        'deepseek' => [
            'driver' => 'deepseek',
            'key' => 'test-key',
            'label' => 'DeepSeek',
            'default_model' => 'deepseek-chat',
            'models' => [
                'deepseek-chat' => [
                    'label' => 'DeepSeek Chat',
                    'openrouter_id' => 'deepseek/deepseek-chat',
                    'default_input_price_per_1m' => 0.28,
                    'default_output_price_per_1m' => 0.42,
                ],
                'deepseek-no-router' => [
                    'label' => 'DeepSeek No Router',
                    'default_input_price_per_1m' => 1.00,
                    'default_output_price_per_1m' => 2.00,
                ],
            ],
        ],
    ]);
});

test('successful fetch stores all 4 price fields in DB', function () {
    Http::fake([
        'openrouter.ai/api/v1/models' => Http::response([
            'data' => [
                [
                    'id' => 'anthropic/claude-sonnet-4.6',
                    'pricing' => [
                        'prompt' => '0.000003',
                        'completion' => '0.000015',
                        'input_cache_read' => '0.0000003',
                        'input_cache_write' => '0.00000375',
                    ],
                ],
                [
                    'id' => 'deepseek/deepseek-chat',
                    'pricing' => [
                        'prompt' => '0.00000028',
                        'completion' => '0.00000042',
                    ],
                ],
            ],
        ]),
    ]);

    $service = app(AiProviderService::class);
    $count = $service->fetchPricesFromOpenRouter();

    expect($count)->toBe(2);

    $anthropicPrice = AiModelPrice::where('provider_slug', 'anthropic')
        ->where('model_slug', 'claude-sonnet-4-6')
        ->first();

    expect($anthropicPrice)->not->toBeNull()
        ->and((float) $anthropicPrice->input_price_per_1m)->toBe(3.0)
        ->and((float) $anthropicPrice->output_price_per_1m)->toBe(15.0)
        ->and((float) $anthropicPrice->cache_read_price_per_1m)->toBe(0.3)
        ->and((float) $anthropicPrice->cache_write_price_per_1m)->toBe(3.75);

    $deepseekPrice = AiModelPrice::where('provider_slug', 'deepseek')
        ->where('model_slug', 'deepseek-chat')
        ->first();

    expect($deepseekPrice)->not->toBeNull()
        ->and((float) $deepseekPrice->input_price_per_1m)->toBe(0.28)
        ->and((float) $deepseekPrice->output_price_per_1m)->toBe(0.42)
        ->and($deepseekPrice->cache_read_price_per_1m)->toBeNull()
        ->and($deepseekPrice->cache_write_price_per_1m)->toBeNull();
});

test('models without openrouter_id are skipped', function () {
    Http::fake([
        'openrouter.ai/api/v1/models' => Http::response([
            'data' => [
                [
                    'id' => 'deepseek/deepseek-chat',
                    'pricing' => [
                        'prompt' => '0.00000028',
                        'completion' => '0.00000042',
                    ],
                ],
            ],
        ]),
    ]);

    $service = app(AiProviderService::class);
    $count = $service->fetchPricesFromOpenRouter();

    expect($count)->toBe(1);
    expect(AiModelPrice::where('model_slug', 'deepseek-no-router')->exists())->toBeFalse();
});

test('models with null pricing fields are skipped', function () {
    Http::fake([
        'openrouter.ai/api/v1/models' => Http::response([
            'data' => [
                [
                    'id' => 'anthropic/claude-sonnet-4.6',
                    'pricing' => [
                        'prompt' => null,
                        'completion' => null,
                    ],
                ],
            ],
        ]),
    ]);

    $service = app(AiProviderService::class);
    $count = $service->fetchPricesFromOpenRouter();

    expect($count)->toBe(0);
    expect(AiModelPrice::count())->toBe(0);
});

test('connection failure throws ConnectionException', function () {
    Http::fake([
        'openrouter.ai/api/v1/models' => fn () => throw new ConnectionException('Connection refused'),
    ]);

    $service = app(AiProviderService::class);
    $service->fetchPricesFromOpenRouter();
})->throws(ConnectionException::class);
```

**Step 3: Run tests to verify they fail**

```bash
php.bat artisan test --compact --filter="FetchOpenRouterPrices"
```

Expected: All 4 tests FAIL (method `fetchPricesFromOpenRouter` does not exist).

**Step 4: Commit the failing tests**

```bash
git add tests/Feature/Services/FetchOpenRouterPricesTest.php
git commit -m "test: add failing tests for OpenRouter price fetching"
```

---

### Task 4: Implement `fetchPricesFromOpenRouter()` service method

**Files:**
- Modify: `app/Services/AiProviderService.php`

**Step 1: Add the method**

Add these imports at the top of the file:

```php
use Illuminate\Support\Facades\Http;
```

Add this method to `AiProviderService`:

```php
/**
 * Fetch current model prices from the OpenRouter API and store them.
 *
 * @throws \Illuminate\Http\Client\ConnectionException
 * @throws \Illuminate\Http\Client\RequestException
 */
public function fetchPricesFromOpenRouter(): int
{
    $response = Http::timeout(15)
        ->get('https://openrouter.ai/api/v1/models')
        ->throw();

    $openRouterModels = collect($response->json('data'));

    // Build reverse lookup: openrouter_id => [provider_slug, model_slug]
    $lookup = [];
    foreach (config('ai.providers', []) as $providerSlug => $provider) {
        foreach ($provider['models'] ?? [] as $modelSlug => $model) {
            if (! empty($model['openrouter_id'])) {
                $lookup[$model['openrouter_id']] = [$providerSlug, $modelSlug];
            }
        }
    }

    $updated = 0;

    foreach ($openRouterModels as $orModel) {
        $orId = $orModel['id'] ?? null;
        if (! $orId || ! isset($lookup[$orId])) {
            continue;
        }

        $pricing = $orModel['pricing'] ?? [];
        $promptPrice = $pricing['prompt'] ?? null;
        $completionPrice = $pricing['completion'] ?? null;

        if ($promptPrice === null || $completionPrice === null) {
            continue;
        }

        [$providerSlug, $modelSlug] = $lookup[$orId];

        $cacheReadPrice = isset($pricing['input_cache_read'])
            ? round(floatval($pricing['input_cache_read']) * 1_000_000, 4)
            : null;

        $cacheWritePrice = isset($pricing['input_cache_write'])
            ? round(floatval($pricing['input_cache_write']) * 1_000_000, 4)
            : null;

        AiModelPrice::updateOrCreate(
            ['provider_slug' => $providerSlug, 'model_slug' => $modelSlug],
            [
                'input_price_per_1m' => round(floatval($promptPrice) * 1_000_000, 4),
                'output_price_per_1m' => round(floatval($completionPrice) * 1_000_000, 4),
                'cache_read_price_per_1m' => $cacheReadPrice,
                'cache_write_price_per_1m' => $cacheWritePrice,
            ],
        );

        $updated++;
    }

    return $updated;
}
```

**Step 2: Run the tests**

```bash
php.bat artisan test --compact --filter="FetchOpenRouterPrices"
```

Expected: All 4 tests PASS.

**Step 3: Run Pint**

```bash
php.bat vendor/bin/pint --dirty --format agent
```

**Step 4: Commit**

```bash
git add app/Services/AiProviderService.php
git commit -m "feat: implement fetchPricesFromOpenRouter service method"
```

---

### Task 5: Add `<flux:toast />` to sidebar layout

**Files:**
- Modify: `resources/views/layouts/app/sidebar.blade.php:132-134`

**Step 1: Insert `<flux:toast />` before `@fluxScripts`**

At line 132 in `sidebar.blade.php`, between `{{ $slot }}` and `@fluxScripts`, add:

```blade
        {{ $slot }}

        <flux:toast />

        @fluxScripts
```

**Step 2: Commit**

```bash
git add resources/views/layouts/app/sidebar.blade.php
git commit -m "feat: add flux:toast to sidebar layout"
```

---

### Task 6: Livewire component — write failing tests first

**Files:**
- Modify: `tests/Feature/Settings/AiProvidersTest.php`

**Step 1: Add tests to the existing file**

Append these tests at the end of `tests/Feature/Settings/AiProvidersTest.php`:

```php
test('refreshPrices fetches from OpenRouter and updates DB', function () {
    Http::fake([
        'openrouter.ai/api/v1/models' => Http::response([
            'data' => [
                [
                    'id' => 'deepseek/deepseek-chat',
                    'pricing' => [
                        'prompt' => '0.00000028',
                        'completion' => '0.00000042',
                    ],
                ],
            ],
        ]),
    ]);

    config()->set('ai.providers.deepseek.models.deepseek-chat.openrouter_id', 'deepseek/deepseek-chat');

    Livewire::test(AiProviders::class)
        ->call('refreshPrices')
        ->assertHasNoErrors();

    expect(AiModelPrice::where('model_slug', 'deepseek-chat')->exists())->toBeTrue();
});

test('refreshPrices handles connection error gracefully', function () {
    Http::fake([
        'openrouter.ai/api/v1/models' => fn () => throw new \Illuminate\Http\Client\ConnectionException('timeout'),
    ]);

    Livewire::test(AiProviders::class)
        ->call('refreshPrices')
        ->assertHasNoErrors();
});

test('pricesLastUpdated returns null when no prices exist', function () {
    $component = Livewire::test(AiProviders::class);

    expect($component->instance()->pricesLastUpdated)->toBeNull();
});

test('pricesLastUpdated returns string after prices are saved', function () {
    AiModelPrice::create([
        'provider_slug' => 'test',
        'model_slug' => 'test-model',
        'input_price_per_1m' => 1.0,
        'output_price_per_1m' => 2.0,
    ]);

    $component = Livewire::test(AiProviders::class);

    expect($component->instance()->pricesLastUpdated)->toBeString();
});
```

Also add this import at the top of the test file (with the other use statements):

```php
use Illuminate\Support\Facades\Http;
```

**Step 2: Run the tests to verify they fail**

```bash
php.bat artisan test --compact --filter="refreshPrices"
php.bat artisan test --compact --filter="pricesLastUpdated"
```

Expected: All 4 new tests FAIL (methods don't exist yet).

**Step 3: Commit**

```bash
git add tests/Feature/Settings/AiProvidersTest.php
git commit -m "test: add failing tests for refreshPrices and pricesLastUpdated"
```

---

### Task 7: Implement Livewire action + computed

**Files:**
- Modify: `app/Livewire/Settings/AiProviders.php`

**Step 1: Add imports**

Add at top of file:

```php
use Flux;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
```

**Step 2: Add `refreshPrices()` action**

```php
public function refreshPrices(): void
{
    try {
        $service = app(AiProviderService::class);
        $count = $service->fetchPricesFromOpenRouter();

        Flux::toast(
            text: "{$count} Modellpreise aktualisiert.",
            variant: 'success',
        );
    } catch (ConnectionException|RequestException $e) {
        Flux::toast(
            text: 'Preise konnten nicht abgerufen werden: '.$e->getMessage(),
            variant: 'danger',
        );
    }

    unset($this->providers, $this->pricesLastUpdated);
}
```

**Step 3: Add `pricesLastUpdated` computed**

```php
#[Computed]
public function pricesLastUpdated(): ?string
{
    $latest = AiModelPrice::max('updated_at');

    return $latest
        ? \Illuminate\Support\Carbon::parse($latest)->diffForHumans()
        : null;
}
```

**Step 4: Run the tests**

```bash
php.bat artisan test --compact --filter="refreshPrices"
php.bat artisan test --compact --filter="pricesLastUpdated"
```

Expected: All 4 tests PASS.

**Step 5: Run Pint**

```bash
php.bat vendor/bin/pint --dirty --format agent
```

**Step 6: Commit**

```bash
git add app/Livewire/Settings/AiProviders.php
git commit -m "feat: add refreshPrices action and pricesLastUpdated computed"
```

---

### Task 8: Add button + timestamp to blade view

**Files:**
- Modify: `resources/views/livewire/settings/ai-providers.blade.php:6-7`

**Step 1: Add button above the accordion**

Between the `<x-settings.layout>` opening tag (line 4) and the `<div wire:sort>` (line 6), insert:

```blade
        <div class="mb-4 flex items-center gap-3">
            <flux:button wire:click="refreshPrices" variant="primary" size="sm" icon="arrow-path">
                {{ __('Preise aktualisieren') }}
            </flux:button>
            @if($this->pricesLastUpdated)
                <flux:text class="text-xs">{{ __('Zuletzt') }}: {{ $this->pricesLastUpdated }}</flux:text>
            @endif
        </div>
```

**Step 2: Commit**

```bash
git add resources/views/livewire/settings/ai-providers.blade.php
git commit -m "feat: add price refresh button and last-updated timestamp"
```

---

### Task 9: Run full test suite and verify

**Step 1: Run all related tests**

```bash
php.bat artisan test --compact --filter="FetchOpenRouterPrices"
php.bat artisan test --compact --filter="AiProviders"
```

Expected: ALL tests pass (both new service tests and all existing + new component tests).

**Step 2: Run Pint on all dirty files**

```bash
php.bat vendor/bin/pint --dirty --format agent
```

**Step 3: Final commit if Pint made changes**

```bash
git add -A
git commit -m "style: apply pint formatting"
```
