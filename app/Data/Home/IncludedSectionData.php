<?php

namespace App\Data\Home;

use App\Enums\PageSectionType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class IncludedSectionData extends SectionData
{
    /**
     * @param  list<string>  $items
     */
    public function __construct(
        public PageSectionType $type,
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        public array $items,
    ) {}
}
