<?php

namespace App\Support\Coverage;

use App\Data\Coverage\CoverageMapData;
use App\Data\Coverage\MapCircleData;
use App\Data\Coverage\MapPointData;
use App\Data\Coverage\MapProjectionData;
use App\Enums\AreaType;
use App\Enums\CoverageOutcome;
use App\Enums\CoverageRuleType;
use App\Models\Area;
use App\Models\CoverageRule;
use App\Settings\CompanySettings;
use App\Support\Postcodes\PostcodeLookup;
use LogicException;

/**
 * Builds the coverage map from stored positions (set when rules and areas
 * are saved) with a flat projection scaled for latitude: accurate enough
 * for a region the size of the South East. Not-covered rules are left off.
 * No map (null) until there are at least two places to show. Pages that
 * show it are cached (PublicCache), and saving a rule or area clears them.
 */
final class CoverageMap
{
    public const int WIDTH = 1000;

    /** Share of each side left empty around the outermost place. */
    public const float PADDING = 0.06;

    /** Miles per degree of latitude. */
    private const float MILES_PER_DEGREE = 69.0;

    public function __construct(private CompanySettings $company, private PostcodeLookup $lookup) {}

    public function build(): ?CoverageMapData
    {
        $rules = CoverageRule::query()->active()
            ->whereIn('outcome', [CoverageOutcome::Covered, CoverageOutcome::OnRequest])
            ->orderByDesc('priority')->orderBy('value')
            ->get();

        /** @var list<array{label: string, lat: float, lng: float, outcome: string}> $postcodes */
        $postcodes = [];
        /** @var list<array{label: string, lat: float, lng: float, miles: float, outcome: string}> $circles */
        $circles = [];

        foreach ($rules as $rule) {
            if ($rule->type === CoverageRuleType::Radius) {
                if ($rule->centre_latitude !== null && $rule->centre_longitude !== null && $rule->radius_miles !== null) {
                    $circles[] = [
                        'label' => $rule->label ?: (string) __('site.coverage_map.radius', ['miles' => (string) (float) $rule->radius_miles, 'place' => (string) $rule->centre_postcode]),
                        'lat' => (float) $rule->centre_latitude, 'lng' => (float) $rule->centre_longitude,
                        'miles' => (float) $rule->radius_miles, 'outcome' => $rule->outcome->value,
                    ];
                }
            } elseif ($rule->map_latitude !== null && $rule->map_longitude !== null) {
                $postcodes[] = [
                    'label' => $rule->label ?: (string) $rule->value,
                    'lat' => (float) $rule->map_latitude, 'lng' => (float) $rule->map_longitude, 'outcome' => $rule->outcome->value,
                ];
            }
        }

        $towns = Area::query()->where('type', AreaType::Town)
            ->whereNotNull('latitude')->whereNotNull('longitude')
            ->orderBy('name')->get()
            ->map(fn (Area $area): array => [
                'label' => $area->name, 'lat' => (float) $area->latitude, 'lng' => (float) $area->longitude,
                'href' => $area->show_page ? route('areas.show', $area->slug, absolute: false) : null,
            ])->all();

        $base = $this->base();
        $places = [...$postcodes, ...$towns, ...($base ? [$base] : [])];

        if (count($places) + count($circles) < 2) {
            return null;
        }

        [$projection, $height] = $this->projection($places, $circles);
        $point = fn (array $place): array => [
            'x' => round(($place['lng'] - $projection->west) * $projection->xPerDegree, 1),
            'y' => round(($projection->north - $place['lat']) * $projection->yPerDegree, 1),
        ];

        return new CoverageMapData(
            width: self::WIDTH,
            height: $height,
            projection: $projection,
            base: $base ? new MapPointData($base['label'], ...$point($base)) : null,
            circles: array_map(fn (array $circle): MapCircleData => new MapCircleData(
                label: $circle['label'],
                cx: $point($circle)['x'],
                cy: $point($circle)['y'],
                r: round($circle['miles'] / self::MILES_PER_DEGREE * $projection->yPerDegree, 1),
                outcome: $circle['outcome'],
            ), $circles),
            postcodes: array_map(fn (array $place): MapPointData => new MapPointData($place['label'], ...$point($place), outcome: $place['outcome']), $postcodes),
            towns: array_values(array_map(fn (array $place): MapPointData => new MapPointData($place['label'], ...$point($place), href: $place['href']), $towns)),
        );
    }

    /**
     * The company's base postcode, when it can be found.
     *
     * @return array{label: string, lat: float, lng: float}|null
     */
    private function base(): ?array
    {
        if (blank($this->company->base_postcode)) {
            return null;
        }

        $found = $this->lookup->locate($this->company->base_postcode);

        if (! $found->hasCoordinates()) {
            return null;
        }

        return ['label' => (string) __('site.coverage_map.base', ['town' => $this->company->base_town]), 'lat' => (float) $found->latitude, 'lng' => (float) $found->longitude];
    }

    /**
     * Fits every place and circle in WIDTH units across, keeping shapes true.
     *
     * @param  list<array{lat: float, lng: float}>  $places
     * @param  list<array{lat: float, lng: float, miles: float}>  $circles
     * @return array{0: MapProjectionData, 1: int} the projection and the map's height
     */
    private function projection(array $places, array $circles): array
    {
        $lats = [];
        $lngs = [];
        $centre = array_sum(array_column([...$places, ...$circles], 'lat')) / count([...$places, ...$circles]);
        $squash = cos(deg2rad($centre));

        foreach ($places as $place) {
            $lats[] = $place['lat'];
            $lngs[] = $place['lng'];
        }

        foreach ($circles as $circle) {
            $dLat = $circle['miles'] / self::MILES_PER_DEGREE;
            $dLng = $dLat / $squash;
            array_push($lats, $circle['lat'] - $dLat, $circle['lat'] + $dLat);
            array_push($lngs, $circle['lng'] - $dLng, $circle['lng'] + $dLng);
        }

        if ($lats === [] || $lngs === []) {
            throw new LogicException('The coverage map needs at least one place.');
        }

        // At least ~10 miles across, so two nearby places do not fill the map.
        $latSpan = max(max($lats) - min($lats), 0.15);
        $lngSpan = max((max($lngs) - min($lngs)) * $squash, 0.15);
        $padLat = $latSpan * self::PADDING;
        $padLng = $lngSpan * self::PADDING;

        $perDegree = self::WIDTH / ($lngSpan + 2 * $padLng);
        $height = (int) ceil(($latSpan + 2 * $padLat) * $perDegree);

        return [new MapProjectionData(
            west: round((min($lngs) + max($lngs)) / 2 - ($lngSpan / 2 + $padLng) / $squash, 6),
            north: round((min($lats) + max($lats)) / 2 + $latSpan / 2 + $padLat, 6),
            xPerDegree: round($perDegree * $squash, 4),
            yPerDegree: round($perDegree, 4),
        ), $height];
    }
}
