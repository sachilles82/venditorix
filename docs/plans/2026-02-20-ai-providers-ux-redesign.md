# AI Providers UX Redesign Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Redesign AI Providers settings page: card-based model selection with badges, accordion layout, compact horizontal stats, per-model price editing, segmented visibility toggle, and provider priority labels.

**Architecture:** Modify the existing `AiProviders` Livewire component and its Blade view. Add `priority_label` to the computed `providers()` array. Add single-model price editing support. Rewrite the Blade view using `flux:accordion` for collapsibility, `flux:radio.group variant="segmented"` for visibility toggle, `flux:badge` for priority and model selection.

**Tech Stack:** Livewire 4, Flux UI Pro v2, Tailwind CSS v4, Pest 4

---

### Task 1: Write tests for priority label computation

**Files:**
- Modify: `tests/Feature/Settings/AiProvidersTest.php`

**Step 1: Write the failing test**

Add at the end of the test file:

```php
test('providers computed includes priority labels for enabled providers', function () {
    config()->set('ai.providers.anthropic.key', 'test-key');
    config()->set('ai.providers.deepseek.key', 'test-key');
    config()->set('ai.providers.openai.key', 'test-key');
    config()->set('ai.providers.gemini.key', '');
    config()->set('ai.providers.mistral.key', '');

    AiProviderSetting::create(['provider_slug' => 'anthropic', 'is_enabled' => true, 'sort_order' => 0]);
    AiProviderSetting::create(['provider_slug' => 'deepseek', 'is_enabled' => true, 'sort_order' => 1]);
    AiProviderSetting::create(['provider_slug' => 'openai', 'is_enabled' => true, 'sort_order' => 2]);

    $component = Livewire::test(AiProviders::class);
    $providers = $component->instance()->providers();

    expect($providers['anthropic']['priority_label'])->toBe('Primär')
        ->and($providers['deepseek']['priority_label'])->toBe('Fallback')
        ->and($providers['openai']['priority_label'])->toBe('Fallback 2');
});

test('priority labels skip disabled providers', function () {
    config()->set('ai.providers.anthropic.key', 'test-key');
    config()->set('ai.providers.deepseek.key', 'test-key');
    config()->set('ai.providers.openai.key', 'test-key');

    AiProviderSetting::create(['provider_slug' => 'anthropic', 'is_enabled' => true, 'sort_order' => 0]);
    AiProviderSetting::create(['provider_slug' => 'deepseek', 'is_enabled' => false, 'sort_order' => 1]);
    AiProviderSetting::create(['provider_slug' => 'openai', 'is_enabled' => true, 'sort_order' => 2]);

    $component = Livewire::test(AiProviders::class);
    $providers = $component->instance()->providers();

    expect($providers['anthropic']['priority_label'])->toBe('Primär')
        ->and($providers['deepseek']['priority_label'])->toBeNull()
        ->and($providers['openai']['priority_label'])->toBe('Fallback');
});
```

**Step 2: Run tests to verify they fail**

Run: `php.bat artisan test --compact --filter="priority"`
Expected: FAIL — `priority_label` key does not exist

---

### Task 2: Implement priority labels in providers()

**Files:**
- Modify: `app/Livewire/Settings/AiProviders.php:75-89`

**Step 1: Add priority label computation**

After the `uasort($result, ...)` call on line 87, add priority label assignment. The full block from line 87 to the return becomes:

```php
        uasort($result, fn ($a, $b) => $a['sort_order'] <=> $b['sort_order']);

        $enabledIndex = 0;
        foreach ($result as $slug => &$provider) {
            if ($provider['is_enabled']) {
                $provider['priority_label'] = match ($enabledIndex) {
                    0 => 'Primär',
                    1 => 'Fallback',
                    default => 'Fallback ' . $enabledIndex,
                };
                $enabledIndex++;
            } else {
                $provider['priority_label'] = null;
            }
        }
        unset($provider);

        return $result;
```

Also update the PHPDoc return type on line 37 to include `priority_label: string|null`.

