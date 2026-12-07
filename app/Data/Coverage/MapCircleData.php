<?php

namespace App\Data\Coverage;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A radius rule, drawn as a circle (map units). */
#[TypeScript]
class MapCircleData extends Data
{
    public function __construct(
        public string $label,
        public float $cx,
        public float $cy,
        public float $r,
        public string $outcome,
    ) {}
}
