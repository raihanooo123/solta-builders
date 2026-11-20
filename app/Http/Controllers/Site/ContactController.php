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
use App\Support\PublicCache;
use App\Support\Seo\StructuredData;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * /contact: sections from page_sections (page "contact"). The quote form is
 * the only form; there is no separate enquiry form.
 */
class ContactController extends Controller
{
    public function __invoke(BuildPageSections $buildSections, StructuredData $structuredData, CompanySettings $company): Response
    {
        $url = rtrim((string) config('app.url'), '/').'/contact';

        /** @var array{sections: list<array<string, mixed>>, jsonLd: array<string, mixed>, seo: array{title: string, description: ?string, noindex: bool}} $page */
        $page = PublicCache::remember('contact.page', function () use ($buildSections, $structuredData, $company, $url): array {
            $breadcrumbs = [
                new BreadcrumbData(__('site.breadcrumbs.home'), route('home', absolute: false)),
                new BreadcrumbData(__('site.page_titles.contact'), null),
            ];
            $sections = $buildSections('contact', $breadcrumbs);
            $hero = collect($sections)->first(fn ($section): bool => $section instanceof HeroSectionData);
            $meta = PageSection::query()->where('page', 'contact')->where('type', PageSectionType::Hero)->first()?->seoMeta;
            $heading = $hero instanceof HeroSectionData ? $hero->heading : __('site.page_titles.contact');
            $description = $meta?->meta_description ?: ($hero instanceof HeroSectionData && $hero->intro
                ? Str::limit($hero->intro, 155)
                : __('site.contact.meta_description', ['company' => $company->trading_name, 'town' => $company->base_town]));

            return [
                'sections' => array_map(fn ($section): array => $section->toArray(), $sections),
                'jsonLd' => $structuredData->forContactPage($sections, $url, $description, $breadcrumbs),
                'seo' => [
                    'title' => $meta?->meta_title ?: __('site.meta.title', ['page' => $heading, 'company' => $company->trading_name]),
                    'description' => $description,
                    'noindex' => (bool) $meta?->noindex,
                ],
            ];
        });

        $seo = new SeoData($page['seo']['title'], $page['seo']['description'], $url, $page['seo']['noindex']);

        return Inertia::render('contact', ['sections' => $page['sections'], 'seo' => $seo->toArray()])
            ->withViewData(['seo' => $seo, 'jsonLd' => $page['jsonLd']]);
    }
}
