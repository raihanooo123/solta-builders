<?php

namespace App\Models;

use App\Enums\BudgetBand;
use App\Enums\ProjectType;
use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\HasPortfolioImages;
use App\Models\Concerns\HasSeoMeta;
use App\Models\Concerns\HasSlug;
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
 *
 * Portfolio entry. Non-`completed` types must carry their public disclosure (see ProjectType).
 */
#[Fillable([
    'service_id', 'area_id', 'type', 'title', 'slug', 'location_label', 'summary', 'brief',
    'challenge', 'solution', 'outcome', 'budget_band', 'show_budget', 'duration_weeks', 'completed_on',
    'is_featured', 'is_published', 'sort_order', 'is_demo',
])]
class Project extends Model implements HasMedia
{
    /** @use HasFactory<ProjectFactory> */
    use FlushesPublicCache, HasFactory, HasPortfolioImages, HasSeoMeta, HasSlug, IsDemoContent, RecordsAdminActivity;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ProjectType::class,
            'budget_band' => BudgetBand::class,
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
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofType(Builder $query, ProjectType $type): void
    {
        $query->where('type', $type);
    }
}
