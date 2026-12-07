<?php

namespace App\Data\Portfolio;

use App\Data\ContactLinkData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** "Planning a similar project?": the quote link carries the service and this project. */
#[TypeScript]
class SimilarProjectCtaData extends Data
{
    public function __construct(
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        public ContactLinkData $cta,
        public ?ContactLinkData $phone,
    ) {}
}
