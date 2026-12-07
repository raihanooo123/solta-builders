<?php

namespace App\Settings;

/**
 * DRAFT wording seeded into settings, to be replaced by the owner's final
 * copy. The launch check blocks any setting still holding its draft value.
 */
final class DraftSettings
{
    /** @var array<string, string> setting property on SiteSettings => draft value */
    public const array SITE = [
        'coverage_message_covered' => 'Good news: we cover your area.',
        'coverage_message_on_request' => 'Your area may be outside our usual coverage, but we can often still help. Send your details and we will let you know.',
        'coverage_message_not_covered' => 'Sorry, we do not currently work in your area.',
        'confirmation_email_subject' => 'We have received your quote request',
        'confirmation_email_body' => "Hello :name,\n\nThank you for your quote request. Your reference is **:reference**.\n\nWe will review the details and get back to you.",
    ];

    /**
     * Review portal wording (invite email, form, thank-you message and the
     * "How we collect reviews" statement on /reviews).
     *
     * @var array<string, string>
     */
    public const array REVIEWS = [
        'review_invite_email_subject' => 'How did we do? Please review your project',
        'review_invite_email_body' => "Hello :name,\n\nThank you for choosing us for your project. We would be grateful if you could tell us how it went: good or bad, your honest review helps other homeowners decide.\n\nIt takes about two minutes. The link below is personal to you and works until :expires.",
        'review_form_intro' => 'Tell us, and future customers, how your project went. Every genuine review is published, positive or negative.',
        'review_thanks_message' => 'Thank you for your review. We check every review before it appears on our website, usually within a few days.',
        'review_policy' => "We invite every customer whose project we complete to leave a review. Reviews marked **Verified customer** were submitted through a personal link sent after the customer's own project.\n\nWe publish every genuine review, positive or negative. We only remove a review if it is abusive, contains someone's personal details, is not about our work, is not genuine, or the customer asks us to remove it. We never pay or offer anything in return for reviews, and we never edit what a customer has written.\n\nReviews from Google, Checkatrade and other sites link to the original.",
    ];

    /**
     * Pre-filled WhatsApp messages and callback time slots. The WhatsApp
     * sentences are joined: the service and postcode ones are only added when
     * the visitor has chosen a service or typed a postcode on that page.
     *
     * @var array<string, mixed>
     */
    public const array ENQUIRIES = [
        'whatsapp_message' => 'Hello, I would like to ask about a building project.',
        'whatsapp_message_service' => 'Hello, I would like to ask about :service.',
        'whatsapp_message_postcode' => 'My postcode is :postcode.',
        'callback_slots' => ['Morning (9am to 12pm)', 'Afternoon (12pm to 5pm)'],
    ];

    /**
     * "Email me this estimate", checked only while the estimator is switched on.
     *
     * @var array<string, string>
     */
    public const array ESTIMATE_EMAIL = [
        'estimate_email_subject' => 'Your cost estimate',
        'estimate_email_body' => "Here is the estimate you asked us to send. It is a rough guide, not a quote.\n\nWhen you are ready, use the button below to ask for a free quote: your choices are already filled in.",
    ];

    /**
     * Shown on every planning guide; checked while a planning guide is published.
     *
     * @var array<string, string>
     */
    public const array GUIDES = [
        'guides_planning_disclaimer' => 'This guide is general information, not legal or planning advice. Rules change and every property is different, so check with your local planning authority (or ask us) before you start work.',
    ];

    /**
     * Estimator wording, checked only while the estimator is switched on.
     *
     * @var array<string, mixed>
     */
    public const array ESTIMATOR = [
        'estimator_finishes' => [
            ['key' => 'standard', 'label' => 'Standard', 'description' => 'Good-quality, practical materials and fittings.'],
            ['key' => 'mid', 'label' => 'Mid-range', 'description' => 'Upgraded materials and fittings.'],
            ['key' => 'premium', 'label' => 'Premium', 'description' => 'High-end materials, fittings and detailing.'],
        ],
        'estimator_disclaimer' => 'This is a rough guide, not a quote. The final price depends on a site visit, your design and the materials you choose.',
    ];
}
