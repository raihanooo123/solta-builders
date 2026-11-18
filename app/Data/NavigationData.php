<?php

namespace App\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class NavigationData extends Data
{
    /**
     * @param  array<int, HeaderNavigationItemData>  $header
     * @param  array<int, NavigationGroupData>  $footer
     */
    public function __construct(
        #[DataCollectionOf(HeaderNavigationItemData::class)]
        public array $header,
        #[DataCollectionOf(NavigationGroupData::class)]
        public array $footer,
    ) {}
}
