<?php

namespace App\Data\Home;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class FaqData extends Data
{
    public function __construct(
        public string $question,
        public string $answer,
    ) {}
}
