<?php

namespace Database\Factories;

use App\Models\TeamMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeamMember>
 */
class TeamMemberFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'role' => fake()->jobTitle(),
            'bio' => fake()->sentence(12),
            'years_experience' => fake()->numberBetween(3, 30),
            'qualifications' => ['NVQ Level 3'],
            'publish_consent_at' => now()->subWeek(),
            'is_published' => true,
            'is_demo' => false,
        ];
    }

    public function withoutConsent(): static
    {
        return $this->state(['publish_consent_at' => null]);
    }

    public function unpublished(): static
    {
        return $this->state(['is_published' => false]);
    }
}
