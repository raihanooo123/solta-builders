<?php

namespace App\Actions\Site;

use App\Data\BreadcrumbData;
use App\Data\CompanyData;
use App\Data\ContactLinkData;
use App\Data\Home\AreaGroupData;
use App\Data\Home\AreaLinkData;
use App\Data\Home\AreasSectionData;
use App\Data\Home\CallbackSectionData;
use App\Data\Home\CommitmentsSectionData;
use App\Data\Home\ContactDetailsSectionData;
use App\Data\Home\CoverageMapSectionData;
use App\Data\Home\CtaBandSectionData;
use App\Data\Home\FaqData;
use App\Data\Home\FaqsSectionData;
use App\Data\Home\HeroSectionData;
use App\Data\Home\ImageData;
use App\Data\Home\ProcessSectionData;
use App\Data\Home\ProcessStepData;
use App\Data\Home\ProjectCardData;
use App\Data\Home\ProjectsSectionData;
use App\Data\Home\ProtectionSectionData;
use App\Data\Home\SectionData;
use App\Data\Home\ServiceCardData;
use App\Data\Home\ServiceCategoryCardData;
use App\Data\Home\ServicesSectionData;
use App\Data\Home\TestimonialCardData;
use App\Data\Home\TestimonialsSectionData;
use App\Data\Home\TrustStripSectionData;
use App\Data\Portfolio\FilterOptionData;
use App\Enums\AreaType;
use App\Enums\PageSectionType;
use App\Models\Area;
use App\Models\Faq;
use App\Models\PageSection;
use App\Models\Project;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Testimonial;
use App\Settings\CompanySettings;
use App\Settings\SiteSettings;
use App\Support\Coverage\CoverageMap;
use App\Support\Portfolio\Portfolio;
use App\Support\Protection\Protection;
use App\Support\Reviews\ReviewsPage;
use Illuminate\Support\Collection;

/**
 * A page's enabled sections in order (home, services and areas indexes, contact). A section with
 * nothing real to show (no heading, no testimonials, too few projects…) is
 * left out. The service-page template is built by BuildServicePage.
 */
class BuildPageSections
{
    public function __construct(
        private CompanySettings $company,
        private SiteSettings $site,
        private BuildTrustSummary $trustSummary,
        private BuildTeamSection $buildTeam,
        private CoverageMap $coverageMap,
    ) {}

    /**
     * @param  list<BreadcrumbData>  $breadcrumbs  shown in the hero (not on the home page)
     * @return list<SectionData>
     */
    public function __invoke(string $page = 'home', array $breadcrumbs = []): array
    {
        $companyData = CompanyData::fromSettings($this->company, $this->site);

        $sections = array_values(PageSection::query()
            ->forPage($page)
            ->with('media')
            ->get()
            ->map(fn (PageSection $section): ?SectionData => match ($section->type) {
                PageSectionType::Hero => $this->hero($section, $companyData, $breadcrumbs),
                PageSectionType::TrustStrip => new TrustStripSectionData($section->type, $this->trustSummary->handle()),
                PageSectionType::Services => $this->services($section),
                PageSectionType::Process => $this->process($section),
                PageSectionType::Areas => $this->areas($section),
                PageSectionType::Projects => $this->projects($section),
                PageSectionType::Testimonials => $this->testimonials($section),
                PageSectionType::Faqs => $this->faqs($section),
                PageSectionType::CtaBand => $this->ctaBand($section, $companyData),
                PageSectionType::ContactDetails => $this->contactDetails($section, $companyData),
                PageSectionType::Protection => $this->protection($section),
                PageSectionType::Commitments => $this->commitments($section),
                PageSectionType::Team => ($this->buildTeam)($section),
                PageSectionType::Callback => $this->callback($section),
                PageSectionType::CoverageMap => $this->coverageMap($section),
                // Service-page template sections (built by BuildServicePage).
                PageSectionType::Included, PageSectionType::RelatedServices, PageSectionType::NearbyAreas, PageSectionType::Estimator,
                PageSectionType::Inspiration, PageSectionType::Portfolio, PageSectionType::Examples, PageSectionType::ReviewWall,
                PageSectionType::Timeline, PageSectionType::Guides, PageSectionType::Video => null,
            })
            ->filter()
            ->all());

        // Every page needs its H1: if the hero is missing or switched off, add a plain one.
        if (! collect($sections)->contains(fn (SectionData $section): bool => $section instanceof HeroSectionData)) {
            array_unshift($sections, new HeroSectionData(
                type: PageSectionType::Hero,
                eyebrow: null,
                heading: $page === 'home' ? $companyData->tradingName : __('site.page_titles.'.$page),
                intro: null,
                tone: 'emerald',
                cta: $companyData->quote,
                phone: $companyData->phone,
                teaserHeading: null,
                teaserAction: null,
                background: null,
                breadcrumbs: $breadcrumbs,
            ));
        }

        return $sections;
    }

