<?php

namespace App\Data\Home;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ServiceCategoryCardData extends Data
{
    /**
     * @param  array<int, ServiceCardData>  $services
     */
    public function __construct(
        public string $slug,
        public string $name,
        public ?string $summary,
        #[DataCollectionOf(ServiceCardData::class)]
        public array $services,
    ) {}
}