**Step 2: Run tests to verify they pass**

Run: `php.bat artisan test --compact --filter="priority"`
Expected: PASS

**Step 3: Run all existing tests to check for regressions**

Run: `php.bat artisan test --compact --filter="AiProviders"`
Expected: All PASS

**Step 4: Commit**

```bash
git add app/Livewire/Settings/AiProviders.php tests/Feature/Settings/AiProvidersTest.php
git commit -m "feat: add priority labels to AI provider computed property"
```

---

### Task 3: Write tests for single-model price editing

**Files:**
- Modify: `tests/Feature/Settings/AiProvidersTest.php`

**Step 1: Write the failing test**

```php
test('can open single model price editor and save', function () {
    config()->set('ai.providers.anthropic.key', 'test-key');
    AiProviderSetting::create(['provider_slug' => 'anthropic', 'is_enabled' => true, 'sort_order' => 1]);

    $component = Livewire::test(AiProviders::class);
    $component->call('openSinglePriceEditor', 'anthropic', 'claude-sonnet-4-6');

    expect($component->get('editingProvider'))->toBe('anthropic')
        ->and($component->get('editingModel'))->toBe('claude-sonnet-4-6');

    $component->set('editingPrices.claude-sonnet-4-6.input', '4.0000');
    $component->set('editingPrices.claude-sonnet-4-6.output', '18.0000');
    $component->call('savePrices');

    $price = AiModelPrice::where('provider_slug', 'anthropic')
        ->where('model_slug', 'claude-sonnet-4-6')
        ->first();

    expect($price)->not->toBeNull()
        ->and((float) $price->input_price_per_1m)->toBe(4.0)
        ->and((float) $price->output_price_per_1m)->toBe(18.0);
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter="single model price"`
Expected: FAIL — method `openSinglePriceEditor` does not exist

---

### Task 4: Implement single-model price editor backend

**Files:**
- Modify: `app/Livewire/Settings/AiProviders.php`

**Step 1: Add editingModel property**

After line 16 (`public array $editingPrices = [];`), add:

```php
    public ?string $editingModel = null;
```

**Step 2: Add openSinglePriceEditor method**

After the `openPriceEditor` method (after line 159), add:

```php
    public function openSinglePriceEditor(string $providerSlug, string $modelSlug): void
    {
        $this->editingProvider = $providerSlug;
        $this->editingModel = $modelSlug;
        $this->editingPrices = [];

        $provider = $this->providers[$providerSlug] ?? null;
        $model = $provider['models'][$modelSlug] ?? null;
        if (! $model) {
            return;
        }

        $this->editingPrices[$modelSlug] = [
            'input' => number_format($model['input_price'], 4, '.', ''),
            'output' => number_format($model['output_price'], 4, '.', ''),
        ];

        $this->modal('edit-single-price')->show();
    }
```

**Step 3: Update savePrices to handle single-model mode**

Replace the existing `savePrices` method (lines 161-182) with:

```php
    public function savePrices(): void
    {
        if (! $this->editingProvider) {
            return;
        }

        foreach ($this->editingPrices as $modelSlug => $prices) {
            AiModelPrice::updateOrCreate(
                ['provider_slug' => $this->editingProvider, 'model_slug' => $modelSlug],
                [
                    'input_price_per_1m' => $prices['input'],
                    'output_price_per_1m' => $prices['output'],
                ],
            );
        }

        $modalName = $this->editingModel ? 'edit-single-price' : 'edit-prices';

        $this->editingProvider = null;
        $this->editingModel = null;
        $this->editingPrices = [];
        unset($this->providers);

        $this->modal($modalName)->close();
    }
```

**Step 4: Run tests**

Run: `php.bat artisan test --compact --filter="AiProviders"`
Expected: All PASS (including old `can open price editor and save prices` test and new single-model test)

**Step 5: Commit**

```bash
git add app/Livewire/Settings/AiProviders.php tests/Feature/Settings/AiProvidersTest.php
git commit -m "feat: add single-model price editing support"
```

---

