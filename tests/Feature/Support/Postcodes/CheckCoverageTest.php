<?php

use App\Actions\Site\CheckCoverage;
use App\Actions\Site\CoverageResult;
use App\Enums\CoverageOutcome;
use App\Enums\CoverageRuleType;
use App\Models\CoverageRule;
use App\Support\Postcodes\Postcode;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    // LU1 1AA ≈ Luton town centre.
    fakeServices();
});

function coverageFor(string $postcode): CoverageResult
{
    return app(CheckCoverage::class)(Postcode::parse($postcode));
}

function rule(CoverageRuleType $type, CoverageOutcome $outcome, array $attributes = []): CoverageRule
{
    return CoverageRule::factory()->create(['type' => $type, 'outcome' => $outcome, 'priority' => 0, 'is_active' => true, ...$attributes]);
}

test('no matching rule means "by request"', function () {
    expect(coverageFor('EH1 1AA')->outcome)->toBe(CoverageOutcome::OnRequest)
        ->and(coverageFor('EH1 1AA')->rule)->toBeNull();
});

test('a district rule beats an area rule of the same priority', function () {
    rule(CoverageRuleType::PostcodeArea, CoverageOutcome::Covered, ['value' => 'LU']);
    $district = rule(CoverageRuleType::PostcodeDistrict, CoverageOutcome::NotCovered, ['value' => 'LU1']);

    expect(coverageFor('LU1 1AA')->rule?->id)->toBe($district->id)
        ->and(coverageFor('LU2 7AA')->outcome)->toBe(CoverageOutcome::Covered);
});

test('a higher priority wins over specificity', function () {
    rule(CoverageRuleType::PostcodeDistrict, CoverageOutcome::NotCovered, ['value' => 'LU1', 'priority' => 0]);
    rule(CoverageRuleType::PostcodeArea, CoverageOutcome::Covered, ['value' => 'LU', 'priority' => 10]);

    expect(coverageFor('LU1 1AA')->outcome)->toBe(CoverageOutcome::Covered);
});

test('radius rules use postcodes.io coordinates', function () {
    rule(CoverageRuleType::Radius, CoverageOutcome::Covered, ['centre_latitude' => 51.8787, 'centre_longitude' => -0.4200, 'radius_miles' => 5]);
    rule(CoverageRuleType::Radius, CoverageOutcome::Covered, ['centre_latitude' => 53.4808, 'centre_longitude' => -2.2426, 'radius_miles' => 10, 'label' => 'Manchester']);

    expect(coverageFor('LU1 1AA')->outcome)->toBe(CoverageOutcome::Covered)
        ->and(coverageFor('LU1 1AA')->rule?->label)->not->toBe('Manchester');
});

test('when postcodes.io is down, radius rules are skipped and postcode rules still apply', function () {
    fakeServices(['postcodes' => Http::response('', 503)]);
    rule(CoverageRuleType::Radius, CoverageOutcome::Covered, ['centre_latitude' => 51.8787, 'centre_longitude' => -0.4200, 'radius_miles' => 5]);
    rule(CoverageRuleType::PostcodeArea, CoverageOutcome::NotCovered, ['value' => 'LU']);

    $result = coverageFor('LU1 1AA');

    expect($result->outcome)->toBe(CoverageOutcome::NotCovered)->and($result->lookup->available)->toBeFalse();
});

test('inactive rules are ignored', function () {
    rule(CoverageRuleType::PostcodeArea, CoverageOutcome::Covered, ['value' => 'LU', 'is_active' => false]);

    expect(coverageFor('LU1 1AA')->outcome)->toBe(CoverageOutcome::OnRequest);
});

test('distance is calculated in miles', function () {
    // Luton to central London is about 30 miles.
    expect(CheckCoverage::miles(51.8787, -0.4200, 51.5074, -0.1278))->toBeGreaterThan(27)->toBeLessThan(31);
});
