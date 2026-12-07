<?php

namespace App\Actions\Site;

use App\Data\BreadcrumbData;
use App\Data\CompanyData;
use App\Data\ContactLinkData;
use App\Data\Guides\GuidesSectionData;
use App\Data\Home\AreaLinkData;
use App\Data\Home\CtaBandSectionData;
use App\Data\Home\FaqData;
use App\Data\Home\FaqsSectionData;
use App\Data\Home\ImageData;
use App\Data\Home\NearbyAreasSectionData;
use App\Data\Home\ProjectsSectionData;
use App\Data\Home\RelatedServicesSectionData;
use App\Data\Home\SectionData;
use App\Data\Home\ServiceHeroData;
use App\Data\Home\ServicePageData;
use App\Data\Home\TestimonialsSectionData;
use App\Enums\PageSectionType;
use App\Models\Area;
use App\Models\Faq;
use App\Models\PageSection;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use App\Settings\CompanySettings;
use App\Settings\SiteSettings;
use App\Support\Guides\Guides;
use App\Support\Markdown;
use App\Support\Portfolio\Portfolio;
use App\Support\Reviews\ReviewsPage;
use Illuminate\Database\Eloquent\Builder;

/**
 * An area page: hero and main text from the area, then the enabled sections of
 * the area-page template. Projects and reviews include the areas below this
 * one (a county page shows its towns'). Template headings may use :area and :parent.
 */
class BuildAreaPage
{
    public const string TEMPLATE = 'area-template';

    public function __construct(
        private CompanySettings $company,
        private SiteSettings $site,
    ) {}

    public function __invoke(Area $area): ServicePageData
    {
        $area->loadMissing(['parent.parent', 'media']);
        $company = CompanyData::fromSettings($this->company, $this->site);
        $image = $area->heroImage();
        $areaIds = $area->selfAndDescendantIds();

        $hero = new ServiceHeroData(
            breadcrumbs: self::breadcrumbs($area),
            eyebrow: $area->parent?->name,
            heading: $area->headline ?: $area->name,
            intro: $area->intro,
            cta: $company->quote,
            phone: $company->phone,
            image: $image ? ImageData::fromWidths($image, Area::HERO_WIDTHS, (string) $image->getCustomProperty('alt'))?->withSlots(BuildServicePage::HERO_SIZES, BuildServicePage::HERO_PHONE_SIZES) : null,
            caption: $image && filled($image->getCustomProperty('caption')) ? (string) $image->getCustomProperty('caption') : null,
        );

        $sections = [];

        foreach (PageSection::query()->forPage(self::TEMPLATE)->get() as $section) {
            $data = $this->section($section, $area, $areaIds, $company);

            if ($data !== null) {
                $sections[] = $data->toArray();
            }
        }

        return new ServicePageData($hero, Markdown::toHtml($area->body), $sections);
    }

    /**
     * Home › Areas › any ancestors that have pages › this area.
     *
     * @return list<BreadcrumbData>
     */
    public static function breadcrumbs(Area $area): array
    {
        $crumbs = [
            new BreadcrumbData(__('site.breadcrumbs.home'), route('home', absolute: false)),
            new BreadcrumbData(__('site.page_titles.areas'), route('areas.index', absolute: false)),
        ];

        foreach ($area->ancestors() as $ancestor) {
            if ($ancestor->show_page) {
                $crumbs[] = new BreadcrumbData($ancestor->name, route('areas.show', $ancestor->slug, absolute: false));
            }
        }

        $crumbs[] = new BreadcrumbData($area->name, null);

        return $crumbs;
    }

