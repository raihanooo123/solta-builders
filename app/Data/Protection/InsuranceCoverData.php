<?php

namespace App\Data\Protection;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A current policy shown on the site. The policy number and certificate link
 * are only set when the owner has made the certificate public.
 */
#[TypeScript]
class InsuranceCoverData extends Data
{
    public function __construct(
        public string $label,
        public string $insurer,
        public ?string $cover,
        public string $summary,
        public string $validUntil,
        public ?string $policyNumber,
        public ?string $certificateUrl,
    ) {}
}
