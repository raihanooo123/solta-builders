<?php

namespace App\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A top-level header item. `serviceGroups` is filled for the services mega menu;
 * `links` holds an ordinary dropdown's children.
 */
#[TypeScript]
class HeaderNavigationItemData extends Data
{
    /**
     * @param  array<int, NavigationLinkData>  $links
     * @param  array<int, NavigationGroupData>  $serviceGroups
     */
    public function __construct(
        public string $label,
        public ?string $href,
        public bool $isExternal,
        #[DataCollectionOf(NavigationLinkData::class)]
        public array $links,
        #[DataCollectionOf(NavigationGroupData::class)]
        public array $serviceGroups,
    ) {}
}
