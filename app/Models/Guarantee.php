<?php

namespace App\Models;

use App\Enums\GuaranteeType;
use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\IsDemoContent;
use App\Models\Concerns\RecordsAdminActivity;
use Carbon\CarbonImmutable;
use Database\Factories\GuaranteeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * @property int $id
 * @property string $name
 * @property GuaranteeType $type
 * @property string $summary
 * @property string|null $terms
 * @property int|null $duration_months
 * @property string|null $provider
 * @property string|null $provider_url
 * @property string|null $reference
 * @property CarbonImmutable|null $expires_at
 * @property bool $is_published
 *
 * A guarantee or protection scheme actually offered to customers. Nothing is
 * seeded for production: only what the owner enters appears. Hidden once
 * `expires_at` has passed. `terms_document` is a public PDF of the terms.
 */
#[Fillable([
    'name', 'type', 'summary', 'terms', 'duration_months', 'provider', 'provider_url', 'reference',
    'expires_at', 'is_published', 'sort_order', 'is_demo',
])]
class Guarantee extends Model implements HasMedia
{
    /** @use HasFactory<GuaranteeFactory> */
    use FlushesPublicCache, HasFactory, InteractsWithMedia, IsDemoContent, RecordsAdminActivity;

    public const string TERMS_DOCUMENT = 'terms_document';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => GuaranteeType::class,
            'expires_at' => 'date',
            'is_published' => 'boolean',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::TERMS_DOCUMENT)->singleFile()->acceptsMimeTypes(['application/pdf']);
    }

    /**
     * Published and not expired (expiry date is inclusive).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleOnSite(Builder $query): void
    {
        $query->where('is_published', true)
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhereDate('expires_at', '>=', today()));
    }

    /** "10 years", "18 months", or null. */
    public function durationLabel(): ?string
    {
        $months = $this->duration_months;

        if ($months === null || $months === 0) {
            return null;
        }

        return $months % 12 === 0
            ? trans_choice('site.protection.years', intdiv($months, 12), ['count' => intdiv($months, 12)])
            : trans_choice('site.protection.months', $months, ['count' => $months]);
    }
}
