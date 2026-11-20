<?php

namespace App\Data\Home;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class EstimatorOptionData extends Data
{
    public function __construct(
        public string $key,
        public string $label,
        public ?string $description = null,
    ) {}
}
