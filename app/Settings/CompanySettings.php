<?php

namespace App\Settings;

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

    /** @var list<array{days: string, hours: string}> */
    public array $opening_hours;

    /** @var array<string, string> Network key => profile URL */
    public array $socials;

    public static function group(): string
    {
        return 'company';
    }
}
