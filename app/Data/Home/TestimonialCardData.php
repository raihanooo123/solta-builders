<?php

namespace App\Data\Home;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class TestimonialCardData extends Data
{
    public function __construct(
        public string $body,
        public string $authorName,
        public ?string $authorLocation,
        public ?int $rating,
        public ?string $sourceLabel,
        public ?string $sourceUrl,
        public ?string $reviewedOn,
    ) {}
}
