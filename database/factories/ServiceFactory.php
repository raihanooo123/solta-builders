<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_category_id' => ServiceCategory::factory(),
            'name' => fake()->unique()->words(3, true),
            'summary' => fake()->sentence(),
            'body' => fake()->paragraphs(3, true),
            'show_in_menu' => true,
            'is_featured' => false,
            'is_published' => true,
            'sort_order' => 0,
            'is_demo' => false,
        ];
    }

    public function demo(): static
    {
        return $this->state(['is_demo' => true]);
    }

    public function unpublished(): static
    {
        return $this->state(['is_published' => false]);
    }
}
