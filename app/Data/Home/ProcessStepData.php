<?php

namespace App\Data\Home;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ProcessStepData extends Data
{
    public function __construct(
        public string $title,
        public ?string $body,
    ) {}
}
