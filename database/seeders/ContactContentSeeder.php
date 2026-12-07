<?php

namespace Database\Seeders;

/**
 * Contact page sections and the quote form's "What happens next?", with DRAFT copy.
 *
 * ============================================================================
 * DRAFT TEXT: placeholder wording, to be replaced by the owner's final copy.
 * The launch check blocks while any of it is unchanged.
 * Phone, WhatsApp, email, opening hours and "Based in …" come from Company
 * settings, not from this seeder.
 * ============================================================================
 *
 * Re-run rules are in SectionDraftSeeder: edits are never overwritten.
 */
class ContactContentSeeder extends SectionDraftSeeder
{
    protected function drafts(): array
    {
        return [
            'contact' => [
                'hero' => [
                    'eyebrow' => 'Contact',
                    'heading' => 'Contact us',
                    'intro' => 'Call, message or email us about your project. For a price, the quote form is the quickest way.',
                ],
                'contact_details' => [
                    'eyebrow' => null,
                    'heading' => 'Get in touch',
                    'intro' => 'Choose whichever way suits you.',
                ],
                'callback' => [
                    'eyebrow' => null,
                    'heading' => 'Request a callback',
                    'intro' => 'Leave your number and a time that suits you, and we will ring you back.',
                ],
                'areas' => [
                    'eyebrow' => 'Coverage',
                    'heading' => 'Areas we cover',
                    'intro' => 'We work across London and the Home Counties. Check your postcode above, or see the areas below.',
                ],
            ],
            // "What happens next?": beside the quote form, on the thanks page and after a callback request.
            'quote' => [
                'process' => [
                    'eyebrow' => null,
                    'heading' => 'What happens next?',
                    'intro' => null,
                    'items' => [
                        ['title' => 'We read your request', 'body' => 'Someone from the team looks at every request personally.'],
                        ['title' => 'We get in touch', 'body' => 'We contact you, usually within one working day, to talk it through.'],
                        ['title' => 'We visit if needed', 'body' => 'For most projects we arrange a free visit to see the job before pricing it.'],
                        ['title' => 'You get a written quote', 'body' => 'A clear, itemised quote with no obligation to go ahead.'],
                    ],
                ],
            ],
        ];
    }
}
