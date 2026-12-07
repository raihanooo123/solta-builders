<?php

namespace Database\Factories;

use App\Enums\GuideType;
use App\Models\Guide;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guide>
 */
class GuideFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => GuideType::Cost,
            'title' => fake()->unique()->sentence(4),
            'summary' => fake()->sentence(12),
            'body' => "# What affects the cost\n\n".fake()->paragraph()."\n\n".fake()->paragraph()."\n\n# Planning ahead\n\n".fake()->paragraph()."\n\n# Next steps\n\n".fake()->paragraph(),
            'last_reviewed_on' => now()->subMonth(),
            'is_published' => true,
            'is_demo' => false,
        ];
    }

    public function planning(): static
    {
        return $this->state(['type' => GuideType::Planning]);
    }

    public function unpublished(): static
    {
        return $this->state(['is_published' => false]);
    }
}
