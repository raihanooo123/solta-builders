<?php

namespace Database\Factories;

use App\Enums\GuaranteeType;
use App\Models\Guarantee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guarantee>
 */
class GuaranteeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'type' => GuaranteeType::Workmanship,
            'summary' => fake()->sentence(),
            'terms' => fake()->paragraph(),
            'duration_months' => 120,
            'is_published' => true,
            'is_demo' => false,
        ];
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subDay()]);
    }

    public function unpublished(): static
    {
        return $this->state(['is_published' => false]);
    }
}