### Task 5: Rewrite Blade view — Accordion + Header + Compact Cards

**Files:**
- Rewrite: `resources/views/livewire/settings/ai-providers.blade.php`

**Step 1: Rewrite the complete Blade view**

Replace the entire file content with the new design. Key structural changes:

1. **Outer wrapper**: `flux:accordion transition` replaces the `div wire:sort`
2. **Each provider**: `flux:accordion.item` with custom heading
3. **Provider header** contains:
   - Drag handle (only when enabled, inside `wire:sort:handle`)
   - Provider name + API key warning
   - Priority badge (`flux:badge` with color based on priority_label)
   - Summary line: selected model label + blended price (visible always, helps when collapsed)
   - Segmented radio (`flux:radio.group variant="segmented"` with eye/eye-slash) replacing the switch
4. **Accordion content** contains the model cards grid
5. **Model cards** are compact:
   - Row 1: Model label + status badge + edit icon button
   - Row 2: model slug as code
   - Row 3: Stats in one horizontal row using flex: `In $X | Out $Y | Blend $Z | Ctx 200K | Max 64K`
   - Row 4: Feature badges (JSON, Batch, Cache)
   - Row 5: Suitability + source link
   - Row 6: Clickable selection badge — calls `setDefaultModel` on click
6. **Single-model price modal** (`flux:modal name="edit-single-price"`)

The `wire:sort` directive stays on the outer accordion wrapper for drag-to-reorder.

Full template structure (skeleton — the implementer should reference the current file for exact Tailwind classes):

