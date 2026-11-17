<?php

namespace Database\Factories;

use App\Models\SeoMeta;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SeoMeta>
 */
class SeoMetaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'seoable_type' => 'service',
            'seoable_id' => Service::factory(),
            'meta_title' => fake()->sentence(6),
            'meta_description' => fake()->sentence(15),
            'noindex' => false,
        ];
    }
}
