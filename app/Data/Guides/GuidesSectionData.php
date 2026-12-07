<?php

namespace App\Data\Guides;

use App\Data\Home\SectionData;
use App\Enums\PageSectionType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** "Guides": the guides linked to a service or area, on its page. */
#[TypeScript]
class GuidesSectionData extends SectionData
{
    /**
     * @param  array<int, GuideCardData>  $guides
     */
    public function __construct(
        public PageSectionType $type,
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        #[DataCollectionOf(GuideCardData::class)]
        public array $guides,
        public string $allHref,
    ) {}
}
