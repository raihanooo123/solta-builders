<?php

namespace App\Actions\Site;

use App\Data\BreadcrumbData;
use App\Data\CompanyData;
use App\Data\Home\ImageData;
use App\Data\Portfolio\ComparisonData;
use App\Data\Portfolio\FactData;
use App\Data\Portfolio\GalleryImageData;
use App\Data\Portfolio\ProjectPageData;
use App\Data\Portfolio\RevealData;
use App\Data\Portfolio\StorySectionData;
use App\Enums\ProjectType;
use App\Models\Project;
use App\Models\ProjectComparison;
use App\Models\Testimonial;
use App\Settings\CompanySettings;
use App\Settings\SiteSettings;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A project page: the type's badge and disclosure, facts, story, gallery
 * (cover first) for the lightbox, before/after pairs, the X-ray Reveal (only
 * while live) and linked reviews.
 */
class BuildProjectPage
{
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
        $project->loadMissing(['service', 'area', 'media', 'comparisons.media', 'reveal.media']);
        $reveal = $project->reveal;
        $example = $project->type === ProjectType::Example;
        $cover = $project->getFirstMedia('cover');

        $story = array_values(array_filter([
            $this->story('brief', $project->brief),
            $this->story('challenge', $project->challenge),
            $this->story($example ? 'approach' : 'solution', $project->solution),
            $this->story('outcome', $project->outcome),
        ]));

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
            testimonials: $example ? [] : Testimonial::query()->published()->with('service')->where('project_id', $project->id)->get()
                ->map(fn (Testimonial $testimonial) => Cards::testimonial($testimonial))->all(),
            cta: CompanyData::fromSettings($this->company, $this->site)->quote,
            reveal: $reveal !== null && ($draftReveal || $reveal->isLive()) ? RevealData::fromReveal($reveal) : null,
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
