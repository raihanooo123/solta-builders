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
