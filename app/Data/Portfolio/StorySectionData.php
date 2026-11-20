<?php

namespace App\Data\Portfolio;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class StorySectionData extends Data
{
    public function __construct(
        public string $heading,
        public string $text,
    ) {}
}
