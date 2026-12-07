<?php

namespace App\Actions\Site;

use App\Data\BreadcrumbData;
use App\Data\CompanyData;
use App\Data\ContactLinkData;
use App\Data\Home\ImageData;
use App\Data\Portfolio\ComparisonData;
use App\Data\Portfolio\FactData;
use App\Data\Portfolio\GalleryImageData;
use App\Data\Portfolio\ProjectPageData;
use App\Data\Portfolio\RevealData;
use App\Data\Portfolio\SimilarProjectCtaData;
use App\Data\Portfolio\StorySectionData;
use App\Data\Portfolio\TimelineData;
use App\Data\Portfolio\TimelineStepData;
use App\Enums\PageSectionType;
use App\Enums\ProjectType;
use App\Models\PageSection;
use App\Models\Project;
use App\Models\ProjectComparison;
use App\Models\ProjectTimelineStep;
use App\Models\Testimonial;
use App\Settings\CompanySettings;
use App\Settings\SiteSettings;
use App\Support\Video\Videos;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A project page: the type's badge and disclosure, facts, story, gallery
 * (cover first) for the lightbox, before/after pairs, the X-ray Reveal (only
 * while live) and linked reviews.
 */
class BuildProjectPage
{
    /** Page key of the project-page template sections (timeline heading, call to action). */
    public const string TEMPLATE = 'project-template';

    public const int MAX_EXTRA_FACTS = 6;

    public function __construct(
        private CompanySettings $company,
        private SiteSettings $site,
    ) {}

    /**
     * `$draftReveal` is for the admin preview only: it shows the project's
     * reveal as it stands, published or not.
     */
    public function __invoke(Project $project, bool $draftReveal = false): ProjectPageData
    {
        $project->loadMissing(['service', 'area', 'media', 'comparisons.media', 'reveal.media', 'timelineSteps.media']);
        $reveal = $project->reveal;
        $example = $project->type === ProjectType::Example;
        $cover = $project->getFirstMedia('cover');

        $story = array_values(array_filter([
            $this->story('challenge', $project->challenge),
            $this->story($example ? 'approach' : 'solution', $project->solution),
            $this->story('outcome', $project->outcome),
        ]));

        $company = CompanyData::fromSettings($this->company, $this->site);
        $quoteHref = self::quoteHref($project);

        // Examples are not our work, so they never carry reviews.
        $reviews = $example ? collect() : Testimonial::query()->published()->with(['service', 'media'])
            ->where('project_id', $project->id)->orderByDesc('reviewed_on')->orderByDesc('id')->get();
        $featured = $reviews->firstWhere('id', $project->featured_testimonial_id) ?? $reviews->first();

        $gallery = collect([$cover, ...$project->getMedia('gallery')->all()])
            ->filter()
            ->map(fn (Media $media): ?GalleryImageData => $this->galleryImage($media, $project))
            ->filter()
            ->values()
            ->all();

        return new ProjectPageData(
            title: $project->title,
            summary: $project->summary,
            badge: $project->type->publicBadge(),
            disclosure: $project->type->publicDisclosure(),
            cover: $cover ? Cards::projectImage($cover, $this->alt($cover, $project)) : null,
            breadcrumbs: self::breadcrumbs($project),
            facts: $this->facts($project),
            story: $story,
            gallery: $gallery,
            comparisons: $project->comparisons->sortBy('sort_order')
                ->map(fn (ProjectComparison $pair): ?ComparisonData => $this->comparison($pair))
                ->filter()->values()->all(),
            testimonials: $reviews->reject(fn (Testimonial $testimonial): bool => $testimonial->is($featured))
                ->map(fn (Testimonial $testimonial) => Cards::testimonial($testimonial))->values()->all(),
            cta: new ContactLinkData($company->quote->label, $quoteHref),
            reveal: $reveal !== null && ($draftReveal || $reveal->isLive()) ? RevealData::fromReveal($reveal) : null,
            brief: filled($project->brief) ? trim((string) $project->brief) : null,
            timeline: $this->timeline($project),
            featuredReview: $featured ? Cards::testimonial($featured, withPhotos: true) : null,
            similar: $this->similar($quoteHref, $company),
            serviceName: $project->service?->name,
            video: Videos::for($project),
        );
    }

    /**
     * @return list<BreadcrumbData>
     */
    public static function breadcrumbs(Project $project): array
    {
        return [
            new BreadcrumbData(__('site.breadcrumbs.home'), route('home', absolute: false)),
            new BreadcrumbData(__('site.portfolio.breadcrumb'), route('projects.index', absolute: false)),
            new BreadcrumbData($project->title, null),
        ];
    }

    /**
     * The quote form with this project's service chosen and the project noted.
     */
    public static function quoteHref(Project $project): string
    {
        return route('quote.create', array_filter(['service' => $project->service_id, 'project' => $project->slug]), absolute: false);
    }

