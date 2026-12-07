<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\ProjectTimelineStep;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectTimelineStep>
 */
class ProjectTimelineStepFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'stage_label' => 'Week '.fake()->numberBetween(1, 12),
            'title' => fake()->words(3, true),
            'body' => fake()->sentence(),
            'sort_order' => 0,
            'is_demo' => false,
        ];
    }
}
