<?php

namespace App\Actions\Site;

use App\Data\Portfolio\FilterOptionData;
use App\Data\Reviews\RatingCountData;
use App\Data\Reviews\ReviewWallData;
use App\Enums\PageSectionType;
use App\Enums\TestimonialSource;
use App\Models\PageSection;
use App\Models\Service;
use App\Models\Testimonial;
use App\Settings\SiteSettings;
use App\Support\Markdown;
use Illuminate\Database\Eloquent\Builder;

/**
 * The /reviews wall. Reviews are listed newest first, never by rating, so
 * the order does not favour positive reviews. Unknown filter values are
 * ignored; a page past the end shows the last page.
 */
class BuildReviewWall
{
    public const int PER_PAGE = 12;

    public function __construct(private SiteSettings $site) {}

    public function __invoke(?string $serviceSlug = null, ?string $rating = null, ?string $source = null, int $page = 1): ReviewWallData
    {
        $section = PageSection::query()->forPage('reviews')->where('type', PageSectionType::ReviewWall)->first();

        $services = $this->serviceOptions();
        $ratings = $this->ratingOptions();
        $sources = $this->sourceOptions();

        $service = $serviceSlug !== null ? collect($services)->firstWhere('value', $serviceSlug)?->value : null;
        $rating = $rating !== null ? collect($ratings)->firstWhere('value', $rating)?->value : null;
        $source = $source !== null ? collect($sources)->firstWhere('value', $source)?->value : null;

        $filtered = Testimonial::query()->published()
            ->when($service, fn (Builder $query) => $query->whereHas('service', fn (Builder $query) => $query->where('slug', $service)))
            ->when($rating, fn (Builder $query) => $query->where('rating', (int) $rating))
            ->when($source, fn (Builder $query) => $query->where('source', $source));

        $count = (clone $filtered)->count();
        $lastPage = max(1, (int) ceil($count / self::PER_PAGE));
        $page = min(max(1, $page), $lastPage);

        $reviews = (clone $filtered)
            ->with(['service', 'media'])
            ->orderByDesc('reviewed_on')
            ->orderByDesc('id')
            ->forPage($page, self::PER_PAGE)
            ->get()
            ->map(fn (Testimonial $testimonial) => Cards::testimonial($testimonial, withPhotos: true))
            ->values()
            ->all();

        $rated = Testimonial::query()->published()->whereNotNull('rating');
        $counts = (clone $rated)->selectRaw('rating, count(*) as total')->groupBy('rating')->pluck('total', 'rating');
        $average = (clone $rated)->avg('rating');
        $filters = ['service' => $service, 'rating' => $rating, 'source' => $source];
        $total = Testimonial::query()->published()->count();
        $verifiedTotal = Testimonial::query()->published()->whereNotNull('verified_at')->count();

        return new ReviewWallData(
            eyebrow: $section?->eyebrow ?: null,
            heading: $section?->heading ?: __('site.reviews.heading'),
            intro: $section?->intro ?: null,
            average: $average === null ? null : round((float) $average, 1),
            total: $total,
            verifiedTotal: $verifiedTotal,
            basedOnLabel: trans_choice('site.reviews.based_on', $total, ['count' => $total]),
            verifiedLabel: $verifiedTotal === 0 ? null : trans_choice('site.reviews.verified_count', $verifiedTotal, ['count' => $verifiedTotal]),
            distribution: array_map(fn (int $stars): RatingCountData => new RatingCountData($stars, (int) ($counts[$stars] ?? 0)), [5, 4, 3, 2, 1]),
            services: $services,
            ratings: $ratings,
            sources: $sources,
            service: $service,
            rating: $rating,
            source: $source,
            reviews: $reviews,
            page: $page,
            lastPage: $lastPage,
            previousHref: $page > 1 ? $this->href($filters, $page - 1) : null,
            nextHref: $page < $lastPage ? $this->href($filters, $page + 1) : null,
            resultsLabel: $count === 0 ? __('site.reviews.none') : trans_choice('site.reviews.results', $count, ['count' => $count]),
            policyHtml: filled($this->site->review_policy) ? Markdown::toHtml($this->site->review_policy) : null,
        );
    }

    /**
     * @param  array<string, string|null>  $filters
     */
    private function href(array $filters, int $page): string
    {
        $query = array_filter([...$filters, 'page' => $page > 1 ? $page : null]);

        return route('reviews.index', $query, absolute: false);
    }

    /**
     * Published services that have published reviews.
     *
     * @return array<int, FilterOptionData>
     */
    private function serviceOptions(): array
    {
        return Service::query()->published()
            ->whereHas('testimonials', fn (Builder $query) => $query->published())
            ->orderBy('name')
            ->get()
            ->map(fn (Service $service): FilterOptionData => new FilterOptionData($service->slug, $service->name))
            ->values()
            ->all();
    }

    /**
     * Star ratings present among published reviews, highest first.
     *
     * @return array<int, FilterOptionData>
     */
    private function ratingOptions(): array
    {
        return Testimonial::query()->published()->whereNotNull('rating')
            ->distinct()->orderByDesc('rating')->pluck('rating')
            ->map(fn (mixed $stars): FilterOptionData => new FilterOptionData((string) $stars, trans_choice('site.reviews.stars', (int) $stars, ['count' => $stars])))
            ->values()
            ->all();
    }

    /**
     * Where published reviews come from (direct reviews read "On our website").
     *
     * @return array<int, FilterOptionData>
     */
    private function sourceOptions(): array
    {
        return Testimonial::query()->published()
            ->distinct()->pluck('source')
            ->map(fn (mixed $source): TestimonialSource => $source instanceof TestimonialSource ? $source : TestimonialSource::from((string) $source))
            ->sortBy(fn (TestimonialSource $source): int => array_flip(array_column(TestimonialSource::cases(), 'value'))[$source->value])
            ->map(fn (TestimonialSource $source): FilterOptionData => new FilterOptionData(
                $source->value,
                $source === TestimonialSource::Direct ? __('site.reviews.source_direct') : $source->getLabel(),
            ))
            ->values()
            ->all();
    }
}
