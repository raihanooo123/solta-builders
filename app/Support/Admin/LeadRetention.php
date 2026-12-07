<?php

namespace App\Support\Admin;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\ReviewInvite;
use App\Settings\SiteSettings;
use App\Support\Postcodes\Postcode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * UK GDPR storage limitation for quote requests (run daily; periods in Site
 * settings, stated in the privacy notice):
 *
 * - spam: deleted permanently, with attachments, after `retention_spam_days`;
 * - lost, or still open with no change for `retention_lost_months`
 *   (closed without a win): anonymised after that many months;
 * - won: anonymised `retention_won_years` after closing.
 *
 * Anonymising removes name, email, phone, address, the description,
 * attachments, IP address, browser details and internal notes, and cuts the
 * postcode to its district (e.g. "LU1"). Service, status, dates, budget,
 * estimate and campaign fields stay for reporting. Open review links are
 * cancelled; published reviews stay (the customer consented to publication)
 * and keep their verified mark. Activity log entries
 * about the lead are deleted in both cases.
 */
final class LeadRetention
{
    public function __construct(private SiteSettings $settings) {}

    /**
     * @return array{deleted: int, anonymised: int}
     */
    public function run(): array
    {
        $deleted = 0;
        $anonymised = 0;

        $this->spamDue()->each(function (Lead $lead) use (&$deleted): void {
            $this->delete($lead);
            $deleted++;
        });

        $this->anonymisationDue()->each(function (Lead $lead) use (&$anonymised): void {
            $this->anonymise($lead);
            $anonymised++;
        });

        if ($deleted + $anonymised > 0) {
            ActivityLog::record('lead retention', properties: ['deleted' => $deleted, 'anonymised' => $anonymised]);
        }

        return ['deleted' => $deleted, 'anonymised' => $anonymised];
    }

    /**
     * @return Builder<Lead>
     */
    public function spamDue(): Builder
    {
        $cutoff = now()->subDays($this->settings->retention_spam_days);

        return Lead::query()->withTrashed()
            ->where('status', LeadStatus::Spam)
            ->where(fn (Builder $query) => $query->where('closed_at', '<=', $cutoff)
                ->orWhere(fn (Builder $query) => $query->whereNull('closed_at')->where('updated_at', '<=', $cutoff)));
    }

    /**
     * @return Builder<Lead>
     */
    public function anonymisationDue(): Builder
    {
        $lost = now()->subMonths($this->settings->retention_lost_months);
        $won = now()->subYears($this->settings->retention_won_years);
        $open = [LeadStatus::New, LeadStatus::Contacted, LeadStatus::SiteVisitBooked, LeadStatus::Quoted];

        return Lead::query()->withTrashed()
            ->whereNull('anonymised_at')
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $query) => $query->where('status', LeadStatus::Lost)->where(fn (Builder $query) => $query
                    ->where('closed_at', '<=', $lost)->orWhere(fn (Builder $query) => $query->whereNull('closed_at')->where('updated_at', '<=', $lost))))
                ->orWhere(fn (Builder $query) => $query->whereIn('status', $open)->where('updated_at', '<=', $lost))
                ->orWhere(fn (Builder $query) => $query->where('status', LeadStatus::Won)->where(fn (Builder $query) => $query
                    ->where('closed_at', '<=', $won)->orWhere(fn (Builder $query) => $query->whereNull('closed_at')->where('updated_at', '<=', $won)))));
    }

    public function anonymise(Lead $lead): void
    {
        DB::transaction(function () use ($lead): void {
            $lead->clearMediaCollection('attachments');

            // Any review link still open stops working (it was addressed to the customer).
            ReviewInvite::query()->where('lead_id', $lead->getKey())->open()->update(['cancelled_at' => now()]);

            // Query update: no model events, so nothing personal is logged on the way out.
            Lead::query()->withTrashed()->whereKey($lead->getKey())->update([
                'name' => null,
                'email' => null,
                'phone' => null,
                'address' => null,
                'postcode' => Postcode::parse($lead->postcode)->district ?? null,
                'description' => null,
                'ip_address' => null,
                'user_agent' => null,
                'internal_notes' => null,
                'anonymised_at' => now(),
            ]);

            ActivityLog::forgetLead($lead);
        });
    }

    public function delete(Lead $lead): void
    {
        DB::transaction(function () use ($lead): void {
            $lead->clearMediaCollection('attachments');
            ActivityLog::forgetLead($lead);
            Lead::withoutEvents(fn () => $lead->forceDelete());
        });
    }
}
