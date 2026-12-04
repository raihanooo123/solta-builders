<?php

namespace App\Models;

use App\Enums\AreaType;
use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\HasFaqs;
use App\Models\Concerns\HasHeroImage;
use App\Models\Concerns\HasSeoMeta;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\IsDemoContent;
use App\Models\Concerns\RecordsAdminActivity;
use App\Models\Concerns\RedirectsOldSlug;
use Database\Factories\AreaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property int|null $parent_id
 * @property AreaType $type
 * @property string $name
 * @property string $slug
 * @property string|null $headline
 * @property string|null $intro
 * @property string|null $body Markdown
 * @property bool $show_page
 * @property-read Area|null $parent
 *
 * Region → county → town hierarchy. A public page exists only when `show_page`
 * is true; the launch check requires its own intro and substantial main text
 * that isn't a near-copy of another area's (no doorway pages). The hero image
 * follows the rules in HasHeroImage.
 */
#[Fillable(['parent_id', 'type', 'name', 'headline', 'slug', 'intro', 'body', 'latitude', 'longitude', 'show_page', 'sort_order', 'is_demo'])]
class Area extends Model implements HasMedia
{
    /** @use HasFactory<AreaFactory> */
    use FlushesPublicCache, HasFactory, HasFaqs, HasHeroImage, HasSeoMeta, HasSlug, InteractsWithMedia, IsDemoContent, RecordsAdminActivity, RedirectsOldSlug;

    public static function publicPathFor(string $slug): string
    {
        return route('areas.show', $slug, absolute: false);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AreaType::class,
            'latitude' => 'decimal:6',
            'longitude' => 'decimal:6',
            'show_page' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'parent_id');
    }

    /**
     * @return HasMany<Area, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Area::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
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

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('hero')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/avif']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->registerHeroConversions();
    }

    /**
     * This area's id and those of every area below it (a county's towns).
     *
     * @return list<int>
     */
    public function selfAndDescendantIds(): array
    {
        $ids = [$this->id];
        $level = [$this->id];

        // The hierarchy is at most region → county → town.
        for ($depth = 0; $depth < 3 && $level !== []; $depth++) {
            $level = array_map('intval', Area::query()->whereIn('parent_id', $level)->pluck('id')->all());
            $ids = [...$ids, ...$level];
        }

        return array_values(array_unique($ids));
    }

    /**
     * Ancestors from the top (region) down to the parent.
     *
     * @return list<Area>
     */
    public function ancestors(): array
    {
        $ancestors = [];
        $current = $this->parent;

        while ($current !== null && count($ancestors) < 5) {
            array_unshift($ancestors, $current);
            $current = $current->parent;
        }

        return $ancestors;
    }

    /**
     * @return HasMany<CoverageRule, $this>
     */
    public function coverageRules(): HasMany
    {
        return $this->hasMany(CoverageRule::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withPage(Builder $query): void
    {
        $query->where('show_page', true);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofType(Builder $query, AreaType $type): void
    {
        $query->where('type', $type);
    }
}
