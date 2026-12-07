<?php

namespace App\Data\Home;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One service's estimator inputs. `quantity*` are null for whole-project
 * pricing; `notesHtml` lists the rule's assumptions (sanitised Markdown).
 * `unit` is the EstimatorUnit value ("sqm" and "linear_m" offer the
 * measurements helper).
 */
#[TypeScript]
class EstimatorServiceData extends Data
{
    /**
     * @param  array<int, EstimatorOptionData>  $finishes
     * @param  array<int, EstimatorOptionData>  $extras
     */
    public function __construct(
        public int $serviceId,
        public string $name,
        public string $slug,
        public ?string $quantityLabel,
        public ?string $quantityUnit,
        public ?string $unit,
        public ?float $minQuantity,
        public ?float $maxQuantity,
        #[DataCollectionOf(EstimatorOptionData::class)]
        public array $finishes,
        #[DataCollectionOf(EstimatorOptionData::class)]
        public array $extras,
        public ?string $notesHtml,
    ) {}
}
