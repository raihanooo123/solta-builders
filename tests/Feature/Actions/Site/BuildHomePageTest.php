<?php

use App\Actions\Site\BuildHomePage;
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
    return array_map(fn ($section) => $section->type->value, app(BuildHomePage::class)());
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

    Project::factory()->count(2)->create();
    Project::factory()->create(['is_published' => false]);
    expect(homeSectionTypes())->toBe([]);

    Project::factory()->create();
    expect(homeSectionTypes())->toBe(['projects']);
});

test('demo projects never count towards the minimum when demo data is off', function () {
    config(['solta.show_demo_data' => false]);
    app(SiteSettings::class)->portfolio_min_projects = 1;
    section(PageSectionType::Projects);
    Project::factory()->create(['is_demo' => true]);

    expect(homeSectionTypes())->toBe([]);
});

test('projects that are not our own completed work carry their label and disclosure', function () {
    app(SiteSettings::class)->portfolio_min_projects = 1;
    section(PageSectionType::Projects, ['options' => ['limit' => 6]]);
    Project::factory()->create(['type' => ProjectType::Completed, 'title' => 'Ours']);
    Project::factory()->create(['type' => ProjectType::PriorTeam, 'title' => 'Earlier']);
    Project::factory()->example()->create(['title' => 'Example']);

    /** @var ProjectsSectionData $projects */
    $projects = app(BuildHomePage::class)()[0];
    $byTitle = collect($projects->projects)->keyBy('title');

    expect($byTitle['Ours']->badge)->toBeNull()
        ->and($byTitle['Ours']->disclosure)->toBeNull()
        ->and($byTitle['Earlier']->badge)->toBe(ProjectType::PriorTeam->publicBadge())
        ->and($byTitle['Earlier']->disclosure)->toBe(ProjectType::PriorTeam->publicDisclosure())
        ->and($byTitle['Example']->badge)->toBe(ProjectType::Example->publicBadge())
        ->and($byTitle['Example']->disclosure)->not->toBeNull();
});

test('the hero falls back to the trading name and the site CTA label', function () {
    app(SiteSettings::class)->cta_label = 'Get a Free Quote';
    section(PageSectionType::Hero, ['heading' => null, 'cta_label' => null]);

    /** @var HeroSectionData $hero */
    $hero = app(BuildHomePage::class)()[0];

    expect($hero->heading)->toBe('Solta Builders')
        ->and($hero->cta->label)->toBe('Get a Free Quote')
        ->and($hero->cta->href)->toBe('/quote')
        ->and($hero->tone)->toBe('emerald');
});

test('the postcode teaser submits to the quote page and needs a heading', function () {
    section(PageSectionType::Hero, ['options' => ['teaser_heading' => 'Check we cover your area']]);

    /** @var HeroSectionData $hero */
    $hero = app(BuildHomePage::class)()[0];
    expect($hero->teaserAction)->toBe('/quote')->and($hero->teaserHeading)->toBe('Check we cover your area');

    PageSection::query()->first()?->update(['options' => ['teaser_heading' => null]]);
    expect(app(BuildHomePage::class)()[0]->teaserAction)->toBeNull();
});

test('a hero background is shown only with a recorded source, and is always decorative', function () {
    Storage::fake('public');
    $hero = section(PageSectionType::Hero);
    $media = $hero->addMedia(makeTestPng(1600, 900, [120, 120, 120], ['x' => 0, 'y' => 0, 'width' => 1600, 'height' => 900]))
        ->toMediaCollection(PageSection::BACKGROUND);

    expect(app(BuildHomePage::class)()[0]->background)->toBeNull();

    $media->setCustomProperty('source', 'Licensed from Example Stock, licence 123')->save();

    $background = app(BuildHomePage::class)()[0]->background;
    expect($background)->not->toBeNull()
        ->and($background->alt)->toBe('')
        ->and($background->srcset)->toContain('960w');
});

test('attaching a background without a source is refused', function () {
    Storage::fake('public');

    section(PageSectionType::Hero)->attachBackground(makeTestPng(100, 100, [0, 0, 0], ['x' => 0, 'y' => 0, 'width' => 100, 'height' => 100]), ' ');
})->throws(InvalidArgumentException::class);
