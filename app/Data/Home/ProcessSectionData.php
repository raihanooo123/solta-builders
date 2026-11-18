<?php

namespace App\Data\Home;

use App\Enums\PageSectionType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ProcessSectionData extends SectionData
{
    /**
     * @param  array<int, ProcessStepData>  $steps
     */
    public function __construct(
        public PageSectionType $type,
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        #[DataCollectionOf(ProcessStepData::class)]
        public array $steps,
    ) {}
}
