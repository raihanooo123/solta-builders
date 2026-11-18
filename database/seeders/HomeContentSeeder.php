<?php

namespace Database\Seeders;

use App\Enums\PageSectionType;
use App\Models\Faq;
use App\Models\PageSection;
use Illuminate\Database\Seeder;

/**
 * Home page sections with DRAFT copy.
 *
 * ============================================================================
 * DRAFT TEXT: placeholder wording, to be replaced by the owner's final copy.
 * Every string in DRAFT below is a placeholder. It avoids claims that haven't
 * been confirmed (years trading, insurance, guarantees, response times).
 * ============================================================================
 *
 * Sections are marked is_draft while any of this text remains (PageSection
 * recalculates it on save), and `php artisan solta:launch-check` blocks launch
 * until it has been replaced.
 *
 * Safe to re-run. The seeder remembers what it last wrote (draft_snapshot) and
 * only updates a field or FAQ that still matches it, so text edited in the
 * admin is never overwritten, and a deleted FAQ is not recreated. Order and
 * on/off switches are only set when a section is first created.
 */
class HomeContentSeeder extends Seeder
{
    /**
     * In page order.
     *
     * @var array<string, array{eyebrow?: string|null, heading?: string|null, intro?: string|null, items?: list<array{title: string, body: string}>, teaser_heading?: string, faqs?: list<array{question: string, answer: string}>}>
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

    /** Column-backed draft fields (teaser_heading lives in options). */
    private const array TEXT_FIELDS = ['eyebrow', 'heading', 'intro', 'items'];

    public function run(): void
    {
        $order = 0;

        foreach (self::DRAFT as $type => $draft) {
            $section = PageSection::query()
                ->where('page', 'home')
                ->where('type', $type)
                ->first();

            $section === null
                ? $this->create(PageSectionType::from($type), $draft, $order)
                : $this->refresh($section, $draft);

            $order++;
        }
    }

    /**
     * @param  array<string, mixed>  $draft
     */
    private function create(PageSectionType $type, array $draft, int $order): void
    {
        $options = $type->defaultOptions();
        $snapshot = [];

        if (array_key_exists('teaser_heading', $draft)) {
            $options['teaser_heading'] = $draft['teaser_heading'];
            $snapshot['teaser_heading'] = $draft['teaser_heading'];
        }

        $section = new PageSection([
            'page' => 'home',
            'type' => $type,
            'sort_order' => $order,
            'is_enabled' => true,
            'options' => $options === [] ? null : $options,
        ]);

        foreach (self::TEXT_FIELDS as $field) {
            if (array_key_exists($field, $draft)) {
                $section->setAttribute($field, $draft[$field]);
                $snapshot[$field] = $draft[$field];
            }
        }

        $section->draft_snapshot = $snapshot;
        $section->save();

        $this->syncFaqs($section, $draft['faqs'] ?? []);
    }

    /**
     * Update only the fields that still hold the last seeded draft.
     *
     * @param  array<string, mixed>  $draft
     */
    private function refresh(PageSection $section, array $draft): void
    {
        $snapshot = $section->draft_snapshot ?? [];

        foreach (self::TEXT_FIELDS as $field) {
            if (array_key_exists($field, $draft) && array_key_exists($field, $snapshot)
                && $section->getAttribute($field) == $snapshot[$field]) {
                $section->setAttribute($field, $draft[$field]);
                $snapshot[$field] = $draft[$field];
            }
        }

        if (array_key_exists('teaser_heading', $draft) && array_key_exists('teaser_heading', $snapshot)
            && ($section->options['teaser_heading'] ?? null) === $snapshot['teaser_heading']) {
            $section->options = [...($section->options ?? []), 'teaser_heading' => $draft['teaser_heading']];
            $snapshot['teaser_heading'] = $draft['teaser_heading'];
        }

        $section->draft_snapshot = [...$snapshot, 'faqs' => $section->draft_snapshot['faqs'] ?? []];
        $section->save();

        $this->syncFaqs($section, $draft['faqs'] ?? []);
    }

    /**
     * Create missing draft FAQs; update ones still matching their last draft.
     *
     * @param  list<array{question: string, answer: string}>  $faqs
     */
    private function syncFaqs(PageSection $section, array $faqs): void
    {
        if ($faqs === []) {
            return;
        }

        /** @var list<array{id: int, question: string, answer: string}> $seeded */
        $seeded = $section->draft_snapshot['faqs'] ?? [];

        foreach ($faqs as $index => $draft) {
            $previous = $seeded[$index] ?? null;

            if ($previous === null) {
                $faq = $section->faqs()->create([...$draft, 'sort_order' => $index, 'is_published' => true, 'is_demo' => false]);
                $seeded[$index] = ['id' => $faq->id, ...$draft];

                continue;
            }

            $faq = Faq::query()->find($previous['id']);

            if ($faq !== null && $faq->question === $previous['question'] && $faq->answer === $previous['answer']) {
                $faq->update($draft);
                $seeded[$index] = ['id' => $faq->id, ...$draft];
            }
        }

        $section->draft_snapshot = [...($section->draft_snapshot ?? []), 'faqs' => $seeded];
        $section->save();
    }
}
