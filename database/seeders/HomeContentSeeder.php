<?php

namespace Database\Seeders;

/**
 * Home page sections with DRAFT copy.
 *
 * ============================================================================
 * DRAFT TEXT: placeholder wording, to be replaced by the owner's final copy.
 * Every string in DRAFT below is a placeholder. It avoids claims that haven't
 * been confirmed (years trading, insurance, guarantees, response times).
 * ============================================================================
 *
 * Re-run rules are in SectionDraftSeeder: edits are never overwritten.
 */
class HomeContentSeeder extends SectionDraftSeeder
{
    /**
     * In page order.
     *
     * @var array<string, array<string, mixed>>
     */
    private const array DRAFT = [
        'hero' => [
            'eyebrow' => 'Building contractors based in Luton',
            'heading' => 'Extensions, lofts and renovations, built properly',
            'intro' => 'We plan and build extensions, loft conversions and renovations across London and the Home Counties.',
            'teaser_heading' => 'Check we cover your area',
        ],
        'trust_strip' => [],
        'services' => [
            'eyebrow' => 'Services',
            'heading' => 'What we build',
            'intro' => 'From a single room to a full extension. Choose a service to find out more.',
        ],
        'process' => [
            'eyebrow' => 'How we work',
            'heading' => 'From first conversation to handover',
            'intro' => 'A clear process, so you know what happens next at each stage.',
            'items' => [
                ['title' => 'Tell us about your project', 'body' => 'Get in touch by phone, WhatsApp or the quote form.'],
                ['title' => 'Site visit', 'body' => 'We look at the space and talk through what you want to achieve.'],
                ['title' => 'Written quote', 'body' => 'You receive a written quote setting out the scope of work.'],
                ['title' => 'The build', 'body' => 'We carry out the work and keep you updated as it progresses.'],
                ['title' => 'Handover', 'body' => 'We walk through the finished work with you before signing off.'],
            ],
        ],
        'areas' => [
            'eyebrow' => 'Areas we cover',
            'heading' => 'Covering London and the Home Counties',
            'intro' => 'Based in Luton, we work across the areas below. Not sure if we cover you? Check your postcode.',
        ],
        'projects' => [
            'eyebrow' => 'Projects',
            'heading' => 'Recent work',
            'intro' => 'A selection of projects. Each one is labelled to show whether it is our own completed work.',
        ],
        'testimonials' => [
            'eyebrow' => 'Reviews',
            'heading' => 'What our customers say',
            'intro' => null,
        ],
        'team' => [
            'eyebrow' => 'Our team',
            'heading' => 'Meet the team',
            'intro' => 'The people who will plan and build your project.',
        ],
        'faqs' => [
            'eyebrow' => 'FAQs',
            'heading' => 'Common questions',
            'intro' => null,
            'faqs' => [
                [
                    'question' => 'Which areas do you cover?',
                    'answer' => 'We are based in Luton and work across London and the Home Counties. Check your postcode to see whether we cover your address.',
                ],
                [
                    'question' => 'Is the quote free?',
                    'answer' => 'Yes. Tell us about your project and we will arrange a visit and give you a written quote at no cost.',
                ],
                [
                    'question' => 'Do I need planning permission?',
                    'answer' => 'It depends on the project. Some extensions and loft conversions fall under permitted development; others need full planning permission. We can advise once we have seen the property.',
                ],
                [
                    'question' => 'How long will my project take?',
                    'answer' => 'It depends on the size and type of work. We will give you an estimated timescale with your quote.',
                ],
            ],
        ],
        'cta_band' => [
            'eyebrow' => null,
            'heading' => 'Ready to talk about your project?',
            'intro' => 'Tell us what you have in mind and we will get back to you.',
        ],
    ];

    protected function drafts(): array
    {
        return ['home' => self::DRAFT];
    }
}
