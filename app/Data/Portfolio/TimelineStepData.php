<?php

namespace App\Data\Portfolio;

use App\Data\Home\ImageData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class TimelineStepData extends Data
{
    public function __construct(
        public ?string $stageLabel,
        public string $title,
        public ?string $body,
        public ?ImageData $photo,
    ) {}
}
