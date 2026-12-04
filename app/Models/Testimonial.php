<?php

namespace App\Models;

use App\Enums\TestimonialSource;
use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\IsDemoContent;
use App\Models\Concerns\RecordsAdminActivity;
use Carbon\CarbonImmutable;
use Database\Factories\TestimonialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property TestimonialSource $source
 * @property int|null $rating
 * @property CarbonImmutable|null $reviewed_on
 *
 * A genuine customer review. Must not be written, edited for sentiment or incentivised (DMCC Act 2024).
 */
#[Fillable([
    'project_id', 'service_id', 'area_id', 'author_name', 'author_location', 'body', 'rating', 'source',
    'source_url', 'reviewed_on', 'is_featured', 'is_published', 'sort_order', 'is_demo',
])]
class Testimonial extends Model
{
    /** @use HasFactory<TestimonialFactory> */
    use FlushesPublicCache, HasFactory, IsDemoContent, RecordsAdminActivity;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => TestimonialSource::class,
            'rating' => 'integer',
            'reviewed_on' => 'date',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Where the work was done; area pages show reviews for their area and the
     * areas below it.
     *
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }
}
