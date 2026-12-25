<?php

namespace Database\Factories;

use App\Enums\ProjectType;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'type' => ProjectType::Completed,
            'title' => fake()->unique()->sentence(4),
            'summary' => fake()->paragraph(),
            'is_published' => true,
            'is_demo' => false,
        ];
    }

    public function example(): static
    {
        return $this->state(['type' => ProjectType::Example]);
    }

    /**
     * With a cover photo, as every project shown in a grid needs.
     */
    public function withCover(): static
    {
        return $this->afterCreating(function (Project $project): void {
            $image = imagecreatetruecolor(16, 12);
            $path = sys_get_temp_dir().'/project-cover-'.uniqid().'.png';
            imagepng($image, $path);

            $project->addMedia($path)->withCustomProperties(['alt' => 'Cover photo'])->toMediaCollection('cover');
        });
    }

    public function priorTeam(): static
    {
        return $this->state(['type' => ProjectType::PriorTeam]);
    }
}
