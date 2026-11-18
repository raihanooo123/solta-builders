<?php

namespace App\Actions\Site;

use App\Data\CompanyData;
use App\Data\ContactLinkData;
use App\Data\Home\AreaGroupData;
use App\Data\Home\AreaLinkData;
use App\Data\Home\AreasSectionData;
use App\Data\Home\CtaBandSectionData;
use App\Data\Home\FaqData;
use App\Data\Home\FaqsSectionData;
use App\Data\Home\HeroSectionData;
use App\Data\Home\ImageData;
use App\Data\Home\ProcessSectionData;
use App\Data\Home\ProcessStepData;
use App\Data\Home\ProjectCardData;
use App\Data\Home\ProjectsSectionData;
use App\Data\Home\SectionData;
use App\Data\Home\ServiceCardData;
use App\Data\Home\ServiceCategoryCardData;
use App\Data\Home\ServicesSectionData;
use App\Data\Home\TestimonialCardData;
use App\Data\Home\TestimonialsSectionData;
use App\Data\Home\TrustStripSectionData;
use App\Enums\AreaType;
use App\Enums\PageSectionType;
use App\Enums\TestimonialSource;
use App\Models\Area;
use App\Models\Faq;
use App\Models\PageSection;
use App\Models\Project;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Testimonial;
use App\Settings\CompanySettings;
use App\Settings\SiteSettings;
use Illuminate\Support\Collection;

/**
 * The home page's enabled sections in order. A section with nothing real to
 * show (no heading, no testimonials, too few projects…) is left out.
 */
class BuildHomePage
{
    public function __construct(
        private CompanySettings $company,
        private SiteSettings $site,
        private BuildTrustSummary $trustSummary,
    ) {}

    /**
     * @return list<SectionData>
     */
    public function __invoke(): array
    {
        $companyData = CompanyData::fromSettings($this->company, $this->site);

        return array_values(PageSection::query()
            ->forPage('home')
            ->with('media')
            ->get()
            ->map(fn (PageSection $section): ?SectionData => match ($section->type) {
                PageSectionType::Hero => $this->hero($section, $companyData),
                PageSectionType::TrustStrip => new TrustStripSectionData($section->type, $this->trustSummary->handle()),
                PageSectionType::Services => $this->services($section),
                PageSectionType::Process => $this->process($section),
                PageSectionType::Areas => $this->areas($section),
                PageSectionType::Projects => $this->projects($section),
                PageSectionType::Testimonials => $this->testimonials($section),
                PageSectionType::Faqs => $this->faqs($section),
                PageSectionType::CtaBand => $this->ctaBand($section, $companyData),
            })
            ->filter()
            ->all());
    }

    private function hero(PageSection $section, CompanyData $company): HeroSectionData
    {
        $background = $section->background();
        $teaser = (bool) $section->option('show_postcode_teaser') && filled($section->option('teaser_heading'));

        return new HeroSectionData(
            type: $section->type,
            eyebrow: $section->eyebrow ?: null,
            heading: $section->heading ?: $company->tradingName,
            intro: $section->intro ?: null,
            tone: $section->option('tone') === 'paper' ? 'paper' : 'emerald',
            cta: $this->cta($section, $company),
            phone: $section->option('show_phone') ? $company->phone : null,
            teaserHeading: $teaser ? (string) $section->option('teaser_heading') : null,
            teaserAction: $teaser ? $company->quote->href : null,
            background: $background ? ImageData::fromWidths($background, PageSection::BACKGROUND_WIDTHS, alt: '') : null,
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
                name: $category->name,
                summary: $category->summary ?: null,
                services: $category->services->map(fn (Service $service): ServiceCardData => new ServiceCardData(
                    name: $service->name,
                    summary: $service->summary,
                    href: route('services.show', $service->slug, absolute: false),
                    image: ($media = $service->getFirstMedia('hero')) ? ImageData::card($media, alt: '') : null,
                ))->values()->all(),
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
            allHref: route('services.index', absolute: false),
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

    private function projects(PageSection $section): ?ProjectsSectionData
    {
        $published = Project::query()->published();
        $threshold = max(1, $this->site->portfolio_min_projects);

        if (blank($section->heading) || $published->count() < $threshold) {
            return null;
        }

        $projects = Project::query()
            ->published()
            ->with(['service', 'media'])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('completed_on')
            ->limit(max(1, (int) $section->option('limit')))
            ->get()
            ->map(fn (Project $project): ProjectCardData => new ProjectCardData(
                title: $project->title,
                href: route('projects.show', $project->slug, absolute: false),
                summary: $project->summary,
                locationLabel: $project->location_label ?: null,
                serviceName: $project->service?->name,
                badge: $project->type->publicBadge(),
                disclosure: $project->type->publicDisclosure(),
                image: ($media = $project->getFirstMedia('cover')) ? ImageData::card($media, alt: $project->title) : null,
            ))
            ->all();

        return new ProjectsSectionData(
            type: $section->type,
            eyebrow: $section->eyebrow ?: null,
            heading: (string) $section->heading,
            intro: $section->intro ?: null,
            projects: $projects,
            allHref: route('projects.index', absolute: false),
        );
    }

    private function testimonials(PageSection $section): ?TestimonialsSectionData
    {
        $testimonials = Testimonial::query()
            ->published()
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('reviewed_on')
            ->limit(max(1, (int) $section->option('limit')))
            ->get()
            ->map(fn (Testimonial $testimonial): TestimonialCardData => new TestimonialCardData(
                body: $testimonial->body,
                authorName: $testimonial->author_name,
                authorLocation: $testimonial->author_location ?: null,
                rating: $testimonial->rating,
                sourceLabel: $testimonial->source === TestimonialSource::Direct ? null : $testimonial->source->getLabel(),
                sourceUrl: $testimonial->source_url ?: null,
                reviewedOn: $testimonial->reviewed_on?->translatedFormat('F Y'),
            ))
            ->all();

        if (blank($section->heading) || $testimonials === []) {
            return null;
        }

        return new TestimonialsSectionData($section->type, $section->eyebrow ?: null, (string) $section->heading, $section->intro ?: null, $testimonials);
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
