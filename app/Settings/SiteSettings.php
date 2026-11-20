<?php

namespace App\Settings;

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

    public ?string $analytics_id;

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

    public function coverageMessage(CoverageOutcome $outcome): string
    {
        return match ($outcome) {
            CoverageOutcome::Covered => $this->coverage_message_covered,
            CoverageOutcome::OnRequest => $this->coverage_message_on_request,
            CoverageOutcome::NotCovered => $this->coverage_message_not_covered,
        };
    }

    public static function group(): string
    {
        return 'site';
    }
}