    /**
     * @param  list<BreadcrumbData>  $breadcrumbs
     */
    private function hero(PageSection $section, CompanyData $company, array $breadcrumbs): HeroSectionData
    {
        $background = $section->background();
        $teaser = (bool) $section->option('show_postcode_teaser') && filled($section->option('teaser_heading'));

        return new HeroSectionData(
            type: $section->type,
            eyebrow: $section->eyebrow ?: null,
            heading: $section->heading ?: ($section->page === 'home' ? $company->tradingName : __('site.page_titles.'.$section->page)),
            intro: $section->intro ?: null,
            tone: $section->option('tone') === 'paper' ? 'paper' : 'emerald',
            cta: $this->cta($section, $company),
            phone: $section->option('show_phone') ? $company->phone : null,
            teaserHeading: $teaser ? (string) $section->option('teaser_heading') : null,
            teaserAction: $teaser ? $company->quote->href : null,
            // Full-width background: phones are offered only the 480 and 640 files (LCP).
            background: $background ? ImageData::fromWidths($background, PageSection::BACKGROUND_WIDTHS, alt: '')?->withSlots('100vw', '100vw') : null,
            breadcrumbs: $breadcrumbs,
        );
    }

    private function contactDetails(PageSection $section, CompanyData $company): ContactDetailsSectionData
    {
        return new ContactDetailsSectionData(
            type: $section->type,
            eyebrow: $section->eyebrow ?: null,
            heading: $section->heading ?: __('site.contact.details_heading'),
            intro: $section->intro ?: null,
            basedIn: __('site.contact.based_in', ['town' => $this->company->base_town]),
            serviceArea: $company->serviceAreaLabel,
            phone: $company->phone,
            whatsapp: $company->whatsapp,
            email: $company->email,
            openingHours: $company->openingHours,
            quote: $company->quote,
            checkerAction: route('quote.create', absolute: false),
        );
    }

    private function services(PageSection $section): ?ServicesSectionData
    {
        if (blank($section->heading)) {
            return null;
        }

        $categories = ServiceCategory::query()
            ->published()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->with(['services' => fn ($query) => $query->published()->with('media')])
            ->get()
            ->map(fn (ServiceCategory $category): ServiceCategoryCardData => new ServiceCategoryCardData(
                slug: $category->slug,
                name: $category->name,
                summary: $category->summary ?: null,
                services: $category->services->map(fn (Service $service): ServiceCardData => Cards::service($service))->values()->all(),
            ))
            ->filter(fn (ServiceCategoryCardData $category): bool => $category->services !== [])
            ->values()
            ->all();

        if ($categories === []) {
            return null;
        }

        return new ServicesSectionData(
            type: $section->type,
            eyebrow: $section->eyebrow ?: null,
            heading: (string) $section->heading,
            intro: $section->intro ?: null,
            categories: $categories,
            allHref: $section->page === 'services' ? null : route('services.index', absolute: false),
            categoryNav: $section->page === 'services' && count($categories) > 1,
        );
    }

    /**
     * The callback request form; left out while no callback times are set.
     * The form token and Turnstile key are added by the contact page (not cached).
     */
    private function callback(PageSection $section): ?CallbackSectionData
    {
        $slots = array_values(array_filter($this->site->callback_slots, 'filled'));

        if ($slots === []) {
            return null;
        }

        return new CallbackSectionData(
            type: $section->type,
            eyebrow: $section->eyebrow ?: null,
            heading: $section->heading ?: __('site.callback.heading'),
            intro: $section->intro ?: null,
            slots: $slots,
            services: Service::query()->published()->orderBy('name')->get(['id', 'name'])
                ->map(fn (Service $service): FilterOptionData => new FilterOptionData((string) $service->id, $service->name))
                ->values()
                ->all(),
        );
    }

    private function process(PageSection $section): ?ProcessSectionData
    {
        $steps = collect($section->items ?? [])
            ->filter(fn (array $item): bool => filled($item['title'] ?? null))
            ->map(fn (array $item): ProcessStepData => new ProcessStepData(
                title: (string) $item['title'],
                body: filled($item['body'] ?? null) ? (string) $item['body'] : null,
            ))
            ->values()
            ->all();

        if (blank($section->heading) || $steps === []) {
            return null;
        }

        return new ProcessSectionData($section->type, $section->eyebrow ?: null, (string) $section->heading, $section->intro ?: null, $steps);
    }

    /**
     * In full on /your-protection; a compact panel linking there elsewhere.
     * Left out while there is nothing to show.
     */
    /**
     * Hidden until the map has at least two places to show.
     */
    private function coverageMap(PageSection $section): ?CoverageMapSectionData
    {
        $map = $this->coverageMap->build();

        if (blank($section->heading) || $map === null) {
            return null;
        }

        return new CoverageMapSectionData(
            type: $section->type,
            eyebrow: $section->eyebrow ?: null,
            heading: (string) $section->heading,
            intro: $section->intro ?: null,
            map: $map,
            quoteHref: route('quote.create', absolute: false),
        );
    }

    private function protection(PageSection $section): ?ProtectionSectionData
    {
        $summary = Protection::summary();

        if (blank($section->heading) || Protection::isEmpty($summary)) {
            return null;
        }

        return new ProtectionSectionData(
            type: $section->type,
            eyebrow: $section->eyebrow ?: null,
            heading: (string) $section->heading,
            intro: $section->intro ?: null,
            protection: $summary,
            compact: $section->page !== Protection::PAGE,
        );
    }

