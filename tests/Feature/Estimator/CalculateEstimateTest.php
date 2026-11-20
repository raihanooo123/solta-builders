<?php

use App\Enums\EstimatorUnit;
use App\Models\EstimatorRule;
use App\Settings\CompanySettings;
use App\Support\Estimator\CalculateEstimate;
use App\Support\Estimator\Estimate;

function estimateFor(EstimatorRule $rule, ?float $quantity = null, string $finish = 'standard', array $extras = []): Estimate
{
    return app(CalculateEstimate::class)($rule, $quantity, $finish, $extras);
}

test('rounding: low down and high up, to £250 below £5,000, £500 to £20,000, £1,000 above', function (float $value, int $down, int $up) {
    expect(CalculateEstimate::roundDown($value))->toBe($down)
        ->and(CalculateEstimate::roundUp($value))->toBe($up);
})->with([
    'small' => [1234, 1000, 1250],
    'exact £250 step' => [4750, 4750, 4750],
    'just under £5,000' => [4999.99, 4750, 5000],
    'at £5,000' => [5000, 5000, 5000],
    'mid band' => [12345, 12000, 12500],
    'just under £20,000' => [19999, 19500, 20000],
    'at £20,000' => [20000, 20000, 20000],
    'large' => [54321, 54000, 55000],
    'pennies' => [7000.01, 7000, 7500],
]);

test('rate × quantity × finish multiplier, plus extras', function () {
    $rule = EstimatorRule::factory()->create([
        'unit' => EstimatorUnit::SquareMetre, 'rate_low' => 1800, 'rate_high' => 2600,
        'finish_multipliers' => ['standard' => 1, 'premium' => 1.35],
        'extras' => [['key' => 'roof_lights', 'label' => 'Roof lights', 'low' => 1500, 'high' => 3500]],
    ]);

    // 20 m²: 36,000–52,000 × 1.35 = 48,600–70,200, + 1,500–3,500 = 50,100–73,700.
    $estimate = estimateFor($rule, 20, 'premium', ['roof_lights']);

    expect([$estimate->low, $estimate->high])->toBe([50000, 74000])
        ->and($estimate->inputs)->toBe(['rule_id' => $rule->id, 'service_id' => $rule->service_id, 'quantity' => 20.0, 'finish' => 'premium', 'extras' => ['roof_lights']])
        ->and($estimate->display())->toBe('£50,000 to £74,000');
});

test('the minimum charge applies to small jobs', function () {
    $rule = EstimatorRule::factory()->create(['rate_low' => 1800, 'rate_high' => 2600, 'minimum_charge' => 30000]);

    expect([estimateFor($rule, 10)->low, estimateFor($rule, 10)->high])->toBe([30000, 30000]);
});

test('whole-project pricing ignores any quantity', function () {
    $rule = EstimatorRule::factory()->create(['unit' => EstimatorUnit::Project, 'rate_low' => 7000, 'rate_high' => 12000]);

    expect([estimateFor($rule, 999)->low, estimateFor($rule, 999)->high])->toBe([7000, 12000])
        ->and(estimateFor($rule)->inputs['quantity'])->toBeNull();
});

test('VAT: added at 20% only when VAT-registered and the rates exclude VAT', function (bool $registered, bool $ratesIncludeVat, array $expected, string $note) {
    app(CompanySettings::class)->fill(['vat_registered' => $registered]);
    $rule = EstimatorRule::factory()->create(['unit' => EstimatorUnit::Project, 'rate_low' => 10000, 'rate_high' => 15000, 'prices_include_vat' => $ratesIncludeVat]);

    $estimate = estimateFor($rule);

    expect([$estimate->low, $estimate->high])->toBe($expected)->and($estimate->vatNote())->toBe($note);
})->with([
    'registered, rates exclude VAT' => [true, false, [12000, 18000], 'Including VAT at 20%.'],
    'registered, rates include VAT' => [true, true, [10000, 15000], 'Including VAT at 20%.'],
    'not registered' => [false, false, [10000, 15000], 'No VAT is charged.'],
]);

test('the range is never inverted and never says "where applicable"', function () {
    $rule = EstimatorRule::factory()->create(['unit' => EstimatorUnit::Project, 'rate_low' => 5100, 'rate_high' => 5100]);
    $estimate = estimateFor($rule);

    expect($estimate->low)->toBeLessThanOrEqual($estimate->high)
        ->and(trans('site.estimate'))->not->toContain('where applicable');
});
