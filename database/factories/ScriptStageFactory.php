<?php

namespace Database\Factories;

use App\Enums\StageStatus;
use App\Models\Script;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ScriptStage>
 */
class ScriptStageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'script_id' => Script::factory(),
            'stage_number' => 1,
            'name' => 'Aufwärmphase und Vertrauensaufbau',
            'generated_text' => null,
            'status' => StageStatus::Pending,
            'example_count' => 3,
        ];
    }

    public function generated(): static
    {
        return $this->state(fn () => [
            'status' => StageStatus::Generated,
            'generated_text' => fake()->paragraph(3),
        ]);
    }

    /**
     * @param  array<string, mixed>  $kernel
     */
    public function withKernelSnapshot(array $kernel): static
    {
        return $this->state(fn () => [
            'empathy_kernel_snapshot' => $kernel,
            'empathy_kernel_hash' => hash('sha256', json_encode($kernel)),
        ]);
    }
}
