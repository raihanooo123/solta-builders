<?php

namespace App\Data\Home;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An area name; `href` only when the area has its own page.
 */
#[TypeScript]
class AreaLinkData extends Data
{
    public function __construct(
        public string $name,
        public ?string $href,
    ) {}
}
