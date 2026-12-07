<?php

namespace App\Data\Home;

use App\Enums\PageSectionType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class TestimonialsSectionData extends SectionData
{
    /**
     * @param  array<int, TestimonialCardData>  $testimonials
     */
    public function __construct(
        public PageSectionType $type,
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        #[DataCollectionOf(TestimonialCardData::class)]
        public array $testimonials,
        /** /reviews, when it is shown (at least one published review). */
        public ?string $allReviewsHref = null,
    ) {}
}
