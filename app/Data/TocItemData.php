<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A table-of-contents link to an H2 on the same page. */
#[TypeScript]
class TocItemData extends Data
{
    public function __construct(
        public string $id,
        public string $text,
    ) {}
}
