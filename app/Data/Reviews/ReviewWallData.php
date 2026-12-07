<?php

namespace App\Data\Reviews;

use App\Data\Home\TestimonialCardData;
use App\Data\Portfolio\FilterOptionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * /reviews: the summary (every published review, whatever the filters),
 * filters kept in the URL, one page of reviews (newest first) and the
 * "How we collect reviews" statement.
 */
#[TypeScript]
class ReviewWallData extends Data
{
    /**
     * @param  array<int, RatingCountData>  $distribution  5 stars down to 1
     * @param  array<int, FilterOptionData>  $services
     * @param  array<int, FilterOptionData>  $ratings
     * @param  array<int, FilterOptionData>  $sources
     * @param  array<int, TestimonialCardData>  $reviews
     */
    public function __construct(
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        public ?float $average,
        public int $total,
        public int $verifiedTotal,
        /** "from 12 reviews" */
        public string $basedOnLabel,
        /** "4 from verified customers", or null when there are none. */
        public ?string $verifiedLabel,
        #[DataCollectionOf(RatingCountData::class)]
        public array $distribution,
        #[DataCollectionOf(FilterOptionData::class)]
        public array $services,
        #[DataCollectionOf(FilterOptionData::class)]
        public array $ratings,
        #[DataCollectionOf(FilterOptionData::class)]
        public array $sources,
        public ?string $service,
        public ?string $rating,
        public ?string $source,
        #[DataCollectionOf(TestimonialCardData::class)]
        public array $reviews,
        public int $page,
        public int $lastPage,
        public ?string $previousHref,
        public ?string $nextHref,
        /** E.g. "12 reviews" (announced to screen readers). */
        public string $resultsLabel,
        public ?string $policyHtml,
    ) {}
}
