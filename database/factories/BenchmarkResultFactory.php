<?php

namespace Database\Factories;

use App\Enums\BenchmarkResultStatus;
use App\Models\BenchmarkRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\BenchmarkResult> */
class BenchmarkResultFactory extends Factory
{
    public function definition(): array
    {
        return [
            'benchmark_run_id' => BenchmarkRun::factory(),
            'ai_provider' => 'deepseek',
            'ai_model' => 'deepseek-chat',
            'status' => BenchmarkResultStatus::Pending,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => BenchmarkResultStatus::Completed,
            'prompt_tokens' => fake()->numberBetween(500, 5000),
            'completion_tokens' => fake()->numberBetween(200, 2000),
            'total_cost' => fake()->randomFloat(6, 0.0001, 0.05),
            'duration_ms' => fake()->numberBetween(1000, 30000),
            'quality_score' => fake()->randomFloat(1, 0, 5),
            'quality_details' => [
                'has_valid_json' => true,
                'has_abcd_structure' => true,
                'formality_consistent' => true,
                'belief_referenced' => true,
                'block_count_correct' => true,
                'score' => 5,
            ],
            'generated_blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Test A'],
                ['block_type' => 'B', 'label' => 'Wahrnehmungsbruecke', 'content' => 'Test B'],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'Test C'],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'Test D'],
            ],
        ]);
    }
}
