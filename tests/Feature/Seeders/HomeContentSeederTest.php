<?php

use App\Enums\PageSectionType;
use App\Models\Faq;
use App\Models\PageSection;
use Database\Seeders\HomeContentSeeder;

function homeSection(PageSectionType $type): PageSection
{
    return PageSection::query()->where('page', 'home')->where('type', $type)->firstOrFail();
}

test('all ten home sections are created once, in order, with draft text', function () {
    $this->seed(HomeContentSeeder::class);
    $this->seed(HomeContentSeeder::class);

    expect(PageSection::query()->orderBy('sort_order')->pluck('type')->map->value->all())->toBe([
        'hero', 'trust_strip', 'services', 'process', 'areas', 'projects', 'testimonials', 'team', 'faqs', 'cta_band',
    ])
        ->and(homeSection(PageSectionType::Process)->items)->toHaveCount(5)
        ->and(homeSection(PageSectionType::Faqs)->faqs()->count())->toBe(4);
});

test('a section added to an existing page goes in its place, moving later sections down', function () {
    $this->seed(HomeContentSeeder::class);
    homeSection(PageSectionType::Team)->delete();

    $this->seed(HomeContentSeeder::class);

    expect(PageSection::query()->orderBy('sort_order')->pluck('type')->map->value->slice(6, 4)->values()->all())
        ->toBe(['testimonials', 'team', 'faqs', 'cta_band'])
        ->and(PageSection::query()->distinct()->count('sort_order'))->toBe(10);
});

test('edited text is kept while untouched draft text is updated', function () {
    $this->seed(HomeContentSeeder::class);
    $hero = homeSection(PageSectionType::Hero);

    // The owner edits the heading; the intro still holds an older draft.
    $hero->heading = 'Our own headline';
    $hero->intro = 'An older draft intro';
    $hero->draft_snapshot = [...$hero->draft_snapshot, 'intro' => 'An older draft intro'];
    $hero->save();

    $this->seed(HomeContentSeeder::class);
    $hero->refresh();

    expect($hero->heading)->toBe('Our own headline')
        ->and($hero->intro)->not->toBe('An older draft intro')
        ->and($hero->intro)->toContain('London and the Home Counties');
});

test('order, switches and edited options are never changed on a re-run', function () {
    $this->seed(HomeContentSeeder::class);
    $hero = homeSection(PageSectionType::Hero);
    $hero->update(['sort_order' => 8, 'is_enabled' => false, 'options' => [...$hero->options, 'tone' => 'paper', 'teaser_heading' => 'Edited']]);

    $this->seed(HomeContentSeeder::class);
    $hero->refresh();

    expect($hero->sort_order)->toBe(8)
        ->and($hero->is_enabled)->toBeFalse()
        ->and($hero->options['tone'])->toBe('paper')
        ->and($hero->options['teaser_heading'])->toBe('Edited');
});

test('edited or deleted FAQs are left alone', function () {
    $this->seed(HomeContentSeeder::class);
    $faqs = homeSection(PageSectionType::Faqs)->faqs()->get();
    $faqs[0]->update(['answer' => 'Our own answer']);
    $faqs[1]->delete();

    $this->seed(HomeContentSeeder::class);

    expect(Faq::query()->find($faqs[0]->id)?->answer)->toBe('Our own answer')
        ->and(Faq::query()->find($faqs[1]->id))->toBeNull()
        ->and(homeSection(PageSectionType::Faqs)->faqs()->count())->toBe(3);
});

test('sections created in the admin are not given draft text', function () {
    PageSection::factory()->ofType(PageSectionType::CtaBand)->create(['heading' => 'Admin heading', 'intro' => null]);

    $this->seed(HomeContentSeeder::class);

    $cta = homeSection(PageSectionType::CtaBand);
    expect($cta->heading)->toBe('Admin heading')->and($cta->intro)->toBeNull();
});