```blade
<section class="w-full">
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('AI Provider')" :subheading="__('...')" :wide="true">

        <div wire:sort="updateSortOrder">
            <flux:accordion transition>
                @foreach($this->providers as $slug => $provider)
                    <flux:accordion.item wire:key="provider-{{ $slug }}" :expanded="$provider['is_enabled']">
                        <flux:accordion.heading>
                            <div class="flex w-full items-center justify-between" wire:sort:item="{{ $slug }}">
                                <div class="flex items-center gap-3">
                                    {{-- Drag handle --}}
                                    @if($provider['activatable'] && $provider['is_enabled'])
                                        <div wire:sort:handle class="...">
                                            <flux:icon.bars-3 class="size-4" />
                                        </div>
                                    @endif

                                    <div>
                                        <flux:heading size="sm">{{ $provider['label'] }}</flux:heading>
                                        @if(! $provider['activatable'])
                                            <flux:text class="text-xs! text-amber-600 dark:text-amber-400">
                                                {{ __('API-Key nicht konfiguriert (.env)') }}
                                            </flux:text>
                                        @endif
                                    </div>

                                    {{-- Priority badge --}}
                                    @if($provider['priority_label'])
                                        @php
                                            $badgeColor = match($provider['priority_label']) {
                                                'Primär' => 'lime',
                                                'Fallback' => 'amber',
                                                default => 'zinc',
                                            };
                                        @endphp
                                        <flux:badge :color="$badgeColor" size="sm">
                                            {{ $provider['priority_label'] }}
                                        </flux:badge>
                                    @endif
                                </div>

                                <div class="flex items-center gap-4">
                                    {{-- Summary: selected model + blended price --}}
                                    @if($provider['is_enabled'] && $provider['default_model'] && isset($provider['models'][$provider['default_model']]))
                                        @php $selectedModel = $provider['models'][$provider['default_model']]; @endphp
                                        <flux:text class="text-sm">
                                            {{ $selectedModel['label'] }} — ${{ number_format($selectedModel['blended_price'], 2) }}/1M
                                        </flux:text>
                                    @endif

                                    {{-- Visibility segmented radio --}}
                                    <div x-data="{ visible: @js($provider['is_enabled']) }" wire:sort:ignore
                                         x-on:click.stop>
                                        <flux:radio.group variant="segmented" size="sm"
                                            x-model="visible"
                                            x-on:change="$wire.toggleProvider('{{ $slug }}')"
                                            :disabled="! $provider['activatable']">
                                            <flux:radio :value="true" icon="eye" />
                                            <flux:radio :value="false" icon="eye-slash" />
                                        </flux:radio.group>
                                    </div>
                                </div>
                            </div>
                        </flux:accordion.heading>

                        <flux:accordion.content>
                            @if($provider['is_enabled'] && count($provider['models']) > 0)
                                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 xl:grid-cols-3" wire:sort:ignore>
                                    @foreach($provider['models'] as $modelSlug => $model)
                                        <div class="rounded-lg border border-zinc-100 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800">
                                            {{-- Header: label + status + edit --}}
                                            <div class="flex items-start justify-between">
                                                <div class="min-w-0">
                                                    <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $model['label'] }}</p>
                                                    <code class="text-xs text-zinc-500 dark:text-zinc-400">{{ $modelSlug }}</code>
                                                </div>
                                                <div class="flex shrink-0 items-center gap-2">
                                                    @php /* status badge colors same as current */ @endphp
                                                    <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset {{ $statusColors }}">
                                                        {{ ucfirst($model['status']) }}
                                                    </span>
                                                    <flux:button variant="ghost" size="xs" icon="pencil-square"
                                                        wire:click="openSinglePriceEditor('{{ $slug }}', '{{ $modelSlug }}')" />
                                                </div>
                                            </div>

                                            {{-- Stats horizontal --}}
                                            <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-zinc-200/60 pt-3 text-xs dark:border-zinc-700">
                                                <span><span class="text-zinc-500 dark:text-zinc-400">In</span> <span class="font-medium text-zinc-900 dark:text-zinc-100">${{ number_format($model['input_price'], 2) }}</span></span>
                                                <span><span class="text-zinc-500 dark:text-zinc-400">Out</span> <span class="font-medium text-zinc-900 dark:text-zinc-100">${{ number_format($model['output_price'], 2) }}</span></span>
                                                <span><span class="text-zinc-500 dark:text-zinc-400">Blend</span> <span class="font-medium text-zinc-900 dark:text-zinc-100">${{ number_format($model['blended_price'], 2) }}</span></span>
                                                <span><span class="text-zinc-500 dark:text-zinc-400">Ctx</span> <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $model['context_window'] }}</span></span>
                                                <span><span class="text-zinc-500 dark:text-zinc-400">Max</span> <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $model['max_output'] }}</span></span>
                                            </div>

                                            {{-- Feature badges --}}
                                            <div class="mt-3 flex flex-wrap gap-1.5 border-t border-zinc-200/60 pt-3 dark:border-zinc-700">
                                                <!-- same as current: JSON, Batch, Cache badges -->
                                            </div>

                                            {{-- Footer: suitability + source --}}
                                            <div class="mt-3 flex items-center justify-between border-t border-zinc-200/60 pt-3 dark:border-zinc-700">
                                                <!-- same as current: suitability + source link -->
                                            </div>

                                            {{-- Selection badge --}}
                                            <div class="mt-3 border-t border-zinc-200/60 pt-3 dark:border-zinc-700">
                                                @if($provider['default_model'] === $modelSlug)
                                                    <flux:badge color="lime" size="sm" class="cursor-default">
                                                        {{ __('Aktuelles Model') }} ✓
                                                    </flux:badge>
                                                @else
                                                    <button wire:click="setDefaultModel('{{ $slug }}', '{{ $modelSlug }}')" type="button">
                                                        <flux:badge color="amber" size="sm" class="cursor-pointer hover:opacity-80">
                                                            {{ __('Verfügbar') }}
                                                        </flux:badge>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @elseif(! $provider['is_enabled'])
                                <p class="text-sm text-zinc-500 dark:text-zinc-400 opacity-50">{{ __('Provider deaktiviert') }}</p>
                            @endif
                        </flux:accordion.content>
                    </flux:accordion.item>
                @endforeach
            </flux:accordion>
        </div>

        {{-- Keep existing bulk price modal for backward compat --}}
        <flux:modal name="edit-prices" class="md:w-96">
            <!-- existing modal content unchanged -->
        </flux:modal>

        {{-- NEW: Single model price modal --}}
        <flux:modal name="edit-single-price" class="md:w-80">
            <form wire:submit="savePrices" class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ __('Token-Preise bearbeiten') }}</flux:heading>
                </div>
                @if($editingProvider && $editingModel && isset($this->providers[$editingProvider]['models'][$editingModel]))
                    @php $editModel = $this->providers[$editingProvider]['models'][$editingModel]; @endphp
                    <div>
                        <flux:heading size="sm" class="mb-2">{{ $editModel['label'] }}</flux:heading>
                        <div class="grid grid-cols-2 gap-3">
                            <flux:input wire:model="editingPrices.{{ $editingModel }}.input"
                                :label="__('Input/1M')" type="number" step="0.0001" min="0" size="sm" />
                            <flux:input wire:model="editingPrices.{{ $editingModel }}.output"
                                :label="__('Output/1M')" type="number" step="0.0001" min="0" size="sm" />
                        </div>
                    </div>
                @endif
                <div class="flex justify-end gap-2">
                    <flux:button variant="ghost" x-on:click="$flux.modal('edit-single-price').close()">
                        {{ __('Abbrechen') }}
                    </flux:button>
                    <flux:button type="submit" variant="primary">{{ __('Speichern') }}</flux:button>
                </div>
            </form>
        </flux:modal>

    </x-settings.layout>
</section>
```

