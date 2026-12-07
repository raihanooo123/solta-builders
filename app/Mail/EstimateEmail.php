<?php

namespace App\Mail;

use App\Settings\SiteSettings;
use App\Support\Markdown;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * "Email me this estimate". Sent straight away, never queued, so the
 * visitor's address is not stored anywhere. Subject and body come from Site
 * settings (draft until replaced; the launch check tracks them).
 */
class EstimateEmail extends Mailable
{
    /**
     * @param  list<array{label: string, percent: int, low: int, high: int, display: string}>  $breakdown
     */
    public function __construct(
        public string $serviceName,
        public string $display,
        public string $vatNote,
        public ?string $summary,
        public array $breakdown,
        public string $quoteUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: app(SiteSettings::class)->estimate_email_subject);
    }

    public function content(): Content
    {
        $site = app(SiteSettings::class);

        return new Content(
            markdown: 'mail.estimates.estimate',
            with: [
                'bodyHtml' => Markdown::toHtml(strtr($site->estimate_email_body, [':service' => e($this->serviceName)])),
                'disclaimer' => $site->estimator_disclaimer,
            ],
        );
    }
}
