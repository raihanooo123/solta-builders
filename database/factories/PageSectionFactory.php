<?php

namespace Database\Factories;

use App\Enums\PageSectionType;
use App\Models\PageSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PageSection>
 */
class PageSectionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'page' => 'home',
            'type' => PageSectionType::CtaBand,
            'sort_order' => 0,
            'is_enabled' => true,
            'heading' => fake()->sentence(4),
            'intro' => fake()->sentence(12),
        ];
    }

    public function ofType(PageSectionType $type): static
    {
        return $this->state(['type' => $type]);
    }

    public function disabled(): static
    {
        return $this->state(['is_enabled' => false]);
    }
}
