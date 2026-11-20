<?php

namespace App\Console\Commands;

use App\Models\Brand;
use App\Support\Seo\ShareImage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('solta:logo-variants')]
#[Description('Regenerate the light and dark versions of logos uploaded on a solid background, and the fallback share image')]
class LogoVariantsCommand extends Command
{
    public function handle(): int
    {
        $brand = Brand::current();

        if (! $brand->exists) {
            $this->components->warn('No brand record yet: run the seeders first.');

            return self::SUCCESS;
        }

        foreach ([Brand::LOGO_STACKED, Brand::LOGO_HORIZONTAL, Brand::LOGO_MARK] as $collection) {
            $logo = $brand->getFirstMedia($collection);

            if ($logo === null) {
                continue;
            }

            $brand->syncVariants($logo);
            $this->components->info($logo->getCustomProperty('has_opaque_background')
                ? "{$collection}: light and dark versions generated."
                : "{$collection}: already transparent, no versions needed.");
        }

        $this->components->info(ShareImage::regenerateFallback($brand)
            ? 'Fallback share image generated.'
            : 'No logo: no fallback share image.');

        return self::SUCCESS;
    }
}
