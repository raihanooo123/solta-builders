<?php

namespace App\Data\Guides;

use App\Data\BreadcrumbData;
use App\Data\ContactLinkData;
use App\Data\Home\FaqData;
use App\Data\Home\ImageData;
use App\Data\TocItemData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A guide page. `bodyHtml` is rendered from Markdown with raw HTML stripped
 * and unsafe links removed.
 */
#[TypeScript]
class GuidePageData extends Data
{
    /**
     * @param  array<int, BreadcrumbData>  $breadcrumbs
     * @param  array<int, TocItemData>  $contents
     * @param  array<int, GuideCostData>  $costs
     * @param  array<int, FaqData>  $faqs
     * @param  array<int, ContactLinkData>  $services
     * @param  array<int, GuideCardData>  $related
     */
    public function __construct(
        public string $title,
        public ?string $summary,
        public string $type,
        public string $typeLabel,
        public ?string $bodyHtml,
        #[DataCollectionOf(BreadcrumbData::class)]
        public array $breadcrumbs,
        #[DataCollectionOf(TocItemData::class)]
        public array $contents,
        public string $readingTime,
        public ?string $lastReviewed,
        public ?string $lastReviewedIso,
        /** "Written by Sam Example, Site manager"; only consented, published team members. */
        public ?string $author,
        public ?ImageData $image,
        public ?string $imageCaption,
        #[DataCollectionOf(GuideCostData::class)]
        public array $costs,
        /** The estimator's disclaimer, shown with the costs. */
        public ?string $costNote,
        /** Planning guides: the planning disclaimer from Site settings. */
        public ?string $disclaimer,
        #[DataCollectionOf(FaqData::class)]
        public array $faqs,
        #[DataCollectionOf(ContactLinkData::class)]
        public array $services,
        #[DataCollectionOf(GuideCardData::class)]
        public array $related,
        public ContactLinkData $cta,
    ) {}
}
