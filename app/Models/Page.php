<?php

namespace App\Models;

use App\Enums\PageType;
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
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property PageType $type
 * @property string $title
 * @property string $slug
 * @property string|null $body
 * @property bool $is_published
 * @property CarbonImmutable|null $last_reviewed_on
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['type', 'title', 'slug', 'summary', 'body', 'is_published', 'show_team', 'last_reviewed_on', 'sort_order', 'is_demo'])]
class Page extends Model implements HasMedia
{
    /** @use HasFactory<PageFactory> */
    use FlushesPublicCache, HasFactory, HasFaqs, HasHeroImage, HasSeoMeta, HasSlug, IsDemoContent, RecordsAdminActivity, RedirectsOldSlug;

    use InteractsWithImageMedia {
        registerMediaConversions as registerStandardConversions;
    }

    /** The About page (marked up as schema.org AboutPage). */
    public const string ABOUT_SLUG = 'about-us';

    /**
     * Legal pages the site must publish before launch (UK GDPR, cookies,
     * consumer terms, complaints, accessibility).
     */
    public const array REQUIRED_LEGAL_SLUGS = [
        'privacy-notice',
        'cookie-policy',
        'terms-and-conditions',
        'complaints-procedure',
        'accessibility-statement',
    ];

    public static function publicPathFor(string $slug): string
    {
        return route('pages.show', $slug, absolute: false);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PageType::class,
            'is_published' => 'boolean',
            'show_team' => 'boolean',
            'last_reviewed_on' => 'date',
        ];
    }

    /**
     * Content pages (e.g. About) may have a hero image, under the same rules
     * as service and area images; legal pages never show one.
     */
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
