<?php

namespace App\Data\Home;

use App\Enums\PageSectionType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The estimator on a service page (that service only).
 */
#[TypeScript]
class EstimatorSectionData extends SectionData
{
    public function __construct(
        public PageSectionType $type,
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        public EstimatorData $estimator,
    ) {}
}
