<?php

namespace App\Mail;

use App\Models\Lead;
use App\Settings\SiteSettings;
use App\Support\Markdown;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Confirmation to the customer. Subject and body come from SiteSettings (draft
 * until replaced; the launch check tracks it). The body is Markdown with
 * :name and :reference.
 */
class LeadConfirmation extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Lead $lead) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: app(SiteSettings::class)->confirmation_email_subject);
    }

    public function content(): Content
    {
        $body = strtr(app(SiteSettings::class)->confirmation_email_body, [
            ':name' => e($this->lead->name),
            ':reference' => $this->lead->reference,
        ]);

        return new Content(
            markdown: 'mail.leads.confirmation',
            with: ['bodyHtml' => Markdown::toHtml($body)],
        );
    }
}
