<?php

namespace Database\Factories;

use App\Models\ScriptStage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\StageBlock>
 */
class StageBlockFactory extends Factory
{
    public function definition(): array
    {
        return [
            'script_stage_id' => ScriptStage::factory(),
            'block_type' => 'A',
            'label' => 'Startsequenz',
            'content' => fake()->sentence(),
            'sort_order' => 0,
            'is_user_edited' => false,
        ];
    }

    public function userEdited(): static
    {
        return $this->state(fn () => [
            'is_user_edited' => true,
            'original_content' => fake()->sentence(),
        ]);
    }
}
