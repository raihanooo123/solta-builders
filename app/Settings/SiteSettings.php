<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Site-wide behaviour toggles managed in the admin.
 */
class SiteSettings extends Settings
{
    /** The portfolio page stays hidden until at least this many projects are published. */
    public int $portfolio_min_projects;

    public bool $estimator_enabled;

    public string $cta_label;

    /** Default radius (miles) used when creating radius coverage rules. */
    public int $coverage_radius_miles;

    public ?string $analytics_id;

    public static function group(): string
    {
        return 'site';
    }
}
