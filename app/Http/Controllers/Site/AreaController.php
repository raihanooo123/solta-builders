<?php

namespace App\Http\Controllers\Site;

use App\Actions\Site\BuildAreaPage;
use App\Actions\Site\BuildPageSections;
use App\Data\BreadcrumbData;
use App\Data\Home\FaqData;
use App\Data\Home\HeroSectionData;
use App\Data\Home\SeoData;
use App\Enums\PageSectionType;
use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Faq;
use App\Models\PageSection;
use App\Settings\CompanySettings;
use App\Support\PublicCache;
use App\Support\Seo\StructuredData;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AreaController extends Controller
{
    public function index(BuildPageSections $buildSections, StructuredData $structuredData, CompanySettings $company): Response
    {
        /** @var array{sections: list<array<string, mixed>>, jsonLd: array<string, mixed>, seo: array{title: string, description: ?string, noindex: bool}} $page */
        $page = PublicCache::remember('areas.index', function () use ($buildSections, $structuredData, $company): array {
            $breadcrumbs = [
                new BreadcrumbData(__('site.breadcrumbs.home'), route('home', absolute: false)),
                new BreadcrumbData(__('site.page_titles.areas'), null),
            ];
            $sections = $buildSections('areas', $breadcrumbs);
            $hero = collect($sections)->first(fn ($section): bool => $section instanceof HeroSectionData);
            $meta = PageSection::query()->where('page', 'areas')->where('type', PageSectionType::Hero)->first()?->seoMeta;
            $heading = $hero instanceof HeroSectionData ? $hero->heading : __('site.page_titles.areas');

            return [
                'sections' => array_map(fn ($section): array => $section->toArray(), $sections),
                'jsonLd' => $structuredData->forSectionPage($sections, $breadcrumbs),
                'seo' => [
                    'title' => $meta?->meta_title ?: __('site.meta.title', ['page' => $heading, 'company' => $company->trading_name]),
                    'description' => $meta?->meta_description ?: ($hero instanceof HeroSectionData && $hero->intro ? Str::limit($hero->intro, 155) : null),
                    'noindex' => (bool) $meta?->noindex,
                ],
            ];
        });

        $seo = new SeoData($page['seo']['title'], $page['seo']['description'], $this->url('/areas'), $page['seo']['noindex']);

        return Inertia::render('areas/index', ['sections' => $page['sections'], 'seo' => $seo->toArray()])
            ->withViewData(['seo' => $seo, 'jsonLd' => $page['jsonLd']]);
    }

    public function show(Area $area, BuildAreaPage $buildPage, StructuredData $structuredData, CompanySettings $company): Response
    {
        abort_unless($area->show_page, 404);

        /** @var array{page: array<string, mixed>, jsonLd: array<string, mixed>, seo: array{title: string, description: string, canonical: string, noindex: bool, ogTitle: string|null, ogDescription: string|null, image: array<string, mixed>|null}, preload: list<array{srcset: string, sizes: string, media: string|null}>} $cached */
        $cached = PublicCache::remember("areas.show.{$area->id}", function () use ($area, $buildPage, $structuredData, $company): array {
            $page = $buildPage($area);
            $meta = $area->seoMeta;
            $description = $meta?->meta_description ?: Str::limit((string) ($area->intro ?: __('site.areas.meta_description', ['area' => $area->name, 'company' => $company->trading_name])), 155);
            $canonical = $meta?->canonical_url ?: $this->url('/areas/'.$area->slug);
            $faqs = array_values($area->faqs()->published()->get()->map(fn (Faq $faq): FaqData => new FaqData($faq->question, $faq->answer))->all());

            return [
                'page' => $page->toArray(),
                'jsonLd' => $structuredData->forArea($area, $canonical, BuildAreaPage::breadcrumbs($area), $faqs),
                'seo' => [
                    'title' => $meta?->meta_title ?: __('site.areas.meta_title', ['area' => $area->name, 'company' => $company->trading_name]),
                    'description' => $description,
                    'canonical' => $canonical,
                    'noindex' => (bool) $meta?->noindex,
                    'ogTitle' => $meta?->og_title ?: null,
                    'ogDescription' => $meta?->og_description ?: null,
                    'image' => $area->heroShareImage()?->toArray(),
                ],
                'preload' => $page->hero->image?->preloads() ?? [],
            ];
        });

        $seo = SeoData::from($cached['seo']);

        return Inertia::render('areas/show', [...$cached['page'], 'seo' => $seo->toArray()])
            ->withViewData(['seo' => $seo, 'jsonLd' => $cached['jsonLd'], 'preloadImages' => $cached['preload']]);
    }

    private function url(string $path): string
    {
        return rtrim((string) config('app.url'), '/').$path;
    }
}
