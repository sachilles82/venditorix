<?php

namespace Database\Factories;

use App\Models\BenchmarkResult;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\BenchmarkEvaluation> */
class BenchmarkEvaluationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'benchmark_result_id' => BenchmarkResult::factory()->completed(),
            'scores' => [
                'gedankenlesen_effekt' => fake()->numberBetween(1, 5),
                'belief_stimmigkeit' => fake()->numberBetween(1, 5),
                'natuerlichkeit' => fake()->numberBetween(1, 5),
                'zielgruppen_passung' => fake()->numberBetween(1, 5),
                'dramaturgie' => fake()->numberBetween(1, 5),
                'formeltreue' => fake()->numberBetween(1, 5),
            ],
            'summary' => fake()->sentence(),
            'overall' => fake()->randomFloat(1, 1, 5),
            'cost' => fake()->randomFloat(6, 0.001, 0.05),
            'provider' => 'anthropic',
            'model' => 'claude-sonnet-4-6',
            'tokens' => fake()->numberBetween(1000, 5000),
        ];
    }
}
