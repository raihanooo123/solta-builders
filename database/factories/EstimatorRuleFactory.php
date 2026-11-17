<?php

namespace Database\Factories;

use App\Enums\EstimatorUnit;
use App\Models\EstimatorRule;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EstimatorRule>
 */
class EstimatorRuleFactory extends Factory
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
            'name' => fake()->words(3, true),
            'unit' => EstimatorUnit::SquareMetre,
            'rate_low' => 1500,
            'rate_high' => 2200,
            'minimum_charge' => null,
            'finish_multipliers' => ['standard' => 1, 'premium' => 1.3],
            'extras' => [],
            'prices_include_vat' => true,
            'is_active' => true,
            'is_demo' => false,
        ];
    }
}
