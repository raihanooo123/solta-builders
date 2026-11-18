<?php

namespace Database\Seeders;

use App\Enums\CoverageOutcome;
use App\Enums\CoverageRuleType;
use App\Models\Area;
use App\Models\CoverageRule;
use Illuminate\Database\Seeder;

/**
 * Starting coverage rules for the postcode checker. Review and adjust in the admin.
 *
 * - Core postcode areas (London and those nearest Luton) are "covered".
 * - Outer Home Counties postcode areas are "by arrangement".
 * - Anything unmatched falls through to "not covered" in the checker.
 */
class CoverageRuleSeeder extends Seeder
{
    public function run(): void
    {
        $london = Area::query()->where('slug', 'london')->value('id');
        $bedfordshire = Area::query()->where('slug', 'bedfordshire')->value('id');
        $hertfordshire = Area::query()->where('slug', 'hertfordshire')->value('id');
        $buckinghamshire = Area::query()->where('slug', 'buckinghamshire')->value('id');
        $berkshire = Area::query()->where('slug', 'berkshire')->value('id');
        $essex = Area::query()->where('slug', 'essex')->value('id');
        $kent = Area::query()->where('slug', 'kent')->value('id');
        $surrey = Area::query()->where('slug', 'surrey')->value('id');

        /** @var array<string, array{0: CoverageOutcome, 1: int|null, 2: string}> $postcodeAreas */
        $postcodeAreas = [
            // Nearest Luton
            'LU' => [CoverageOutcome::Covered, $bedfordshire, 'Luton'],
            'AL' => [CoverageOutcome::Covered, $hertfordshire, 'St Albans'],
            'SG' => [CoverageOutcome::Covered, $hertfordshire, 'Stevenage'],
            'HP' => [CoverageOutcome::Covered, $hertfordshire, 'Hemel Hempstead'],
            'WD' => [CoverageOutcome::Covered, $hertfordshire, 'Watford'],
            'MK' => [CoverageOutcome::Covered, $buckinghamshire, 'Milton Keynes'],
            'EN' => [CoverageOutcome::Covered, $hertfordshire, 'Enfield'],

            // London
            'E' => [CoverageOutcome::Covered, $london, 'East London'],
            'EC' => [CoverageOutcome::Covered, $london, 'East Central London'],
            'N' => [CoverageOutcome::Covered, $london, 'North London'],
            'NW' => [CoverageOutcome::Covered, $london, 'North West London'],
            'SE' => [CoverageOutcome::Covered, $london, 'South East London'],
            'SW' => [CoverageOutcome::Covered, $london, 'South West London'],
            'W' => [CoverageOutcome::Covered, $london, 'West London'],
            'WC' => [CoverageOutcome::Covered, $london, 'West Central London'],
            'HA' => [CoverageOutcome::Covered, $london, 'Harrow'],
            'UB' => [CoverageOutcome::Covered, $london, 'Southall'],
            'TW' => [CoverageOutcome::Covered, $london, 'Twickenham'],
            'KT' => [CoverageOutcome::Covered, $london, 'Kingston upon Thames'],
            'SM' => [CoverageOutcome::Covered, $london, 'Sutton'],
            'CR' => [CoverageOutcome::Covered, $london, 'Croydon'],
            'BR' => [CoverageOutcome::Covered, $london, 'Bromley'],
            'IG' => [CoverageOutcome::Covered, $london, 'Ilford'],
            'RM' => [CoverageOutcome::Covered, $london, 'Romford'],

            // Outer Home Counties
            'SL' => [CoverageOutcome::OnRequest, $berkshire, 'Slough'],
            'RG' => [CoverageOutcome::OnRequest, $berkshire, 'Reading'],
            'CM' => [CoverageOutcome::OnRequest, $essex, 'Chelmsford'],
            'SS' => [CoverageOutcome::OnRequest, $essex, 'Southend-on-Sea'],
            'DA' => [CoverageOutcome::OnRequest, $kent, 'Dartford'],
            'ME' => [CoverageOutcome::OnRequest, $kent, 'Medway'],
            'TN' => [CoverageOutcome::OnRequest, $kent, 'Tonbridge'],
            'GU' => [CoverageOutcome::OnRequest, $surrey, 'Guildford'],
            'RH' => [CoverageOutcome::OnRequest, $surrey, 'Redhill'],
        ];

        foreach ($postcodeAreas as $code => [$outcome, $areaId, $label]) {
            CoverageRule::query()->updateOrCreate(
                ['type' => CoverageRuleType::PostcodeArea, 'value' => $code],
                [
                    'outcome' => $outcome,
                    'priority' => $outcome === CoverageOutcome::Covered ? 10 : 5,
                    'area_id' => $areaId,
                    'label' => "{$code} – {$label}",
                    'is_active' => true,
                    'is_demo' => false,
                ],
            );
        }
    }
}
