<?php

namespace App\Support\Portfolio;

use App\Models\Project;
use App\Settings\SiteSettings;
use Illuminate\Database\Eloquent\Builder;

/**
 * The portfolio's rules. Real work = Solta's completed jobs plus the team's
 * earlier (prior_team) work, always labelled. The bento grid, the home
 * "Featured work" strip, project sections on service and area pages, and
 * search-engine indexing of /projects and project pages all switch on once
 * the real work reaches SiteSettings::portfolio_min_projects. Examples are
 * never real work: they only ever appear in "Project types we deliver".
 */
final class Portfolio
{
    public function __construct(private SiteSettings $site) {}

    /**
     * Real work that can be shown (it has a cover photo).
     *
     * @return Builder<Project>
     */
    public function realWork(): Builder
    {
        return Project::query()->realWork()->withCover();
    }

    public function minimum(): int
    {
        return max(1, $this->site->portfolio_min_projects);
    }

    public function minimumMet(): bool
    {
        return $this->realWork()->count() >= $this->minimum();
    }
}
