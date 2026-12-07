<?php

namespace App\Mail;

use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Models\Testimonial;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * New-review email to the lead notification addresses: the rating and the
 * text, with a link to moderate it in the admin.
 */
class ReviewSubmitted extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Testimonial $testimonial) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('site.mail.review_submitted.subject', ['rating' => (int) $this->testimonial->rating]));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.reviews.submitted',
            with: [
                'testimonial' => $this->testimonial->loadMissing(['service', 'lead']),
                'photos' => $this->testimonial->getMedia(Testimonial::SUBMITTED_PHOTOS)->count(),
                'url' => TestimonialResource::getUrl('edit', ['record' => $this->testimonial], panel: 'admin'),
            ],
        );
    }
}
