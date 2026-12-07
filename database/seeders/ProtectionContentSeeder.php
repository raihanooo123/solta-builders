<?php

namespace Database\Seeders;

/**
 * /your-protection sections, and the team heading for content pages (About),
 * with DRAFT copy.
 *
 * ============================================================================
 * DRAFT TEXT: placeholder wording, to be replaced by the owner's final copy.
 * It makes no claim of its own: guarantees, insurance and memberships come
 * only from the records entered in the admin. The launch check blocks while
 * any of this text is unchanged.
 * ============================================================================
 *
 * Re-run rules are in SectionDraftSeeder: edits are never overwritten.
 */
class ProtectionContentSeeder extends SectionDraftSeeder
{
    protected function drafts(): array
    {
        return [
            'protection' => [
                'hero' => [
                    'eyebrow' => 'Your protection',
                    'heading' => 'How you are protected when you build with us',
                    'intro' => 'Our guarantees, insurance and memberships, with what each one covers and how to check it.',
                ],
                'protection' => [
                    'eyebrow' => null,
                    'heading' => 'Guarantees, insurance and memberships',
                    'intro' => 'Everything listed here is current. Where a scheme or membership can be checked independently, we link to it.',
                ],
                'commitments' => [
                    'eyebrow' => 'Our commitments',
                    'heading' => 'What you can expect from us',
                    'intro' => null,
                    'items' => [
                        ['title' => 'A written quote before work starts', 'body' => 'It sets out the work, the price and what is not included.'],
                        ['title' => 'A named contact', 'body' => 'One person you can reach with questions throughout the build.'],
                        ['title' => 'Problems put right', 'body' => 'If something is not right, tell us and we will arrange a visit.'],
                    ],
                ],
                'faqs' => [
                    'eyebrow' => 'FAQs',
                    'heading' => 'Questions about protection',
                    'intro' => null,
                    'faqs' => [
                        [
                            'question' => 'What happens if something goes wrong after the work is finished?',
                            'answer' => 'Contact us and we will arrange a visit. The guarantees on this page set out what is covered and for how long.',
                        ],
                        [
                            'question' => 'Can I see your insurance certificate?',
                            'answer' => 'Yes. Where a certificate is not linked on this page, ask us and we will send you a copy.',
                        ],
                    ],
                ],
                'cta_band' => [
                    'eyebrow' => null,
                    'heading' => 'Ready to talk about your project?',
                    'intro' => 'Tell us what you have in mind and we will get back to you.',
                ],
            ],
            'content-template' => [
                'team' => [
                    'eyebrow' => 'Our team',
                    'heading' => 'Meet the team',
                    'intro' => null,
                ],
            ],
        ];
    }
}
