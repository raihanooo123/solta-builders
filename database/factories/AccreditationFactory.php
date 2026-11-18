<?php

namespace Database\Factories;

use App\Models\Accreditation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Accreditation>
 */
class AccreditationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'membership_number' => (string) fake()->numberBetween(10000, 99999),
            'verification_url' => fake()->url(),
            'expires_at' => now()->addYear(),
            'is_published' => true,
            'is_demo' => false,
        ];
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subDay()]);
    }
}
