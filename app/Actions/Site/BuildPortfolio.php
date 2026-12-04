<?php

namespace App\Actions\Site;

use App\Data\Home\ProjectCardData;
use App\Data\Portfolio\FilterOptionData;
use App\Data\Portfolio\PortfolioData;
use App\Enums\PageSectionType;
use App\Enums\ProjectType;
use App\Models\Area;
use App\Models\PageSection;
use App\Models\Project;
use App\Models\Service;
use App\Support\Portfolio\Portfolio;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * /projects: real work (bento grid with filters once the minimum is met,
 * otherwise a plain labelled list), then "Project types we deliver".
 */
class BuildPortfolio
{
    public function __construct(private Portfolio $portfolio) {}

    public function __invoke(?string $serviceSlug = null, ?string $areaSlug = null): PortfolioData
    {
        $minimumMet = $this->portfolio->minimumMet();
        $sections = PageSection::query()->forPage('projects')->get()->keyBy(fn (PageSection $section): string => $section->type->value);
        $grid = $sections->get(PageSectionType::Portfolio->value);
        $examples = $sections->get(PageSectionType::Examples->value);

        // Filters only apply to the grid (minimum met); unknown values are ignored.
        $service = $minimumMet && $serviceSlug ? $this->serviceOptions()->firstWhere('value', $serviceSlug) : null;
        $area = $minimumMet && $areaSlug ? $this->areaOptions()->firstWhere('value', $areaSlug) : null;

        $projects = $this->portfolio->realWork()
            ->with(['service', 'media'])
            ->when($service, fn (Builder $query) => $query->whereHas('service', fn (Builder $query) => $query->where('slug', $service?->value)))
            ->when($area, fn (Builder $query) => $query->whereIn('area_id', $this->areaWithTowns((string) $area?->value)))
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('completed_on')
            ->get();

        return new PortfolioData(
            minimumMet: $minimumMet,
            eyebrow: $grid?->eyebrow ?: null,
            heading: $grid?->heading ?: __('site.portfolio.heading'),
            intro: $grid?->intro ?: null,
            projects: $projects->map(fn (Project $project): ProjectCardData => Cards::project($project))->values()->all(),
            examplesHeading: $examples?->heading ?: __('site.portfolio.examples_heading'),
            examplesIntro: $examples?->intro ?: null,
            examples: Project::query()->published()->ofType(ProjectType::Example)->with(['service', 'media'])
                ->orderBy('sort_order')->get()
                ->map(fn (Project $project): ProjectCardData => Cards::project($project))->values()->all(),
            services: $minimumMet ? $this->serviceOptions()->values()->all() : [],
            areas: $minimumMet ? $this->areaOptions()->values()->all() : [],
            service: $service?->value,
            area: $area?->value,
            resultsLabel: $projects->isEmpty() ? __('site.portfolio.none') : trans_choice('site.portfolio.results', $projects->count(), ['count' => $projects->count()]),
        );
    }

    /**
     * Services with real work.
     *
     * @return Collection<int, FilterOptionData>
     */
    private function serviceOptions(): Collection
    {
        return Service::query()->published()
            ->whereHas('projects', fn (Builder $query) => $query->realWork())
            ->orderBy('name')
            ->get()
            ->map(fn (Service $service): FilterOptionData => new FilterOptionData($service->slug, $service->name));
    }

    /**
     * Areas with real work, plus the counties that contain them.
     *
     * @return Collection<int, FilterOptionData>
     */
    private function areaOptions(): Collection
    {
        $areaIds = $this->portfolio->realWork()->whereNotNull('area_id')->distinct()->pluck('area_id');
        $areas = Area::query()->whereIn('id', $areaIds)->with('parent')->get();
        $all = $areas->merge($areas->pluck('parent')->filter())->unique('id');

        return $all->sortBy('name')
            ->map(fn (Area $area): FilterOptionData => new FilterOptionData($area->slug, $area->name));
    }

    /**
     * @return list<int>
     */
    private function areaWithTowns(string $slug): array
    {
        $area = Area::query()->where('slug', $slug)->first();

        if ($area === null) {
            return [];
        }

        return array_values([$area->id, ...Area::query()->where('parent_id', $area->id)->pluck('id')->map(fn ($id): int => (int) $id)->all()]);
    }
}
