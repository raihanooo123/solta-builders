<?php

namespace App\Data\Home;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** An "Ideas & inspiration" photo: never presented as our work. */
#[TypeScript]
class InspirationImageData extends Data
{
    public function __construct(
        public ImageData $image,
        public ?string $caption,
        public ?string $credit,
    ) {}
}
