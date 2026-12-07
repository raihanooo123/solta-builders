<?php

namespace Database\Factories;

use App\Enums\CustomerType;
use App\Enums\LeadStatus;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'status' => LeadStatus::New,
            'customer_type' => CustomerType::Homeowner,
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => '07700 900'.fake()->numerify('###'),
            'postcode' => 'LU1 2AB',
            'description' => fake()->paragraph(),
            'contact_consent_at' => now(),
            'privacy_notice_version' => '1.0',
        ];
    }

    /** A completed job: the customer can be invited to review it. */
    public function won(): static
    {
        return $this->state(['status' => LeadStatus::Won, 'closed_at' => now()]);
    }
}
