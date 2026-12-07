<?php

namespace App\Data\Portfolio;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** The build timeline, with its heading from the project-page template. */
#[TypeScript]
class TimelineData extends Data
{
    /**
     * @param  array<int, TimelineStepData>  $steps
     */
    public function __construct(
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        #[DataCollectionOf(TimelineStepData::class)]
        public array $steps,
    ) {}
}
