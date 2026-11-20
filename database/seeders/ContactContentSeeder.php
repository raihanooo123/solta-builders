<?php

namespace Database\Seeders;

/**
 * Contact page sections, with DRAFT copy.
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
                'areas' => [
                    'eyebrow' => 'Coverage',
                    'heading' => 'Areas we cover',
                    'intro' => 'We work across London and the Home Counties. Check your postcode above, or see the areas below.',
                ],
            ],
        ];
    }
}
