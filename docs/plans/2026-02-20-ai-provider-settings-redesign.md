# AI Provider Settings Redesign Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Redesign the AI Provider settings page with extended model metadata, auto-activation, and Tailwind UI grid-card layout.

**Architecture:** Extend `config/ai.php` with per-model metadata (context window, max output, JSON support, batch/cache discounts, status, suitability, source URL). Remove Qwen and Ollama. Auto-activate providers with API keys. Replace flat list UI with provider-grouped grid cards using Tailwind UI patterns.

**Tech Stack:** Laravel 12, Livewire 4, Flux UI Pro v2, Tailwind CSS v4

---

### Task 1: Extend config/ai.php with model metadata and remove Qwen/Ollama

**Files:**
- Modify: `config/ai.php`

**Step 1: Update config/ai.php**

Remove the `qwen` and `ollama` provider blocks entirely. Add extended metadata fields to every model. Remove `default_for_reranking` (referenced cohere which isn't a provider). Full replacement:

```php
'providers' => [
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
                'context_window' => '200K',
                'max_output' => '128K',
                'json_support' => 'Ja (Tool)',
                'batch_discount' => '50%',
                'cache_discount' => '90%',
                'status' => 'current',
                'suitability' => 'high',
                'source_url' => 'https://platform.claude.com',
            ],
            // ... all other models with same structure
        ],
    ],
    // ... all 5 providers
],
```

Refer to the design doc `docs/plans/2026-02-20-ai-provider-settings-redesign-design.md` for the full data table per model.

**Step 2: Run existing tests to check for breakage**

Run: `php.bat artisan test --compact --filter="AiProviderService"`
Expected: Some tests may fail due to removed Qwen/Ollama references.

**Step 3: Commit**

```
feat: extend config/ai.php with model metadata, remove Qwen/Ollama
```

---

### Task 2: Update AiProviderService to remove Ollama special case

**Files:**
- Modify: `app/Services/AiProviderService.php:136-143`

**Step 1: Write the failing test**

In `tests/Feature/Services/AiProviderServiceTest.php`, replace the `ollama` test:

```php
it('only considers providers with api key as activatable', function () {
    config()->set('ai.providers.deepseek.key', 'test-key');
    config()->set('ai.providers.anthropic.key', '');

    expect($this->service->isActivatable('deepseek'))->toBeTrue()
        ->and($this->service->isActivatable('anthropic'))->toBeFalse();
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="only considers providers with api key"`
Expected: FAIL (ollama special case still exists but ollama not in config)

**Step 3: Update isActivatable to remove Ollama check**

```php
public function isActivatable(string $providerSlug): bool
{
    return $this->hasApiKey($providerSlug);
}
```

**Step 4: Run all service tests**

Run: `php.bat artisan test --compact --filter="AiProviderService"`
Expected: PASS (remove or update the old `ollama` test too)

**Step 5: Commit**

```
refactor: remove Ollama special case from AiProviderService
```

---

### Task 3: Update factory and existing tests for removed providers

**Files:**
- Modify: `database/factories/AiProviderSettingFactory.php:16`
- Modify: `tests/Feature/Settings/AiProvidersTest.php`
- Modify: `tests/Feature/Services/AiProviderServiceTest.php`
- Modify: `.env.example` (remove QWEN_*, OLLAMA_* lines)

**Step 1: Update factory**

```php
'provider_slug' => fake()->unique()->randomElement(['anthropic', 'openai', 'deepseek', 'gemini', 'mistral']),
```

**Step 2: Remove Ollama test from AiProvidersTest.php**

Delete the `ollama can be enabled without api key` test (lines 102-110).

**Step 3: Remove Ollama test from AiProviderServiceTest.php**

Delete the `considers ollama always activatable` test (lines 112-114).

**Step 4: Clean .env.example**

Remove lines:
```
QWEN_API_KEY=
QWEN_MODEL=qwen-max
OLLAMA_MODEL=llama3
```

**Step 5: Run all provider tests**

Run: `php.bat artisan test --compact --filter="AiProvider"`
Expected: All PASS

**Step 6: Commit**

```
chore: remove Qwen/Ollama from factory, tests, and .env.example
```

---

### Task 4: Add auto-activation logic to Livewire component

**Files:**
- Modify: `app/Livewire/Settings/AiProviders.php`

**Step 1: Write the failing test**

In `tests/Feature/Settings/AiProvidersTest.php`:

```php
test('providers with api key are auto-activated on page load', function () {
    config()->set('ai.providers.deepseek.key', 'test-key');
    config()->set('ai.providers.anthropic.key', 'test-key');
    config()->set('ai.providers.openai.key', '');

    // No DB records exist yet
    expect(AiProviderSetting::count())->toBe(0);

    Livewire::test(AiProviders::class);

    // deepseek and anthropic should be auto-activated
    expect(AiProviderSetting::where('provider_slug', 'deepseek')->first()->is_enabled)->toBeTrue()
        ->and(AiProviderSetting::where('provider_slug', 'anthropic')->first()->is_enabled)->toBeTrue()
        ->and(AiProviderSetting::where('provider_slug', 'openai')->first())->toBeNull();
});

test('auto-activation does not override manually disabled provider', function () {
    config()->set('ai.providers.deepseek.key', 'test-key');
    AiProviderSetting::create(['provider_slug' => 'deepseek', 'is_enabled' => false, 'sort_order' => 1]);

    Livewire::test(AiProviders::class);

    expect(AiProviderSetting::where('provider_slug', 'deepseek')->first()->is_enabled)->toBeFalse();
});
```

**Step 2: Run tests to verify they fail**

Run: `php.bat artisan test --compact --filter="auto-activ"`
Expected: FAIL

**Step 3: Add auto-activation to the `mount()` method**

In `AiProviders.php` add a `mount()` method:

```php
public function mount(): void
{
    $service = app(AiProviderService::class);
    $configured = $service->getConfiguredProviders();
    $existingSlugs = AiProviderSetting::pluck('provider_slug')->all();
    $nextOrder = (AiProviderSetting::max('sort_order') ?? -1) + 1;

    foreach ($configured as $slug => $provider) {
        if (! in_array($slug, $existingSlugs) && $service->isActivatable($slug)) {
            AiProviderSetting::create([
                'provider_slug' => $slug,
                'is_enabled' => true,
                'sort_order' => $nextOrder++,
            ]);
        }
    }
}
```

**Step 4: Run tests**

Run: `php.bat artisan test --compact --filter="auto-activ"`
Expected: PASS

**Step 5: Run all provider tests to check nothing broke**

Run: `php.bat artisan test --compact --filter="AiProvider"`
Expected: All PASS

**Step 6: Commit**

```
feat: auto-activate providers with API keys on settings page load
```

---

### Task 5: Widen settings layout for AI providers page

**Files:**
- Modify: `resources/views/components/settings/layout.blade.php:21`
- Modify: `resources/views/livewire/settings/ai-providers.blade.php:4`

**Step 1: Add `wide` prop to settings layout**

In `layout.blade.php`, change line 21 from:
```blade
<div class="mt-5 w-full max-w-lg">
```
to:
```blade
<div @class(['mt-5 w-full', 'max-w-lg' => !isset($wide)])>
```

And add the prop at the top of the component. Since this is a Blade component, accept `$wide` as a prop. Check how the component is defined - if it's anonymous, add `@props(['wide' => false])`. If it uses a class, add the prop there.

Since it's anonymous (no class file at `app/View/Components/Settings/Layout.php`), the `$wide` variable is automatically available from the slot. Pass it in the AI providers view:

```blade
<x-settings.layout :heading="__('AI Provider')" :subheading="..." :wide="true">
```

**Step 2: Verify the page renders wider**

Run: `php.bat artisan test --compact --filter="ai providers settings page is displayed"`
Expected: PASS

**Step 3: Commit**

```
feat: add wide prop to settings layout for AI providers page
```

---

### Task 6: Extend the computed `providers()` to include new metadata

**Files:**
- Modify: `app/Livewire/Settings/AiProviders.php`

**Step 1: Write the failing test**

In `tests/Feature/Settings/AiProvidersTest.php`:

```php
test('providers computed includes extended model metadata', function () {
    config()->set('ai.providers.deepseek.key', 'test-key');

    $component = Livewire::test(AiProviders::class);
    $providers = $component->viewData('providers') ?? invade($component->instance())->providers();

    $deepseek = $providers['deepseek'] ?? null;
    expect($deepseek)->not->toBeNull();

    $chatModel = $deepseek['models']['deepseek-chat'] ?? null;
    expect($chatModel)->not->toBeNull()
        ->and($chatModel)->toHaveKeys([
            'label', 'input_price', 'output_price', 'blended_price',
            'context_window', 'max_output', 'json_support',
            'batch_discount', 'cache_discount', 'status', 'suitability', 'source_url',
        ]);
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="extended model metadata"`
Expected: FAIL

**Step 3: Update the `providers()` computed property**

In the models loop within `providers()`, extend the model data:

```php
$models[$modelSlug] = [
    'label' => $modelConfig['label'],
    'input_price' => $dbPrice ? (float) $dbPrice->input_price_per_1m : $modelConfig['default_input_price_per_1m'],
    'output_price' => $dbPrice ? (float) $dbPrice->output_price_per_1m : $modelConfig['default_output_price_per_1m'],
    'blended_price' => round(
        (3 * ($dbPrice ? (float) $dbPrice->input_price_per_1m : $modelConfig['default_input_price_per_1m'])
        + ($dbPrice ? (float) $dbPrice->output_price_per_1m : $modelConfig['default_output_price_per_1m'])) / 4,
        4
    ),
    'has_db_override' => $dbPrice !== null,
    'context_window' => $modelConfig['context_window'] ?? '—',
    'max_output' => $modelConfig['max_output'] ?? '—',
    'json_support' => $modelConfig['json_support'] ?? '—',
    'batch_discount' => $modelConfig['batch_discount'] ?? '—',
    'cache_discount' => $modelConfig['cache_discount'] ?? '—',
    'status' => $modelConfig['status'] ?? 'current',
    'suitability' => $modelConfig['suitability'] ?? 'high',
    'source_url' => $modelConfig['source_url'] ?? null,
];
```

**Step 4: Run test**

Run: `php.bat artisan test --compact --filter="extended model metadata"`
Expected: PASS

**Step 5: Commit**

```
feat: extend providers computed with blended price and model metadata
```

---

### Task 7: Rebuild the Blade view with Tailwind UI grid cards

**Files:**
- Modify: `resources/views/livewire/settings/ai-providers.blade.php`

**Step 1: Replace the entire Blade view**

Use the `@Skill('livewire-development')`, `@Skill('tailwindcss-development')`, and `@Skill('fluxui-development')` skills when implementing.

The new view structure:

```blade
<section class="w-full">
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('AI Provider')" :subheading="__('Provider aktivieren, Standard-Model festlegen und Failover-Reihenfolge konfigurieren.')" :wide="true">

        <div class="space-y-8" wire:sort="updateSortOrder">
            @foreach($this->providers as $slug => $provider)
                {{-- Provider Section --}}
                <div wire:key="provider-{{ $slug }}" wire:sort:item="{{ $slug }}" class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">

                    {{-- Provider Header --}}
                    <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-4 dark:border-zinc-800">
                        <div class="flex items-center gap-3">
                            @if($provider['activatable'] && $provider['is_enabled'])
                                <div wire:sort:handle class="cursor-grab rounded p-1 text-zinc-300 hover:bg-zinc-100 hover:text-zinc-500 dark:text-zinc-600 dark:hover:bg-zinc-700 dark:hover:text-zinc-400">
                                    <flux:icon.bars-3 class="size-4" />
                                </div>
                            @else
                                <div class="p-1"><div class="size-4"></div></div>
                            @endif

                            <div>
                                <flux:heading size="sm">{{ $provider['label'] }}</flux:heading>
                                @if(! $provider['activatable'])
                                    <flux:text class="text-xs! text-amber-600 dark:text-amber-400">{{ __('API-Key nicht konfiguriert (.env)') }}</flux:text>
                                @endif
                            </div>
                        </div>

                        <div class="flex items-center gap-4">
                            @if($provider['is_enabled'] && count($provider['models']) > 0)
                                <div wire:sort:ignore>
                                    <flux:select
                                        wire:change="setDefaultModel('{{ $slug }}', $event.target.value)"
                                        size="sm"
                                        class="max-w-xs"
                                    >
                                        @foreach($provider['models'] as $modelSlug => $model)
                                            <flux:select.option
                                                :value="$modelSlug"
                                                :selected="$provider['default_model'] === $modelSlug"
                                            >{{ $model['label'] }}</flux:select.option>
                                        @endforeach
                                    </flux:select>
                                </div>

                                <flux:button size="sm" variant="ghost" wire:click="openPriceEditor('{{ $slug }}')">
                                    {{ __('Preise') }}
                                </flux:button>
                            @endif

                            <div
                                x-data="{ enabled: @js($provider['is_enabled']) }"
                                x-on:click="if (!{{ $provider['activatable'] ? 'false' : 'true' }}) { enabled = !enabled; $wire.toggleProvider('{{ $slug }}') }"
                            >
                                <flux:switch x-model="enabled" :disabled="! $provider['activatable']" />
                            </div>
                        </div>
                    </div>

                    {{-- Model Cards Grid --}}
                    @if($provider['is_enabled'] && count($provider['models']) > 0)
                        <div class="p-5" wire:sort:ignore>
                            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 xl:grid-cols-3">
                                @foreach($provider['models'] as $modelSlug => $model)
                                    <div class="rounded-lg border border-zinc-100 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800">
                                        {{-- Model Header --}}
                                        <div class="flex items-start justify-between">
                                            <div>
                                                <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $model['label'] }}</p>
                                                <code class="text-xs text-zinc-500 dark:text-zinc-400">{{ $modelSlug }}</code>
                                            </div>
                                            {{-- Status Badge --}}
                                            @php
                                                $statusColors = match($model['status']) {
                                                    'current' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-400 dark:ring-emerald-500/20',
                                                    'legacy' => 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-500/20',
                                                    'preview' => 'bg-blue-50 text-blue-700 ring-blue-600/20 dark:bg-blue-500/10 dark:text-blue-400 dark:ring-blue-500/20',
                                                    default => 'bg-zinc-50 text-zinc-600 ring-zinc-500/10 dark:bg-zinc-400/10 dark:text-zinc-400 dark:ring-zinc-400/20',
                                                };
                                            @endphp
                                            <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset {{ $statusColors }}">
                                                {{ ucfirst($model['status']) }}
                                            </span>
                                        </div>

                                        {{-- Prices --}}
                                        <div class="mt-3 grid grid-cols-3 gap-2 border-t border-zinc-200/60 pt-3 dark:border-zinc-700">
                                            <div>
                                                <p class="text-xs text-zinc-500 dark:text-zinc-400">Input/1M</p>
                                                <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100">${{ number_format($model['input_price'], 2) }}</p>
                                            </div>
                                            <div>
                                                <p class="text-xs text-zinc-500 dark:text-zinc-400">Output/1M</p>
                                                <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100">${{ number_format($model['output_price'], 2) }}</p>
                                            </div>
                                            <div>
                                                <p class="text-xs text-zinc-500 dark:text-zinc-400">Blended/1M</p>
                                                <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100">${{ number_format($model['blended_price'], 2) }}</p>
                                            </div>
                                        </div>

                                        {{-- Specs --}}
                                        <div class="mt-3 grid grid-cols-2 gap-2 border-t border-zinc-200/60 pt-3 dark:border-zinc-700">
                                            <div>
                                                <p class="text-xs text-zinc-500 dark:text-zinc-400">Kontext</p>
                                                <p class="text-sm text-zinc-900 dark:text-zinc-100">{{ $model['context_window'] }}</p>
                                            </div>
                                            <div>
                                                <p class="text-xs text-zinc-500 dark:text-zinc-400">Max Output</p>
                                                <p class="text-sm text-zinc-900 dark:text-zinc-100">{{ $model['max_output'] }}</p>
                                            </div>
                                        </div>

                                        {{-- Feature Badges --}}
                                        <div class="mt-3 flex flex-wrap gap-1.5 border-t border-zinc-200/60 pt-3 dark:border-zinc-700">
                                            <span class="inline-flex items-center rounded-md bg-zinc-100 px-2 py-0.5 text-xs text-zinc-700 dark:bg-zinc-700 dark:text-zinc-300">JSON: {{ $model['json_support'] }}</span>
                                            @if($model['batch_discount'] !== '—')
                                                <span class="inline-flex items-center rounded-md bg-zinc-100 px-2 py-0.5 text-xs text-zinc-700 dark:bg-zinc-700 dark:text-zinc-300">Batch: {{ $model['batch_discount'] }}</span>
                                            @endif
                                            @if($model['cache_discount'] !== '—')
                                                <span class="inline-flex items-center rounded-md bg-zinc-100 px-2 py-0.5 text-xs text-zinc-700 dark:bg-zinc-700 dark:text-zinc-300">Cache: {{ $model['cache_discount'] }}</span>
                                            @endif
                                        </div>

                                        {{-- Footer: Suitability + Source --}}
                                        <div class="mt-3 flex items-center justify-between border-t border-zinc-200/60 pt-3 dark:border-zinc-700">
                                            @php
                                                $suitabilityColors = match($model['suitability']) {
                                                    'high' => 'text-emerald-600 dark:text-emerald-400',
                                                    'medium' => 'text-amber-600 dark:text-amber-400',
                                                    'low' => 'text-red-600 dark:text-red-400',
                                                    default => 'text-zinc-500',
                                                };
                                                $suitabilityLabel = match($model['suitability']) {
                                                    'high' => __('Hoch'),
                                                    'medium' => __('Mittel'),
                                                    'low' => __('Niedrig'),
                                                    default => '—',
                                                };
                                            @endphp
                                            <span class="text-xs font-medium {{ $suitabilityColors }}">Eignung: {{ $suitabilityLabel }}</span>
                                            @if($model['source_url'])
                                                <a href="{{ $model['source_url'] }}" target="_blank" rel="noopener" class="text-xs text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-300">
                                                    Quelle &rarr;
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @elseif(! $provider['is_enabled'])
                        <div class="px-5 py-4 opacity-50">
                            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Provider deaktiviert') }}</p>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Keep existing Price Editing Modal --}}
        <flux:modal name="edit-prices" class="md:w-96">
            {{-- ... existing modal content unchanged ... --}}
        </flux:modal>

    </x-settings.layout>
</section>
```

**Step 2: Verify page renders**

Run: `php.bat artisan test --compact --filter="ai providers settings page is displayed"`
Expected: PASS

**Step 3: Add visual assertion test**

In `tests/Feature/Settings/AiProvidersTest.php`:

```php
test('ai providers page shows model metadata', function () {
    config()->set('ai.providers.deepseek.key', 'test-key');

    Livewire::test(AiProviders::class)
        ->assertSee('DeepSeek Chat')
        ->assertSee('deepseek-chat')
        ->assertSee('128K')
        ->assertSee('Eignung');
});
```

**Step 4: Run test**

Run: `php.bat artisan test --compact --filter="shows model metadata"`
Expected: PASS

**Step 5: Commit**

```
feat: rebuild AI providers page with Tailwind UI grid cards
```

---

### Task 8: Run full test suite and fix any remaining issues

**Files:**
- All modified files from previous tasks

**Step 1: Run all AI provider related tests**

Run: `php.bat artisan test --compact --filter="AiProvider"`

**Step 2: Run full test suite**

Run: `php.bat artisan test --compact`

**Step 3: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 4: Fix any failures**

Address any test failures or lint issues.

**Step 5: Final commit**

```
chore: fix lint and test issues from AI provider redesign
```
