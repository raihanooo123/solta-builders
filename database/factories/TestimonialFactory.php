<?php

namespace Database\Factories;

use App\Enums\TestimonialSource;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Testimonial>
 */
class TestimonialFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'author_name' => fake()->name(),
            'author_location' => fake()->city(),
            'body' => fake()->paragraph(),
            'rating' => 5,
            'source' => TestimonialSource::Google,
            'reviewed_on' => fake()->dateTimeBetween('-1 year'),
            'is_published' => true,
            'is_demo' => false,
        ];
    }
}
