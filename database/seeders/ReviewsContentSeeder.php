<?php

namespace Database\Seeders;

/**
 * /reviews sections, with DRAFT copy.
 *
 * ============================================================================
 * DRAFT TEXT: placeholder wording, to be replaced by the owner's final copy.
 * The launch check blocks while any of it is unchanged.
 * ============================================================================
 *
 * Re-run rules are in SectionDraftSeeder: edits are never overwritten.
 */
class ReviewsContentSeeder extends SectionDraftSeeder
{
    protected function drafts(): array
    {
        return [
            'reviews' => [
                'hero' => [
                    'eyebrow' => 'Reviews',
                    'heading' => 'What our customers say',
                    'intro' => 'Reviews from customers across London and the Home Counties, published whether they are positive or not.',
                ],
                'review_wall' => [
                    'eyebrow' => null,
                    'heading' => 'All reviews',
                    'intro' => null,
                ],
                'cta_band' => [
                    'eyebrow' => null,
                    'heading' => 'Ready to start your project?',
                    'intro' => 'Tell us what you have in mind and we will come back to you with next steps.',
                ],
            ],
        ];
    }
}
