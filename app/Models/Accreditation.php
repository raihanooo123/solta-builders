<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\IsDemoContent;
use App\Models\Concerns\RecordsAdminActivity;
use Carbon\CarbonImmutable;
use Database\Factories\AccreditationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * @property CarbonImmutable|null $issued_on
 * @property CarbonImmutable|null $expires_at
 *
 * A membership or accreditation actually held. Hidden from the public site once `expires_at` has passed.
 */
#[Fillable([
    'name', 'slug', 'description', 'membership_number', 'verification_url',
    'issued_on', 'expires_at', 'is_published', 'sort_order', 'is_demo',
])]
class Accreditation extends Model implements HasMedia
{
    /** @use HasFactory<AccreditationFactory> */
    use FlushesPublicCache, HasFactory, HasSlug, InteractsWithMedia, IsDemoContent, RecordsAdminActivity;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issued_on' => 'date',
            'expires_at' => 'date',
            'is_published' => 'boolean',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')
            ->singleFile()
            ->acceptsMimeTypes(['image/svg+xml', 'image/png', 'image/webp', 'image/jpeg']);
    }

    public function isCurrent(): bool
    {
        return $this->expires_at === null || $this->expires_at->endOfDay()->isFuture();
    }

    /**
     * Not expired (expiry date is inclusive).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function current(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereNull('expires_at')
            ->orWhereDate('expires_at', '>=', today()));
    }

    /**
     * Published and not expired.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleOnSite(Builder $query): void
    {
        $query->where('is_published', true)->current();
    }
}
