<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\HasFaqs;
use App\Models\Concerns\HasHeroImage;
use App\Models\Concerns\HasSeoMeta;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasVideo;
use App\Models\Concerns\InteractsWithImageMedia;
use App\Models\Concerns\IsDemoContent;
use App\Models\Concerns\RecordsAdminActivity;
use App\Models\Concerns\RedirectsOldSlug;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
 * @property bool $video_is_own_work false for a video of someone else's work (credited)
 * @property string|null $video_credit
 *
 * The hero image follows the rules in HasHeroImage.
 */
#[Fillable([
    'service_category_id', 'name', 'slug', 'menu_label', 'headline', 'icon', 'summary', 'intro', 'body', 'included', 'inspiration_heading',
    'video_url', 'video_title', 'video_caption', 'video_transcript', 'video_is_own_work', 'video_credit',
    'show_in_menu', 'is_featured', 'is_published', 'sort_order', 'is_demo',
])]
class Service extends Model implements HasMedia
{
    /** @use HasFactory<ServiceFactory> */
    use FlushesPublicCache, HasFactory, HasFaqs, HasHeroImage, HasSeoMeta, HasSlug, HasVideo, IsDemoContent, RecordsAdminActivity, RedirectsOldSlug;

    use InteractsWithImageMedia {
        registerMediaConversions as registerStandardConversions;
    }

    public static function publicPathFor(string $slug): string
    {
        return route('services.show', $slug, absolute: false);
    }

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
            'video_is_own_work' => 'boolean',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('hero')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/avif']);

        // "Ideas & inspiration" strip (build step 12): not our work, credited.
        $this->addMediaCollection('inspiration')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/avif']);

        $this->registerVideoCollections();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->registerStandardConversions($media);
        $this->registerHeroConversions();
        $this->registerVideoPosterConversions();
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
     * Team members who lead this kind of work.
     *
     * @return BelongsToMany<TeamMember, $this>
     */
    public function teamMembers(): BelongsToMany
    {
        return $this->belongsToMany(TeamMember::class);
    }

    /**
     * Cost and planning guides about this service.
     *
     * @return BelongsToMany<Guide, $this>
     */
    public function guides(): BelongsToMany
    {
        return $this->belongsToMany(Guide::class);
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
