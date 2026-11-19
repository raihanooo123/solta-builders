<?php

namespace App\Data\Home;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Page meta. `title` is the full <title> (no suffix added).
 */
#[TypeScript]
class SeoData extends Data
{
    public function __construct(
        public string $title,
        public ?string $description,
        public string $canonical,
        public bool $noindex = false,
    ) {}
}
