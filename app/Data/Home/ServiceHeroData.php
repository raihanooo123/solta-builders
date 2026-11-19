<?php

namespace App\Data\Home;

use App\Data\BreadcrumbData;
use App\Data\ContactLinkData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Top of a service page. `image` has descriptive alt text; `caption` is shown
 * under it when set. Neither claims the work as ours unless it is our own.
 */
#[TypeScript]
class ServiceHeroData extends Data
{
    /**
     * @param  array<int, BreadcrumbData>  $breadcrumbs
     */
    public function __construct(
        #[DataCollectionOf(BreadcrumbData::class)]
        public array $breadcrumbs,
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        public ContactLinkData $cta,
        public ?ContactLinkData $phone,
        public ?ImageData $image,
        public ?string $caption,
    ) {}
}
