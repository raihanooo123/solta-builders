<?php

namespace App\Data;

use App\Models\Brand;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Logo variants for the front end. Horizontal and mark fall back to the stacked logo
 * until their own files are uploaded; all are null when no logo exists.
 */
#[TypeScript]
class BrandData extends Data
{
    public function __construct(
        public string $name,
        public ?LogoImageData $stacked,
        public ?LogoImageData $horizontal,
        public ?LogoImageData $mark,
    ) {}

    public static function fromBrand(Brand $brand, string $name): self
    {
        $stacked = LogoImageData::forCollection($brand, Brand::LOGO_STACKED);

        $variant = fn (string $collection): ?LogoImageData => LogoImageData::forCollection($brand, $collection)
            ?? LogoImageData::forCollection($brand, Brand::LOGO_STACKED, isFallback: true);

        return new self(
            name: $name,
            stacked: $stacked,
            horizontal: $variant(Brand::LOGO_HORIZONTAL),
            mark: $variant(Brand::LOGO_MARK),
        );
    }
}
