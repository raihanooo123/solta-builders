<?php

namespace App\Http\Controllers\Site;

use App\Actions\Site\BuildPageSections;
use App\Actions\Site\BuildServicePage;
use App\Data\BreadcrumbData;
use App\Data\Home\FaqData;
use App\Data\Home\HeroSectionData;
use App\Data\Home\SeoData;
use App\Enums\PageSectionType;
use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\PageSection;
use App\Models\Service;
use App\Settings\CompanySettings;
use App\Support\PublicCache;
use App\Support\Seo\StructuredData;
use App\Support\Video\Videos;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ServiceController extends Controller
{
    public function index(BuildPageSections $buildSections, StructuredData $structuredData, CompanySettings $company): Response
    {
        /** @var array{sections: list<array<string, mixed>>, jsonLd: array<string, mixed>, seo: array{title: string, description: ?string, noindex: bool}} $page */
        $page = PublicCache::remember('services.index', function () use ($buildSections, $structuredData, $company): array {
            $breadcrumbs = [
                new BreadcrumbData(__('site.breadcrumbs.home'), route('home', absolute: false)),
                new BreadcrumbData(__('site.page_titles.services'), null),
            ];
            $sections = $buildSections('services', $breadcrumbs);
            $hero = collect($sections)->first(fn ($section): bool => $section instanceof HeroSectionData);
            $meta = PageSection::query()->where('page', 'services')->where('type', PageSectionType::Hero)->first()?->seoMeta;
            $heading = $hero instanceof HeroSectionData ? $hero->heading : __('site.page_titles.services');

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

        $seo = new SeoData($page['seo']['title'], $page['seo']['description'], $this->url('/services'), $page['seo']['noindex']);

        return Inertia::render('services/index', ['sections' => $page['sections'], 'seo' => $seo->toArray()])
            ->withViewData(['seo' => $seo, 'jsonLd' => $page['jsonLd']]);
    }

    public function show(Service $service, BuildServicePage $buildPage, StructuredData $structuredData, CompanySettings $company): Response
    {
        $service->loadMissing('category');
        abort_unless($service->is_published && $service->category?->is_published, 404);

        /** @var array{page: array<string, mixed>, jsonLd: array<string, mixed>, seo: array{title: string, description: string, canonical: string, noindex: bool, ogTitle: string|null, ogDescription: string|null, image: array<string, mixed>|null}, preload: list<array{srcset: string, sizes: string, media: string|null}>} $cached */
        $cached = PublicCache::remember("services.show.{$service->id}", function () use ($service, $buildPage, $structuredData, $company): array {
            $page = $buildPage($service);
            $meta = $service->seoMeta;
            $description = $meta?->meta_description ?: Str::limit((string) ($service->intro ?: $service->summary), 155);
            $canonical = $meta?->canonical_url ?: $this->url('/services/'.$service->slug);
            $faqs = array_values($service->faqs()->published()->get()->map(fn (Faq $faq): FaqData => new FaqData($faq->question, $faq->answer))->all());
            $image = $page->hero->image;

            return [
                'page' => $page->toArray(),
                'jsonLd' => $structuredData->forService($service, $canonical, $description, BuildServicePage::breadcrumbs($service), $faqs,
                    // Described only when the page shows it.
                    collect($page->sections)->contains('type', PageSectionType::Video->value) ? Videos::for($service) : null),
                'seo' => [
                    'title' => $meta?->meta_title ?: __('site.meta.title', ['page' => $service->name, 'company' => $company->trading_name]),
                    'description' => $description,
                    'canonical' => $canonical,
                    'noindex' => (bool) $meta?->noindex,
                    'ogTitle' => $meta?->og_title ?: null,
                    'ogDescription' => $meta?->og_description ?: null,
                    'image' => $service->heroShareImage()?->toArray(),
                ],
                'preload' => $image?->preloads() ?? [],
            ];
        });

        $seo = SeoData::from($cached['seo']);

        return Inertia::render('services/show', [...$cached['page'], 'serviceName' => $service->name, 'seo' => $seo->toArray()])
            ->withViewData(['seo' => $seo, 'jsonLd' => $cached['jsonLd'], 'preloadImages' => $cached['preload']]);
    }

    private function url(string $path): string
    {
        return rtrim((string) config('app.url'), '/').$path;
    }
}
