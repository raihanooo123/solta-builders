<?php

namespace App\Data\Guides;

use App\Data\Home\ImageData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A guide in a list (the /guides grid and the strips on service and area pages). */
#[TypeScript]
class GuideCardData extends Data
{
    public function __construct(
        public string $title,
        public ?string $summary,
        public string $href,
        public string $type,
        public string $typeLabel,
        public string $readingTime,
        public ?ImageData $image,
    ) {}
}
