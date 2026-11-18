<?php

namespace App\Data\Home;

use App\Data\TrustSummaryData;
use App\Enums\PageSectionType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class TrustStripSectionData extends SectionData
{
    public function __construct(
        public PageSectionType $type,
        public TrustSummaryData $trust,
    ) {}
}
