<?php

namespace App\Support\Seo;

use App\Enums\PageSectionType;
use App\Models\Area;
use App\Models\Guide;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Project;
use App\Models\SeoMeta;
use App\Models\Service;
use App\Support\Estimator\BuildEstimator;
use App\Support\Portfolio\Portfolio;
use App\Support\Protection\Protection;
use App\Support\Reviews\ReviewsPage;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The public URLs search engines should index. Left out: placeholder routes,
 * anything marked noindex or with a canonical pointing elsewhere, unpublished
 * records, and demo content (even when SHOW_DEMO_DATA is on).
 */
final class SitemapBuilder
{
    public function __construct(private BuildEstimator $estimator, private Portfolio $portfolio) {}

    /**
     * @return list<array{url: string, lastmod: CarbonInterface|null}>
     */
    public function entries(): array
    {
        $entries = [
            $this->entry(route('home', absolute: false), $this->sectionsUpdated('home')),
        ];

        if (! $this->sectionPageIsNoindex('services')) {
            $entries[] = $this->entry(route('services.index', absolute: false), $this->sectionsUpdated('services'));
        }

        $services = Service::query()
            ->published()
            ->whereHas('category', fn (Builder $query) => $query->where('is_published', true)->where('is_demo', false))
            ->with('seoMeta')
            ->orderBy('name');

        foreach ($this->real($services)->get() as $service) {
            $this->add($entries, $service, route('services.show', $service->slug, absolute: false));
        }

        if (! $this->sectionPageIsNoindex('areas')) {
            $entries[] = $this->entry(route('areas.index', absolute: false), $this->sectionsUpdated('areas'));
        }

        $areas = Area::query()->where('show_page', true)->with('seoMeta')->orderBy('name');

        foreach ($this->real($areas)->get() as $area) {
            $this->add($entries, $area, route('areas.show', $area->slug, absolute: false));
        }

        // The portfolio and real-work project pages, once the minimum is met.
        if ($this->portfolio->minimumMet() && ! $this->sectionPageIsNoindex('projects')) {
            $entries[] = $this->entry(route('projects.index', absolute: false), null);

            foreach ($this->real(Project::query()->realWork()->with('seoMeta')->orderBy('sort_order'))->get() as $project) {
                $this->add($entries, $project, route('projects.show', $project->slug, absolute: false));
            }
        }

        if (ReviewsPage::available() && ! $this->sectionPageIsNoindex('reviews')) {
            $entries[] = $this->entry(route('reviews.index', absolute: false), null);
        }

        if (Protection::available() && ! $this->sectionPageIsNoindex(Protection::PAGE)) {
            $entries[] = $this->entry(route('protection.index', absolute: false), null);
        }

        // The guides index and guides, once a real guide is published.
        $guides = $this->real(Guide::query()->published()->with('seoMeta')->orderBy('sort_order')->orderBy('title'))->get();

        if ($guides->isNotEmpty() && ! $this->sectionPageIsNoindex('guides')) {
            $entries[] = $this->entry(route('guides.index', absolute: false), $guides->max('updated_at'));
        }

        foreach ($guides as $guide) {
            $this->add($entries, $guide, route('guides.show', $guide->slug, absolute: false));
        }

        if ($this->estimator->enabled()) {
            $entries[] = $this->entry(route('estimate.show', absolute: false), null);
        }

        $entries[] = $this->entry(route('quote.create', absolute: false), null);

        if (! $this->sectionPageIsNoindex('contact')) {
            $entries[] = $this->entry(route('contact', absolute: false), $this->sectionsUpdated('contact'));
        }

        $pages = Page::query()->published()->with('seoMeta')->orderBy('sort_order')->orderBy('title');

        foreach ($this->real($pages)->get() as $page) {
            $this->add($entries, $page, route('pages.show', $page->slug, absolute: false));
        }

        return $entries;
    }

    /**
     * Demo records never go in the sitemap, whatever SHOW_DEMO_DATA says.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    private function real(Builder $query): Builder
    {
        return $query->withoutGlobalScopes()->where($query->getModel()->qualifyColumn('is_demo'), false);
    }

    /**
     * @param  list<array{url: string, lastmod: CarbonInterface|null}>  $entries
     */
    private function add(array &$entries, Service|Area|Page|Project|Guide $record, string $path): void
    {
        /** @var SeoMeta|null $meta */
        $meta = $record->seoMeta;
        $url = $this->absolute($path);

        if ($meta?->noindex || (filled($meta?->canonical_url) && rtrim((string) $meta->canonical_url, '/') !== rtrim($url, '/'))) {
            return;
        }

        $entries[] = ['url' => $url, 'lastmod' => $record->updated_at];
    }

    /**
     * @return array{url: string, lastmod: CarbonInterface|null}
     */
    private function entry(string $path, ?CarbonInterface $lastmod): array
    {
        return ['url' => $this->absolute($path), 'lastmod' => $lastmod];
    }

    private function absolute(string $path): string
    {
        $base = rtrim((string) config('app.url'), '/');

        return $path === '/' ? $base.'/' : $base.$path;
    }

    private function sectionsUpdated(string $page): ?CarbonInterface
    {
        $latest = PageSection::query()->where('page', $page)->max('updated_at');

        return $latest === null ? null : now()->parse((string) $latest);
    }

    private function sectionPageIsNoindex(string $page): bool
    {
        return (bool) PageSection::query()
            ->where('page', $page)
            ->where('type', PageSectionType::Hero)
            ->first()
            ?->seoMeta
            ?->noindex;
    }
}
