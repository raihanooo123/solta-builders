<?php

namespace App\Actions\Site;

use App\Data\Home\TeamSectionData;
use App\Models\PageSection;
use App\Models\Service;
use App\Models\TeamMember;
use Illuminate\Database\Eloquent\Builder;

/**
 * "Meet the team": published members who agreed to appear, in the admin's
 * order. On a service page only those linked to the service. Left out when
 * there is no heading or nobody to show.
 */
class BuildTeamSection
{
    public function __invoke(PageSection $section, ?Service $service = null, ?string $heading = null, ?string $eyebrow = null, ?string $intro = null): ?TeamSectionData
    {
        $heading ??= $section->heading;

        if (blank($heading)) {
            return null;
        }

        $members = TeamMember::query()->visibleOnSite()
            ->when($service, fn (Builder $query) => $query->whereHas('services', fn (Builder $query) => $query->whereKey($service?->id)))
            ->with('media')
            ->get()
            ->map(fn (TeamMember $member) => Cards::teamMember($member))
            ->values()
            ->all();

        if ($members === []) {
            return null;
        }

        return new TeamSectionData(
            type: $section->type,
            eyebrow: $eyebrow ?? ($section->eyebrow ?: null),
            heading: (string) $heading,
            intro: $intro ?? ($section->intro ?: null),
            members: $members,
        );
    }
}
