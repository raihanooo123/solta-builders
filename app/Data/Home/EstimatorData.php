<?php

namespace App\Data\Home;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class EstimatorData extends Data
{
    /**
     * @param  array<int, EstimatorServiceData>  $services
     */
    public function __construct(
        #[DataCollectionOf(EstimatorServiceData::class)]
        public array $services,
        public string $vatNote,
        public string $disclaimer,
        public string $endpoint,
        public string $emailEndpoint,
        public ?string $turnstileSiteKey,
    ) {}
}
