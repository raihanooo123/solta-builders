<?php

namespace App\Models;

use App\Enums\AreaType;
use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\HasFaqs;
use App\Models\Concerns\HasSeoMeta;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\IsDemoContent;
use Database\Factories\AreaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property AreaType $type
 * @property bool $show_page
 *
 * Region → county → town hierarchy. A public page exists only when `show_page` is true.
 */
#[Fillable(['parent_id', 'type', 'name', 'slug', 'intro', 'body', 'latitude', 'longitude', 'show_page', 'sort_order', 'is_demo'])]
class Area extends Model
{
    /** @use HasFactory<AreaFactory> */
    use FlushesPublicCache, HasFactory, HasFaqs, HasSeoMeta, HasSlug, IsDemoContent;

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
