<?php

namespace Database\Factories;

use App\Enums\CustomerMood;
use App\Enums\Formality;
use App\Enums\SalesTone;
use App\Enums\ScriptStatus;
use App\Enums\SpeechType;
use App\Models\EmpathyMap;
use App\Models\Industry;
use App\Models\Product;
use App\Models\TargetAudience;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Script>
 */
class ScriptFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->sentence(3),
            'speech_type' => SpeechType::VerkaufsleitfadenPos,
            'formality' => Formality::Sie,
            'customer_mood' => CustomerMood::Skeptisch,
            'sales_tone' => SalesTone::Balanced,
            'customer_need' => null,
            'fuchs_intensity' => 3,
            'industry_id' => Industry::factory(),
            'product_id' => Product::factory(),
            'target_audience_id' => TargetAudience::factory(),
            'status' => ScriptStatus::Draft,
            'ai_provider' => 'deepseek',
        ];
    }

    public function generating(): static
    {
        return $this->state(fn () => ['status' => ScriptStatus::Generating]);
    }

    public function complete(): static
    {
        return $this->state(fn () => ['status' => ScriptStatus::Complete]);
    }

    public function withEmpathyMap(): static
    {
        return $this->state(fn () => [
            'empathy_map_id' => EmpathyMap::factory(),
        ]);
    }
}
