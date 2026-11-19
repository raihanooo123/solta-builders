<?php

namespace App\Data\Home;

use App\Enums\PageSectionType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Links to related area pages (the areas below this one, and its neighbours
 * under the same parent). Only areas with their own page are listed.
 */
#[TypeScript]
class NearbyAreasSectionData extends SectionData
{
    /**
     * @param  array<int, AreaLinkData>  $areas
     */
    public function __construct(
        public PageSectionType $type,
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        #[DataCollectionOf(AreaLinkData::class)]
        public array $areas,
    ) {}
}
