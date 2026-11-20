<?php

namespace App\Actions\Site;

use App\Data\BreadcrumbData;
use App\Data\CompanyData;
use App\Data\ContactLinkData;
use App\Data\Home\CtaBandSectionData;
use App\Data\Home\EstimatorSectionData;
use App\Data\Home\FaqData;
use App\Data\Home\FaqsSectionData;
use App\Data\Home\ImageData;
use App\Data\Home\IncludedSectionData;
use App\Data\Home\ProjectsSectionData;
use App\Data\Home\RelatedServicesSectionData;
use App\Data\Home\SectionData;
use App\Data\Home\ServiceHeroData;
use App\Data\Home\ServicePageData;
use App\Data\Home\TestimonialsSectionData;
use App\Enums\PageSectionType;
use App\Models\Faq;
use App\Models\PageSection;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use App\Settings\CompanySettings;
use App\Settings\SiteSettings;
use App\Support\Estimator\BuildEstimator;
use App\Support\Markdown;

/**
 * A service page: hero and main text from the service, then the enabled
 * sections of the shared service-page template, filled with this service's
 * projects, reviews, FAQs and related services. Template headings may use
 * :service and :category.
 */
class BuildServicePage
{
    public const string TEMPLATE = 'service-template';

    /** Hero image slot: half of the 80rem container from 1024px, full width below. */
    public const string HERO_SIZES = '(min-width: 1280px) 584px, (min-width: 1024px) calc(50vw - 56px), calc(100vw - 48px)';

    /** Phones (up to 639px): full width minus the 16px gutters. */
    public const string HERO_PHONE_SIZES = 'calc(100vw - 32px)';

    public function __construct(
        private CompanySettings $company,
        private SiteSettings $site,
    ) {}

    public function __invoke(Service $service): ServicePageData
    {
        $service->loadMissing(['category', 'media']);
        $company = CompanyData::fromSettings($this->company, $this->site);
        $image = $service->heroImage();

        $hero = new ServiceHeroData(
            breadcrumbs: self::breadcrumbs($service),
            eyebrow: $service->category?->name,
            heading: $service->headline ?: $service->name,
            intro: $service->intro ?: $service->summary,
            cta: $company->quote,
            phone: $company->phone,
            image: $image ? ImageData::fromWidths($image, Service::HERO_WIDTHS, (string) $image->getCustomProperty('alt'))?->withSlots(self::HERO_SIZES, self::HERO_PHONE_SIZES) : null,
            caption: $image && filled($image->getCustomProperty('caption')) ? (string) $image->getCustomProperty('caption') : null,
        );

        $sections = [];

        foreach (PageSection::query()->forPage(self::TEMPLATE)->get() as $section) {
            $data = $this->section($section, $service, $company);

            if ($data !== null) {
                $sections[] = $data->toArray();
            }
        }

        return new ServicePageData($hero, Markdown::toHtml($service->body), $sections);
    }

    /**
     * @return list<BreadcrumbData>
     */
    public static function breadcrumbs(Service $service): array
    {
        return [
            new BreadcrumbData(__('site.breadcrumbs.home'), route('home', absolute: false)),
            new BreadcrumbData(__('site.page_titles.services'), route('services.index', absolute: false)),
            new BreadcrumbData($service->name, null),
        ];
    }

    private function section(PageSection $section, Service $service, CompanyData $company): ?SectionData
    {
        if (blank($section->heading)) {
            return null;
        }

        $heading = $this->fill((string) $section->heading, $service);
        $intro = filled($section->intro) ? $this->fill((string) $section->intro, $service) : null;
        $eyebrow = filled($section->eyebrow) ? $this->fill((string) $section->eyebrow, $service) : null;
        $limit = max(1, (int) $section->option('limit'));

        return match ($section->type) {
            PageSectionType::Included => ($items = array_values(array_filter($service->included ?? [], 'filled'))) === []
                ? null
                : new IncludedSectionData($section->type, $eyebrow, $heading, $intro, array_map('strval', $items)),
            PageSectionType::Projects => $this->projects($section, $service, $eyebrow, $heading, $intro, $limit),
            PageSectionType::Testimonials => ($testimonials = Testimonial::query()->published()->whereBelongsTo($service)
                ->orderByDesc('is_featured')->orderBy('sort_order')->orderByDesc('reviewed_on')->limit($limit)->get()
                ->map(fn (Testimonial $testimonial) => Cards::testimonial($testimonial))->all()) === []
                ? null
                : new TestimonialsSectionData($section->type, $eyebrow, $heading, $intro, $testimonials),
            PageSectionType::Faqs => ($faqs = $service->faqs()->published()->get()
                ->map(fn (Faq $faq): FaqData => new FaqData($faq->question, $faq->answer))->all()) === []
                ? null
                : new FaqsSectionData($section->type, $eyebrow, $heading, $intro, $faqs),
            PageSectionType::RelatedServices => ($related = Service::query()->published()
                ->where('service_category_id', $service->service_category_id)->whereKeyNot($service->id)
                ->orderBy('sort_order')->orderBy('name')->limit($limit)->with('media')->get()
                ->map(fn (Service $other) => Cards::service($other))->all()) === []
                ? null
                : new RelatedServicesSectionData($section->type, $eyebrow, $heading, $intro, $related),
            // Only while the estimator is on and this service has an active rule.
            PageSectionType::Estimator => app(BuildEstimator::class)->enabled() && ($estimator = app(BuildEstimator::class)($service->id))->services !== []
                ? new EstimatorSectionData($section->type, $eyebrow, $heading, $intro, $estimator)
                : null,
            PageSectionType::CtaBand => new CtaBandSectionData(
                $section->type, $eyebrow, $heading, $intro,
                new ContactLinkData($section->cta_label ?: $company->quote->label, $company->quote->href),
                $company->phone,
            ),
            default => null,
        };
    }

    /**
     * Only if the whole portfolio meets the SiteSettings minimum and this
     * service has at least one published project.
     */
    private function projects(PageSection $section, Service $service, ?string $eyebrow, string $heading, ?string $intro, int $limit): ?ProjectsSectionData
    {
        if (Project::query()->published()->count() < max(1, $this->site->portfolio_min_projects)) {
            return null;
        }

        $projects = Project::query()->published()->whereBelongsTo($service)->with(['service', 'media'])
            ->orderByDesc('is_featured')->orderBy('sort_order')->orderByDesc('completed_on')->limit($limit)->get()
            ->map(fn (Project $project) => Cards::project($project))->all();

        return $projects === []
            ? null
            : new ProjectsSectionData($section->type, $eyebrow, $heading, $intro, $projects, route('projects.index', absolute: false));
    }

    private function fill(string $text, Service $service): string
    {
        return strtr($text, [':service' => $service->name, ':category' => (string) $service->category?->name]);
    }
}
