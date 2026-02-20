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
