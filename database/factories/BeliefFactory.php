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

    /**
     * @param  array{principle?: string, folk_rule?: string, suggestion?: string, reframe_version?: string}|string  $logic
     */
    public function withReframeLogic(array|string $logic): static
    {
        if (is_string($logic)) {
            $logic = ['suggestion' => $logic, 'reframe_version' => 'v1'];
        }

        return $this->state(fn () => ['positive_reframe_logic' => $logic]);
    }

    public function withReframeLogicV2(string $principle = 'Dauerhafte Beziehungen leben von gegenseitigem Nutzen.', string $folkRule = 'Wo nur einer verdient, kauft bald keiner mehr.'): static
    {
        return $this->state(fn () => [
            'positive_reframe_logic' => [
                'principle' => $principle,
                'folk_rule' => $folkRule,
                'reframe_version' => 'v2',
            ],
        ]);
    }

    public function forUser(User $user): static
    {
        return $this->state(fn () => ['user_id' => $user->id]);
    }
}
