<?php

namespace App\Data\Guides;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * "Typical cost" in a cost guide: the live estimator rates for one of its
 * services, so the guide and the estimator never disagree.
 */
#[TypeScript]
class GuideCostData extends Data
{
    public function __construct(
        public string $service,
        /** E.g. "£1,800 to £2,600 per m²". */
        public string $display,
        /** Minimum charge and VAT, when they apply. */
        public ?string $note,
        public string $estimateHref,
    ) {}
}
