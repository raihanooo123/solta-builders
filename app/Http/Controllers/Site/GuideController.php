<?php

namespace App\Http\Controllers\Site;

use App\Actions\Site\BuildGuidePage;
use App\Actions\Site\BuildPageSections;
use App\Data\BreadcrumbData;
use App\Data\Home\HeroSectionData;
use App\Data\Home\SeoData;
use App\Data\Portfolio\FilterOptionData;
use App\Enums\GuideType;
use App\Enums\PageSectionType;
use App\Http\Controllers\Controller;
use App\Models\Guide;
use App\Models\PageSection;
use App\Settings\CompanySettings;
use App\Support\Guides\Guides;
use App\Support\PublicCache;
use App\Support\Seo\StructuredData;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * /guides (filterable by type; filtered views share the /guides canonical)
 * and the guide pages. Both 404 until a guide is published.
 */
class GuideController extends Controller
{
    public const string PAGE = 'guides';

    public function index(Request $request, BuildPageSections $buildSections, StructuredData $structuredData, CompanySettings $company): Response
    {
        abort_unless(Guides::available(), 404);

        $url = rtrim((string) config('app.url'), '/').'/guides';

        /** @var array{sections: list<array<string, mixed>>, guides: list<array<string, mixed>>, jsonLd: array<string, mixed>, seo: array{title: string, description: ?string, noindex: bool}} $page */
        $page = PublicCache::remember('guides.index', function () use ($buildSections, $structuredData, $company): array {
            $breadcrumbs = [
                new BreadcrumbData(__('site.breadcrumbs.home'), route('home', absolute: false)),
                new BreadcrumbData(__('site.guides.breadcrumb'), null),
            ];
            $sections = $buildSections(self::PAGE, $breadcrumbs);
            $hero = collect($sections)->first(fn ($section): bool => $section instanceof HeroSectionData);
            $meta = PageSection::query()->where('page', self::PAGE)->where('type', PageSectionType::Hero)->first()?->seoMeta;
            $heading = $hero instanceof HeroSectionData ? $hero->heading : __('site.guides.breadcrumb');

            return [
                'sections' => array_map(fn ($section): array => $section->toArray(), $sections),
                'guides' => array_values(Guide::query()->published()->with('media')->orderBy('sort_order')->orderByDesc('last_reviewed_on')->get()
                    ->map(fn (Guide $guide): array => Guides::card($guide)->toArray())->all()),
                'jsonLd' => $structuredData->forSectionPage($sections, $breadcrumbs),
                'seo' => [
                    'title' => $meta?->meta_title ?: __('site.meta.title', ['page' => $heading, 'company' => $company->trading_name]),
                    'description' => $meta?->meta_description ?: ($hero instanceof HeroSectionData && $hero->intro ? Str::limit($hero->intro, 155) : null),
                    'noindex' => (bool) $meta?->noindex,
                ],
            ];
        });

        $types = collect(GuideType::cases())
            ->filter(fn (GuideType $type): bool => collect($page['guides'])->contains('type', $type->value))
            ->values();
        $type = $types->first(fn (GuideType $type): bool => $type->value === $request->query('type'));

        $seo = new SeoData($page['seo']['title'], $page['seo']['description'], $url, $page['seo']['noindex']);

        return Inertia::render('guides/index', [
            'sections' => $page['sections'],
            'guides' => array_values(array_filter($page['guides'], fn (array $guide): bool => $type === null || $guide['type'] === $type->value)),
            // Only offered when there is more than one type to choose from.
            'types' => $types->count() > 1
                ? $types->map(fn (GuideType $type): array => (new FilterOptionData($type->value, $type->publicLabel()))->toArray())->all()
                : [],
            'type' => $type?->value,
            'seo' => $seo->toArray(),
        ])->withViewData(['seo' => $seo, 'jsonLd' => $page['jsonLd']]);
    }

    public function show(Guide $guide, BuildGuidePage $buildPage, StructuredData $structuredData, CompanySettings $company): Response
    {
        abort_unless($guide->is_published, 404);

        /** @var array{page: array<string, mixed>, jsonLd: array<string, mixed>, seo: array{title: string, description: string|null, canonical: string, noindex: bool, ogTitle: string|null, ogDescription: string|null, image: array<string, mixed>|null}, preload: list<array{srcset: string, sizes: string, media: string|null}>} $cached */
        $cached = PublicCache::remember("guides.show.{$guide->id}", function () use ($guide, $buildPage, $structuredData, $company): array {
            $data = $buildPage($guide);
            $meta = $guide->seoMeta;
            $url = rtrim((string) config('app.url'), '/').'/guides/'.$guide->slug;
            $canonical = $meta?->canonical_url ?: $url;
            $description = $meta?->meta_description
                ?: ($guide->summary ?: ($data->bodyHtml ? Str::limit(trim(strip_tags($data->bodyHtml)), 155) : null));

            return [
                'page' => $data->toArray(),
                'jsonLd' => $structuredData->forGuide($guide, $data, $canonical, $description),
                'seo' => [
                    'title' => $meta?->meta_title ?: __('site.meta.title', ['page' => $guide->title, 'company' => $company->trading_name]),
                    'description' => $description,
                    'canonical' => $canonical,
                    'noindex' => (bool) $meta?->noindex,
                    'ogTitle' => $meta?->og_title ?: null,
                    'ogDescription' => $meta?->og_description ?: null,
                    'image' => $guide->heroShareImage()?->toArray(),
                ],
                'preload' => $data->image?->preloads() ?? [],
            ];
        });

        $seo = SeoData::from($cached['seo']);

        return Inertia::render('guides/show', ['guide' => $cached['page'], 'seo' => $seo->toArray()])
            ->withViewData(['seo' => $seo, 'jsonLd' => $cached['jsonLd'], 'preloadImages' => $cached['preload']]);
    }
}
