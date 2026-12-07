<?php

namespace App\Actions\Site;

use App\Enums\LeadKind;
use App\Http\Requests\StoreCallbackRequest;
use App\Mail\LeadReceived;
use App\Models\Lead;
use App\Settings\SiteSettings;
use App\Support\Admin\NewLeadAlert;
use App\Support\Postcodes\Postcode;
use Illuminate\Support\Facades\Mail;

/**
 * Saves a callback request as a lead (kind "callback") in the same pipeline
 * as quote requests, and tells the company. No email goes to the customer:
 * the reference is shown on the page.
 */
class CreateCallback
{
    public function __construct(
        private CheckCoverage $checkCoverage,
        private SiteSettings $site,
    ) {}

    public function __invoke(StoreCallbackRequest $request): Lead
    {
        $data = $request->validated();
        $postcode = filled($data['postcode'] ?? null) ? Postcode::parse($data['postcode']) : null;
        $coverage = $postcode ? ($this->checkCoverage)($postcode) : null;

        $lead = Lead::query()->create([
            'kind' => LeadKind::Callback,
            'service_id' => $data['service_id'] ?? null,
            'name' => $data['name'],
            'phone' => $data['phone'],
            'preferred_contact_method' => 'phone',
            'callback_slot' => $data['slot'],
            'postcode' => $postcode?->formatted,
            'coverage_outcome' => $coverage?->outcome,
            'coverage_rule_id' => $coverage?->rule?->id,
            'description' => filled($data['note'] ?? null) ? $data['note'] : null,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 512),
            'contact_consent_at' => now(),
            'privacy_notice_version' => CreateLead::privacyNoticeVersion(),
        ]);

        foreach ($this->site->lead_notification_emails as $recipient) {
            Mail::to($recipient)->queue(new LeadReceived($lead));
        }

        NewLeadAlert::send($lead);

        return $lead;
    }
}
