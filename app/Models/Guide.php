<?php

namespace App\Models;

use App\Enums\GuideType;
use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\HasFaqs;
use App\Models\Concerns\HasHeroImage;
use App\Models\Concerns\HasSeoMeta;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\InteractsWithImageMedia;
use App\Models\Concerns\IsDemoContent;
use App\Models\Concerns\RecordsAdminActivity;
use App\Models\Concerns\RedirectsOldSlug;
use Carbon\CarbonImmutable;
use Database\Factories\GuideFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A cost or planning guide (/guides/{slug}), written by the owner. Cost
 * guides show the live estimator rates for their services; planning guides
 * carry the planning disclaimer from Site settings.
 *
 * @property int $id
 * @property GuideType $type
 * @property string $title
 * @property string $slug
 * @property string|null $summary
 * @property string|null $body Markdown
 * @property int|null $author_id
 * @property CarbonImmutable|null $last_reviewed_on
 * @property bool $is_published
 * @property int $sort_order
 * @property bool $is_demo
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read TeamMember|null $author
 * @property-read Collection<int, Service> $services
 * @property-read Collection<int, Area> $areas
 */
#[Fillable(['type', 'title', 'slug', 'summary', 'body', 'author_id', 'last_reviewed_on', 'is_published', 'sort_order', 'is_demo'])]
class Guide extends Model implements HasMedia
{
    /** @use HasFactory<GuideFactory> */
    use FlushesPublicCache, HasFactory, HasFaqs, HasHeroImage, HasSeoMeta, HasSlug, IsDemoContent, RecordsAdminActivity, RedirectsOldSlug;

    use InteractsWithImageMedia {
        registerMediaConversions as registerStandardConversions;
    }

    /** A guide not reviewed for this long gets a launch-check warning. */
    public const int REVIEW_MONTHS = 12;

    public static function publicPathFor(string $slug): string
    {
        return route('guides.show', $slug, absolute: false);
    }

    /** Never reviewed, or last reviewed more than REVIEW_MONTHS ago. */
    public function needsReview(): bool
    {
        return $this->last_reviewed_on === null || $this->last_reviewed_on->lt(now()->subMonths(self::REVIEW_MONTHS)->startOfDay());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => GuideType::class,
            'is_published' => 'boolean',
            'last_reviewed_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<TeamMember, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(TeamMember::class, 'author_id');
    }

    /**
     * @return BelongsToMany<Service, $this>
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class);
    }

    /**
     * @return BelongsToMany<Area, $this>
     */
    public function areas(): BelongsToMany
    {
        return $this->belongsToMany(Area::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('hero')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/avif']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->registerStandardConversions($media);
        $this->registerHeroConversions();
    }

    protected function slugSourceAttribute(): string
    {
        return 'title';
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
