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
 * @property string|null $public_summary
 * @property bool $show_on_site
 * @property bool $certificate_public
 *
 * Hidden from the public site once `expires_at` has passed. Certificates are
 * stored on the private disk; when `certificate_public` is on, a current
 * policy's certificate (and its policy number) can be viewed through
 * the insurance.certificate route.
 */
#[Fillable([
    'type', 'insurer', 'policy_number', 'cover_amount', 'public_summary', 'starts_at', 'expires_at',
    'show_on_site', 'certificate_public', 'notes', 'is_demo',
])]
#[Hidden(['policy_number', 'notes'])]
class InsurancePolicy extends Model implements HasMedia
{
    /** @use HasFactory<InsurancePolicyFactory> */
    use FlushesPublicCache, HasFactory, InteractsWithMedia, IsDemoContent, RecordsAdminActivity;

    public const string CERTIFICATE = 'certificate';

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
            'certificate_public' => 'boolean',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::CERTIFICATE)
            ->singleFile()
            ->useDisk('local')
            ->acceptsMimeTypes(['application/pdf', 'image/jpeg', 'image/png']);
    }

    /** Shown, current, public and with a certificate uploaded. */
    public function hasPublicCertificate(): bool
    {
        return $this->show_on_site && $this->certificate_public && $this->isCurrent()
            && $this->getFirstMedia(self::CERTIFICATE) !== null;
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
