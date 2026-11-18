<?php

namespace App\Data\Home;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class AreaGroupData extends Data
{
    /**
     * @param  array<int, AreaLinkData>  $areas
     */
    public function __construct(
        public string $name,
        public ?string $href,
        #[DataCollectionOf(AreaLinkData::class)]
        public array $areas,
    ) {}
}
