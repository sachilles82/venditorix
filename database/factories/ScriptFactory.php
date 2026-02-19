<?php

namespace Database\Factories;

use App\Enums\ScriptStatus;
use App\Models\Industry;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Script>
 */
class ScriptFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->sentence(3),
            'speech_type' => 'nk-pos',
            'industry_id' => Industry::factory(),
            'product_id' => Product::factory(),
            'target_audience' => fake()->sentence(2),
            'customer_concerns' => [fake()->sentence(), fake()->sentence()],
            'status' => ScriptStatus::Draft,
            'ai_provider' => 'deepseek',
        ];
    }

    public function generating(): static
    {
        return $this->state(fn () => ['status' => ScriptStatus::Generating]);
    }

    public function complete(): static
    {
        return $this->state(fn () => ['status' => ScriptStatus::Complete]);
    }
}
