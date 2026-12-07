<?php

namespace App\Support\Reviews;

use App\Enums\LeadStatus;
use App\Mail\ReviewInvitation;
use App\Models\Lead;
use App\Models\ReviewInvite;
use App\Models\User;
use App\Settings\SiteSettings;
use App\Support\Admin\ActivityLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Sending and cancelling review invites from a lead. Sending again cancels
 * any link still open, so a customer only ever has one working link (the
 * token is not stored, so an old email cannot be re-sent).
 */
final class ReviewInvites
{
    public function __construct(private SiteSettings $site) {}

    /**
     * Won, with an email address, not anonymised and not already reviewed.
     */
    public static function canInvite(Lead $lead): bool
    {
        return $lead->status === LeadStatus::Won
            && filled($lead->email)
            && $lead->anonymised_at === null
            && ! $lead->trashed()
            && ! $lead->testimonials()->exists();
    }

    public function send(Lead $lead, ?User $sender = null): ReviewInvite
    {
        if (! self::canInvite($lead)) {
            throw new \LogicException('This lead cannot be sent a review invite.');
        }

        $token = ReviewInvite::newToken();

        $invite = DB::transaction(function () use ($lead, $sender, $token): ReviewInvite {
            $this->cancelOpen($lead);

            return ReviewInvite::query()->create([
                'lead_id' => $lead->id,
                'sent_by' => $sender?->id,
                'token_hash' => ReviewInvite::hashToken($token),
                'expires_at' => now()->addDays(max(1, $this->site->review_invite_days))->endOfDay(),
            ]);
        });

        Mail::to((string) $lead->email, $lead->name)->queue((new ReviewInvitation($lead, $token, $invite->expires_at))->afterCommit());
        ActivityLog::record('sent review invite', $lead);

        return $invite;
    }

    /**
     * Cancel every link for this lead that still works.
     */
    public function cancelOpen(Lead $lead): int
    {
        return ReviewInvite::query()->whereBelongsTo($lead)->open()->update(['cancelled_at' => now()]);
    }
}
