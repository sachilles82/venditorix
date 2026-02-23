<?php

namespace Database\Factories;

use App\Enums\BeliefScope;
use App\Enums\PsychologicalLayer;
use App\Models\Industry;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Belief>
 */
class BeliefFactory extends Factory
{
    public function definition(): array
    {
        return [
            'text' => fake()->sentence(),
            'scope' => BeliefScope::General,
            'psychological_layer' => PsychologicalLayer::Environment,
            'industry_id' => null,
            'product_id' => null,
            'user_id' => null,
        ];
    }

    public function general(): static
    {
        return $this->state(fn () => [
            'scope' => BeliefScope::General,
            'psychological_layer' => PsychologicalLayer::Environment,
            'industry_id' => null,
            'product_id' => null,
        ]);
    }

    public function forIndustry(Industry $industry): static
    {
        return $this->state(fn () => [
            'scope' => BeliefScope::Industry,
            'psychological_layer' => PsychologicalLayer::Experience,
            'industry_id' => $industry->id,
            'product_id' => null,
        ]);
    }

    public function forProduct(Product $product): static
    {
        return $this->state(fn () => [
            'scope' => BeliefScope::Product,
            'psychological_layer' => PsychologicalLayer::Values,
            'industry_id' => $product->industry_id,
            'product_id' => $product->id,
        ]);
    }

    public function environment(): static
    {
        return $this->state(fn () => ['psychological_layer' => PsychologicalLayer::Environment]);
    }

    public function experience(): static
    {
        return $this->state(fn () => ['psychological_layer' => PsychologicalLayer::Experience]);
    }

    public function values(): static
    {
        return $this->state(fn () => ['psychological_layer' => PsychologicalLayer::Values]);
    }

    public function withReframeLogic(string $logic): static
    {
        return $this->state(fn () => ['positive_reframe_logic' => $logic]);
    }

    public function forUser(User $user): static
    {
        return $this->state(fn () => ['user_id' => $user->id]);
    }
}
