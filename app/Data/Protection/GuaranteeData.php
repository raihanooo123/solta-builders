<?php

namespace App\Data\Protection;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class GuaranteeData extends Data
{
    public function __construct(
        public string $name,
        public string $typeLabel,
        public string $summary,
        public ?string $termsHtml,
        public ?string $duration,
        public ?string $provider,
        public ?string $providerUrl,
        public ?string $reference,
        public ?string $termsDocumentUrl,
    ) {}
}
