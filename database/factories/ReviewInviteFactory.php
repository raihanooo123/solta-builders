<?php

namespace Database\Factories;

use App\Models\Lead;
use App\Models\ReviewInvite;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pass a known token with `withToken()` to build its link in tests.
 *
 * @extends Factory<ReviewInvite>
 */
class ReviewInviteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lead_id' => Lead::factory(),
            'token_hash' => ReviewInvite::hashToken(ReviewInvite::newToken()),
            'expires_at' => now()->addDays(30),
            'is_demo' => false,
        ];
    }

    public function withToken(string $token): static
    {
        return $this->state(['token_hash' => ReviewInvite::hashToken($token)]);
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subDay()]);
    }

    public function used(): static
    {
        return $this->state(['used_at' => now()->subHour()]);
    }

    public function cancelled(): static
    {
        return $this->state(['cancelled_at' => now()->subHour()]);
    }
}
