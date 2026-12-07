<?php

namespace App\Data\Coverage;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Turns coordinates into map units: x = (longitude − west) × xPerDegree,
 * y = (north − latitude) × yPerDegree. Used to drop the postcode pin.
 */
#[TypeScript]
class MapProjectionData extends Data
{
    public function __construct(
        public float $west,
        public float $north,
        public float $xPerDegree,
        public float $yPerDegree,
    ) {}
}
