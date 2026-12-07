<?php

namespace App\Support\Reviews;

use App\Enums\ReviewRejectionReason;
use App\Enums\ReviewStatus;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Publishing or turning down a review. A review is never turned down for its
 * rating or for criticism: rejecting needs one of the objective
 * ReviewRejectionReason cases, which is recorded with who decided and when.
 */
final class ReviewModeration
{
    /**
     * Publish the review, with the chosen photos (only if the customer agreed
     * to their photos being shown); photos not chosen are deleted.
     *
     * @param  list<int>  $photoIds  media IDs from the submitted photos
     */
    public static function approve(Testimonial $testimonial, ?User $moderator, array $photoIds = []): void
    {
        DB::transaction(function () use ($testimonial, $moderator, $photoIds): void {
            $testimonial->forceFill([
                'status' => ReviewStatus::Published,
                'rejection_reason' => null,
                'moderated_by' => $moderator?->id,
                'moderated_at' => now(),
            ])->save();

            ReviewPhotos::publish($testimonial, $testimonial->photo_consent_at !== null ? $photoIds : []);
        });
    }

    /**
     * Turn the review down, or withdraw it once published. Its photos, public
     * and awaiting approval, are deleted.
     */
    public static function reject(Testimonial $testimonial, ?User $moderator, ReviewRejectionReason $reason): void
    {
        DB::transaction(function () use ($testimonial, $moderator, $reason): void {
            $testimonial->forceFill([
                'status' => ReviewStatus::Rejected,
                'rejection_reason' => $reason,
                'moderated_by' => $moderator?->id,
                'moderated_at' => now(),
                'is_featured' => false,
            ])->save();

            ReviewPhotos::discardSubmitted($testimonial);
            $testimonial->clearMediaCollection(Testimonial::PHOTOS);
        });
    }
}
