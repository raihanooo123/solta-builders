<?php

namespace Database\Seeders;

/**
 * Areas index sections and the shared area-page template, with DRAFT copy.
 *
 * ============================================================================
 * DRAFT TEXT: placeholder wording, to be replaced by the owner's final copy.
 * Template headings may use :area and :parent (replaced per area).
 * Individual areas get no text here: an area page needs its own intro and at
 * least 150 words of main text that isn't a near-copy of another area page,
 * or the launch check blocks it.
 * ============================================================================
 *
 * Re-run rules are in SectionDraftSeeder: edits are never overwritten.
 */
class AreasContentSeeder extends SectionDraftSeeder
{
    protected function drafts(): array
    {
        return [
            'areas' => [
                'hero' => [
                    'eyebrow' => 'Areas we cover',
                    'heading' => 'Covering London and the Home Counties',
                    'intro' => 'Based in Luton, we work across the areas below. Not sure if we cover your address? Check your postcode.',
                    'teaser_heading' => 'Check we cover your area',
                ],
                'coverage_map' => [
                    'eyebrow' => 'Coverage map',
                    'heading' => 'Where we work',
                    'intro' => 'Check your postcode to see where you are on the map.',
                ],
                'areas' => [
                    'eyebrow' => null,
                    'heading' => 'Counties and towns',
                    'intro' => null,
                ],
                'faqs' => [
                    'eyebrow' => 'FAQs',
                    'heading' => 'Common questions',
                    'intro' => null,
                ],
                'cta_band' => [
                    'eyebrow' => null,
                    'heading' => 'Planning work near you?',
                    'intro' => 'Tell us where and what you have in mind, and we will get back to you.',
                ],
            ],
            'area-template' => [
                'projects' => [
                    'eyebrow' => 'Projects',
                    'heading' => 'Projects in :area',
                    'intro' => 'Each project is labelled to show whether it is our own completed work.',
                ],
                'testimonials' => [
                    'eyebrow' => 'Reviews',
                    'heading' => 'Reviews from :area',
                    'intro' => null,
                ],
                'faqs' => [
                    'eyebrow' => 'FAQs',
                    'heading' => 'Questions about building work in :area',
                    'intro' => null,
                ],
                'guides' => [
                    'eyebrow' => 'Guides',
                    'heading' => 'Guides for building work in :area',
                    'intro' => null,
                ],
                'related_services' => [
                    'eyebrow' => 'Services',
                    'heading' => 'Services in :area',
                    'intro' => null,
                ],
                'nearby_areas' => [
                    'eyebrow' => null,
                    'heading' => 'Nearby areas',
                    'intro' => null,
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
