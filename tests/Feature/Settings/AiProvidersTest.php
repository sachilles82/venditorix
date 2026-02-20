<?php

use App\Livewire\Settings\AiProviders;
use App\Models\AiModelPrice;
use App\Models\AiProviderSetting;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('ai providers settings page is displayed', function () {
    $this->get('/settings/ai-providers')->assertOk();
});

test('ai providers page renders the livewire component', function () {
    Livewire::test(AiProviders::class)
        ->assertStatus(200)
        ->assertSee('AI Provider');
});

test('ai providers page shows all configured providers', function () {
    Livewire::test(AiProviders::class)
        ->assertSee('Anthropic')
        ->assertSee('DeepSeek')
        ->assertSee('OpenAI');
});

test('can enable a provider with api key', function () {
    config()->set('ai.providers.deepseek.key', 'test-key');
    AiProviderSetting::create(['provider_slug' => 'deepseek', 'is_enabled' => false, 'sort_order' => 1]);

    Livewire::test(AiProviders::class)
        ->call('toggleProvider', 'deepseek')
        ->assertHasNoErrors();

    expect(AiProviderSetting::where('provider_slug', 'deepseek')->first()->is_enabled)->toBeTrue();
});

test('can disable an enabled provider', function () {
    config()->set('ai.providers.deepseek.key', 'test-key');
    AiProviderSetting::create(['provider_slug' => 'deepseek', 'is_enabled' => true, 'sort_order' => 1]);

    Livewire::test(AiProviders::class)
        ->call('toggleProvider', 'deepseek')
        ->assertHasNoErrors();

    expect(AiProviderSetting::where('provider_slug', 'deepseek')->first()->is_enabled)->toBeFalse();
});

test('cannot enable a provider without api key', function () {
    config()->set('ai.providers.mistral.key', '');

    Livewire::test(AiProviders::class)
        ->call('toggleProvider', 'mistral');

    $setting = AiProviderSetting::where('provider_slug', 'mistral')->first();
    expect($setting)->toBeNull();
});

test('can set default model for a provider', function () {
    Livewire::test(AiProviders::class)
        ->call('setDefaultModel', 'anthropic', 'claude-opus-4-20250514')
        ->assertHasNoErrors();

    expect(AiProviderSetting::where('provider_slug', 'anthropic')->first()->default_model)
        ->toBe('claude-opus-4-20250514');
});

test('can update sort order', function () {
    AiProviderSetting::create(['provider_slug' => 'deepseek', 'is_enabled' => true, 'sort_order' => 0]);
    AiProviderSetting::create(['provider_slug' => 'anthropic', 'is_enabled' => true, 'sort_order' => 1]);

    Livewire::test(AiProviders::class)
        ->call('updateSortOrder', 'anthropic', 0)
        ->assertHasNoErrors();

    expect(AiProviderSetting::where('provider_slug', 'anthropic')->first()->sort_order)->toBe(0)
        ->and(AiProviderSetting::where('provider_slug', 'deepseek')->first()->sort_order)->toBe(1);
});

test('can open price editor and save prices', function () {
    config()->set('ai.providers.anthropic.key', 'test-key');
    AiProviderSetting::create(['provider_slug' => 'anthropic', 'is_enabled' => true, 'sort_order' => 1]);

    $component = Livewire::test(AiProviders::class);
    $component->call('openPriceEditor', 'anthropic');
    $component->set('editingPrices.claude-sonnet-4-5-20250929.input', '5.0000');
    $component->set('editingPrices.claude-sonnet-4-5-20250929.output', '20.0000');
    $component->call('savePrices');

    $price = AiModelPrice::where('provider_slug', 'anthropic')
        ->where('model_slug', 'claude-sonnet-4-5-20250929')
        ->first();

    expect($price)->not->toBeNull()
        ->and((float) $price->input_price_per_1m)->toBe(5.0)
        ->and((float) $price->output_price_per_1m)->toBe(20.0);
});

test('providers with api key are auto-activated on page load', function () {
    config()->set('ai.providers.deepseek.key', 'test-key');
    config()->set('ai.providers.anthropic.key', 'test-key');
    config()->set('ai.providers.openai.key', '');

    expect(AiProviderSetting::count())->toBe(0);

    Livewire::test(AiProviders::class);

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

test('providers computed includes extended model metadata', function () {
    config()->set('ai.providers.deepseek.key', 'test-key');

    $component = Livewire::test(AiProviders::class);
    $providers = $component->instance()->providers();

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

test('ai providers page shows model metadata in cards', function () {
    config()->set('ai.providers.deepseek.key', 'test-key');

    Livewire::test(AiProviders::class)
        ->assertSee('DeepSeek Chat')
        ->assertSee('128K')
        ->assertSee('/1M');
});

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

test('ai providers page shows priority labels', function () {
    config()->set('ai.providers.anthropic.key', 'test-key');
    config()->set('ai.providers.deepseek.key', 'test-key');

    AiProviderSetting::create(['provider_slug' => 'anthropic', 'is_enabled' => true, 'sort_order' => 0]);
    AiProviderSetting::create(['provider_slug' => 'deepseek', 'is_enabled' => true, 'sort_order' => 1]);

    Livewire::test(AiProviders::class)
        ->assertSee('Primär')
        ->assertSee('Fallback');
});

test('ai providers page shows selected model with badge', function () {
    config()->set('ai.providers.deepseek.key', 'test-key');
    AiProviderSetting::create(['provider_slug' => 'deepseek', 'is_enabled' => true, 'sort_order' => 0, 'default_model' => 'deepseek-chat']);

    Livewire::test(AiProviders::class)
        ->assertSee('DeepSeek Chat')
        ->assertSee('DeepSeek Reasoner')
        ->assertSee('ausgewählt')
        ->assertSee('verfügbar');
});

test('unauthenticated users cannot access ai providers settings', function () {
    auth()->logout();

    $this->get('/settings/ai-providers')->assertRedirect('/login');
});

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
