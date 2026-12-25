<?php

use App\Enums\AreaType;
use App\Enums\BudgetBand;
use App\Enums\ProjectType;
use App\Models\Area;
use App\Models\Project;
use App\Models\ProjectComparison;
use App\Models\Service;
use App\Settings\SiteSettings;
use Database\Seeders\ProjectsContentSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    Storage::fake('public');
    config(['app.url' => 'https://soltabuilders.co.uk', 'solta.show_demo_data' => false]);
    $this->seed(ProjectsContentSeeder::class);
    app(SiteSettings::class)->fill(['portfolio_min_projects' => 3])->save();

    $this->extensions = Service::factory()->create(['name' => 'House Extensions', 'slug' => 'house-extensions']);
    $this->lofts = Service::factory()->create(['name' => 'Loft Conversions', 'slug' => 'loft-conversions']);
    $this->county = Area::factory()->create(['type' => AreaType::County, 'name' => 'Hertfordshire', 'slug' => 'hertfordshire']);
    $this->town = Area::factory()->create(['type' => AreaType::Town, 'name' => 'St Albans', 'slug' => 'st-albans', 'parent_id' => $this->county->id]);
});

function projectsProps(string $url = '/projects'): array
{
    $props = [];
    test()->get($url)->assertOk()->assertInertia(function (AssertableInertia $page) use (&$props) {
        $page->component('projects/index');
        $props = $page->toArray()['props'];
    });

    return $props;
}

test('below the minimum the page is noindex, lists the team’s earlier work with labels, keeps examples separate and shows the CTA', function () {
    Project::factory()->withCover()->create(['type' => ProjectType::PriorTeam, 'title' => 'Earlier extension']);
    Project::factory()->example()->create(['title' => 'Typical loft']);

    $props = projectsProps();

    expect($props['seo']['noindex'])->toBeTrue()
        ->and($props['portfolio']['minimumMet'])->toBeFalse()
        ->and(collect($props['portfolio']['projects'])->pluck('title')->all())->toBe(['Earlier extension'])
        ->and($props['portfolio']['projects'][0]['badge'])->toBe(ProjectType::PriorTeam->publicBadge())
        ->and(collect($props['portfolio']['examples'])->pluck('title')->all())->toBe(['Typical loft'])
        ->and($props['portfolio']['examplesHeading'])->toBe('Project types we deliver')
        ->and($props['portfolio']['services'])->toBe([])
        ->and(collect($props['sections'])->pluck('type')->all())->toBe(['hero', 'cta_band']);
});

test('once real work reaches the minimum the grid, filters and indexing switch on; examples never count or mix in', function () {
    Project::factory()->withCover()->count(2)->for($this->extensions)->create(['type' => ProjectType::Completed]);
    Project::factory()->example()->count(3)->create();

    expect(projectsProps()['seo']['noindex'])->toBeTrue();

    Project::factory()->withCover()->for($this->lofts)->create(['type' => ProjectType::PriorTeam, 'area_id' => $this->town->id]);
    $props = projectsProps();

    expect($props['seo']['noindex'])->toBeFalse()
        ->and($props['portfolio']['minimumMet'])->toBeTrue()
        ->and($props['portfolio']['projects'])->toHaveCount(3)
        ->and(collect($props['portfolio']['projects'])->pluck('badge')->filter()->values()->all())->toBe([ProjectType::PriorTeam->publicBadge()])
        ->and(collect($props['portfolio']['services'])->pluck('value')->all())->toBe(['house-extensions', 'loft-conversions'])
        ->and(collect($props['portfolio']['areas'])->pluck('value')->all())->toBe(['hertfordshire', 'st-albans'])
        ->and($props['portfolio']['examples'])->toHaveCount(3);
});

test('a project without a cover photo is left out of the grid and does not count towards the minimum', function () {
    Project::factory()->withCover()->count(2)->create();
    Project::factory()->create(['title' => 'No photos yet']);

    $props = projectsProps();

    expect($props['portfolio']['minimumMet'])->toBeFalse()
        ->and(collect($props['portfolio']['projects'])->pluck('title'))->not->toContain('No photos yet');
});

