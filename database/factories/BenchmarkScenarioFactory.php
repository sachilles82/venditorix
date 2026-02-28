<?php

namespace Database\Factories;

use App\Enums\CustomerMood;
use App\Enums\CustomerNeed;
use App\Enums\ExampleSize;
use App\Enums\Formality;
use App\Enums\SalesTone;
use App\Enums\SpeechType;
use App\Models\Industry;
use App\Models\Product;
use App\Models\TargetAudience;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\BenchmarkScenario> */
class BenchmarkScenarioFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'industry_id' => Industry::factory(),
            'product_id' => Product::factory(),
            'target_audience_id' => TargetAudience::factory(),
            'formality' => Formality::Sie,
            'customer_mood' => CustomerMood::Skeptisch,
            'sales_tone' => SalesTone::Balanced,
            'customer_need' => null,
            'speech_type' => SpeechType::VerkaufsleitfadenPos,
            'example_count' => 3,
            'example_size' => ExampleSize::Mittel,
            'fuchs_intensity' => 3,
            'empathy_map_id' => null,
            'is_seeded' => false,
        ];
    }

    public function withNeed(CustomerNeed $need): static
    {
        return $this->state(fn () => ['customer_need' => $need]);
    }

    public function seeded(): static
    {
        return $this->state(fn () => ['is_seeded' => true]);
    }

    /**
     * @param  array<string, mixed>  $kernel
     */
    public function withEmpathyFixture(array $kernel): static
    {
        return $this->state(fn () => [
            'empathy_kernel_fixture' => $kernel,
        ]);
    }

    public function withEmpathyMap(\App\Models\EmpathyMap $map): static
    {
        return $this->state(fn () => ['empathy_map_id' => $map->id]);
    }
}
