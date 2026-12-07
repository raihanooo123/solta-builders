<?php

namespace Database\Factories;

use App\Enums\ReviewStatus;
use App\Enums\TestimonialSource;
use App\Models\Lead;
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
            'status' => ReviewStatus::Published,
            'is_demo' => false,
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => ReviewStatus::Pending]);
    }

    /**
     * Sent by a customer through an invite link: verified, consented, awaiting moderation.
     */
    public function customerSubmitted(): static
    {
        return $this->state(fn (): array => [
            'lead_id' => Lead::factory(),
            'source' => TestimonialSource::Direct,
            'status' => ReviewStatus::Pending,
            'verified_at' => now(),
            'review_consent_at' => now(),
            'reviewed_on' => now(),
        ]);
    }
}
