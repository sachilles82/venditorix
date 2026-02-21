<?php

namespace Database\Factories;

use App\Enums\BenchmarkResultStatus;
use App\Enums\ExampleSize;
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
            'example_size' => ExampleSize::Mittel,
            'status' => BenchmarkResultStatus::Pending,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => BenchmarkResultStatus::Completed,
            'started_at' => fake()->dateTimeBetween('-1 hour', '-1 minute'),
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
            'user_rating' => fake()->randomElement([null, 1, 2, 3, 4, 5]),
            'generated_blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz Wirklichkeit 1', 'content' => 'Test A1'],
                ['block_type' => 'B', 'label' => 'Wahrnehmungsbruecke Wirklichkeit 1', 'content' => 'Test B1'],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz Wirklichkeit 1', 'content' => 'Test C1'],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag Wirklichkeit 1', 'content' => 'Test D1'],
                ['block_type' => 'A', 'label' => 'Startsequenz Wirklichkeit 2', 'content' => 'Test A2'],
                ['block_type' => 'B', 'label' => 'Wahrnehmungsbruecke Wirklichkeit 2', 'content' => 'Test B2'],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz Wirklichkeit 2', 'content' => 'Test C2'],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag Wirklichkeit 2', 'content' => 'Test D2'],
                ['block_type' => 'A', 'label' => 'Startsequenz Wirklichkeit 3', 'content' => 'Test A3'],
                ['block_type' => 'B', 'label' => 'Wahrnehmungsbruecke Wirklichkeit 3', 'content' => 'Test B3'],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz Wirklichkeit 3', 'content' => 'Test C3'],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag Wirklichkeit 3', 'content' => 'Test D3'],
            ],
        ]);
    }

    public function evaluated(): static
    {
        return $this->completed()->state(fn () => [
            'evaluation_scores' => [
                'ja_zwang' => fake()->numberBetween(1, 5),
                'belief_stimmigkeit' => fake()->numberBetween(1, 5),
                'natuerlichkeit' => fake()->numberBetween(1, 5),
                'zielgruppen_passung' => fake()->numberBetween(1, 5),
                'dramaturgie' => fake()->numberBetween(1, 5),
                'formeltreue' => fake()->numberBetween(1, 5),
            ],
            'evaluation_summary' => fake()->sentence(),
            'evaluation_overall' => fake()->randomFloat(1, 1, 5),
            'evaluation_cost' => fake()->randomFloat(6, 0.001, 0.05),
            'evaluation_provider' => 'anthropic',
            'evaluation_model' => 'claude-sonnet-4-6',
            'evaluation_tokens' => fake()->numberBetween(1000, 5000),
        ]);
    }
}
