# Dynamic Price Fetching via OpenRouter API

## Context

Prices are currently hardcoded in `config/ai.php` as `default_input_price_per_1m` / `default_output_price_per_1m`. The `providers()` computed in `AiProviders.php` already reads DB prices first (`ai_model_prices` table), falling back to config defaults. After saving fetched prices to the DB, the UI updates automatically.

## Goal

A "Preise aktualisieren" button on the AI Providers settings page that fetches real-time prices from the OpenRouter API and saves them to the `ai_model_prices` table.

## Architecture Decision

**Synchronous service call** — `AiProviderService::fetchPricesFromOpenRouter()` called directly from a Livewire action. The OpenRouter API call takes 1-3 seconds; Flux button shows automatic loading spinner. No queued job or artisan command needed (YAGNI).

## Pricing Scope

Fetch and store from OpenRouter:
- `prompt` → `input_price_per_1m`
- `completion` → `output_price_per_1m`
- `input_cache_read` → `cache_read_price_per_1m` (new column)
- `input_cache_write` → `cache_write_price_per_1m` (new column)

Keep as static config metadata (not from OpenRouter): `batch_discount`, `cache_discount`, `image`, `audio`, `web_search`.

## OpenRouter API

- Endpoint: `GET https://openrouter.ai/api/v1/models`
- No authentication required
- Pricing fields are per-token as strings (e.g. `"0.000003"`)
- Conversion: `floatval($pricing['prompt']) * 1_000_000` = price per 1M tokens
- Model IDs follow `provider/model-name` format (e.g. `anthropic/claude-sonnet-4.6`)

## Design

### 1. Config: OpenRouter ID Mapping

Add `openrouter_id` to each model entry in `config/ai.php`:

```php
'claude-sonnet-4-6' => [
    'label' => 'Claude Sonnet 4.6',
    'openrouter_id' => 'anthropic/claude-sonnet-4.6',
    // ... existing fields unchanged
],
```

Models without `openrouter_id` are skipped during fetch.

### 2. DB Migration

Add two nullable columns to `ai_model_prices`:

```
cache_read_price_per_1m   NUMERIC(10,4) NULL
cache_write_price_per_1m  NUMERIC(10,4) NULL
```

### 3. Model Update

Add `cache_read_price_per_1m` and `cache_write_price_per_1m` to `AiModelPrice` fillable and casts.

### 4. Service: `AiProviderService::fetchPricesFromOpenRouter()`

```
1. Http::timeout(15)->get('https://openrouter.ai/api/v1/models')->throw()
2. Build reverse lookup from config: openrouter_id => [provider_slug, model_slug]
3. Iterate API response data, match via openrouter_id
4. Convert per-token to per-1M: floatval($pricing['prompt']) * 1_000_000
5. Skip models with null/missing prompt or completion pricing
6. AiModelPrice::updateOrCreate() for each matched model (4 price fields)
7. Return count of updated models
```

### 5. Livewire Component: `AiProviders.php`

**New action `refreshPrices()`:**
- Calls `AiProviderService::fetchPricesFromOpenRouter()`
- Catches `ConnectionException` / `RequestException`
- Shows `Flux::toast()` with success count or error message
- Clears `providers` computed cache via `unset($this->providers)`

**New computed `pricesLastUpdated`:**
- Returns `AiModelPrice::max('updated_at')?->diffForHumans()` or `null`

### 6. Blade View: Button + Timestamp

Above the accordion in `ai-providers.blade.php`:

```blade
<div class="mb-4 flex items-center gap-3">
    <flux:button wire:click="refreshPrices" variant="primary" size="sm" icon="arrow-path">
        Preise aktualisieren
    </flux:button>
    @if($this->pricesLastUpdated)
        <flux:text class="text-xs">Zuletzt: {{ $this->pricesLastUpdated }}</flux:text>
    @endif
</div>
```

Flux button with `wire:click` gets automatic loading spinner (no extra `wire:loading` needed).

### 7. Toast Component

Insert `<flux:toast />` before `@fluxScripts` in `resources/views/layouts/app/sidebar.blade.php`. Required for `Flux::toast()` calls from any Livewire component.

## Files to Modify

| File | Change |
|------|--------|
| `config/ai.php` | Add `openrouter_id` to each model entry |
| `database/migrations/..._add_cache_prices_to_ai_model_prices.php` | New migration |
| `app/Models/AiModelPrice.php` | Add cache price fields to fillable + casts |
| `app/Services/AiProviderService.php` | Add `fetchPricesFromOpenRouter()` method |
| `app/Livewire/Settings/AiProviders.php` | Add `refreshPrices()` action + `pricesLastUpdated` computed |
| `resources/views/livewire/settings/ai-providers.blade.php` | Add button + timestamp |
| `resources/views/layouts/app/sidebar.blade.php` | Add `<flux:toast />` |

## Tests

**New: `tests/Feature/Services/FetchOpenRouterPricesTest.php`**
- Successful fetch stores all 4 price fields in DB
- Unmatched models (no openrouter_id) are skipped
- Models with null pricing fields are skipped
- Connection failure throws ConnectionException

**Extend: `tests/Feature/Settings/AiProvidersTest.php`**
- `refreshPrices` updates DB and shows toast
- `refreshPrices` handles connection error gracefully
- `pricesLastUpdated` returns null when no prices, string after refresh

## Verification

1. `php artisan test --compact --filter="FetchOpenRouter"` — all service tests pass
2. `php artisan test --compact --filter="AiProviders"` — all component tests pass
3. Manual: Click button, verify prices update in UI, verify toast appears
