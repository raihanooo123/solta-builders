<?php

namespace App\Actions\Site;

use App\Enums\PageType;
use App\Http\Requests\StoreQuoteRequest;
use App\Mail\LeadConfirmation;
use App\Mail\LeadReceived;
use App\Models\Lead;
use App\Models\Page;
use App\Models\Project;
use App\Settings\SiteSettings;
use App\Support\Admin\NewLeadAlert;
use App\Support\Consent\Consent;
use App\Support\Estimator\EstimateToken;
use App\Support\Postcodes\Postcode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Saves a quote request with its coverage result, consents and attachments
 * (private disk), then queues the company and customer emails. A mail
 * failure never loses the lead: emails are queued after the lead is committed.
 */
class CreateLead
{
    public function __construct(
        private CheckCoverage $checkCoverage,
        private SiteSettings $site,
        private Consent $consent,
    ) {}

    public function __invoke(StoreQuoteRequest $request): Lead
    {
        $data = $request->validated();
        $postcode = Postcode::parse($data['postcode']);
        $coverage = $postcode ? ($this->checkCoverage)($postcode) : null;
        $estimate = EstimateToken::read($data['estimate_token'] ?? null);
        $attributionConsent = $this->consent->granted($request, Consent::ATTRIBUTION);

        $lead = DB::transaction(function () use ($request, $data, $coverage, $estimate, $attributionConsent): Lead {
            $lead = Lead::query()->create([
                'customer_type' => $data['customer_type'],
                'service_id' => $data['service_id'] ?? null,
                'similar_project_id' => filled($data['similar_project'] ?? null)
                    ? Project::query()->published()->where('slug', $data['similar_project'])->value('id')
                    : null,
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'preferred_contact_method' => $data['preferred_contact_method'],
                'postcode' => $data['postcode'],
                'coverage_outcome' => $coverage?->outcome,
                'coverage_rule_id' => $coverage?->rule?->id,
                'description' => $data['description'],
                'budget_band' => $data['budget_band'] ?? null,
                'estimate_low' => $estimate['low'] ?? null,
                'estimate_high' => $estimate['high'] ?? null,
                'estimate_inputs' => $estimate === null ? null : [...$estimate['inputs'], 'vat_registered' => $estimate['vat_registered']],
                'timeframe' => $data['timeframe'] ?? null,
                // Only with "attribution" consent (still given when submitting).
                'landing_page' => $attributionConsent ? ($data['landing_page'] ?? null) : null,
                'referrer' => $attributionConsent ? ($data['referrer'] ?? null) : null,
                'utm_source' => $data['utm_source'] ?? null,
                'utm_medium' => $data['utm_medium'] ?? null,
                'utm_campaign' => $data['utm_campaign'] ?? null,
                'utm_term' => $data['utm_term'] ?? null,
                'utm_content' => $data['utm_content'] ?? null,
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 512),
                'contact_consent_at' => now(),
                'marketing_consent_at' => $request->boolean('marketing_consent') ? now() : null,
                'privacy_notice_version' => self::privacyNoticeVersion(),
            ]);

            foreach ($request->file('attachments', []) as $file) {
                /** @var UploadedFile $file */
                $lead->addMedia($file)
                    ->usingFileName(uniqid('lead-', true).'.'.$file->guessExtension())
                    ->withCustomProperties(['original_name' => mb_substr($file->getClientOriginalName(), 0, 200)])
                    ->toMediaCollection('attachments');
            }

            return $lead;
        });

        foreach ($this->site->lead_notification_emails as $recipient) {
            Mail::to($recipient)->queue((new LeadReceived($lead))->afterCommit());
        }

        Mail::to($lead->email, $lead->name)->queue((new LeadConfirmation($lead))->afterCommit());

        NewLeadAlert::send($lead);

        return $lead;
    }

    /**
     * The privacy notice the customer agreed to: its last review date, or
     * "unpublished" until it is live.
     */
    public static function privacyNoticeVersion(): string
    {
        $notice = Page::query()->where('type', PageType::Legal)->where('slug', 'privacy-notice')->first();

        if ($notice === null || ! $notice->is_published) {
            return 'unpublished';
        }

        return ($notice->last_reviewed_on ?? $notice->updated_at)?->format('Y-m-d') ?? 'published';
    }
}
