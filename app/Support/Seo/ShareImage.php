<?php

namespace App\Support\Seo;

use App\Data\ShareImageData;
use App\Models\Brand;
use App\Settings\CompanySettings;
use App\Support\PublicCache;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The site-wide social sharing image: the one uploaded in the admin (cropped
 * to 1200×630), else the generated emerald/logo card, else none.
 */
final class ShareImage
{
    public function __construct(private CompanySettings $company) {}

    public function current(): ?ShareImageData
    {
        /** @var array<string, mixed>|null $cached */
        $cached = PublicCache::remember('seo.share-image', fn (): ?array => $this->resolve()?->toArray());

        return $cached === null ? null : ShareImageData::from($cached);
    }

    /**
     * Rebuild the generated fallback from the current logo (or remove it when
     * there is no logo). Returns whether an image now exists.
     */
    public static function regenerateFallback(Brand $brand): bool
    {
        $brand->load('media'); // logo variants may have just been added
        $path = ShareImageGenerator::make($brand);

        if ($path === null) {
            $brand->clearMediaCollection(Brand::SHARE_IMAGE_GENERATED);

            return false;
        }

        $brand->addMedia($path)
            ->usingFileName('share-image.jpg')
            ->toMediaCollection(Brand::SHARE_IMAGE_GENERATED);

        return true;
    }

    public function hasUpload(): bool
    {
        return $this->uploaded() !== null;
    }

    private function resolve(): ?ShareImageData
    {
        $alt = __('site.meta.share_image_alt', ['company' => $this->company->trading_name]);
        $uploaded = $this->uploaded();

        if ($uploaded !== null) {
            return new ShareImageData(
                url: $uploaded->getFullUrl('og'),
                width: ShareImageGenerator::WIDTH,
                height: ShareImageGenerator::HEIGHT,
                alt: (string) ($uploaded->getCustomProperty('alt') ?: $alt),
            );
        }

        $generated = Brand::current()->getFirstMedia(Brand::SHARE_IMAGE_GENERATED);

        return $generated === null ? null : new ShareImageData(
            url: $generated->getFullUrl(),
            width: ShareImageGenerator::WIDTH,
            height: ShareImageGenerator::HEIGHT,
            alt: $alt,
        );
    }

    private function uploaded(): ?Media
    {
        $media = Brand::current()->getFirstMedia(Brand::SHARE_IMAGE);

        return $media !== null && $media->hasGeneratedConversion('og') ? $media : null;
    }
}
