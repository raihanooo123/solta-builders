<?php

namespace App\Data\Protection;

use App\Data\TrustAccreditationData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ProtectionSummaryData extends Data
{
    /**
     * @param  array<int, GuaranteeData>  $guarantees
     * @param  array<int, InsuranceCoverData>  $insurance
     * @param  array<int, TrustAccreditationData>  $accreditations
     */
    public function __construct(
        #[DataCollectionOf(GuaranteeData::class)]
        public array $guarantees,
        #[DataCollectionOf(InsuranceCoverData::class)]
        public array $insurance,
        #[DataCollectionOf(TrustAccreditationData::class)]
        public array $accreditations,
        /** /your-protection, or null when it is not available. */
        public ?string $href,
    ) {}
}
