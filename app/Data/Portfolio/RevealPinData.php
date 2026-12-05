<?php

namespace App\Data\Portfolio;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A labelled pin; x and y are percentages of the 4:3 frame. */
#[TypeScript]
class RevealPinData extends Data
{
    public function __construct(
        public string $text,
        public float $x,
        public float $y,
    ) {}
}
