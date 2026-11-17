<?php

namespace Database\Factories;

use App\Enums\InsuranceType;
use App\Models\InsurancePolicy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InsurancePolicy>
 */
class InsurancePolicyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => InsuranceType::PublicLiability,
            'insurer' => fake()->company(),
            'policy_number' => fake()->bothify('PL-#######'),
            'cover_amount' => 5000000,
            'starts_at' => now()->subMonths(6),
            'expires_at' => now()->addMonths(6),
            'show_on_site' => true,
            'is_demo' => false,
        ];
    }

    public function expired(): static
    {
        return $this->state(['starts_at' => now()->subYear(), 'expires_at' => now()->subDay()]);
    }
}
