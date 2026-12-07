<?php

namespace Database\Seeders;

/**
 * The /guides index sections, with DRAFT copy.
 *
 * ============================================================================
 * DRAFT TEXT: placeholder wording, to be replaced by the owner's final copy.
 * ============================================================================
 *
 * Re-run rules are in SectionDraftSeeder: edits are never overwritten.
 */
class GuidesContentSeeder extends SectionDraftSeeder
{
    protected function drafts(): array
    {
        return [
            'guides' => [
                'hero' => [
                    'eyebrow' => 'Guides',
                    'heading' => 'Building guides',
                    'intro' => 'What building work costs, what permission you need and what to expect, in plain English.',
                ],
                'cta_band' => [
                    'eyebrow' => null,
                    'heading' => 'Ready to talk about your project?',
                    'intro' => 'Tell us what you have in mind and we will get back to you.',
                ],
            ],
        ];
    }
}
