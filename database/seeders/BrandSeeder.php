<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;

/**
 * Ensures the brand record exists and, if no stacked logo has been uploaded,
 * attaches the original logo file as a fallback. Never replaces an uploaded logo.
 */
class BrandSeeder extends Seeder
{
    public const string FALLBACK_LOGO = 'brand/solta-logo-original.png';

    public function run(): void
    {
        $brand = Brand::query()->oldest('id')->first() ?? Brand::query()->create();

        if ($brand->hasMedia(Brand::LOGO_STACKED)) {
            return;
        }

        $brand->attachLogo(resource_path(self::FALLBACK_LOGO), Brand::LOGO_STACKED);
    }
}
