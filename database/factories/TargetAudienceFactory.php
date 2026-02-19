<?php

namespace Database\Factories;

use App\Enums\AgeGroup;
use App\Enums\TargetAudienceRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TargetAudience>
 */
class TargetAudienceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->jobTitle(),
            'role' => fake()->randomElement(TargetAudienceRole::cases()),
            'age_group' => fake()->randomElement(AgeGroup::cases()),
            'description' => null,
            'user_id' => null,
        ];
    }

    public function forUser(User $user): static
    {
        return $this->state(fn () => ['user_id' => $user->id]);
    }
}
