<?php

namespace Database\Seeders;

use App\Enums\AreaType;
use App\Models\Area;
use Illuminate\Database\Seeder;

/**
 * Region → county → town hierarchy for London & the Home Counties.
 *
 * Every area is seeded with `show_page = false`: a page should only be switched on
 * once it has genuinely local content, to avoid thin doorway pages.
 */
class AreaSeeder extends Seeder
{
    /**
     * Each town's main postcode district, placing it on the coverage map
     * (looked up when saved). Only filled in where an editor has not set one.
     */
    private const array TOWN_DISTRICTS = [
        'luton' => 'LU1', 'dunstable' => 'LU6', 'houghton-regis' => 'LU5', 'leighton-buzzard' => 'LU7',
        'bedford' => 'MK40', 'ampthill' => 'MK45', 'st-albans' => 'AL1', 'harpenden' => 'AL5', 'hitchin' => 'SG5',
        'stevenage' => 'SG1', 'hemel-hempstead' => 'HP1', 'watford' => 'WD17', 'welwyn-garden-city' => 'AL8',
        'hatfield' => 'AL10', 'berkhamsted' => 'HP4', 'milton-keynes' => 'MK9', 'aylesbury' => 'HP20',
        'high-wycombe' => 'HP11', 'amersham' => 'HP6', 'beaconsfield' => 'HP9', 'slough' => 'SL1', 'windsor' => 'SL4',
        'maidenhead' => 'SL6', 'reading' => 'RG1', 'chelmsford' => 'CM1', 'brentwood' => 'CM14', 'harlow' => 'CM20',
        'sevenoaks' => 'TN13', 'dartford' => 'DA1', 'tunbridge-wells' => 'TN1', 'guildford' => 'GU1', 'woking' => 'GU21',
        'epsom' => 'KT17',
    ];

    public function run(): void
    {
        $this->area(AreaType::Region, 'London', 'london', null, 0);

        $homeCounties = $this->area(AreaType::Region, 'Home Counties', 'home-counties', null, 1);

        /** @var array<string, array{slug: string, towns: array<string, string>}> $counties */
        $counties = [
            'Bedfordshire' => ['slug' => 'bedfordshire', 'towns' => [
                'Luton' => 'luton', 'Dunstable' => 'dunstable', 'Houghton Regis' => 'houghton-regis',
                'Leighton Buzzard' => 'leighton-buzzard', 'Bedford' => 'bedford', 'Ampthill' => 'ampthill',
            ]],
            'Hertfordshire' => ['slug' => 'hertfordshire', 'towns' => [
                'St Albans' => 'st-albans', 'Harpenden' => 'harpenden', 'Hitchin' => 'hitchin',
                'Stevenage' => 'stevenage', 'Hemel Hempstead' => 'hemel-hempstead', 'Watford' => 'watford',
                'Welwyn Garden City' => 'welwyn-garden-city', 'Hatfield' => 'hatfield', 'Berkhamsted' => 'berkhamsted',
            ]],
            'Buckinghamshire' => ['slug' => 'buckinghamshire', 'towns' => [
                'Milton Keynes' => 'milton-keynes', 'Aylesbury' => 'aylesbury', 'High Wycombe' => 'high-wycombe',
                'Amersham' => 'amersham', 'Beaconsfield' => 'beaconsfield',
            ]],
            'Berkshire' => ['slug' => 'berkshire', 'towns' => [
                'Slough' => 'slough', 'Windsor' => 'windsor', 'Maidenhead' => 'maidenhead', 'Reading' => 'reading',
            ]],
            'Essex' => ['slug' => 'essex', 'towns' => [
                'Chelmsford' => 'chelmsford', 'Brentwood' => 'brentwood', 'Harlow' => 'harlow',
            ]],
            'Kent' => ['slug' => 'kent', 'towns' => [
                'Sevenoaks' => 'sevenoaks', 'Dartford' => 'dartford', 'Tunbridge Wells' => 'tunbridge-wells',
            ]],
            'Surrey' => ['slug' => 'surrey', 'towns' => [
                'Guildford' => 'guildford', 'Woking' => 'woking', 'Epsom' => 'epsom',
            ]],
        ];

        $countyOrder = 0;
        foreach ($counties as $countyName => $county) {
            $countyArea = $this->area(AreaType::County, $countyName, $county['slug'], $homeCounties->id, $countyOrder++);

            $townOrder = 0;
            foreach ($county['towns'] as $townName => $townSlug) {
                $this->area(AreaType::Town, $townName, $townSlug, $countyArea->id, $townOrder++);
            }
        }

    }

    private function area(AreaType $type, string $name, string $slug, ?int $parentId, int $sortOrder): Area
    {
        $area = Area::query()->firstOrNew(['slug' => $slug]);

        $area->fill([
            'type' => $type,
            'name' => $name,
            'parent_id' => $parentId,
            'sort_order' => $sortOrder,
            'is_demo' => false,
        ]);

        // Never switch a page off that an editor has switched on.
        if (! $area->exists) {
            $area->show_page = false;
        }

        if (blank($area->map_postcode) && isset(self::TOWN_DISTRICTS[$slug])) {
            $area->map_postcode = self::TOWN_DISTRICTS[$slug];
        }

        $area->save();

        return $area;
    }
}
