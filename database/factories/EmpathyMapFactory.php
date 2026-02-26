<?php

namespace Database\Factories;

use App\Enums\BuyingStage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EmpathyMap>
 */
class EmpathyMapFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->sentence(3),
            'persona_name' => fake()->name(),
            'age_range' => '30-50',
            'product' => fake()->word(),
            'market' => 'B2C',
            'buying_stage' => BuyingStage::Vergleich,
            'data_sources' => null,
            'trust' => 3,
            'price_focus' => 3,
            'risk_aversion' => 3,
            'advice_need' => 3,
            'sees' => [['text' => 'viele ähnliche Angebote', 'evidence' => 'annahme']],
            'hears' => [['text' => 'Freunde warnen vor Fehlkäufen', 'evidence' => 'annahme']],
            'says_does' => [['text' => 'vergleicht lange', 'evidence' => 'annahme']],
            'thinks_feels' => [['text' => 'ich will keinen Fehler machen', 'evidence' => 'annahme']],
            'pains' => [['text' => 'Angst vor Fehlentscheidung', 'evidence' => 'annahme', 'priority' => 1]],
            'gains' => [['text' => 'Sicherheit und Transparenz', 'evidence' => 'annahme', 'priority' => 1]],
            'barriers' => [],
            'decision_criteria' => [],
            'custom_notes' => null,
            'generated_summary' => null,
            'ai_analysis' => null,
            'ai_analysis_meta' => null,
            'is_template' => false,
            'template_key' => null,
        ];
    }

    public function template(): static
    {
        return $this->state(fn () => [
            'is_template' => true,
            'user_id' => null,
        ]);
    }

    public function userTemplate(): static
    {
        return $this->state(fn () => [
            'is_template' => true,
        ]);
    }

    public function forUser(User $user): static
    {
        return $this->state(fn () => ['user_id' => $user->id]);
    }

    public function skeptisch(): static
    {
        return $this->state(fn () => [
            'persona_name' => 'Skeptischer Privatkunde',
            'trust' => 2,
            'price_focus' => 4,
            'risk_aversion' => 5,
            'advice_need' => 4,
            'buying_stage' => BuyingStage::Vergleich,
        ]);
    }
}
