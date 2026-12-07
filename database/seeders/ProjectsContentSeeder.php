<?php

namespace Database\Seeders;

/**
 * /projects sections, with DRAFT copy.
 *
 * ============================================================================
 * DRAFT TEXT: placeholder wording, to be replaced by the owner's final copy.
 * The launch check blocks while any of it is unchanged.
 * ============================================================================
 *
 * Re-run rules are in SectionDraftSeeder: edits are never overwritten.
 */
class ProjectsContentSeeder extends SectionDraftSeeder
{
    protected function drafts(): array
    {
        return [
            'projects' => [
                'hero' => [
                    'eyebrow' => 'Projects',
                    'heading' => 'Our work',
                    'intro' => 'Extensions, conversions and renovations across London and the Home Counties. Every project is labelled so you know whose work it is.',
                ],
                'portfolio' => [
                    'eyebrow' => null,
                    'heading' => 'Recent projects',
                    'intro' => null,
                ],
                'examples' => [
                    'eyebrow' => null,
                    'heading' => 'Project types we deliver',
                    'intro' => 'Typical projects and how they are done. These are examples, not specific completed jobs.',
                ],
                'cta_band' => [
                    'eyebrow' => null,
                    'heading' => 'Planning a similar project?',
                    'intro' => 'Tell us about it and we will come back to you with next steps.',
                ],
            ],
            // Wording on every project page (the case study layout is fixed).
            'project-template' => [
                'timeline' => [
                    'eyebrow' => 'How it was built',
                    'heading' => 'Build timeline',
                    'intro' => null,
                ],
                'cta_band' => [
                    'eyebrow' => null,
                    'heading' => 'Planning a similar project?',
                    'intro' => 'Tell us what you have in mind. We have noted this project on your request so we know what you liked.',
                ],
            ],
        ];
    }
}
