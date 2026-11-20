<?php

namespace App\Data\Portfolio;

use App\Data\Home\ImageData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A before/after pair for the slider. */
#[TypeScript]
class ComparisonData extends Data
{
    public function __construct(
        public ImageData $before,
        public ImageData $after,
        public ?string $caption,
    ) {}
}
