<?php

namespace App\Support\Protection;

use App\Actions\Site\BuildTrustSummary;
use App\Data\Protection\GuaranteeData;
use App\Data\Protection\InsuranceCoverData;
use App\Data\Protection\ProtectionSummaryData;
use App\Models\Accreditation;
use App\Models\Guarantee;
use App\Models\InsurancePolicy;
use App\Support\Markdown;
use App\Support\PublicCache;

/**
 * What protects a customer: published guarantees, insurance shown on the site
 * and current memberships, all only while current. /your-protection exists
 * only while at least one of them does; until then the route returns 404 and
 * its links and sitemap entry are left out.
 */
final class Protection
{
    /** Page key of /your-protection's sections. */
    public const string PAGE = 'protection';

    public static function available(): bool
    {
        return (bool) PublicCache::remember('protection.available', fn (): bool => Guarantee::query()->visibleOnSite()->exists()
            || InsurancePolicy::query()->visibleOnSite()->exists()
            || Accreditation::query()->visibleOnSite()->exists());
    }

    public static function href(): ?string
    {
        return self::available() ? route('protection.index', absolute: false) : null;
    }

    public static function summary(): ProtectionSummaryData
    {
        return new ProtectionSummaryData(
            guarantees: self::guarantees(),
            insurance: self::insurance(),
            accreditations: BuildTrustSummary::accreditations(),
            href: self::href(),
        );
    }

    public static function isEmpty(ProtectionSummaryData $summary): bool
    {
        return $summary->guarantees === [] && $summary->insurance === [] && $summary->accreditations === [];
    }

    /**
     * @return array<int, GuaranteeData>
     */
    private static function guarantees(): array
    {
        return Guarantee::query()->visibleOnSite()->with('media')->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (Guarantee $guarantee): GuaranteeData => new GuaranteeData(
                name: $guarantee->name,
                typeLabel: $guarantee->type->getLabel(),
                summary: $guarantee->summary,
                termsHtml: filled($guarantee->terms) ? Markdown::toHtml((string) $guarantee->terms) : null,
                duration: $guarantee->durationLabel(),
                provider: $guarantee->provider ?: null,
                providerUrl: $guarantee->provider_url ?: null,
                reference: $guarantee->reference ?: null,
                termsDocumentUrl: $guarantee->getFirstMediaUrl(Guarantee::TERMS_DOCUMENT) ?: null,
            ))
            ->values()
            ->all();
    }

    /**
     * @return array<int, InsuranceCoverData>
     */
    private static function insurance(): array
    {
        return InsurancePolicy::query()->visibleOnSite()->with('media')->orderByDesc('cover_amount')->get()
            ->map(function (InsurancePolicy $policy): InsuranceCoverData {
                $public = $policy->hasPublicCertificate();

                return new InsuranceCoverData(
                    label: $policy->type->getLabel(),
                    insurer: $policy->insurer,
                    cover: (float) $policy->cover_amount > 0 ? BuildTrustSummary::formatCover((float) $policy->cover_amount) : null,
                    summary: $policy->public_summary ?: __('site.protection.insurance_summaries.'.$policy->type->value),
                    validUntil: $policy->expires_at->translatedFormat('j F Y'),
                    policyNumber: $public && filled($policy->policy_number) ? $policy->policy_number : null,
                    certificateUrl: $public ? route('insurance.certificate', $policy, absolute: false) : null,
                );
            })
            ->values()
            ->all();
    }
}
