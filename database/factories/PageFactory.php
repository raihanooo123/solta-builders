<?php

namespace Database\Factories;

use App\Enums\PageType;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => PageType::Content,
            'title' => fake()->unique()->sentence(3),
            'body' => fake()->paragraphs(3, true),
            'is_published' => true,
            'is_demo' => false,
        ];
    }
}
