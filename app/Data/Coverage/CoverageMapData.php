<?php

namespace App\Data\Coverage;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The stylised coverage map, drawn by the site (no map tiles): the base,
 * radius circles, covered postcode dots and towns. Every point is also in
 * the accessible list beside the map.
 */
#[TypeScript]
class CoverageMapData extends Data
{
    /**
     * @param  array<int, MapCircleData>  $circles
     * @param  array<int, MapPointData>  $postcodes
     * @param  array<int, MapPointData>  $towns
     */
    public function __construct(
        public int $width,
        public int $height,
        public MapProjectionData $projection,
        public ?MapPointData $base,
        #[DataCollectionOf(MapCircleData::class)]
        public array $circles,
        #[DataCollectionOf(MapPointData::class)]
        public array $postcodes,
        #[DataCollectionOf(MapPointData::class)]
        public array $towns,
    ) {}
}
