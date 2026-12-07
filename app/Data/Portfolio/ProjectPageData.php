<?php

namespace App\Data\Portfolio;

use App\Data\BreadcrumbData;
use App\Data\ContactLinkData;
use App\Data\Home\ImageData;
use App\Data\Home\TestimonialCardData;
use App\Data\Video\VideoData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A project page. `badge` and `disclosure` are set for anything that is not
 * Solta's own completed work, and must be shown prominently.
 */
#[TypeScript]
class ProjectPageData extends Data
{
    /**
     * @param  array<int, BreadcrumbData>  $breadcrumbs
     * @param  array<int, FactData>  $facts
     * @param  array<int, StorySectionData>  $story
     * @param  array<int, GalleryImageData>  $gallery
     * @param  array<int, ComparisonData>  $comparisons
     * @param  array<int, TestimonialCardData>  $testimonials
     */
    public function __construct(
        public string $title,
        public string $summary,
        public ?string $badge,
        public ?string $disclosure,
        public ?ImageData $cover,
        #[DataCollectionOf(BreadcrumbData::class)]
        public array $breadcrumbs,
        #[DataCollectionOf(FactData::class)]
        public array $facts,
        #[DataCollectionOf(StorySectionData::class)]
        public array $story,
        #[DataCollectionOf(GalleryImageData::class)]
        public array $gallery,
        #[DataCollectionOf(ComparisonData::class)]
        public array $comparisons,
        #[DataCollectionOf(TestimonialCardData::class)]
        public array $testimonials,
        public ContactLinkData $cta,
        public ?RevealData $reveal = null,
        /** The client's brief, shown on its own under the hero. */
        public ?string $brief = null,
        public ?TimelineData $timeline = null,
        /** The featured review; it is not repeated in `testimonials`. */
        public ?TestimonialCardData $featuredReview = null,
        public ?SimilarProjectCtaData $similar = null,
        public ?string $serviceName = null,
        public ?VideoData $video = null,
    ) {}
}
