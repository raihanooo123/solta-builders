<?php

namespace App\Data\Home;

use App\Enums\PageSectionType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ProjectsSectionData extends SectionData
{
    /**
     * @param  array<int, ProjectCardData>  $projects
     */
    public function __construct(
        public PageSectionType $type,
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        #[DataCollectionOf(ProjectCardData::class)]
        public array $projects,
        public string $allHref,
        /** Home "Featured work": a bento strip instead of cards. */
        public bool $bento = false,
    ) {}
}
