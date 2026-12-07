<?php

namespace App\Mail;

use App\Enums\LeadKind;
use App\Models\Lead;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * New-lead email to the company, with every detail. Photos are never attached:
 * each is a signed link, valid for ATTACHMENT_LINK_DAYS, to an admin-only
 * download route.
 */
class LeadReceived extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public const int ATTACHMENT_LINK_DAYS = 7;

    public function __construct(public Lead $lead) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->lead->kind === LeadKind::Callback
                ? __('site.mail.lead_received.callback_subject', ['reference' => $this->lead->reference, 'slot' => (string) $this->lead->callback_slot])
                : __('site.mail.lead_received.subject', ['reference' => $this->lead->reference, 'postcode' => (string) $this->lead->postcode]),
            replyTo: filled($this->lead->email) ? [(string) $this->lead->email] : [],
        );
    }

    public function content(): Content
    {
        $expires = now()->addDays(self::ATTACHMENT_LINK_DAYS);

        return new Content(
            markdown: 'mail.leads.received',
            with: [
                'lead' => $this->lead->loadMissing(['service', 'coverageRule']),
                'attachments' => $this->lead->getMedia('attachments')->map(fn (Media $media): array => [
                    'name' => (string) $media->getCustomProperty('original_name', $media->file_name),
                    'size' => $media->human_readable_size,
                    'url' => URL::temporarySignedRoute('admin.lead-attachments.show', $expires, ['media' => $media->id]),
                ])->all(),
                'expires' => $expires,
            ],
        );
    }
}
