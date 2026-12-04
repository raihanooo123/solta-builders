<?php

namespace App\Data\Home;

use App\Enums\PageSectionType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Service page "Ideas & inspiration" strip. `notice` always says the photos
 * are not our work.
 */
#[TypeScript]
class InspirationSectionData extends SectionData
{
    /**
     * @param  array<int, InspirationImageData>  $images
     */
    public function __construct(
        public PageSectionType $type,
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        public string $notice,
        #[DataCollectionOf(InspirationImageData::class)]
        public array $images,
    ) {}
}
