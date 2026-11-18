<?php

namespace Database\Factories;

use App\Enums\AreaType;
use App\Models\Area;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Area>
 */
class AreaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => AreaType::Town,
            'name' => fake()->unique()->city(),
            'show_page' => false,
            'is_demo' => false,
        ];
    }
}
