<?php

namespace App\Mail;

use App\Models\Lead;
use App\Settings\SiteSettings;
use App\Support\Markdown;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Review invitation to a customer. Subject and body come from SiteSettings
 * (draft until replaced; the launch check tracks them). The body is Markdown
 * with :name and :expires; the personal link is the button below it.
 */
class ReviewInvitation extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Lead $lead, public string $token, public CarbonInterface $expiresAt) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: app(SiteSettings::class)->review_invite_email_subject);
    }

    public function content(): Content
    {
        $expires = $this->expiresAt->timezone('Europe/London')->format('j F Y');
        $body = strtr(app(SiteSettings::class)->review_invite_email_body, [
            ':name' => e(str((string) $this->lead->name)->before(' ')->toString()),
            ':expires' => $expires,
        ]);

        return new Content(
            markdown: 'mail.reviews.invitation',
            with: [
                'bodyHtml' => Markdown::toHtml($body),
                'url' => route('reviews.create', $this->token),
            ],
        );
    }
}
