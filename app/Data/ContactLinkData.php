<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A contact method as shown (`label`) and as a link target (`href`).
 */
#[TypeScript]
class ContactLinkData extends Data
{
    public function __construct(
        public string $label,
        public string $href,
    ) {}
}
