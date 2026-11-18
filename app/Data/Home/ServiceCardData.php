<?php

namespace App\Data\Home;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ServiceCardData extends Data
{
    public function __construct(
        public string $name,
        public string $summary,
        public string $href,
        public ?ImageData $image,
    ) {}
}
