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

    /**
     * Whether the company charges VAT. Estimates say "including VAT at 20%"
     * when true and "No VAT is charged" when false. The launch check blocks
     * true without a VAT number.
     */
    public bool $vat_registered;

    public ?string $phone;

    public ?string $whatsapp;

    public ?string $email;

    public string $base_town;

    public ?string $base_postcode;

    public string $service_area_label;

    /**
     * One entry per day: `day` (Weekday value), `closed`, and `periods` of
     * `opens`/`closes` 24-hour times (more than one period for split hours).
     * Read through App\Support\OpeningHours, which ignores invalid entries.
     *
     * Typed with @phpstan-var because spatie/laravel-settings reads @var to build
     * per-item casts and fails on typed arrays.
     *
     * @phpstan-var list<array{day: string, closed: bool, periods: list<array{opens: string, closes: string}>}>
     */
    public array $opening_hours;

    /**
     * Dates the office is closed (bank holidays, Christmas): `date` (Y-m-d)
     * and an optional `label`. The open/closed status treats them as closed.
     *
     * @phpstan-var list<array{date: string, label?: string|null}>
     */
    public array $closures;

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
