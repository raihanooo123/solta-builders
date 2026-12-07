<?php

namespace App\Actions\Site;

use App\Data\TrustAccreditationData;
use App\Data\TrustInsuranceData;
use App\Data\TrustSummaryData;
use App\Models\Accreditation;
use App\Models\InsurancePolicy;
use App\Models\Testimonial;
use App\Settings\CompanySettings;

/**
 * Collects the trust signals shown in the TrustStrip: review rating, current
 * accreditations, current insurance and the coverage statement.
 */
class BuildTrustSummary
{
    public function __construct(private CompanySettings $company) {}

    public function handle(): TrustSummaryData
    {
        $ratings = Testimonial::query()->published()->whereNotNull('rating');

        $accreditations = self::accreditations();

        $insurance = InsurancePolicy::query()
            ->visibleOnSite()
            ->orderByDesc('cover_amount')
            ->get()
            ->map(fn (InsurancePolicy $policy): TrustInsuranceData => new TrustInsuranceData(
                label: $policy->type->getLabel(),
                cover: self::formatCover((float) $policy->cover_amount),
            ))
            ->values()
            ->all();

        $count = (clone $ratings)->count();

        return new TrustSummaryData(
            averageRating: $count > 0 ? round((float) (clone $ratings)->avg('rating'), 1) : null,
            reviewCount: $count,
            accreditations: $accreditations,
            insurance: $insurance,
            coverageLabel: $this->company->service_area_label,
        );
    }

    /**
     * Current, published memberships in the admin's order.
     *
     * @return array<int, TrustAccreditationData>
     */
    public static function accreditations(): array
    {
        return Accreditation::query()
            ->visibleOnSite()
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Accreditation $accreditation): TrustAccreditationData => new TrustAccreditationData(
                name: $accreditation->name,
                membershipNumber: $accreditation->membership_number,
                verificationUrl: $accreditation->verification_url,
                logoUrl: $accreditation->getFirstMediaUrl('logo') ?: null,
            ))
            ->values()
            ->all();
    }

    /**
     * Short cover amount, e.g. 5000000 → "£5m", 2500000 → "£2.5m", 500000 → "£500k".
     */
    public static function formatCover(float $amount): string
    {
        if ($amount >= 1_000_000) {
            return '£'.rtrim(rtrim(number_format($amount / 1_000_000, 1), '0'), '.').'m';
        }

        if ($amount >= 1_000) {
            return '£'.rtrim(rtrim(number_format($amount / 1_000, 1), '0'), '.').'k';
        }

        return '£'.number_format($amount);
    }
}
