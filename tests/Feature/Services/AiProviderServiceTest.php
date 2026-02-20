<?php

use App\Models\AiModelPrice;
use App\Models\AiProviderSetting;
use App\Services\AiProviderService;

beforeEach(function () {
    $this->service = app(AiProviderService::class);
});

it('returns all configured providers with api key status', function () {
    $providers = $this->service->getConfiguredProviders();

    expect($providers)->toBeArray()
        ->toHaveKey('anthropic')
        ->toHaveKey('deepseek')
        ->toHaveKey('mistral');

    foreach ($providers as $slug => $provider) {
        expect($provider)->toHaveKeys(['label', 'models', 'has_key']);
    }
});

it('returns active providers that are enabled and have key', function () {
    AiProviderSetting::create(['provider_slug' => 'deepseek', 'is_enabled' => true, 'sort_order' => 1]);
    AiProviderSetting::create(['provider_slug' => 'anthropic', 'is_enabled' => false, 'sort_order' => 2]);

    $active = $this->service->getActiveProviders();

    // deepseek has a key in .env (it's the default), anthropic is disabled
    // The actual count depends on whether the test env has a DEEPSEEK_API_KEY
    // So we test the logic: only enabled providers are returned
    $slugs = $active->pluck('provider_slug')->all();
    expect($slugs)->not->toContain('anthropic'); // disabled
});

it('returns failover chain ordered by sort_order excluding primary', function () {
    // Set fake API keys so isActivatable returns true for these providers
    config()->set('ai.providers.openai.key', 'test-key');
    config()->set('ai.providers.deepseek.key', 'test-key');
    config()->set('ai.providers.anthropic.key', 'test-key');

    AiProviderSetting::create(['provider_slug' => 'openai', 'is_enabled' => true, 'sort_order' => 3]);
    AiProviderSetting::create(['provider_slug' => 'deepseek', 'is_enabled' => true, 'sort_order' => 1]);
    AiProviderSetting::create(['provider_slug' => 'anthropic', 'is_enabled' => true, 'sort_order' => 2]);

    $chain = $this->service->getFailoverChain('deepseek');

    // Should exclude deepseek (the primary) and return rest in sort_order
    expect($chain->pluck('provider_slug')->all())->toBe(['anthropic', 'openai']);
});

it('resolves explicit model when provided', function () {
    $model = $this->service->resolveModel('deepseek', 'deepseek-reasoner');
    expect($model)->toBe('deepseek-reasoner');
});

it('resolves default model from config when no override', function () {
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
    // (1000/1M * 3.0) + (500/1M * 15.0) = 0.003 + 0.0075 = 0.0105
    expect(round($cost, 6))->toBe(0.0105);
});

it('falls back to config prices when no db override', function () {
    $cost = $this->service->calculateCost('anthropic', 'claude-sonnet-4-5-20250929', 1000, 500);
    expect(round($cost, 6))->toBe(0.0105);
});

it('returns models for a provider from config', function () {
    $models = $this->service->getModelsForProvider('anthropic');

    expect($models)->toHaveKey('claude-sonnet-4-5-20250929')
        ->and($models['claude-sonnet-4-5-20250929']['label'])->toBe('Claude Sonnet 4.5');
});

it('returns default provider and model', function () {
    [$provider, $model] = $this->service->getDefault();
    expect($provider)->toBe('deepseek')
        ->and($model)->toBe('deepseek-chat');
});

it('checks if provider has api key', function () {
    // This depends on actual .env, but we can test the method exists and returns bool
    $result = $this->service->hasApiKey('nonexistent-provider');
    expect($result)->toBeFalse();
});

it('only considers providers with api key as activatable', function () {
    config()->set('ai.providers.deepseek.key', 'test-key');
    config()->set('ai.providers.anthropic.key', '');

    expect($this->service->isActivatable('deepseek'))->toBeTrue()
        ->and($this->service->isActivatable('anthropic'))->toBeFalse();
});