test('the grid puts featured projects first, then those with the most photos, and labels photos and videos', function () {
    $photo = fn () => makeTestPng(16, 12, [120, 120, 120], ['x' => 0, 'y' => 0, 'width' => 16, 'height' => 12]);
    Project::factory()->withCover()->create(['title' => 'Cover only']);
    $many = Project::factory()->withCover()->create(['title' => 'Many photos', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ', 'video_title' => 'Walkthrough']);
    $many->addMedia($photo())->toMediaCollection('gallery');
    $many->addMedia($photo())->toMediaCollection('gallery');
    $many->addMedia($photo())->toMediaCollection(Project::VIDEO_POSTER);
    Project::factory()->withCover()->create(['title' => 'Featured', 'is_featured' => true]);

    $projects = collect(projectsProps()['portfolio']['projects'])->keyBy('title');

    expect($projects->keys()->all())->toBe(['Featured', 'Many photos', 'Cover only'])
        ->and($projects['Many photos']['photosLabel'])->toBe('3 photos')
        ->and($projects['Many photos']['videoLabel'])->toBe('Video')
        ->and($projects['Cover only']['photosLabel'])->toBeNull()
        ->and($projects['Cover only']['videoLabel'])->toBeNull();
});

test('filters come from the URL; a county includes its towns; unknown values are ignored; the canonical stays /projects', function () {
    Project::factory()->withCover()->for($this->extensions)->create(['type' => ProjectType::Completed, 'title' => 'Extension in St Albans', 'area_id' => $this->town->id]);
    Project::factory()->withCover()->for($this->extensions)->create(['type' => ProjectType::Completed, 'title' => 'Extension elsewhere']);
    Project::factory()->withCover()->for($this->lofts)->create(['type' => ProjectType::Completed, 'title' => 'Loft']);

    expect(collect(projectsProps('/projects?service=house-extensions')['portfolio']['projects'])->pluck('title')->sort()->values()->all())
        ->toBe(['Extension elsewhere', 'Extension in St Albans']);

    $props = projectsProps('/projects?area=hertfordshire');
    expect(collect($props['portfolio']['projects'])->pluck('title')->all())->toBe(['Extension in St Albans'])
        ->and($props['portfolio']['area'])->toBe('hertfordshire')
        ->and($props['portfolio']['resultsLabel'])->toBe('1 project')
        ->and($props['seo']['canonical'])->toBe('https://soltabuilders.co.uk/projects');

    $props = projectsProps('/projects?service=nonsense&area=<script>');
    expect($props['portfolio']['projects'])->toHaveCount(3)
        ->and($props['portfolio']['service'])->toBeNull()
        ->and($props['portfolio']['area'])->toBeNull();
});

test('a project page shows its label, facts (budget only if switched on), story and CTA', function () {
    $project = Project::factory()->withCover()->for($this->extensions)->create([
        'type' => ProjectType::PriorTeam, 'title' => 'Rear extension', 'slug' => 'rear-extension',
        'location_label' => 'St Albans, Hertfordshire', 'completed_on' => '2024-05-01', 'duration_weeks' => 12,
        'budget_band' => BudgetBand::From50kTo100k, 'show_budget' => true,
        'brief' => 'More space.', 'challenge' => 'A shared drain.', 'solution' => 'Diverted it.', 'outcome' => 'Bright kitchen.',
    ]);

    $this->get('/projects/rear-extension')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('projects/show')
        ->where('project.badge', ProjectType::PriorTeam->publicBadge())
        ->where('project.disclosure', ProjectType::PriorTeam->publicDisclosure())
        ->where('project.facts', [
            ['label' => 'Service', 'value' => 'House Extensions'],
            ['label' => 'Location', 'value' => 'St Albans, Hertfordshire'],
            ['label' => 'Completed', 'value' => 'May 2024'],
            ['label' => 'Duration', 'value' => '12 weeks'],
            ['label' => 'Budget', 'value' => BudgetBand::From50kTo100k->getLabel()],
        ])
        // The brief is shown on its own, above the story.
        ->where('project.brief', 'More space.')
        ->where('project.story', fn ($story) => collect($story)->pluck('heading')->all() === ['The challenge', 'What was done', 'The outcome'])
        ->where('project.cta.href', "/quote?service={$this->extensions->id}&project=rear-extension")
        ->where('project.breadcrumbs.1', ['label' => 'Projects', 'href' => '/projects']));

    $project->update(['show_budget' => false]);
    $this->get('/projects/rear-extension')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('project.facts', fn ($facts) => ! collect($facts)->pluck('label')->contains('Budget')));
});

