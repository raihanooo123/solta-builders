<?php

namespace App\Data\Home;

use App\Data\Team\TeamMemberCardData;
use App\Enums\PageSectionType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class TeamSectionData extends SectionData
{
    /**
     * @param  array<int, TeamMemberCardData>  $members
     */
    public function __construct(
        public PageSectionType $type,
        public ?string $eyebrow,
        public string $heading,
        public ?string $intro,
        #[DataCollectionOf(TeamMemberCardData::class)]
        public array $members,
    ) {}
}
