<?php

namespace App\Models;

use App\Enums\ReviewRejectionReason;
use App\Enums\ReviewStatus;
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
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property int|null $lead_id
 * @property TestimonialSource $source
 * @property int|null $rating
 * @property string $author_name
 * @property string|null $author_location
 * @property string $body
 * @property ReviewStatus $status
 * @property ReviewRejectionReason|null $rejection_reason
 * @property string|null $owner_response
 * @property CarbonImmutable|null $reviewed_on
 * @property CarbonImmutable|null $verified_at
 * @property CarbonImmutable|null $review_consent_at
 * @property CarbonImmutable|null $photo_consent_at
 * @property CarbonImmutable|null $moderated_at
 *
 * A genuine customer review. Must not be written, edited for sentiment or
 * incentivised (DMCC Act 2024). Reviews sent through an invite link are
 * "verified" (tied to a real enquiry); the mark stays after the lead itself
 * is anonymised or deleted. Their text is never edited.
 *
 * Customer photos arrive in the private `submitted_photos` collection and are
 * copied to the public `photos` collection only when approved.
 */
#[Fillable([
    'project_id', 'service_id', 'area_id', 'lead_id', 'author_name', 'author_location', 'body', 'rating', 'source',
    'source_url', 'reviewed_on', 'status', 'verified_at', 'review_consent_at', 'photo_consent_at',
    'rejection_reason', 'moderated_by', 'moderated_at', 'owner_response', 'is_featured', 'sort_order', 'is_demo',
])]
class Testimonial extends Model implements HasMedia
{
    /** @use HasFactory<TestimonialFactory> */
    use FlushesPublicCache, HasFactory, InteractsWithMedia, IsDemoContent, RecordsAdminActivity;

    public const string SUBMITTED_PHOTOS = 'submitted_photos';

    public const string PHOTOS = 'photos';

    /** Widths offered in srcset for approved photos (as project images). */
    public const array PHOTO_WIDTHS = [480, 640, 960, 1280, 1600];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => TestimonialSource::class,
            'status' => ReviewStatus::class,
            'rejection_reason' => ReviewRejectionReason::class,
            'rating' => 'integer',
            'reviewed_on' => 'date',
            'verified_at' => 'datetime',
            'review_consent_at' => 'datetime',
            'photo_consent_at' => 'datetime',
            'moderated_at' => 'datetime',
            'is_featured' => 'boolean',
        ];
    }

    public function registerMediaCollections(): void
    {
        $images = ['image/jpeg', 'image/png', 'image/webp'];

        $this->addMediaCollection(self::SUBMITTED_PHOTOS)->useDisk('local')->acceptsMimeTypes($images);
        $this->addMediaCollection(self::PHOTOS)->acceptsMimeTypes($images);
    }

    /**
     * Renditions for approved photos only: the private originals are never resized.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->performOnCollections(self::PHOTOS)->fit(Fit::Crop, 400, 300)->format('webp');
        $this->addMediaConversion('card')->performOnCollections(self::PHOTOS)->fit(Fit::Crop, 800, 600)->format('webp');

        foreach (self::PHOTO_WIDTHS as $width) {
            $this->addMediaConversion("w{$width}")
                ->performOnCollections(self::PHOTOS)
                ->fit(Fit::Max, $width, $width)
                ->format('webp')
                ->quality(75);
        }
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
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * @return BelongsTo<Lead, $this>
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', ReviewStatus::Published);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('status', ReviewStatus::Pending);
    }

    /** Sent by the customer through an invite link. */
    public function isCustomerSubmitted(): bool
    {
        return $this->verified_at !== null;
    }
}
