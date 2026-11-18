<?php

namespace App\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A labelled list of links: a footer column or a services mega-menu category.
 */
#[TypeScript]
class NavigationGroupData extends Data
{
    /**
     * @param  array<int, NavigationLinkData>  $links
     */
    public function __construct(
        public string $label,
        public ?string $href,
        #[DataCollectionOf(NavigationLinkData::class)]
        public array $links,
    ) {}
}
