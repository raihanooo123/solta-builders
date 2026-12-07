<?php

use App\Enums\AreaType;
use App\Enums\CoverageOutcome;
use App\Enums\CoverageRuleType;
use App\Models\Area;
use App\Models\CoverageRule;
use App\Settings\CompanySettings;
use App\Support\Coverage\CoverageMap;
use Database\Seeders\AreasContentSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/** postcodes.io answers for districts (outcodes) and full postcodes, by query. */
function fakeMapLookups(array $places): void
{
    fakeServices(['postcodes' => function (Request $request) use ($places) {
        $query = rawurldecode(basename(parse_url($request->url(), PHP_URL_PATH)));

        return isset($places[$query])
            ? Http::response(['result' => ['latitude' => $places[$query][0], 'longitude' => $places[$query][1]]])
            : Http::response([], 404);
    }]);
}

beforeEach(fn () => fakeMapLookups([
    'LU1' => [51.879, -0.417],
    'AL1' => [51.750, -0.336],
    'EC1A' => [51.520, -0.100],
    'LU1 3AB' => [51.880, -0.420],
]));

test('saving a district or postcode-area rule looks up its map position once', function () {
    $district = CoverageRule::factory()->create(['type' => CoverageRuleType::PostcodeDistrict, 'value' => 'lu1']);
    $area = CoverageRule::factory()->create(['type' => CoverageRuleType::PostcodeArea, 'value' => 'AL']);
    // Central London areas have no "1" district: EC is placed at EC1A.
    $central = CoverageRule::factory()->create(['type' => CoverageRuleType::PostcodeArea, 'value' => 'EC']);
    $radius = CoverageRule::factory()->create(['type' => CoverageRuleType::Radius, 'value' => null, 'centre_latitude' => 51.88, 'centre_longitude' => -0.42, 'radius_miles' => 20]);

    expect([$district->map_latitude, $district->map_longitude])->toBe(['51.879000', '-0.417000'])
        ->and($area->map_latitude)->toBe('51.750000')
        ->and($central->map_latitude)->toBe('51.520000')
        ->and($radius->map_latitude)->toBeNull();

    Http::assertSentCount(4); // LU1, AL1, EC1 (not found), EC1A

    $district->update(['label' => 'Luton']);
    Http::assertSentCount(4);
});

test('a rule whose position cannot be found has none', function () {
    $rule = CoverageRule::factory()->create(['type' => CoverageRuleType::PostcodeDistrict, 'value' => 'ZZ9']);

    expect($rule->map_latitude)->toBeNull();
});

test('an area is placed from its map postcode when that changes', function () {
    $area = Area::factory()->create(['type' => AreaType::Town, 'map_postcode' => 'lu13ab']);

    expect($area->map_postcode)->toBe('LU1 3AB')
        ->and([$area->latitude, $area->longitude])->toBe(['51.880000', '-0.420000']);

    $area->update(['map_postcode' => 'nowhere']);

    expect($area->latitude)->toBeNull();
});

test('the map places the base, circles, covered postcodes and towns, leaving out places not covered', function () {
    app(CompanySettings::class)->fill(['base_postcode' => 'LU1 3AB', 'base_town' => 'Luton'])->save();
    CoverageRule::factory()->create(['type' => CoverageRuleType::Radius, 'value' => null, 'centre_postcode' => 'LU1 3AB', 'centre_latitude' => 51.88, 'centre_longitude' => -0.42, 'radius_miles' => 10, 'outcome' => CoverageOutcome::Covered, 'label' => null]);
    CoverageRule::factory()->create(['type' => CoverageRuleType::PostcodeArea, 'value' => 'AL', 'outcome' => CoverageOutcome::OnRequest, 'label' => 'AL – St Albans']);
    CoverageRule::factory()->create(['type' => CoverageRuleType::PostcodeArea, 'value' => 'EC', 'outcome' => CoverageOutcome::NotCovered]);
    Area::factory()->create(['type' => AreaType::Town, 'name' => 'Luton', 'slug' => 'luton', 'show_page' => true, 'map_postcode' => 'LU1']);
    Area::factory()->create(['type' => AreaType::Town, 'name' => 'No page', 'show_page' => false, 'map_postcode' => 'AL1']);

    $map = app(CoverageMap::class)->build();

    expect($map->width)->toBe(CoverageMap::WIDTH)
        ->and($map->base->label)->toBe('Our base: Luton')
        ->and($map->circles)->toHaveCount(1)
        ->and($map->circles[0]->label)->toBe('Within 10 miles of LU1 3AB')
        ->and($map->postcodes)->toHaveCount(1)
        ->and($map->postcodes[0]->label)->toBe('AL – St Albans')
        ->and($map->postcodes[0]->outcome)->toBe('on_request')
        ->and(collect($map->towns)->pluck('href', 'label')->all())->toBe(['Luton' => '/areas/luton', 'No page' => null]);

    // Every place is inside the drawing, and the projection puts a coordinate back where it was drawn.
    foreach ([$map->base, ...$map->postcodes, ...$map->towns] as $point) {
        expect($point->x)->toBeGreaterThan(0)->toBeLessThan($map->width)
            ->and($point->y)->toBeGreaterThan(0)->toBeLessThan($map->height);
    }

    $luton = collect($map->towns)->firstWhere('label', 'Luton');
    expect((-0.417 - $map->projection->west) * $map->projection->xPerDegree)->toEqualWithDelta($luton->x, 0.5)
        ->and(($map->projection->north - 51.879) * $map->projection->yPerDegree)->toEqualWithDelta($luton->y, 0.5);
});

test('the areas page shows the map section once there are two places to show', function () {
    $this->seed(AreasContentSeeder::class);
    $mapSection = fn () => collect($this->get('/areas')->assertOk()->viewData('page')['props']['sections'])->firstWhere('type', 'coverage_map');

    CoverageRule::factory()->create(['type' => CoverageRuleType::PostcodeDistrict, 'value' => 'LU1', 'outcome' => CoverageOutcome::Covered]);

    expect($mapSection())->toBeNull();

    CoverageRule::factory()->create(['type' => CoverageRuleType::PostcodeArea, 'value' => 'AL', 'outcome' => CoverageOutcome::Covered]);

    expect($mapSection())
        ->toMatchArray(['heading' => 'Where we work', 'quoteHref' => '/quote'])
        ->and($mapSection()['map']['postcodes'])->toHaveCount(2);
});
