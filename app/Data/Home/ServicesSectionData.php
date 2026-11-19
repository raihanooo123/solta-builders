<?php

namespace App\Data\Home;

use App\Enums\PageSectionType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ServicesSectionData extends SectionData
{
    /**
     * @param  array<int, ServiceCategoryCardData>  $categories
     */
    public function __construct(
        public PageSectionType $type,
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        #[DataCollectionOf(ServiceCategoryCardData::class)]
        public array $categories,
        public ?string $allHref,
        public bool $categoryNav = false,
    ) {}
}
