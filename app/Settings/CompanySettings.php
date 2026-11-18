<?php

namespace App\Settings;

use App\Models\Brand;
use Spatie\LaravelSettings\Settings;

/**
 * Legal and contact details shown in the header, footer and structured data.
 */
class CompanySettings extends Settings
{
    public string $legal_name;

    public string $trading_name;

    public string $company_number;

    public string $place_of_registration;

    public ?string $registered_office;

    public ?string $vat_number;

    public ?string $phone;

    public ?string $whatsapp;

    public ?string $email;

    public string $base_town;

    public ?string $base_postcode;

    public string $service_area_label;

    /**
     * Each item has `days` and `hours` keys, e.g. ['days' => 'Mon–Fri', 'hours' => '8am–6pm'].
     *
     * Typed with @phpstan-var because spatie/laravel-settings reads @var to build
     * per-item casts and fails on typed arrays.
     *
     * @phpstan-var list<array{days: string, hours: string}>
     */
    public array $opening_hours;

    /**
     * Network key => profile URL, e.g. ['facebook' => 'https://…'].
     *
     * @phpstan-var array<string, string>
     */
    public array $socials;

    /**
     * The logo files (stacked, horizontal, mark) belonging to these settings.
     */
    public function brand(): Brand
    {
        return Brand::current();
    }

    public static function group(): string
    {
        return 'company';
    }
}