    /**
     * Steps with a title, in order. A photo is only shown with its alt text.
     */
    private function timeline(Project $project): ?TimelineData
    {
        $section = PageSection::query()->forPage(self::TEMPLATE)->where('type', PageSectionType::Timeline)->first();

        if ($section === null || blank($section->heading)) {
            return null;
        }

        $steps = $project->timelineSteps
            ->filter(fn (ProjectTimelineStep $step): bool => filled($step->title))
            ->map(function (ProjectTimelineStep $step): TimelineStepData {
                $photo = $step->getFirstMedia(ProjectTimelineStep::PHOTO);

                return new TimelineStepData(
                    stageLabel: $step->stage_label ?: null,
                    title: $step->title,
                    body: $step->body ?: null,
                    photo: $photo !== null && filled($step->photo_alt) ? Cards::projectImage($photo, (string) $step->photo_alt) : null,
                );
            })
            ->values()
            ->all();

        return $steps === [] ? null : new TimelineData($section->eyebrow ?: null, (string) $section->heading, $section->intro ?: null, $steps);
    }

    private function similar(string $quoteHref, CompanyData $company): ?SimilarProjectCtaData
    {
        $section = PageSection::query()->forPage(self::TEMPLATE)->where('type', PageSectionType::CtaBand)->first();

        if ($section === null || blank($section->heading)) {
            return null;
        }

        return new SimilarProjectCtaData(
            eyebrow: $section->eyebrow ?: null,
            heading: (string) $section->heading,
            intro: $section->intro ?: null,
            cta: new ContactLinkData($section->cta_label ?: $company->quote->label, $quoteHref),
            phone: $company->phone,
        );
    }

    /**
     * @return list<FactData>
     */
    private function facts(Project $project): array
    {
        $example = $project->type === ProjectType::Example;

        return array_values(array_filter([
            $project->service ? new FactData(__('site.portfolio.facts.service'), $project->service->name) : null,
            ! $example && filled($project->location_label) ? new FactData(__('site.portfolio.facts.location'), (string) $project->location_label) : null,
            ! $example && $project->completed_on ? new FactData(__('site.portfolio.facts.completed'), $project->completed_on->translatedFormat('F Y')) : null,
            $project->duration_weeks ? new FactData(__('site.portfolio.facts.duration'), trans_choice('site.portfolio.weeks', (int) $project->duration_weeks, ['count' => $project->duration_weeks])) : null,
            $project->show_budget && $project->budget_band ? new FactData(__('site.portfolio.facts.budget'), $project->budget_band->getLabel()) : null,
            filled($project->property_type) ? new FactData(__('site.portfolio.facts.property'), (string) $project->property_type) : null,
            $project->floor_area_m2 ? new FactData(__('site.portfolio.facts.floor_area'), __('site.portfolio.square_metres', ['count' => $project->floor_area_m2])) : null,
            $project->planning_route ? new FactData(__('site.portfolio.facts.planning'), $project->planning_route->getLabel()) : null,
            ...array_map(
                fn (array $fact): ?FactData => filled($fact['label'] ?? null) && filled($fact['value'] ?? null)
                    ? new FactData((string) $fact['label'], (string) $fact['value']) : null,
                array_slice($project->extra_facts ?? [], 0, self::MAX_EXTRA_FACTS),
            ),
        ]));
    }

    private function story(string $key, ?string $text): ?StorySectionData
    {
        return blank($text) ? null : new StorySectionData(__("site.portfolio.story.{$key}"), trim((string) $text));
    }

    private function galleryImage(Media $media, Project $project): ?GalleryImageData
    {
        $thumb = Cards::projectImage($media, $this->alt($media, $project));

        if ($thumb === null) {
            return null;
        }

        return new GalleryImageData(
            thumb: $thumb,
            full: $thumb->src,
            width: $thumb->width,
            height: $thumb->height,
            alt: $thumb->alt,
            caption: filled($media->getCustomProperty('caption')) ? (string) $media->getCustomProperty('caption') : null,
        );
    }

    private function comparison(ProjectComparison $pair): ?ComparisonData
    {
        $before = $pair->getFirstMedia('before');
        $after = $pair->getFirstMedia('after');

        if ($before === null || $after === null) {
            return null;
        }

        $beforeImage = ImageData::fromWidths($before, ProjectComparison::PORTFOLIO_WIDTHS, (string) ($before->getCustomProperty('alt') ?: __('site.portfolio.before')));
        $afterImage = ImageData::fromWidths($after, ProjectComparison::PORTFOLIO_WIDTHS, (string) ($after->getCustomProperty('alt') ?: __('site.portfolio.after')));

        return $beforeImage && $afterImage ? new ComparisonData($beforeImage, $afterImage, $pair->caption ?: null) : null;
    }

    private function alt(Media $media, Project $project): string
    {
        return (string) ($media->getCustomProperty('alt') ?: $project->title);
    }
}
