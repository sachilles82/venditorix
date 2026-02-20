<?php

namespace Database\Factories;

use App\Models\AiProviderSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AiProviderSetting> */
class AiProviderSettingFactory extends Factory
{
    protected $model = AiProviderSetting::class;

    public function definition(): array
    {
        return [
            'provider_slug' => fake()->unique()->randomElement(['anthropic', 'openai', 'deepseek', 'gemini', 'mistral', 'qwen']),
            'is_enabled' => true,
            'default_model' => null,
            'sort_order' => 0,
        ];
    }

    public function disabled(): static
    {
        return $this->state(fn () => ['is_enabled' => false]);
    }
}
