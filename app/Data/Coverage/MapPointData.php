<?php

namespace App\Data\Coverage;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A dot on the coverage map, in map units (see CoverageMapData). */
#[TypeScript]
class MapPointData extends Data
{
    public function __construct(
        public string $label,
        public float $x,
        public float $y,
        /** covered | on_request; null for towns and the base. */
        public ?string $outcome = null,
        /** Towns with their own page. */
        public ?string $href = null,
    ) {}
}
