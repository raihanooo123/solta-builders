<?php

namespace App\Actions\Site;

use App\Data\BreadcrumbData;
use App\Data\CompanyData;
use App\Data\ContactLinkData;
use App\Data\Guides\GuidesSectionData;
use App\Data\Home\CtaBandSectionData;
use App\Data\Home\EstimatorSectionData;
use App\Data\Home\FaqData;
use App\Data\Home\FaqsSectionData;
use App\Data\Home\ImageData;
use App\Data\Home\IncludedSectionData;
use App\Data\Home\InspirationImageData;
use App\Data\Home\InspirationSectionData;
use App\Data\Home\ProjectsSectionData;
use App\Data\Home\ProtectionSectionData;
use App\Data\Home\RelatedServicesSectionData;
use App\Data\Home\SectionData;
use App\Data\Home\ServiceHeroData;
use App\Data\Home\ServicePageData;
use App\Data\Home\TestimonialsSectionData;
use App\Data\Home\VideoSectionData;
use App\Enums\PageSectionType;
use App\Models\Faq;
use App\Models\PageSection;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use App\Settings\CompanySettings;
use App\Settings\SiteSettings;
use App\Support\Estimator\BuildEstimator;
use App\Support\Guides\Guides;
use App\Support\Markdown;
use App\Support\OwnershipWording;
use App\Support\Portfolio\Portfolio;
use App\Support\Protection\Protection;
use App\Support\Reviews\ReviewsPage;
use App\Support\Video\Videos;
use Illuminate\Database\Eloquent\Builder;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A service page: hero and main text from the service, then the enabled
 * sections of the shared service-page template, filled with this service's
 * projects, reviews, FAQs and related services. Template headings may use
 * :service and :category.
 */
class BuildServicePage
{
    public const string TEMPLATE = 'service-template';

    /** Hero image slot: the right half of the viewport from 1024px (full bleed), full width below. */
    public const string HERO_SIZES = '(min-width: 1024px) 50vw, 100vw';

    /** Phones (up to 639px): full width; only the 480 and 640 files are offered. */
    public const string HERO_PHONE_SIZES = '100vw';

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
                : new TestimonialsSectionData($section->type, $eyebrow, $heading, $intro, $testimonials, ReviewsPage::href()),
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
            PageSectionType::Inspiration => $this->inspiration($section, $service, $eyebrow, $heading, $intro),
            PageSectionType::Team => app(BuildTeamSection::class)($section, $service, $heading, $eyebrow, $intro),
            PageSectionType::Video => ($video = Videos::for($service)) === null
                ? null
                : new VideoSectionData($section->type, $eyebrow, $heading, $intro, $video),
            PageSectionType::Guides => ($guides = Guides::linked(fn (Builder $query) => $query->whereHas('services', fn (Builder $query) => $query->whereKey($service->id)), $limit)) === []
                ? null
                : new GuidesSectionData($section->type, $eyebrow, $heading, $intro, $guides, route('guides.index', absolute: false)),
            PageSectionType::Protection => Protection::isEmpty($protection = Protection::summary())
                ? null
                : new ProtectionSectionData($section->type, $eyebrow, $heading, $intro, $protection, compact: true),
            PageSectionType::CtaBand => new CtaBandSectionData(
                $section->type, $eyebrow, $heading, $intro,
                new ContactLinkData($section->cta_label ?: $company->quote->label, $company->quote->href),
                $company->phone,
            ),
            default => null,
        };
    }

    /**
     * "Ideas & inspiration": credited photos that are not our work, with a
     * fixed notice saying so. Hidden when the service has none. A service's
     * own heading (e.g. "Ideas for your extension") replaces the template's.
     */
    private function inspiration(PageSection $section, Service $service, ?string $eyebrow, string $heading, ?string $intro): ?InspirationSectionData
    {
        $images = $service->getMedia('inspiration')
            ->filter(fn (Media $media): bool => filled($media->getCustomProperty('source')) && filled($media->getCustomProperty('alt'))
                && ! OwnershipWording::claimsOwnership((string) $media->getCustomProperty('alt'))
                && ! OwnershipWording::claimsOwnership((string) $media->getCustomProperty('caption')))
            ->map(function (Media $media): ?InspirationImageData {
                $image = ImageData::card($media, (string) $media->getCustomProperty('alt'));

                return $image === null ? null : new InspirationImageData(
                    image: $image,
                    caption: filled($media->getCustomProperty('caption')) ? (string) $media->getCustomProperty('caption') : null,
                    credit: filled($media->getCustomProperty('credit')) ? (string) $media->getCustomProperty('credit') : null,
                );
            })
            ->filter()
            ->values()
            ->all();

        return $images === [] ? null : new InspirationSectionData(
            type: $section->type,
            eyebrow: $eyebrow,
            heading: $service->inspiration_heading ?: $heading,
            intro: $intro,
            notice: __('site.inspiration.notice'),
            images: $images,
        );
    }

    /**
     * Only if the whole portfolio meets the SiteSettings minimum and this
     * service has at least one published project.
     */
    private function projects(PageSection $section, Service $service, ?string $eyebrow, string $heading, ?string $intro, int $limit): ?ProjectsSectionData
    {
        // Real work only (examples live on /projects), once the portfolio minimum is met.
        if (! app(Portfolio::class)->minimumMet()) {
            return null;
        }

        $projects = Project::query()->realWork()->whereBelongsTo($service)->with(['service', 'media'])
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
