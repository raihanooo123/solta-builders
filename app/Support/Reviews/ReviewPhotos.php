<?php

namespace App\Support\Reviews;

use App\Models\Testimonial;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Image;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Customer review photos. Every upload is re-encoded before it is stored, so
 * EXIF data (GPS position of the customer's home, camera serial, dates) is
 * removed; the picture is turned upright first. Photos stay on the private
 * disk until approved, when a copy goes to the public collection.
 */
final class ReviewPhotos
{
    /** Longest side kept for the stored original. */
    public const int MAX_DIMENSION = 2400;

    /** Recorded as the image source, as every public image needs one. */
    public const string SOURCE = 'Customer photo, submitted with their review';

    public static function storeSubmitted(Testimonial $testimonial, UploadedFile $file): Media
    {
        $extension = match ($file->getMimeType()) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
        $clean = self::temporaryPath($extension);

        try {
            Image::load($file->getRealPath())
                ->fit(Fit::Max, self::MAX_DIMENSION, self::MAX_DIMENSION)
                ->save($clean);

            return $testimonial->addMedia($clean)
                ->usingFileName(uniqid('review-', true).'.'.$extension)
                ->toMediaCollection(Testimonial::SUBMITTED_PHOTOS);
        } finally {
            File::delete($clean);
        }
    }

    /**
     * Publish the chosen submitted photos and delete the rest.
     *
     * @param  list<int>  $approvedIds  media IDs from the submitted collection
     */
    public static function publish(Testimonial $testimonial, array $approvedIds): void
    {
        $alt = __('site.reviews.photo_alt', ['name' => $testimonial->author_name]);

        foreach ($testimonial->getMedia(Testimonial::SUBMITTED_PHOTOS) as $media) {
            if (in_array($media->id, $approvedIds, true)) {
                $copy = $media->copy($testimonial, Testimonial::PHOTOS);
                $copy->setCustomProperty('alt', $alt)
                    ->setCustomProperty('source', self::SOURCE)
                    ->save();
            }

            $media->delete();
        }
    }

    public static function discardSubmitted(Testimonial $testimonial): void
    {
        $testimonial->clearMediaCollection(Testimonial::SUBMITTED_PHOTOS);
    }

    private static function temporaryPath(string $extension): string
    {
        $directory = storage_path('app/private/review-uploads');
        File::ensureDirectoryExists($directory);

        return $directory.'/'.bin2hex(random_bytes(16)).'.'.$extension;
    }
}
