<?php

namespace App\Data\Home;

use App\Data\Portfolio\FilterOptionData;
use App\Enums\PageSectionType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The callback request form on /contact: the times come from Site settings.
 */
#[TypeScript]
class CallbackSectionData extends SectionData
{
    /**
     * @param  array<int, string>  $slots
     * @param  array<int, FilterOptionData>  $services
     */
    public function __construct(
        public PageSectionType $type,
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        public array $slots,
        #[DataCollectionOf(FilterOptionData::class)]
        public array $services,
    ) {}
}
