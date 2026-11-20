<?php

namespace App\Models;

use App\Enums\PageType;
use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\HasFaqs;
use App\Models\Concerns\HasSeoMeta;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\IsDemoContent;
use App\Models\Concerns\RedirectsOldSlug;
use Carbon\CarbonImmutable;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
#[Fillable(['type', 'title', 'slug', 'summary', 'body', 'is_published', 'last_reviewed_on', 'sort_order', 'is_demo'])]
class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use FlushesPublicCache, HasFactory, HasFaqs, HasSeoMeta, HasSlug, IsDemoContent, RedirectsOldSlug;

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
            'last_reviewed_on' => 'date',
        ];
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
