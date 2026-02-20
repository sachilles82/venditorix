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

test('unauthenticated users cannot access ai providers settings', function () {
    auth()->logout();

    $this->get('/settings/ai-providers')->assertRedirect('/login');
});
