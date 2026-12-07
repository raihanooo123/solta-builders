<?php

namespace App\Support\Seo;

use App\Data\BreadcrumbData;
use App\Data\Guides\GuidePageData;
use App\Data\Home\FaqData;
use App\Data\Home\FaqsSectionData;
use App\Data\Home\SectionData;
use App\Data\Video\VideoData;
use App\Enums\AreaType;
use App\Models\Area;
use App\Models\Brand;
use App\Models\Guide;
use App\Models\Page;
use App\Models\Project;
use App\Models\Service;
use App\Settings\CompanySettings;
use App\Support\OpeningHours;
use App\Support\PhoneNumber;
use App\Support\Video\Videos;
use Illuminate\Support\Str;

/**
 * schema.org JSON-LD built from settings and content. Only fields with real
 * values are included: empty strings, nulls and empty lists are removed.
 * No aggregateRating: Google does not accept a business's own reviews.
 */
class StructuredData
{
    public function __construct(private CompanySettings $company) {}

    /**
     * @param  list<SectionData>  $sections
     * @return array<string, mixed>
     */
    public function forHome(array $sections): array
    {
        $graph = [$this->generalContractor()];

        foreach ($sections as $section) {
            if ($section instanceof FaqsSectionData) {
                $graph[] = $this->faqPage($section->faqs);
            }
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    /**
     * @param  list<SectionData>  $sections
     * @param  list<BreadcrumbData>  $breadcrumbs
     * @return array<string, mixed>
     */
    public function forSectionPage(array $sections, array $breadcrumbs): array
    {
        $graph = [$this->generalContractor(), $this->breadcrumbList($breadcrumbs)];

        foreach ($sections as $section) {
            if ($section instanceof FaqsSectionData) {
                $graph[] = $this->faqPage($section->faqs);
            }
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    /**
     * Service (provided by the GeneralContractor node), breadcrumbs, and the
     * service's FAQs when there are any.
     *
     * @param  list<BreadcrumbData>  $breadcrumbs
     * @param  list<FaqData>  $faqs
     * @return array<string, mixed>
     */
    public function forService(Service $service, string $url, string $description, array $breadcrumbs, array $faqs, ?VideoData $video = null): array
    {
        $graph = [
            $this->generalContractor(),
            self::clean([
                '@type' => 'Service',
                '@id' => $url.'#service',
                'name' => $service->name,
                'description' => $description,
                'serviceType' => $service->category?->name,
                'url' => $url,
                'provider' => ['@id' => $this->siteUrl().'#organisation'],
                'areaServed' => $this->areasServed(),
            ]),
            $this->breadcrumbList($breadcrumbs),
        ];

        if ($faqs !== []) {
            $graph[] = $this->faqPage($faqs);
        }

        if ($video !== null) {
            $graph[] = Videos::structuredData($service, $video);
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    /**
     * The business with this area named in areaServed, breadcrumbs, and the
     * area's FAQs when there are any.
     *
     * @param  list<BreadcrumbData>  $breadcrumbs
     * @param  list<FaqData>  $faqs
     * @return array<string, mixed>
     */
    public function forArea(Area $area, string $url, array $breadcrumbs, array $faqs): array
    {
        $graph = [
            $this->generalContractor(),
            self::clean([
                '@type' => 'WebPage',
                '@id' => $url.'#webpage',
                'url' => $url,
                'name' => $area->headline ?: $area->name,
                'about' => ['@id' => $this->siteUrl().'#organisation'],
                'spatialCoverage' => [
                    '@type' => $area->type === AreaType::Town ? 'City' : 'AdministrativeArea',
                    'name' => $area->name,
                    'containedInPlace' => $area->parent ? ['@type' => 'AdministrativeArea', 'name' => $area->parent->name] : null,
                ],
            ]),
            $this->breadcrumbList($breadcrumbs),
        ];

        if ($faqs !== []) {
            $graph[] = $this->faqPage($faqs);
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    /**
     * A project page: the business, the page (about the project), breadcrumbs
     * and the project's video when it has one.
     *
     * @param  list<BreadcrumbData>  $breadcrumbs
     * @return array<string, mixed>
     */
    public function forProject(Project $project, string $url, string $description, array $breadcrumbs, ?VideoData $video = null): array
    {
        $cover = $project->getFirstMedia('cover');

        return ['@context' => 'https://schema.org', '@graph' => array_values(array_filter([
            $this->generalContractor(),
            self::clean([
                '@type' => 'WebPage',
                '@id' => $url.'#webpage',
                'url' => $url,
                'name' => $project->title,
                'description' => $description,
                'inLanguage' => 'en-GB',
                'about' => ['@id' => $this->siteUrl().'#organisation'],
                'primaryImageOfPage' => $cover && $cover->hasGeneratedConversion('w1280') ? $cover->getFullUrl('w1280') : null,
            ]),
            $this->breadcrumbList($breadcrumbs),
            $video !== null ? Videos::structuredData($project, $video) : null,
        ]))];
    }

    /**
     * A guide: the business, the article, its FAQs and breadcrumbs. The
     * author is named only when shown on the page (a consented, published
     * team member); otherwise the company is the author.
     *
     * @return array<string, mixed>
     */
    public function forGuide(Guide $guide, GuidePageData $data, string $url, ?string $description): array
    {
        $organisation = ['@id' => $this->siteUrl().'#organisation'];
        $hero = $guide->heroImage();

        $graph = [
            $this->generalContractor(),
            self::clean([
                '@type' => 'Article',
                '@id' => $url.'#article',
                'mainEntityOfPage' => $url,
                'url' => $url,
                'headline' => $guide->title,
                'description' => $description,
                'inLanguage' => 'en-GB',
                'datePublished' => $guide->created_at?->toIso8601String(),
                'dateModified' => $guide->updated_at?->toIso8601String(),
                'lastReviewed' => $guide->last_reviewed_on?->toDateString(),
                'author' => $data->author !== null && $guide->author !== null
                    ? ['@type' => 'Person', 'name' => $guide->author->name, 'jobTitle' => $guide->author->role, 'worksFor' => $organisation]
                    : $organisation,
                'publisher' => $organisation,
                'image' => $hero && $hero->hasGeneratedConversion('w1280') ? $hero->getFullUrl('w1280') : null,
            ]),
            $this->breadcrumbList(array_values($data->breadcrumbs)),
        ];

        if ($data->faqs !== []) {
            $graph[] = $this->faqPage($data->faqs);
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    /**
     * The contact page: the business (with its contact points) and breadcrumbs.
     *
     * @param  list<SectionData>  $sections
     * @param  list<BreadcrumbData>  $breadcrumbs
     * @return array<string, mixed>
     */
    public function forContactPage(array $sections, string $url, ?string $description, array $breadcrumbs): array
    {
        $graph = [
            $this->generalContractor(),
            self::clean([
                '@type' => 'ContactPage',
                '@id' => $url.'#webpage',
                'url' => $url,
                'description' => $description,
                'inLanguage' => 'en-GB',
                'about' => ['@id' => $this->siteUrl().'#organisation'],
            ]),
            $this->breadcrumbList($breadcrumbs),
        ];

        foreach ($sections as $section) {
            if ($section instanceof FaqsSectionData) {
                $graph[] = $this->faqPage($section->faqs);
            }
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    /**
     * A legal or content page: the business, the page itself and breadcrumbs.
     *
     * @param  list<BreadcrumbData>  $breadcrumbs
     * @return array<string, mixed>
     */
    public function forContentPage(Page $page, string $url, ?string $description, array $breadcrumbs): array
    {
        return ['@context' => 'https://schema.org', '@graph' => [
            $this->generalContractor(),
            self::clean([
                '@type' => $page->slug === Page::ABOUT_SLUG ? 'AboutPage' : 'WebPage',
                '@id' => $url.'#webpage',
                'url' => $url,
                'name' => $page->title,
                'description' => $description,
                'inLanguage' => 'en-GB',
                'isPartOf' => ['@type' => 'WebSite', 'url' => $this->siteUrl()],
                'publisher' => ['@id' => $this->siteUrl().'#organisation'],
                'lastReviewed' => $page->last_reviewed_on?->toDateString(),
                'dateModified' => $page->updated_at?->toIso8601String(),
            ]),
            $this->breadcrumbList($breadcrumbs),
        ]];
    }

    /**
     * @param  list<BreadcrumbData>  $breadcrumbs
     * @return array<string, mixed>
     */
    public function breadcrumbList(array $breadcrumbs): array
    {
        $items = [];

        foreach ($breadcrumbs as $index => $crumb) {
            $items[] = self::clean([
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $crumb->label,
                'item' => $crumb->href === null ? null : rtrim($this->siteUrl(), '/').$crumb->href,
            ]);
        }

        return ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    /**
     * @return array<string, mixed>
     */
    public function generalContractor(): array
    {
        $siteUrl = $this->siteUrl();
        $logo = Brand::current()->getFirstMedia(Brand::LOGO_STACKED);

        return self::clean([
            '@type' => 'GeneralContractor',
            '@id' => $siteUrl.'#organisation',
            'name' => $this->company->trading_name,
            'legalName' => $this->company->legal_name,
            'url' => $siteUrl,
            'logo' => $logo === null ? null : ($logo->hasGeneratedConversion('w640') ? $logo->getFullUrl('w640') : $logo->getFullUrl()),
            'telephone' => $this->company->phone ? PhoneNumber::toE164($this->company->phone) : null,
            'email' => $this->company->email && filter_var($this->company->email, FILTER_VALIDATE_EMAIL) ? $this->company->email : null,
            'vatID' => $this->company->vat_number,
            'identifier' => [
                '@type' => 'PropertyValue',
                'propertyID' => 'Companies House company number',
                'value' => $this->company->company_number,
            ],
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => $this->company->base_town,
                'postalCode' => $this->company->base_postcode,
                'addressCountry' => 'GB',
            ],
            'areaServed' => $this->areasServed(),
            'openingHoursSpecification' => OpeningHours::fromSettings($this->company->opening_hours)->schemaSpecifications(),
            'sameAs' => array_values(array_filter(
                $this->company->socials,
                fn (string $url): bool => Str::startsWith($url, 'https://'),
            )),
        ]);
    }

    /**
     * @param  array<int, FaqData>  $faqs
     * @return array<string, mixed>
     */
    public function faqPage(array $faqs): array
    {
        return self::clean([
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (FaqData $faq): array => [
                '@type' => 'Question',
                'name' => $faq->question,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq->answer],
            ], $faqs),
        ]);
    }

    /**
     * Regions without counties (e.g. London), and counties.
     *
     * @return list<array{'@type': string, name: string}>
     */
    private function areasServed(): array
    {
        return array_values(Area::query()
            ->whereIn('type', [AreaType::Region, AreaType::County])
            ->withCount(['children as county_count' => fn ($query) => $query->where('type', AreaType::County)])
            ->orderBy('sort_order')
            ->get()
            ->reject(fn (Area $area): bool => $area->type === AreaType::Region && (int) $area->getAttribute('county_count') > 0)
            ->sortBy(fn (Area $area): int => $area->type === AreaType::Region ? 0 : 1)
            ->map(fn (Area $area): array => [
                '@type' => $area->type === AreaType::County ? 'AdministrativeArea' : 'City',
                'name' => $area->name,
            ])
            ->all());
    }

    public function siteUrl(): string
    {
        return rtrim((string) config('app.url'), '/').'/';
    }

    /**
     * Recursively drop nulls, blank strings and empty arrays, and any object
     * left with nothing but its @type.
     *
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    public static function clean(array $data): array
    {
        $isList = array_is_list($data);
        $clean = [];

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $value = self::clean($value);

                if ($value === [] || array_keys($value) === ['@type']) {
                    continue;
                }
            }

            if ($value === null || (is_string($value) && trim($value) === '')) {
                continue;
            }

            $clean[$key] = $value;
        }

        return $isList ? array_values($clean) : $clean;
    }
}
