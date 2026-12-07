<?php

namespace Database\Seeders;

use App\Enums\PageSectionType;
use App\Models\Faq;
use App\Models\PageSection;
use Illuminate\Database\Seeder;

/**
 * Seeds page sections with DRAFT copy, safely re-runnable.
 *
 * The seeder remembers what it last wrote (draft_snapshot) and only updates a
 * field or FAQ that still matches it, so text edited in the admin is never
 * overwritten, and a deleted FAQ is not recreated. Order and on/off switches
 * are only set when a section is first created. Sections stay `is_draft`
 * while any seeded text remains, and `php artisan solta:launch-check` blocks
 * launch until it has been replaced.
 */
abstract class SectionDraftSeeder extends Seeder
{
    /** Column-backed draft fields (teaser_heading lives in options). */
    private const array TEXT_FIELDS = ['eyebrow', 'heading', 'intro', 'items'];

    /**
     * Draft sections per page, each page's sections in display order.
     *
     * @return array<string, array<string, array<string, mixed>>>
     */
    abstract protected function drafts(): array;

    public function run(): void
    {
        foreach ($this->drafts() as $page => $sections) {
            $order = 0;

            foreach ($sections as $type => $draft) {
                $section = PageSection::query()
                    ->where('page', $page)
                    ->where('type', $type)
                    ->first();

                $section === null
                    ? $this->create($page, PageSectionType::from($type), $draft, $order)
                    : $this->refresh($section, $draft);

                $order++;
            }
        }
    }

    /**
     * @param  array<string, mixed>  $draft
     */
    private function create(string $page, PageSectionType $type, array $draft, int $order): void
    {
        $options = $type->defaultOptions();
        $snapshot = [];

        if (array_key_exists('teaser_heading', $draft)) {
            $options['teaser_heading'] = $draft['teaser_heading'];
            $snapshot['teaser_heading'] = $draft['teaser_heading'];
        }

        $section = new PageSection([
            'page' => $page,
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

        // A section added to an existing page goes in its place in the draft
        // order: later sections move down one.
        PageSection::query()->where('page', $page)->where('sort_order', '>=', $order)->increment('sort_order');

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
