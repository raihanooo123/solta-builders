<?php

namespace App\Models;

use App\Enums\InsuranceType;
use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\IsDemoContent;
use App\Models\Concerns\RecordsAdminActivity;
use Carbon\CarbonImmutable;
use Database\Factories\InsurancePolicyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * @property InsuranceType $type
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable $expires_at
 *
 * Hidden from the public site once `expires_at` has passed. Certificates are stored on the private disk.
 */
#[Fillable(['type', 'insurer', 'policy_number', 'cover_amount', 'starts_at', 'expires_at', 'show_on_site', 'notes', 'is_demo'])]
#[Hidden(['policy_number', 'notes'])]
class InsurancePolicy extends Model implements HasMedia
{
    /** @use HasFactory<InsurancePolicyFactory> */
    use FlushesPublicCache, HasFactory, InteractsWithMedia, IsDemoContent, RecordsAdminActivity;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => InsuranceType::class,
            'cover_amount' => 'decimal:2',
            'starts_at' => 'date',
            'expires_at' => 'date',
            'show_on_site' => 'boolean',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('certificate')
            ->singleFile()
            ->useDisk('local')
            ->acceptsMimeTypes(['application/pdf', 'image/jpeg', 'image/png']);
    }

    public function isCurrent(): bool
    {
        return $this->expires_at->endOfDay()->isFuture();
    }

    /**
     * Not expired (expiry date is inclusive).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function current(Builder $query): void
    {
        $query->whereDate('expires_at', '>=', today());
    }

    /**
     * Marked for display and not expired.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleOnSite(Builder $query): void
    {
        $query->where('show_on_site', true)->current();
    }
}
