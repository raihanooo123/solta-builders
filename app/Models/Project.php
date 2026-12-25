<?php

namespace App\Models;

use App\Enums\BudgetBand;
use App\Enums\PlanningRoute;
use App\Enums\ProjectType;
use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\HasPortfolioImages;
use App\Models\Concerns\HasSeoMeta;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasVideo;
use App\Models\Concerns\IsDemoContent;
use App\Models\Concerns\RecordsAdminActivity;
use Carbon\CarbonImmutable;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\MediaLibrary\HasMedia;

/**
 * @property ProjectType $type
 * @property BudgetBand|null $budget_band
 * @property CarbonImmutable|null $completed_on
 * @property PlanningRoute|null $planning_route
 * @property list<array{label?: string|null, value?: string|null}>|null $extra_facts
 * @property int|null $featured_testimonial_id
 *
 * Portfolio entry. Non-`completed` types must carry their public disclosure (see ProjectType).
 */
#[Fillable([
    'service_id', 'area_id', 'type', 'title', 'slug', 'location_label', 'property_type', 'summary', 'brief',
    'challenge', 'solution', 'outcome', 'featured_testimonial_id', 'budget_band', 'show_budget', 'duration_weeks',
    'floor_area_m2', 'planning_route', 'extra_facts', 'completed_on',
    'video_url', 'video_title', 'video_caption', 'video_transcript',
    'is_featured', 'is_published', 'sort_order', 'is_demo',
])]
class Project extends Model implements HasMedia
{
    /** @use HasFactory<ProjectFactory> */
    use FlushesPublicCache, HasFactory, HasPortfolioImages, HasSeoMeta, HasSlug, HasVideo, IsDemoContent, RecordsAdminActivity;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ProjectType::class,
            'budget_band' => BudgetBand::class,
            'planning_route' => PlanningRoute::class,
            'extra_facts' => 'array',
            'completed_on' => 'date',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'show_budget' => 'boolean',
        ];
    }

    protected function slugSourceAttribute(): string
    {
        return 'title';
    }

    public function registerMediaCollections(): void
    {
        $images = ['image/jpeg', 'image/png', 'image/webp', 'image/avif'];

        $this->addMediaCollection('cover')->singleFile()->acceptsMimeTypes($images);
        $this->addMediaCollection('gallery')->acceptsMimeTypes($images);
        // Poster renditions come from the portfolio widths (every collection).
        $this->registerVideoCollections();
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * @return HasMany<ProjectComparison, $this>
     */
    public function comparisons(): HasMany
    {
        return $this->hasMany(ProjectComparison::class)->orderBy('sort_order');
    }

    /**
     * The X-ray Reveal pair (one per project).
     *
     * @return HasOne<ProjectReveal, $this>
     */
    public function reveal(): HasOne
    {
        return $this->hasOne(ProjectReveal::class);
    }

    /**
     * Build stages in order.
     *
     * @return HasMany<ProjectTimelineStep, $this>
     */
    public function timelineSteps(): HasMany
    {
        return $this->hasMany(ProjectTimelineStep::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * The review chosen to feature on the case study (must be linked to it).
     *
     * @return BelongsTo<Testimonial, $this>
     */
    public function featuredTestimonial(): BelongsTo
    {
        return $this->belongsTo(Testimonial::class, 'featured_testimonial_id');
    }

    /**
     * @return HasMany<Testimonial, $this>
     */
    public function testimonials(): HasMany
    {
        return $this->hasMany(Testimonial::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * Real work: Solta's own completed jobs and the team's earlier work
     * (always labelled). Examples are never real work.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function realWork(Builder $query): void
    {
        $query->where('is_published', true)->whereIn('type', [ProjectType::Completed, ProjectType::PriorTeam]);
    }

    /**
     * Projects with a cover photo: the only ones a grid can show.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withCover(Builder $query): void
    {
        $query->whereHas('media', fn (Builder $media) => $media->where('collection_name', 'cover'));
    }

    /**
     * Real work for a grid, best first: featured projects, then those with
     * the most photos, then the admin's order and the newest.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forGrid(Builder $query): void
    {
        $query->realWork()->withCover()
            ->withCount(['media as gallery_count' => fn (Builder $media) => $media->where('collection_name', 'gallery')])
            ->orderByDesc('is_featured')
            ->orderByDesc('gallery_count')
            ->orderBy('sort_order')
            ->orderByDesc('completed_on');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofType(Builder $query, ProjectType $type): void
    {
        $query->where('type', $type);
    }
}
