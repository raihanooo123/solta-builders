<?php

namespace App\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Trust signals built only from real, current records. Empty parts are omitted by the UI.
 */
#[TypeScript]
class TrustSummaryData extends Data
{
    /**
     * @param  array<int, TrustAccreditationData>  $accreditations
     * @param  array<int, TrustInsuranceData>  $insurance
     */
    public function __construct(
        public ?float $averageRating,
        public int $reviewCount,
        #[DataCollectionOf(TrustAccreditationData::class)]
        public array $accreditations,
        #[DataCollectionOf(TrustInsuranceData::class)]
        public array $insurance,
        public string $coverageLabel,
    ) {}
}
