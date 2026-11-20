<?php

namespace App\Data\Portfolio;

use App\Data\Home\ProjectCardData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * /projects. With the minimum met, `projects` fill the bento grid (with
 * filters); below it they are a plain labelled list and the page is noindex.
 * Examples are always separate.
 */
#[TypeScript]
class PortfolioData extends Data
{
    /**
     * @param  array<int, ProjectCardData>  $projects
     * @param  array<int, ProjectCardData>  $examples
     * @param  array<int, FilterOptionData>  $services
     * @param  array<int, FilterOptionData>  $areas
     */
    public function __construct(
        public bool $minimumMet,
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        #[DataCollectionOf(ProjectCardData::class)]
        public array $projects,
        public string $examplesHeading,
        public ?string $examplesIntro,
        #[DataCollectionOf(ProjectCardData::class)]
        public array $examples,
        #[DataCollectionOf(FilterOptionData::class)]
        public array $services,
        #[DataCollectionOf(FilterOptionData::class)]
        public array $areas,
        public ?string $service,
        public ?string $area,
        /** E.g. "3 projects" (filtered views; announced to screen readers). */
        public string $resultsLabel = '',
    ) {}
}
