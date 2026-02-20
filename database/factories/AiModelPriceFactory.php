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
