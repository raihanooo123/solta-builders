<?php

namespace App\Actions\Site;

use App\Data\BreadcrumbData;
use App\Data\CompanyData;
use App\Data\ContactLinkData;
use App\Data\Guides\GuideCardData;
use App\Data\Guides\GuidePageData;
use App\Data\Home\FaqData;
use App\Data\Home\ImageData;
use App\Data\TocItemData;
use App\Enums\GuideType;
use App\Models\Faq;
use App\Models\Guide;
use App\Models\Service;
use App\Models\TeamMember;
use App\Settings\CompanySettings;
use App\Settings\SiteSettings;
use App\Support\Guides\Guides;
use App\Support\Markdown;
use Illuminate\Database\Eloquent\Builder;

/**
 * Everything a guide page shows: the text with its contents list, the live
 * costs (cost guides), the planning disclaimer (planning guides), FAQs,
 * the services it is about and other guides on the same services.
 */
class BuildGuidePage
{
    /** A table of contents is shown from this many sections. */
    public const int CONTENTS_FROM = 3;

    public const string IMAGE_SIZES = '(min-width: 1024px) 720px, calc(100vw - 48px)';

    public const string IMAGE_PHONE_SIZES = 'calc(100vw - 32px)';

    public function __construct(
        private CompanySettings $company,
        private SiteSettings $site,
    ) {}

    public function __invoke(Guide $guide): GuidePageData
    {
        $guide->loadMissing(['services', 'author', 'media']);
        $body = Markdown::withHeadingIds($guide->body);
        $image = $guide->heroImage();
        $costs = $guide->type === GuideType::Cost ? Guides::costs($guide) : [];
        $author = $guide->author;
        $services = $guide->services->filter(fn (Service $service): bool => $service->is_published)->values();

        return new GuidePageData(
            title: $guide->title,
            summary: $guide->summary,
            type: $guide->type->value,
            typeLabel: $guide->type->publicLabel(),
            bodyHtml: $body['html'],
            breadcrumbs: self::breadcrumbs($guide),
            contents: count($body['headings']) >= self::CONTENTS_FROM
                ? array_map(fn (array $heading): TocItemData => new TocItemData($heading['id'], $heading['text']), $body['headings'])
                : [],
            readingTime: Guides::readingTime($guide->body),
            lastReviewed: $guide->last_reviewed_on?->translatedFormat('j F Y'),
            lastReviewedIso: $guide->last_reviewed_on?->toDateString(),
            author: $author instanceof TeamMember && TeamMember::query()->visibleOnSite()->whereKey($author->id)->exists()
                ? (string) __('site.guides.author', ['name' => $author->name, 'role' => $author->role])
                : null,
            image: $image ? ImageData::fromWidths($image, Guide::HERO_WIDTHS, (string) $image->getCustomProperty('alt'))?->withSlots(self::IMAGE_SIZES, self::IMAGE_PHONE_SIZES) : null,
            imageCaption: $image ? (implode(' ', array_filter([
                (string) $image->getCustomProperty('caption'),
                filled($image->getCustomProperty('credit')) ? (string) __('site.inspiration.credit', ['credit' => (string) $image->getCustomProperty('credit')]) : null,
            ])) ?: null) : null,
            costs: $costs,
            costNote: $costs === [] ? null : $this->site->estimator_disclaimer,
            disclaimer: $guide->type === GuideType::Planning && filled($this->site->guides_planning_disclaimer) ? $this->site->guides_planning_disclaimer : null,
            faqs: array_values($guide->faqs()->published()->get()->map(fn (Faq $faq): FaqData => new FaqData($faq->question, $faq->answer))->all()),
            services: array_values($services->map(fn (Service $service): ContactLinkData => new ContactLinkData($service->name, route('services.show', $service->slug, absolute: false)))->all()),
            related: $this->related($guide, array_values($services->map(fn (Service $service): int => $service->id)->all())),
            cta: new ContactLinkData(
                CompanyData::fromSettings($this->company, $this->site)->quote->label,
                route('quote.create', $services->count() === 1 ? ['service' => $services->first()->id] : [], absolute: false),
            ),
        );
    }

    /**
     * @return list<BreadcrumbData>
     */
    public static function breadcrumbs(Guide $guide): array
    {
        return [
            new BreadcrumbData(__('site.breadcrumbs.home'), route('home', absolute: false)),
            new BreadcrumbData(__('site.guides.breadcrumb'), route('guides.index', absolute: false)),
            new BreadcrumbData($guide->title, null),
        ];
    }

    /**
     * Other published guides about the same services.
     *
     * @param  list<int>  $serviceIds
     * @return list<GuideCardData>
     */
    private function related(Guide $guide, array $serviceIds): array
    {
        if ($serviceIds === []) {
            return [];
        }

        return Guides::linked(fn (Builder $query) => $query
            ->whereKeyNot($guide->id)
            ->whereHas('services', fn (Builder $services) => $services->whereIn('services.id', $serviceIds)));
    }
}
