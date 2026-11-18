<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class TrustAccreditationData extends Data
{
    public function __construct(
        public string $name,
        public ?string $membershipNumber,
        public ?string $verificationUrl,
        public ?string $logoUrl,
    ) {}
}
