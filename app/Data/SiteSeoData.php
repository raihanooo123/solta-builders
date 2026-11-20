<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Site-wide defaults for sharing tags, and the analytics provider (goals are
 * sent only when one is configured).
 */
#[TypeScript]
class SiteSeoData extends Data
{
    public function __construct(
        public string $siteName,
        public string $locale,
        public ?ShareImageData $image,
        #[LiteralTypeScriptType("'plausible' | 'fathom' | null")]
        public ?string $analytics,
    ) {}
}