    /**
     * @param  list<int>  $areaIds
     */
    private function section(PageSection $section, Area $area, array $areaIds, CompanyData $company): ?SectionData
    {
        if (blank($section->heading)) {
            return null;
        }

        $heading = $this->fill((string) $section->heading, $area);
        $intro = filled($section->intro) ? $this->fill((string) $section->intro, $area) : null;
        $eyebrow = filled($section->eyebrow) ? $this->fill((string) $section->eyebrow, $area) : null;
        $limit = max(1, (int) $section->option('limit'));

        return match ($section->type) {
            PageSectionType::Projects => $this->projects($section, $areaIds, $eyebrow, $heading, $intro, $limit),
            PageSectionType::Testimonials => ($testimonials = Testimonial::query()->published()->with('service')->whereIn('area_id', $areaIds)
                ->orderByDesc('is_featured')->orderBy('sort_order')->orderByDesc('reviewed_on')->limit($limit)->get()
                ->map(fn (Testimonial $testimonial) => Cards::testimonial($testimonial))->all()) === []
                ? null
                : new TestimonialsSectionData($section->type, $eyebrow, $heading, $intro, $testimonials, ReviewsPage::href()),
            PageSectionType::Faqs => ($faqs = $area->faqs()->published()->get()
                ->map(fn (Faq $faq): FaqData => new FaqData($faq->question, $faq->answer))->all()) === []
                ? null
                : new FaqsSectionData($section->type, $eyebrow, $heading, $intro, $faqs),
            PageSectionType::RelatedServices => ($services = Service::query()->inMenu()
                ->whereHas('category', fn ($query) => $query->published())
                ->orderBy('sort_order')->orderBy('name')->limit($limit)->with('media')->get()
                ->map(fn (Service $service) => Cards::service($service))->all()) === []
                ? null
                : new RelatedServicesSectionData($section->type, $eyebrow, $heading, $intro, $services),
            PageSectionType::Guides => ($guides = Guides::linked(fn (Builder $query) => $query->whereHas('areas', fn (Builder $query) => $query->whereKey($areaIds)), $limit)) === []
                ? null
                : new GuidesSectionData($section->type, $eyebrow, $heading, $intro, $guides, route('guides.index', absolute: false)),
            PageSectionType::NearbyAreas => ($nearby = $this->nearby($area)) === []
                ? null
                : new NearbyAreasSectionData($section->type, $eyebrow, $heading, $intro, $nearby),
            PageSectionType::CtaBand => new CtaBandSectionData(
                $section->type, $eyebrow, $heading, $intro,
                new ContactLinkData($section->cta_label ?: $company->quote->label, $company->quote->href),
                $company->phone,
            ),
            default => null,
        };
    }

    /**
     * Only when the whole portfolio meets the SiteSettings minimum, and this
     * area (or one below it) has at least one published project.
     *
     * @param  list<int>  $areaIds
     */
    private function projects(PageSection $section, array $areaIds, ?string $eyebrow, string $heading, ?string $intro, int $limit): ?ProjectsSectionData
    {
        // Real work only (examples live on /projects), once the portfolio minimum is met.
        if (! app(Portfolio::class)->minimumMet()) {
            return null;
        }

        $projects = Project::query()->realWork()->whereIn('area_id', $areaIds)->with(['service', 'media'])
            ->orderByDesc('is_featured')->orderBy('sort_order')->orderByDesc('completed_on')->limit($limit)->get()
            ->map(fn (Project $project) => Cards::project($project))->all();

        return $projects === []
            ? null
            : new ProjectsSectionData($section->type, $eyebrow, $heading, $intro, $projects, route('projects.index', absolute: false));
    }

    /**
     * Areas below this one, then neighbours under the same parent; pages only.
     *
     * @return list<AreaLinkData>
     */
    private function nearby(Area $area): array
    {
        $children = Area::query()->withPage()->where('parent_id', $area->id)->orderBy('sort_order')->orderBy('name')->get();
        $siblings = $area->parent_id === null
            ? collect()
            : Area::query()->withPage()->where('parent_id', $area->parent_id)->whereKeyNot($area->id)->orderBy('sort_order')->orderBy('name')->get();

        return array_values($children->concat($siblings)
            ->map(fn (Area $other): AreaLinkData => new AreaLinkData($other->name, route('areas.show', $other->slug, absolute: false)))
            ->all());
    }

    private function fill(string $text, Area $area): string
    {
        return strtr($text, [':area' => $area->name, ':parent' => (string) $area->parent?->name]);
    }
}
