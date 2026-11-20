<?php

namespace App\Data\Portfolio;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class FactData extends Data
{
    public function __construct(
        public string $label,
        public string $value,
    ) {}
}
