<?php

namespace App\Models;

use App\Enums\CoverageOutcome;
use App\Enums\CoverageRuleType;
use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\IsDemoContent;
use App\Models\Concerns\RecordsAdminActivity;
use App\Support\Postcodes\PostcodeLookup;
use App\Support\Postcodes\PostcodeLookupResult;
use Database\Factories\CoverageRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property CoverageRuleType $type
 * @property string|null $value
 * @property string|null $centre_postcode
 * @property numeric-string|null $centre_latitude
 * @property numeric-string|null $centre_longitude
 * @property numeric-string|null $radius_miles
 * @property numeric-string|null $map_latitude district and area rules: set from postcodes.io on save
 * @property numeric-string|null $map_longitude
 * @property CoverageOutcome $outcome
 * @property int $priority
 * @property string|null $label
 * @property bool $is_active
 *
 * A rule used by the postcode checker (see CheckCoverage): higher priority wins,
 * then the more specific rule (district, area, radius).
 */
#[Fillable([
    'type', 'value', 'centre_postcode', 'centre_latitude', 'centre_longitude', 'radius_miles',
    'outcome', 'priority', 'area_id', 'label', 'notes', 'is_active', 'is_demo',
])]
class CoverageRule extends Model
{
    /** @use HasFactory<CoverageRuleFactory> */
    use FlushesPublicCache, HasFactory, IsDemoContent, RecordsAdminActivity;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CoverageRuleType::class,
            'outcome' => CoverageOutcome::class,
            'centre_latitude' => 'decimal:6',
            'centre_longitude' => 'decimal:6',
            'radius_miles' => 'decimal:2',
            'map_latitude' => 'decimal:6',
            'map_longitude' => 'decimal:6',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (CoverageRule $rule): void {
            if ($rule->value !== null) {
                $rule->value = strtoupper(str_replace(' ', '', $rule->value));
            }

            $rule->locateOnMap();
        });
    }

    /**
     * The rule's dot on the coverage map, looked up (postcodes.io) when the
     * code changes or has no position yet: a district at its centre, a whole
     * postcode area at its first district (see findMapPosition). A radius is drawn from
     * its own centre instead.
     */
    private function locateOnMap(): void
    {
        if ($this->type === CoverageRuleType::Radius || blank($this->value)) {
            $this->map_latitude = null;
            $this->map_longitude = null;

            return;
        }

        if (! $this->isDirty(['type', 'value']) && $this->map_latitude !== null) {
            return;
        }

        $found = $this->findMapPosition();
        $this->setAttribute('map_latitude', $found->latitude);
        $this->setAttribute('map_longitude', $found->longitude);
    }

    /**
     * A postcode area is placed at its first district that exists: most have
     * a "1" (LU1), central London has "1A" (EC1A), and a few start elsewhere
     * (CR0 for Croydon, WD3 for Watford's area).
     */
    private function findMapPosition(): PostcodeLookupResult
    {
        $lookup = app(PostcodeLookup::class);

        if ($this->type !== CoverageRuleType::PostcodeArea) {
            return $lookup->findDistrict((string) $this->value);
        }

        $found = PostcodeLookupResult::notFound();

        foreach (['1', '1A', '0', '2', '3'] as $suffix) {
            $found = $lookup->findDistrict($this->value.$suffix);

            if ($found->hasCoordinates() || ! $found->available) {
                return $found;
            }
        }

        return $found;
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
