<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\HasFaqs;
use App\Models\Concerns\HasSeoMeta;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\InteractsWithImageMedia;
use App\Models\Concerns\IsDemoContent;
use App\Support\OwnershipWording;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $menu_label
 * @property string|null $headline
 * @property string $summary
 * @property string|null $intro
 * @property string|null $body Markdown
 * @property list<string>|null $included
 * @property bool $is_published
 *
 * The hero image (collection "hero") needs a recorded source or licence and
 * descriptive alt text. Unless it is flagged as our own work, its alt text and
 * caption must not present it as ours; an image breaking that rule is not shown.
 */
#[Fillable([
    'service_category_id', 'name', 'slug', 'menu_label', 'headline', 'icon', 'summary', 'intro', 'body', 'included',
    'show_in_menu', 'is_featured', 'is_published', 'sort_order', 'is_demo',
])]
class Service extends Model implements HasMedia
{
    /** @use HasFactory<ServiceFactory> */
    use FlushesPublicCache, HasFactory, HasFaqs, HasSeoMeta, HasSlug, IsDemoContent;

    use InteractsWithImageMedia {
        registerMediaConversions as registerStandardConversions;
    }

    /** Fixed hero widths, so the browser always has a size close to the slot. */
    public const array HERO_WIDTHS = [480, 640, 960, 1280, 1600];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'included' => 'array',
            'show_in_menu' => 'boolean',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
        ];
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

        foreach (self::HERO_WIDTHS as $width) {
            $this->addMediaConversion("w{$width}")
                ->performOnCollections('hero')
                ->fit(Fit::Max, $width, $width)
                ->format('webp')
                ->quality(75);
        }
    }

    /**
     * Attach the hero image with its required details.
     */
    public function attachHeroImage(string $path, string $source, string $alt, bool $isOwnWork = false, ?string $caption = null): Media
    {
        if (blank($source) || blank($alt)) {
            throw new InvalidArgumentException('A hero image needs its source or licence and descriptive alt text.');
        }

        if (! $isOwnWork && (OwnershipWording::claimsOwnership($alt) || OwnershipWording::claimsOwnership($caption))) {
            throw new InvalidArgumentException('Alt text and caption must not present an image as our work unless it is our own work.');
        }

        return $this->addMedia($path)
            ->preservingOriginal()
            ->withCustomProperties([
                'source' => trim($source),
                'alt' => trim($alt),
                'caption' => filled($caption) ? trim((string) $caption) : null,
                'is_own_work' => $isOwnWork,
            ])
            ->toMediaCollection('hero');
    }

    /**
     * The hero image, only if it meets the rules above.
     */
    public function heroImage(): ?Media
    {
        $media = $this->getFirstMedia('hero');

        if ($media === null || blank($media->getCustomProperty('source')) || blank($media->getCustomProperty('alt'))) {
            return null;
        }

        $ownWork = (bool) $media->getCustomProperty('is_own_work', false);

        if (! $ownWork && (OwnershipWording::claimsOwnership($media->getCustomProperty('alt')) || OwnershipWording::claimsOwnership($media->getCustomProperty('caption')))) {
            return null;
        }

        return $media;
    }

    /**
     * @return BelongsTo<ServiceCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    /**
     * @return HasMany<EstimatorRule, $this>
     */
    public function estimatorRules(): HasMany
    {
        return $this->hasMany(EstimatorRule::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<Project, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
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
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inMenu(Builder $query): void
    {
        $query->where('is_published', true)->where('show_in_menu', true);
    }
}
