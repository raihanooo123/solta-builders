<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A breadcrumb step; the current page has no `href`.
 */
#[TypeScript]
class BreadcrumbData extends Data
{
    public function __construct(
        public string $label,
        public ?string $href,
    ) {}
}