**Notes for implementer:**
- The `x-on:click.stop` on the segmented radio prevents accordion toggle when clicking visibility
- The `wire:sort` stays on the outer wrapper div, `wire:sort:item` on each provider heading
- The `flux:radio.group` for visibility uses Alpine `x-model` and `x-on:change` to call `toggleProvider`
- If `flux:radio.group` value binding with boolean `true`/`false` causes issues, use string `"1"`/`"0"` and cast accordingly
- Keep the existing bulk `edit-prices` modal intact — the `openPriceEditor` method still works

**Step 2: Run Livewire render test**

Run: `php.bat artisan test --compact --filter="AiProviders"`
Expected: All PASS

**Step 3: Commit**

```bash
git add resources/views/livewire/settings/ai-providers.blade.php
git commit -m "feat: redesign AI providers page with accordion, compact cards, priority labels"
```

---

### Task 6: Write view-level tests for new UI elements

**Files:**
- Modify: `tests/Feature/Settings/AiProvidersTest.php`

**Step 1: Add tests for new UI elements**

```php
test('ai providers page shows priority labels', function () {
    config()->set('ai.providers.anthropic.key', 'test-key');
    config()->set('ai.providers.deepseek.key', 'test-key');

    AiProviderSetting::create(['provider_slug' => 'anthropic', 'is_enabled' => true, 'sort_order' => 0]);
    AiProviderSetting::create(['provider_slug' => 'deepseek', 'is_enabled' => true, 'sort_order' => 1]);

    Livewire::test(AiProviders::class)
        ->assertSee('Primär')
        ->assertSee('Fallback');
});

test('ai providers page shows selection badges on model cards', function () {
    config()->set('ai.providers.deepseek.key', 'test-key');
    AiProviderSetting::create(['provider_slug' => 'deepseek', 'is_enabled' => true, 'sort_order' => 0, 'default_model' => 'deepseek-chat']);

    Livewire::test(AiProviders::class)
        ->assertSee('Aktuelles Model')
        ->assertSee('Verfügbar');
});
```

**Step 2: Run tests**

Run: `php.bat artisan test --compact --filter="AiProviders"`
Expected: All PASS

**Step 3: Commit**

```bash
git add tests/Feature/Settings/AiProvidersTest.php
git commit -m "test: add tests for priority labels and model selection badges"
```

---

### Task 7: Run Pint + Final verification

**Step 1: Run Pint**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 2: Run full test suite**

Run: `php.bat artisan test --compact --filter="AiProviders"`
Expected: All PASS

**Step 3: Final commit if Pint made changes**

```bash
git add -A
git commit -m "style: apply Pint formatting"
```
