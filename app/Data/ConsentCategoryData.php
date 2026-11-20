<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** An optional (non-essential) consent category offered in the cookie banner. */
#[TypeScript]
class ConsentCategoryData extends Data
{
    public function __construct(
        public string $key,
        public string $label,
        public string $description,
    ) {}
}
