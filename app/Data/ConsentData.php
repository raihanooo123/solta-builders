<?php

namespace App\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Cookie consent set-up for the browser. With no categories there is nothing
 * optional to consent to, so no banner (and no "Cookie settings" link) shows.
 */
#[TypeScript]
class ConsentData extends Data
{
    /**
     * @param  array<int, ConsentCategoryData>  $categories
     */
    public function __construct(
        /** Bumped when categories change in a way that needs asking again. */
        public int $version,
        public string $cookie,
        public int $maxAgeDays,
        #[DataCollectionOf(ConsentCategoryData::class)]
        public array $categories,
        public ?string $policyHref,
    ) {}
}
