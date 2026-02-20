<?php

namespace Database\Factories;

use App\Enums\GenerationType;
use App\Models\ScriptStage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\GenerationLog> */
class GenerationLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'script_stage_id' => ScriptStage::factory(),
            'generation_type' => GenerationType::Initial,
            'ai_provider' => 'deepseek',
            'ai_model' => 'deepseek-chat',
            'prompt_tokens' => fake()->numberBetween(500, 5000),
            'completion_tokens' => fake()->numberBetween(200, 2000),
            'total_cost' => fake()->randomFloat(6, 0.0001, 0.05),
            'duration_ms' => fake()->numberBetween(1000, 30000),
        ];
    }
}
