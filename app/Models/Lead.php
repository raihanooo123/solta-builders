<?php

namespace App\Models;

use App\Enums\BudgetBand;
use App\Enums\CoverageOutcome;
use App\Enums\CustomerType;
use App\Enums\LeadKind;
use App\Enums\LeadStatus;
use App\Enums\LeadTimeframe;
use App\Models\Concerns\RecordsAdminActivity;
use Carbon\CarbonImmutable;
use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * @property int $id
 * @property string $reference
 * @property LeadStatus $status
 * @property LeadKind $kind
 * @property CustomerType|null $customer_type null on callback requests
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string|null $preferred_contact_method
 * @property string|null $postcode optional on callback requests
 * @property string|null $callback_slot
 * @property CoverageOutcome|null $coverage_outcome
 * @property BudgetBand|null $budget_band
 * @property LeadTimeframe|null $timeframe
 * @property CarbonImmutable|null $contact_consent_at
 * @property CarbonImmutable|null $marketing_consent_at
 * @property CarbonImmutable|null $contacted_at
 * @property CarbonImmutable|null $closed_at
 * @property CarbonImmutable|null $anonymised_at
 * @property CarbonImmutable|null $created_at
 *
 * A quote or callback request. Contains personal data: attachments are stored on the private disk.
 */
#[Fillable([
    'status', 'kind', 'customer_type', 'service_id', 'similar_project_id', 'assigned_to',
    'name', 'email', 'phone', 'preferred_contact_method', 'callback_slot', 'postcode', 'address',
    'coverage_outcome', 'coverage_rule_id',
    'description', 'budget_band', 'timeframe', 'estimate_low', 'estimate_high', 'estimate_inputs',
    'landing_page', 'referrer', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content',
    'ip_address', 'user_agent',
    'contact_consent_at', 'marketing_consent_at', 'privacy_notice_version',
    'internal_notes', 'contacted_at', 'closed_at',
])]
class Lead extends Model implements HasMedia
{
    /** @use HasFactory<LeadFactory> */
    use HasFactory, InteractsWithMedia, RecordsAdminActivity, SoftDeletes;

    /** Characters used in references; excludes 0/O and 1/I to avoid misreading over the phone. */
    private const string REFERENCE_ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'new',
        'kind' => 'quote',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => LeadStatus::class,
            'kind' => LeadKind::class,
            'customer_type' => CustomerType::class,
            'coverage_outcome' => CoverageOutcome::class,
            'budget_band' => BudgetBand::class,
            'timeframe' => LeadTimeframe::class,
            'estimate_low' => 'decimal:2',
            'estimate_high' => 'decimal:2',
            'estimate_inputs' => 'array',
            'contact_consent_at' => 'datetime',
            'marketing_consent_at' => 'datetime',
            'contacted_at' => 'datetime',
            'closed_at' => 'datetime',
            'anonymised_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Lead $lead): void {
            $lead->reference ??= static::generateReference();
            $lead->postcode = filled($lead->postcode) ? static::formatPostcode($lead->postcode) : null;
        });

        // Pipeline dates follow the status: first contact, and closing
        // (won, lost or spam; cleared if the lead is reopened).
        static::saving(function (Lead $lead): void {
            if (! $lead->isDirty('status')) {
                return;
            }

            if ($lead->status !== LeadStatus::New && $lead->contacted_at === null && $lead->status !== LeadStatus::Spam) {
                $lead->contacted_at = now();
            }

            $lead->closed_at = $lead->status->isClosed() ? ($lead->closed_at ?? now()) : null;
        });
    }

    /**
     * A unique, non-sequential reference such as "SB-2611-7K3QD".
     */
    public static function generateReference(): string
    {
        do {
            $suffix = '';
            for ($i = 0; $i < 5; $i++) {
                $suffix .= self::REFERENCE_ALPHABET[random_int(0, strlen(self::REFERENCE_ALPHABET) - 1)];
            }
            $reference = 'SB-'.now()->format('ym').'-'.$suffix;
        } while (static::withTrashed()->where('reference', $reference)->exists());

        return $reference;
    }

    /**
     * Upper-case with a single space before the inward code, e.g. "lu12ab" → "LU1 2AB".
     */
    public static function formatPostcode(string $postcode): string
    {
        $compact = strtoupper((string) preg_replace('/\s+/', '', $postcode));

        if (strlen($compact) < 5) {
            return $compact;
        }

        return Str::substr($compact, 0, -3).' '.Str::substr($compact, -3);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('attachments')
            ->useDisk('local')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif', 'application/pdf']);
    }

    /**
     * Review links sent to this customer, newest first.
     *
     * @return HasMany<ReviewInvite, $this>
     */
    public function reviewInvites(): HasMany
    {
        return $this->hasMany(ReviewInvite::class)->latest('id');
    }

    /**
     * Reviews this customer sent through an invite link.
     *
     * @return HasMany<Testimonial, $this>
     */
    public function testimonials(): HasMany
    {
        return $this->hasMany(Testimonial::class);
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * The project page the visitor came from ("Planning a similar project?").
     *
     * @return BelongsTo<Project, $this>
     */
    public function similarProject(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'similar_project_id')->withoutGlobalScopes();
    }

    /**
     * @return BelongsTo<CoverageRule, $this>
     */
    public function coverageRule(): BelongsTo
    {
        return $this->belongsTo(CoverageRule::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
