<?php

namespace App\Data\Home;

use App\Data\ContactLinkData;
use App\Enums\PageSectionType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class AreasSectionData extends SectionData
{
    /**
     * @param  array<int, AreaGroupData>  $groups
     */
    public function __construct(
        public PageSectionType $type,
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        public string $coverageLabel,
        #[DataCollectionOf(AreaGroupData::class)]
        public array $groups,
        public ContactLinkData $checkPostcode,
    ) {}
}
