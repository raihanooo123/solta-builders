<?php

namespace App\Data;

use App\Data\Home\ImageData;
use App\Data\Home\TeamSectionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A legal or content page (privacy notice, terms, About). `bodyHtml` is
 * rendered from Markdown with raw HTML stripped and unsafe links removed.
 */
#[TypeScript]
class ContentPageData extends Data
{
    /**
     * @param  array<int, BreadcrumbData>  $breadcrumbs
     * @param  array<int, TocItemData>  $contents
     */
    public function __construct(
        public string $title,
        public ?string $summary,
        public ?string $bodyHtml,
        public bool $isLegal,
        /** Display date, e.g. "20 November 2026"; legal pages only. */
        public ?string $lastReviewed,
        /** ISO date for <time datetime>. */
        public ?string $lastReviewedIso,
        #[DataCollectionOf(BreadcrumbData::class)]
        public array $breadcrumbs,
        #[DataCollectionOf(TocItemData::class)]
        public array $contents,
        /** Content pages only; descriptive alt text, never claimed as our work unless it is. */
        public ?ImageData $image = null,
        /** "Meet the team" below the text, when the page has it switched on (content pages only). */
        public ?TeamSectionData $team = null,
    ) {}
}
