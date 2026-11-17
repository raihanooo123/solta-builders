<?php

namespace Database\Factories;

use App\Enums\CoverageOutcome;
use App\Enums\CoverageRuleType;
use App\Models\CoverageRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CoverageRule>
 */
class CoverageRuleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => CoverageRuleType::PostcodeArea,
            'value' => 'LU',
            'outcome' => CoverageOutcome::Covered,
            'priority' => 10,
            'is_active' => true,
            'is_demo' => false,
        ];
    }
}
