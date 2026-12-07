<?php

namespace App\Settings;

use App\Enums\AnalyticsProvider;
use App\Enums\CoverageOutcome;
use Spatie\LaravelSettings\Settings;

/**
 * Site-wide behaviour toggles managed in the admin.
 */
class SiteSettings extends Settings
{
    /** The portfolio page stays hidden until at least this many projects are published. */
    public int $portfolio_min_projects;

    public bool $estimator_enabled;

    public string $cta_label;

    /** Default radius (miles) used when creating radius coverage rules. */
    public int $coverage_radius_miles;

    /** AnalyticsProvider value (cookieless: Plausible or Fathom); null = no analytics. */
    public ?string $analytics_provider;

    /** Plausible: the site's domain. Fathom: the site ID. Null = no analytics. */
    public ?string $analytics_site_id;

    /**
     * Offer the "attribution" consent category: with consent, UTM parameters
     * from any landing page are kept (first-party cookie, 30 days) and sent
     * with a later quote request. Off = only UTM on the quote URL itself.
     */
    public bool $attribution_consent_enabled;

    /** Home page <title>; falls back to the trading name. */
    public ?string $home_title;

    /** Home page meta description; omitted when empty. */
    public ?string $home_description;

    /**
     * Addresses that receive new-lead emails.
     *
     * @phpstan-var list<string>
     */
    public array $lead_notification_emails;

    /** Postcode checker messages, per coverage outcome. */
    public string $coverage_message_covered;

    public string $coverage_message_on_request;

    public string $coverage_message_not_covered;

    /**
     * Finish levels offered by the estimator, in order; each rule sets its own
     * multiplier per key.
     *
     * @phpstan-var list<array{key: string, label: string, description: string}>
     */
    public array $estimator_finishes;

    /** Shown with every estimate. */
    public string $estimator_disclaimer;

    /** Customer confirmation email; the body is Markdown with :name and :reference. */
    public string $confirmation_email_subject;

    public string $confirmation_email_body;

    /** Review invites: days a link works before it expires. */
    public int $review_invite_days;

    /** Review invite email; the body is Markdown with :name and :expires (the button is added below it). */
    public string $review_invite_email_subject;

    public string $review_invite_email_body;

    /** Shown above the review form. */
    public string $review_form_intro;

    /** Shown after a review is submitted. */
    public string $review_thanks_message;

    /** "How we collect reviews" statement on /reviews (Markdown). */
    public string $review_policy;

    /** Lead retention (state these in the privacy notice). Spam: deleted after this many days. */
    public int $retention_spam_days;

    /** Lost, or open with no change for this long: anonymised after this many months. */
    public int $retention_lost_months;

    /** Won: anonymised this many years after closing. */
    public int $retention_won_years;

    /** WhatsApp message with no service chosen. */
    public string $whatsapp_message;

    /** WhatsApp message when a service is known; use :service. */
    public string $whatsapp_message_service;

    /** Added when the visitor typed a postcode on the page; use :postcode. */
    public string $whatsapp_message_postcode;

    /**
     * Times a visitor can ask to be called, e.g. "Morning (9am to 12pm)".
     *
     * @phpstan-var list<string>
     */
    public array $callback_slots;

    public string $estimate_email_subject;

    /** Markdown, above the estimate details. */
    public string $estimate_email_body;

    /** Shown on every planning guide (draft until replaced). */
    public string $guides_planning_disclaimer;

    public function coverageMessage(CoverageOutcome $outcome): string
    {
        return match ($outcome) {
            CoverageOutcome::Covered => $this->coverage_message_covered,
            CoverageOutcome::OnRequest => $this->coverage_message_on_request,
            CoverageOutcome::NotCovered => $this->coverage_message_not_covered,
        };
    }

    /**
     * The analytics provider in use, or null when the provider or site ID is
     * missing or not valid.
     */
    public function analyticsProvider(): ?AnalyticsProvider
    {
        $provider = AnalyticsProvider::tryFrom((string) $this->analytics_provider);
        $siteId = trim((string) $this->analytics_site_id);

        return $provider !== null && $siteId !== '' && $provider->isValidSiteId($siteId) ? $provider : null;
    }

    public static function group(): string
    {
        return 'site';
    }
}
