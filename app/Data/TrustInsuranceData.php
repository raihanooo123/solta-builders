<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class TrustInsuranceData extends Data
{
    public function __construct(
        /** e.g. "Public liability" */
        public string $label,
        /** e.g. "£5m" */
        public string $cover,
    ) {}
}
