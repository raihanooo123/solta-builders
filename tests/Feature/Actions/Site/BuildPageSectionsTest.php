<?php

use App\Actions\Site\BuildPageSections;
use App\Data\Home\HeroSectionData;
use App\Data\Home\ProjectsSectionData;
use App\Enums\PageSectionType;
use App\Enums\ProjectType;
use App\Models\Faq;
use App\Models\PageSection;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use App\Settings\SiteSettings;
use Illuminate\Support\Facades\Storage;

/**
 * @return list<string>
 */
function homeSectionTypes(): array
{
    $types = array_map(fn ($section) => $section->type->value, app(BuildPageSections::class)());

    // Leave out the guaranteed fallback hero when the test didn't create one.
    return PageSection::query()->where('page', 'home')->where('type', PageSectionType::Hero)->where('is_enabled', true)->exists()
        ? $types
        : array_values(array_diff($types, ['hero']));
}

function section(PageSectionType $type, array $state = []): PageSection
{
    return PageSection::factory()->ofType($type)->create($state);
}

test('enabled sections appear in their sort order and disabled ones are left out', function () {
    section(PageSectionType::CtaBand, ['sort_order' => 2]);
    section(PageSectionType::Hero, ['sort_order' => 0]);
    section(PageSectionType::TrustStrip, ['sort_order' => 1, 'is_enabled' => false]);

    expect(homeSectionTypes())->toBe(['hero', 'cta_band']);
});

test('sections for other pages are ignored', function () {
    section(PageSectionType::Hero, ['page' => 'services']);

    expect(homeSectionTypes())->toBe([]);
});

test('sections with nothing real to show are dropped', function () {
    section(PageSectionType::Testimonials, ['sort_order' => 0]);
    section(PageSectionType::Faqs, ['sort_order' => 1]);
    section(PageSectionType::Process, ['sort_order' => 2, 'items' => [['title' => '', 'body' => 'No title']]]);
    section(PageSectionType::Services, ['sort_order' => 3]);
    section(PageSectionType::CtaBand, ['sort_order' => 4, 'heading' => '']);

    expect(homeSectionTypes())->toBe([]);
});

test('testimonials, FAQs, process steps and services appear once they exist', function () {
    Testimonial::factory()->create();
    $faqs = section(PageSectionType::Faqs, ['sort_order' => 1]);
    Faq::factory()->create(['faqable_type' => $faqs->getMorphClass(), 'faqable_id' => $faqs->id]);
    section(PageSectionType::Testimonials, ['sort_order' => 0]);
    section(PageSectionType::Process, ['sort_order' => 2, 'items' => [['title' => 'Site visit', 'body' => 'We visit.']]]);
    section(PageSectionType::Services, ['sort_order' => 3]);
    Service::factory()->create();

    expect(homeSectionTypes())->toBe(['testimonials', 'faqs', 'process', 'services']);
});

test('projects stay hidden until the published count reaches the portfolio minimum', function () {
    $settings = app(SiteSettings::class);
    $settings->portfolio_min_projects = 3;
    section(PageSectionType::Projects);

    Project::factory()->withCover()->count(2)->create();
    Project::factory()->withCover()->create(['is_published' => false]);
    expect(homeSectionTypes())->toBe([]);

    Project::factory()->withCover()->create();
    expect(homeSectionTypes())->toBe(['projects']);
});

test('demo projects never count towards the minimum when demo data is off', function () {
    config(['solta.show_demo_data' => false]);
    app(SiteSettings::class)->portfolio_min_projects = 1;
    section(PageSectionType::Projects);
    Project::factory()->withCover()->create(['is_demo' => true]);

    expect(homeSectionTypes())->toBe([]);
});

test('home "Featured work" is real work only, labelled, as a bento strip; examples never appear', function () {
    app(SiteSettings::class)->portfolio_min_projects = 1;
    section(PageSectionType::Projects, ['options' => ['limit' => 6]]);
    Project::factory()->withCover()->create(['type' => ProjectType::Completed, 'title' => 'Ours']);
    Project::factory()->withCover()->create(['type' => ProjectType::PriorTeam, 'title' => 'Earlier']);
    Project::factory()->example()->create(['title' => 'Example']);

    /** @var ProjectsSectionData $projects */
    $projects = collect(app(BuildPageSections::class)())->first(fn ($section) => $section instanceof ProjectsSectionData);
    $byTitle = collect($projects->projects)->keyBy('title');

    expect($byTitle['Ours']->badge)->toBeNull()
        ->and($byTitle['Ours']->disclosure)->toBeNull()
        ->and($byTitle['Earlier']->badge)->toBe(ProjectType::PriorTeam->publicBadge())
        ->and($byTitle['Earlier']->disclosure)->toBe(ProjectType::PriorTeam->publicDisclosure())
        ->and($byTitle->has('Example'))->toBeFalse()
        ->and($projects->bento)->toBeTrue();
});

test('the hero falls back to the trading name and the site CTA label', function () {
    app(SiteSettings::class)->cta_label = 'Get a Free Quote';
    section(PageSectionType::Hero, ['heading' => null, 'cta_label' => null]);

    /** @var HeroSectionData $hero */
    $hero = app(BuildPageSections::class)()[0];

    expect($hero->heading)->toBe('Solta Builders')
        ->and($hero->cta->label)->toBe('Get a Free Quote')
        ->and($hero->cta->href)->toBe('/quote')
        ->and($hero->tone)->toBe('emerald');
});

test('the postcode teaser submits to the quote page and needs a heading', function () {
    section(PageSectionType::Hero, ['options' => ['teaser_heading' => 'Check we cover your area']]);

    /** @var HeroSectionData $hero */
    $hero = app(BuildPageSections::class)()[0];
    expect($hero->teaserAction)->toBe('/quote')->and($hero->teaserHeading)->toBe('Check we cover your area');

    PageSection::query()->first()?->update(['options' => ['teaser_heading' => null]]);
    expect(app(BuildPageSections::class)()[0]->teaserAction)->toBeNull();
});

test('a hero background is shown only with a recorded source, and is always decorative', function () {
    Storage::fake('public');
    $hero = section(PageSectionType::Hero);
    $media = $hero->addMedia(makeTestPng(1600, 900, [120, 120, 120], ['x' => 0, 'y' => 0, 'width' => 1600, 'height' => 900]))
        ->toMediaCollection(PageSection::BACKGROUND);

    expect(app(BuildPageSections::class)()[0]->background)->toBeNull();

    $media->setCustomProperty('source', 'Licensed from Example Stock, licence 123')->save();

    $background = app(BuildPageSections::class)()[0]->background;
    expect($background)->not->toBeNull()
        ->and($background->alt)->toBe('')
        ->and($background->srcset)->toContain('960w');
});

test('attaching a background without a source is refused', function () {
    Storage::fake('public');

    section(PageSectionType::Hero)->attachBackground(makeTestPng(100, 100, [0, 0, 0], ['x' => 0, 'y' => 0, 'width' => 100, 'height' => 100]), ' ');
})->throws(InvalidArgumentException::class);

test('a page always gets an H1: a plain hero is added when the hero is missing or switched off', function () {
    section(PageSectionType::Hero, ['is_enabled' => false]);
    section(PageSectionType::CtaBand, ['sort_order' => 1]);

    $sections = app(BuildPageSections::class)('home');
    expect($sections[0])->toBeInstanceOf(HeroSectionData::class)
        ->and($sections[0]->heading)->toBe('Solta Builders')
        ->and($sections[0]->teaserAction)->toBeNull();

    $services = app(BuildPageSections::class)('services');
    expect($services[0]->heading)->toBe('Services');
});
