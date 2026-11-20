<?php

namespace App\Actions\Site;

use App\Enums\CoverageOutcome;
use App\Enums\CoverageRuleType;
use App\Models\CoverageRule;
use App\Support\Postcodes\Postcode;
use App\Support\Postcodes\PostcodeLookup;
use App\Support\Postcodes\PostcodeLookupResult;

/**
 * Decides whether we cover a postcode. Matching active rules are ranked by
 * priority (higher first), then by how specific they are: district (LU1),
 * area (LU), radius. No match means "by request": we may still help.
 *
 * Radius rules need coordinates from postcodes.io; when it is unavailable,
 * only district and area rules are used.
 */
class CheckCoverage
{
    public function __construct(private PostcodeLookup $lookup) {}

    public function __invoke(Postcode $postcode): CoverageResult
    {
        $lookup = $this->lookup->find($postcode);

        $match = CoverageRule::query()
            ->active()
            ->get()
            ->filter(fn (CoverageRule $rule): bool => $this->matches($rule, $postcode, $lookup))
            ->sortBy([
                fn (CoverageRule $a, CoverageRule $b): int => $b->priority <=> $a->priority,
                fn (CoverageRule $a, CoverageRule $b): int => self::specificity($b) <=> self::specificity($a),
            ])
            ->first();

        return new CoverageResult(
            postcode: $postcode,
            outcome: $match->outcome ?? CoverageOutcome::OnRequest,
            rule: $match,
            lookup: $lookup,
        );
    }

    private function matches(CoverageRule $rule, Postcode $postcode, PostcodeLookupResult $lookup): bool
    {
        return match ($rule->type) {
            CoverageRuleType::PostcodeDistrict => $rule->value === $postcode->district,
            CoverageRuleType::PostcodeArea => $rule->value === $postcode->area,
            CoverageRuleType::Radius => $lookup->hasCoordinates()
                && $rule->centre_latitude !== null && $rule->centre_longitude !== null && $rule->radius_miles !== null
                && self::miles((float) $lookup->latitude, (float) $lookup->longitude, (float) $rule->centre_latitude, (float) $rule->centre_longitude) <= (float) $rule->radius_miles,
        };
    }

    private static function specificity(CoverageRule $rule): int
    {
        return match ($rule->type) {
            CoverageRuleType::PostcodeDistrict => 3,
            CoverageRuleType::PostcodeArea => 2,
            CoverageRuleType::Radius => 1,
        };
    }

    /**
     * Great-circle distance in miles (haversine).
     */
    public static function miles(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 3958.8 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
