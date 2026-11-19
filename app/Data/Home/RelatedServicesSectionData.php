<?php

namespace App\Data\Home;

use App\Enums\PageSectionType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class RelatedServicesSectionData extends SectionData
{
    /**
     * @param  array<int, ServiceCardData>  $services
     */
    public function __construct(
        public PageSectionType $type,
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        #[DataCollectionOf(ServiceCardData::class)]
        public array $services,
    ) {}
}
