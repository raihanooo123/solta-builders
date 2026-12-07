<?php

namespace App\Actions\Site;

use App\Enums\ReviewStatus;
use App\Enums\TestimonialSource;
use App\Http\Requests\StoreReviewRequest;
use App\Mail\ReviewSubmitted;
use App\Models\ReviewInvite;
use App\Models\Testimonial;
use App\Settings\SiteSettings;
use App\Support\Admin\NewReviewAlert;
use App\Support\Reviews\ReviewPhotos;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Saves a review sent through an invite link: verified (tied to the lead),
 * awaiting moderation, with the customer's consent recorded. Photos are kept
 * only with photo consent; without it they are discarded unread. The link
 * is used up in the same transaction, so it cannot be submitted twice.
 */
class SubmitReview
{
    public function __construct(private SiteSettings $site) {}

    /**
     * Null when the link stopped working while the form was open.
     */
    public function __invoke(ReviewInvite $invite, StoreReviewRequest $request): ?Testimonial
    {
        $data = $request->validated();
        $photos = $request->boolean('photo_consent') ? $request->file('photos', []) : [];

        $testimonial = DB::transaction(function () use ($invite, $data, $photos): ?Testimonial {
            $invite = ReviewInvite::query()->lockForUpdate()->find($invite->id);

            if ($invite === null || ! $invite->isOpen()) {
                return null;
            }

            $lead = $invite->lead;

            $testimonial = Testimonial::query()->create([
                'lead_id' => $lead->id,
                'service_id' => $data['service_id'] ?? $lead->service_id,
                'author_name' => self::displayName((string) $lead->name, $data['name_format']),
                'author_location' => filled($data['author_location'] ?? null) ? trim($data['author_location']) : null,
                'body' => trim($data['body']),
                'rating' => (int) $data['rating'],
                'source' => TestimonialSource::Direct,
                'reviewed_on' => now(),
                'status' => ReviewStatus::Pending,
                'verified_at' => now(),
                'review_consent_at' => now(),
                'photo_consent_at' => $photos === [] ? null : now(),
            ]);

            foreach ($photos as $file) {
                /** @var UploadedFile $file */
                ReviewPhotos::storeSubmitted($testimonial, $file);
            }

            $invite->forceFill(['used_at' => now()])->save();

            return $testimonial;
        });

        if ($testimonial === null) {
            return null;
        }

        foreach ($this->site->lead_notification_emails as $recipient) {
            Mail::to($recipient)->queue((new ReviewSubmitted($testimonial))->afterCommit());
        }

        NewReviewAlert::send($testimonial);

        return $testimonial;
    }

    /**
     * "Sam E." (first name and the initial of the last) or the full name, as the customer chose.
     */
    public static function displayName(string $name, string $format): string
    {
        $parts = preg_split('/\s+/', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($format === 'full' || count($parts) < 2) {
            return implode(' ', $parts);
        }

        return $parts[0].' '.mb_strtoupper(mb_substr((string) end($parts), 0, 1)).'.';
    }
}
