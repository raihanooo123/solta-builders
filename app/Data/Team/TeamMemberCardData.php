<?php

namespace App\Data\Team;

use App\Data\Home\ImageData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A team member; `photo` is null when none is uploaded (initials are shown). */
#[TypeScript]
class TeamMemberCardData extends Data
{
    /**
     * @param  array<int, string>  $qualifications
     */
    public function __construct(
        public string $name,
        public string $role,
        public ?string $bio,
        public ?string $experience,
        public array $qualifications,
        public string $initials,
        public ?ImageData $photo,
    ) {}
}
