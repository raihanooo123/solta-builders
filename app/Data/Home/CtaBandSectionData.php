<?php

namespace App\Data\Home;

use App\Data\ContactLinkData;
use App\Enums\PageSectionType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class CtaBandSectionData extends SectionData
{
    public function __construct(
        public PageSectionType $type,
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        public ContactLinkData $cta,
        public ?ContactLinkData $phone,
    ) {}
}
