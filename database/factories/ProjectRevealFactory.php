<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\ProjectReveal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectReveal>
 */
class ProjectRevealFactory extends Factory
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
            'is_demo' => false,
        ];
    }
}