    private function commitments(PageSection $section): ?CommitmentsSectionData
    {
        $items = collect($section->items ?? [])
            ->filter(fn (array $item): bool => filled($item['title'] ?? null))
            ->map(fn (array $item): ProcessStepData => new ProcessStepData(
                title: (string) $item['title'],
                body: filled($item['body'] ?? null) ? (string) $item['body'] : null,
            ))
            ->values()
            ->all();

        if (blank($section->heading) || $items === []) {
            return null;
        }

        return new CommitmentsSectionData($section->type, $section->eyebrow ?: null, (string) $section->heading, $section->intro ?: null, $items);
    }

    private function areas(PageSection $section): ?AreasSectionData
    {
        if (blank($section->heading)) {
            return null;
        }

        /** @var Collection<int, Area> $regions */
        $regions = Area::query()
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->with(['children' => fn ($query) => $query->orderBy('sort_order')->with(['children' => fn ($query) => $query->orderBy('sort_order')])])
            ->get();

        $groups = [];
        foreach ($regions as $region) {
            $counties = $region->children->where('type', AreaType::County);

            if ($counties->isEmpty()) {
                $groups[] = new AreaGroupData($region->name, $this->areaHref($region), $this->areaLinks($region->children));

                continue;
            }

            foreach ($counties as $county) {
                $groups[] = new AreaGroupData($county->name, $this->areaHref($county), $this->areaLinks($county->children));
            }
        }

        if ($groups === []) {
            return null;
        }

        return new AreasSectionData(
            type: $section->type,
            eyebrow: $section->eyebrow ?: null,
            heading: (string) $section->heading,
            intro: $section->intro ?: null,
            coverageLabel: $this->company->service_area_label,
            groups: $groups,
            checkPostcode: new ContactLinkData(__('site.home.check_postcode'), route('quote.create', absolute: false)),
        );
    }

    /**
     * Home "Featured work": a bento strip of real work (featured first),
     * shown only once the portfolio minimum is met.
     */
    private function projects(PageSection $section): ?ProjectsSectionData
    {
        if (blank($section->heading) || ! app(Portfolio::class)->minimumMet()) {
            return null;
        }

        $projects = Project::query()
            ->realWork()
            ->with(['service', 'media'])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('completed_on')
            ->limit(max(1, (int) ($section->option('limit') ?: 5)))
            ->get()
            ->map(fn (Project $project): ProjectCardData => Cards::project($project))
            ->all();

        return new ProjectsSectionData(
            type: $section->type,
            eyebrow: $section->eyebrow ?: null,
            heading: (string) $section->heading,
            intro: $section->intro ?: null,
            projects: $projects,
            allHref: route('projects.index', absolute: false),
            bento: $section->page === 'home',
        );
    }

    private function testimonials(PageSection $section): ?TestimonialsSectionData
    {
        $testimonials = Testimonial::query()
            ->published()
            ->with('service')
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('reviewed_on')
            ->limit(max(1, (int) $section->option('limit')))
            ->get()
            ->map(fn (Testimonial $testimonial): TestimonialCardData => Cards::testimonial($testimonial))
            ->all();

        if (blank($section->heading) || $testimonials === []) {
            return null;
        }

        return new TestimonialsSectionData($section->type, $section->eyebrow ?: null, (string) $section->heading, $section->intro ?: null, $testimonials, ReviewsPage::href());
    }

    private function faqs(PageSection $section): ?FaqsSectionData
    {
        $faqs = $section->faqs()
            ->published()
            ->get()
            ->map(fn (Faq $faq): FaqData => new FaqData($faq->question, $faq->answer))
            ->all();

        if (blank($section->heading) || $faqs === []) {
            return null;
        }

        return new FaqsSectionData($section->type, $section->eyebrow ?: null, (string) $section->heading, $section->intro ?: null, $faqs);
    }

    private function ctaBand(PageSection $section, CompanyData $company): ?CtaBandSectionData
    {
        if (blank($section->heading)) {
            return null;
        }

        return new CtaBandSectionData(
            type: $section->type,
            eyebrow: $section->eyebrow ?: null,
            heading: (string) $section->heading,
            intro: $section->intro ?: null,
            cta: $this->cta($section, $company),
            phone: $company->phone,
        );
    }

    private function cta(PageSection $section, CompanyData $company): ContactLinkData
    {
        return new ContactLinkData($section->cta_label ?: $company->quote->label, $company->quote->href);
    }

    private function areaHref(Area $area): ?string
    {
        return $area->show_page ? route('areas.show', $area->slug, absolute: false) : null;
    }

    /**
     * @param  iterable<Area>  $areas
     * @return list<AreaLinkData>
     */
    private function areaLinks(iterable $areas): array
    {
        $links = [];

        foreach ($areas as $area) {
            $links[] = new AreaLinkData($area->name, $this->areaHref($area));
        }

        return $links;
    }
}