test('example project pages carry no job details and are never indexed', function () {
    Project::factory()->withCover()->count(3)->create(['type' => ProjectType::Completed]);
    Project::factory()->example()->for($this->lofts)->create(['slug' => 'typical-loft', 'location_label' => 'Should not show', 'completed_on' => '2020-01-01', 'solution' => 'Dormer and stairs.']);

    $this->get('/projects/typical-loft')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('seo.noindex', true)
        ->where('project.badge', ProjectType::Example->publicBadge())
        ->where('project.facts', fn ($facts) => collect($facts)->pluck('label')->intersect(['Location', 'Completed'])->isEmpty())
        ->where('project.story.0.heading', 'How it is usually done'));
});

test('real-work pages are indexed only once the minimum is met', function () {
    Project::factory()->withCover()->create(['type' => ProjectType::Completed, 'slug' => 'ours']);

    $this->get('/projects/ours')->assertInertia(fn (AssertableInertia $page) => $page->where('seo.noindex', true));

    Project::factory()->withCover()->count(2)->create(['type' => ProjectType::Completed]);
    $this->get('/projects/ours')->assertInertia(fn (AssertableInertia $page) => $page->where('seo.noindex', false));
});

test('unpublished and demo projects are not found', function () {
    Project::factory()->withCover()->create(['slug' => 'draft', 'is_published' => false]);
    Project::factory()->withCover()->create(['slug' => 'demo', 'is_demo' => true]);

    $this->get('/projects/draft')->assertNotFound();
    $this->get('/projects/demo')->assertNotFound();
});

test('the gallery starts with the cover; before/after pairs need both images', function () {
    $project = Project::factory()->create(['slug' => 'with-photos']);
    $png = fn () => makeTestPng(1600, 1200, [120, 120, 120], ['x' => 0, 'y' => 0, 'width' => 1600, 'height' => 1200]);
    $project->addMedia($png())->withCustomProperties(['alt' => 'Finished kitchen', 'source' => 'Own photo'])->toMediaCollection('cover');
    $project->addMedia($png())->withCustomProperties(['alt' => 'Roof lights', 'caption' => 'Three flat roof lights', 'source' => 'Own photo'])->toMediaCollection('gallery');
    $pair = ProjectComparison::factory()->for($project)->create(['caption' => 'Kitchen wall removed']);
    $pair->addMedia($png())->withCustomProperties(['alt' => 'Before'])->toMediaCollection('before');
    ProjectComparison::factory()->for($project)->create(); // no images: left out

    $this->get('/projects/with-photos')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('project.gallery.0.alt', 'Finished kitchen')
        ->where('project.gallery.1.caption', 'Three flat roof lights')
        ->where('project.gallery.0.thumb.srcset', fn (string $srcset) => str_contains($srcset, '480w'))
        ->where('project.comparisons', []));

    $pair->addMedia($png())->withCustomProperties(['alt' => 'After'])->toMediaCollection('after');
    $this->get('/projects/with-photos')->assertInertia(fn (AssertableInertia $page) => $page
        ->has('project.comparisons', 1)
        ->where('project.comparisons.0.caption', 'Kitchen wall removed'));
});

test('the sitemap lists /projects and real-work pages only once the minimum is met', function () {
    Project::factory()->withCover()->count(2)->create(['type' => ProjectType::Completed]);
    Project::factory()->example()->create(['slug' => 'an-example']);
    $locations = fn () => sitemapLocations((string) $this->get('/sitemap.xml')->getContent());

    expect($locations())->not->toContain('https://soltabuilders.co.uk/projects');

    $ours = Project::factory()->withCover()->create(['type' => ProjectType::Completed, 'slug' => 'ours']);
    expect($locations())->toContain('https://soltabuilders.co.uk/projects', 'https://soltabuilders.co.uk/projects/ours')
        ->not->toContain('https://soltabuilders.co.uk/projects/an-example');
    expect($ours->exists)->toBeTrue();
});
