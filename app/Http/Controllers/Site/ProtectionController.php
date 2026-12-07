<?php

namespace App\Http\Controllers\Site;

use App\Actions\Site\BuildPageSections;
use App\Data\BreadcrumbData;
use App\Data\Home\HeroSectionData;
use App\Data\Home\SeoData;
use App\Enums\PageSectionType;
use App\Http\Controllers\Controller;
use App\Models\PageSection;
use App\Settings\CompanySettings;
use App\Support\Protection\Protection;
use App\Support\PublicCache;
use App\Support\Seo\StructuredData;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * /your-protection: guarantees, insurance and memberships, the company's
 * commitments and FAQs, all from page_sections (page "protection"). Only
 * exists while there is at least one guarantee, policy or membership to show.
 */
class ProtectionController extends Controller
{
    public function __invoke(BuildPageSections $buildSections, StructuredData $structuredData, CompanySettings $company): Response
    {
        abort_unless(Protection::available(), 404);

        $url = rtrim((string) config('app.url'), '/').'/your-protection';

        /** @var array{sections: list<array<string, mixed>>, jsonLd: array<string, mixed>, seo: array{title: string, description: ?string, noindex: bool}} $page */
        $page = PublicCache::remember('protection.page', function () use ($buildSections, $structuredData, $company): array {
            $breadcrumbs = [
                new BreadcrumbData(__('site.breadcrumbs.home'), route('home', absolute: false)),
                new BreadcrumbData(__('site.page_titles.protection'), null),
            ];
            $sections = $buildSections(Protection::PAGE, $breadcrumbs);
            $hero = collect($sections)->first(fn ($section): bool => $section instanceof HeroSectionData);
            $meta = PageSection::query()->where('page', Protection::PAGE)->where('type', PageSectionType::Hero)->first()?->seoMeta;
            $heading = $hero instanceof HeroSectionData ? $hero->heading : __('site.page_titles.protection');
            $description = $meta?->meta_description ?: ($hero instanceof HeroSectionData && $hero->intro ? Str::limit($hero->intro, 155) : null);

            return [
                'sections' => array_map(fn ($section): array => $section->toArray(), $sections),
                'jsonLd' => $structuredData->forSectionPage($sections, $breadcrumbs),
                'seo' => [
                    'title' => $meta?->meta_title ?: __('site.meta.title', ['page' => $heading, 'company' => $company->trading_name]),
                    'description' => $description,
                    'noindex' => (bool) $meta?->noindex,
                ],
            ];
        });

        $seo = new SeoData($page['seo']['title'], $page['seo']['description'], $url, $page['seo']['noindex']);

        return Inertia::render('protection', ['sections' => $page['sections'], 'seo' => $seo->toArray()])
            ->withViewData(['seo' => $seo, 'jsonLd' => $page['jsonLd']]);
    }
}
