<?php

namespace Database\Factories;

use App\Enums\BenchmarkRunStatus;
use App\Models\BenchmarkScenario;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\BenchmarkRun> */
class BenchmarkRunFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'benchmark_scenario_id' => BenchmarkScenario::factory(),
            'status' => BenchmarkRunStatus::Pending,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn () => ['status' => BenchmarkRunStatus::Completed]);
    }
}
