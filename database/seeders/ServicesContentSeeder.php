<?php

namespace Database\Seeders;

/**
 * Services index sections and the shared service-page template, with DRAFT copy.
 *
 * ============================================================================
 * DRAFT TEXT: placeholder wording, to be replaced by the owner's final copy.
 * Template headings may use :service and :category (replaced per service).
 * Individual services get no draft text: the launch check blocks any published
 * service without its own intro and main text.
 * ============================================================================
 *
 * Re-run rules are in SectionDraftSeeder: edits are never overwritten.
 */
class ServicesContentSeeder extends SectionDraftSeeder
{
    protected function drafts(): array
    {
        return [
            'services' => [
                'hero' => [
                    'eyebrow' => 'Services',
                    'heading' => 'Building services',
                    'intro' => 'Extensions, conversions, renovations and structural work across London and the Home Counties. Choose a service to find out more.',
                ],
                'services' => [
                    'eyebrow' => null,
                    'heading' => 'All services',
                    'intro' => null,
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
                'faqs' => [
                    'eyebrow' => 'FAQs',
                    'heading' => 'Common questions',
                    'intro' => null,
                ],
                'cta_band' => [
                    'eyebrow' => null,
                    'heading' => 'Not sure which service you need?',
                    'intro' => 'Tell us about your project and we will advise on the best approach.',
                ],
            ],
            'service-template' => [
                'inspiration' => [
                    'eyebrow' => 'Ideas',
                    'heading' => 'Ideas and inspiration for :service',
                    'intro' => 'A few photos to help you picture what is possible.',
                ],
                'included' => [
                    'eyebrow' => null,
                    'heading' => 'What’s included',
                    'intro' => null,
                ],
                'estimator' => [
                    'eyebrow' => 'Cost guide',
                    'heading' => 'How much does :service cost?',
                    'intro' => 'Get a rough price range in a few clicks. It is a guide, not a quote.',
                ],
                'video' => [
                    'eyebrow' => 'Video',
                    'heading' => 'See :service in action',
                    'intro' => null,
                ],
                'projects' => [
                    'eyebrow' => 'Projects',
                    'heading' => ':service projects',
                    'intro' => 'Each project is labelled to show whether it is our own completed work.',
                ],
                'testimonials' => [
                    'eyebrow' => 'Reviews',
                    'heading' => 'What customers say',
                    'intro' => null,
                ],
                'team' => [
                    'eyebrow' => 'Your project team',
                    'heading' => 'Who will build your :service',
                    'intro' => null,
                ],
                'protection' => [
                    'eyebrow' => 'Your protection',
                    'heading' => 'How you are protected',
                    'intro' => null,
                ],
                'faqs' => [
                    'eyebrow' => 'FAQs',
                    'heading' => 'Questions about :service',
                    'intro' => null,
                ],
                'guides' => [
                    'eyebrow' => 'Guides',
                    'heading' => 'Planning your :service',
                    'intro' => 'Costs, permissions and what to expect, in plain English.',
                ],
                'related_services' => [
                    'eyebrow' => null,
                    'heading' => 'Other :category services',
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
