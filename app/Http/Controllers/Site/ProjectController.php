<?php

namespace App\Http\Controllers\Site;

use App\Actions\Site\BuildPageSections;
use App\Actions\Site\BuildPortfolio;
use App\Actions\Site\BuildProjectPage;
use App\Data\BreadcrumbData;
use App\Data\Home\HeroSectionData;
use App\Data\Home\SeoData;
use App\Enums\PageSectionType;
use App\Enums\ProjectType;
use App\Http\Controllers\Controller;
use App\Models\PageSection;
use App\Models\Project;
use App\Settings\CompanySettings;
use App\Support\Portfolio\Portfolio;
use App\Support\PublicCache;
use App\Support\Seo\StructuredData;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * /projects and project pages. Below the portfolio minimum both are noindex;
 * example projects are always noindex. Filtered views share the canonical
 * /projects address.
 */
class ProjectController extends Controller
{
    public function index(Request $request, BuildPortfolio $buildPortfolio, BuildPageSections $buildSections, StructuredData $structuredData, CompanySettings $company, Portfolio $portfolio): Response
    {
        $service = $request->string('service')->limit(80, '')->toString() ?: null;
        $area = $request->string('area')->limit(80, '')->toString() ?: null;
        $url = rtrim((string) config('app.url'), '/').'/projects';

        /** @var array{sections: list<array<string, mixed>>, portfolio: array<string, mixed>, jsonLd: array<string, mixed>, seo: array{title: string, description: ?string, noindex: bool}} $page */
        $page = PublicCache::remember('projects.index.'.md5((string) $service.'|'.(string) $area), function () use ($buildPortfolio, $buildSections, $structuredData, $company, $portfolio, $service, $area): array {
            $breadcrumbs = [
                new BreadcrumbData(__('site.breadcrumbs.home'), route('home', absolute: false)),
                new BreadcrumbData(__('site.portfolio.breadcrumb'), null),
            ];
            $sections = $buildSections('projects', $breadcrumbs);
            $hero = collect($sections)->first(fn ($section): bool => $section instanceof HeroSectionData);
            $meta = PageSection::query()->where('page', 'projects')->where('type', PageSectionType::Hero)->first()?->seoMeta;
            $heading = $hero instanceof HeroSectionData ? $hero->heading : __('site.portfolio.breadcrumb');
            $description = $meta?->meta_description ?: ($hero instanceof HeroSectionData && $hero->intro ? Str::limit($hero->intro, 155) : null);

            return [
                'sections' => array_map(fn ($section): array => $section->toArray(), $sections),
                'portfolio' => $buildPortfolio($service, $area)->toArray(),
                'jsonLd' => $structuredData->forSectionPage($sections, $breadcrumbs),
                'seo' => [
                    'title' => $meta?->meta_title ?: __('site.meta.title', ['page' => $heading, 'company' => $company->trading_name]),
                    'description' => $description,
                    'noindex' => (bool) $meta?->noindex || ! $portfolio->minimumMet(),
                ],
            ];
        });

        $seo = new SeoData($page['seo']['title'], $page['seo']['description'], $url, $page['seo']['noindex']);

        return Inertia::render('projects/index', [
            'sections' => $page['sections'],
            'portfolio' => $page['portfolio'],
            'seo' => $seo->toArray(),
        ])->withViewData(['seo' => $seo, 'jsonLd' => $page['jsonLd']]);
    }

    public function show(Project $project, BuildProjectPage $buildPage, StructuredData $structuredData, CompanySettings $company, Portfolio $portfolio): Response
    {
        abort_unless($project->is_published, 404);

        /** @var array{page: array<string, mixed>, jsonLd: array<string, mixed>, seo: array<string, mixed>, preload: list<array{srcset: string, sizes: string, media: string|null}>} $cached */
        $cached = PublicCache::remember("projects.show.{$project->id}", function () use ($project, $buildPage, $structuredData, $company, $portfolio): array {
            $page = $buildPage($project);
            $meta = $project->seoMeta;
            $canonical = $meta?->canonical_url ?: rtrim((string) config('app.url'), '/').'/projects/'.$project->slug;
            $description = $meta?->meta_description ?: Str::limit($project->summary, 155);
            $cover = $page->cover?->withSlots(self::COVER_SIZES, '100vw');

            return [
                'page' => [...$page->toArray(), 'cover' => $cover?->toArray()],
                'jsonLd' => $structuredData->forProject($project, $canonical, $description, BuildProjectPage::breadcrumbs($project), $page->video),
                'seo' => [
                    'title' => $meta?->meta_title ?: __('site.meta.title', ['page' => $project->title, 'company' => $company->trading_name]),
                    'description' => $description,
                    'canonical' => $canonical,
                    'noindex' => (bool) $meta?->noindex || $project->type === ProjectType::Example || ! $portfolio->minimumMet(),
                    'ogTitle' => $meta?->og_title ?: null,
                    'ogDescription' => $meta?->og_description ?: null,
                ],
                'preload' => $cover?->preloads() ?? [],
            ];
        });

        $seo = SeoData::from($cached['seo']);

        return Inertia::render('projects/show', ['project' => $cached['page'], 'seo' => $seo->toArray()])
            ->withViewData(['seo' => $seo, 'jsonLd' => $cached['jsonLd'], 'preloadImages' => $cached['preload']]);
    }

    /** Cover image beside the heading: half the screen from 1024px. */
    public const string COVER_SIZES = '(min-width: 1024px) 50vw, 100vw';
}
