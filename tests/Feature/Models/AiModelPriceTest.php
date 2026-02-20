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
