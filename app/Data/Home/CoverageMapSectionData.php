<?php

namespace App\Data\Home;

use App\Data\Coverage\CoverageMapData;
use App\Enums\PageSectionType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** "Coverage map": the map, the postcode check (dropping a pin) and the list. */
#[TypeScript]
class CoverageMapSectionData extends SectionData
{
    public function __construct(
        public PageSectionType $type,
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        public CoverageMapData $map,
        /** The quote form, for the no-JavaScript postcode check. */
        public string $quoteHref,
    ) {}
}
