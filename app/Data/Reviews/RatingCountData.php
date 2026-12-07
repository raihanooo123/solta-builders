<?php

namespace App\Data\Reviews;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** How many published reviews gave this many stars. */
#[TypeScript]
class RatingCountData extends Data
{
    public function __construct(
        public int $stars,
        public int $count,
    ) {}
}
