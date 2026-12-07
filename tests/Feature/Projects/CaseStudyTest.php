<?php

use App\Enums\PlanningRoute;
use App\Enums\ProjectType;
use App\Enums\ReviewStatus;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Mail\LeadReceived;
use App\Models\Lead;
use App\Models\PageSection;
use App\Models\Project;
use App\Models\ProjectTimelineStep;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\ProjectsContentSeeder;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Livewire\Livewire;

beforeEach(function () {
    config(['solta.show_demo_data' => false]);
    Storage::fake('public');
    Storage::fake('local');
    $this->seed(ProjectsContentSeeder::class);
    $this->service = Service::factory()->create(['name' => 'House Extensions']);
});

function caseStudy(array $attributes = []): Project
{
    return Project::factory()->for(test()->service)->create(['type' => ProjectType::Completed, 'slug' => 'rear-extension', 'title' => 'Rear extension', ...$attributes]);
}

test('the timeline lists stages in order, with a photo only where it has alt text', function () {
    $project = caseStudy();
    ProjectTimelineStep::factory()->for($project)->create(['title' => 'Handover', 'sort_order' => 2]);
    $first = ProjectTimelineStep::factory()->for($project)->create(['stage_label' => 'Week 1', 'title' => 'Groundworks', 'sort_order' => 0, 'photo_alt' => 'Trench foundations dug']);
    $first->addMedia(UploadedFile::fake()->image('ground.jpg', 1200, 900))->toMediaCollection(ProjectTimelineStep::PHOTO);
    $noAlt = ProjectTimelineStep::factory()->for($project)->create(['title' => 'Roof', 'sort_order' => 1, 'photo_alt' => null]);
    $noAlt->addMedia(UploadedFile::fake()->image('roof.jpg', 1200, 900))->toMediaCollection(ProjectTimelineStep::PHOTO);

    $this->get('/projects/rear-extension')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('project.timeline.heading', 'Build timeline')
        ->where('project.timeline.steps', fn ($steps) => collect($steps)->pluck('title')->all() === ['Groundworks', 'Roof', 'Handover'])
        ->where('project.timeline.steps.0.stageLabel', 'Week 1')
        ->where('project.timeline.steps.0.photo.alt', 'Trench foundations dug')
        ->where('project.timeline.steps.1.photo', null));
});

test('the timeline is left out with no stages, or when its template heading is cleared', function () {
    $project = caseStudy();

    $this->get('/projects/rear-extension')->assertInertia(fn (AssertableInertia $page) => $page->where('project.timeline', null));

    ProjectTimelineStep::factory()->for($project)->create();
    PageSection::query()->where('page', 'project-template')->where('type', 'timeline')->update(['heading' => null]);

    $this->get('/projects/rear-extension')->assertInertia(fn (AssertableInertia $page) => $page->where('project.timeline', null));
});

test('key facts include property, floor area, planning and up to six filled extra facts', function () {
    caseStudy([
        'duration_weeks' => null, 'budget_band' => null, 'location_label' => null, 'completed_on' => null,
        'property_type' => '1930s semi', 'floor_area_m2' => 28, 'planning_route' => PlanningRoute::HouseholderPlanning,
        'extra_facts' => [
            ['label' => 'Steel beams', 'value' => '2'], ['label' => 'Blank', 'value' => ''],
            ...array_map(fn (int $n): array => ['label' => "Fact {$n}", 'value' => (string) $n], range(1, 6)),
        ],
    ]);

    $this->get('/projects/rear-extension')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('project.facts', fn ($facts) => collect($facts)->map(fn ($fact) => $fact['label'].': '.$fact['value'])->all() === [
            'Service: House Extensions', 'Property: 1930s semi', 'Floor area added: 28 m²', 'Planning: Householder planning permission',
            'Steel beams: 2', 'Fact 1: 1', 'Fact 2: 2', 'Fact 3: 3', 'Fact 4: 4',
        ]));
});

test('the chosen review is featured and not repeated; otherwise the newest linked one', function () {
    $project = caseStudy();
    $older = Testimonial::factory()->for($project)->create(['body' => 'Older review.', 'reviewed_on' => '2026-01-01']);
    $newer = Testimonial::factory()->for($project)->create(['body' => 'Newer review.', 'reviewed_on' => '2026-06-01']);
    Testimonial::factory()->for($project)->pending()->create(['body' => 'Waiting.']);

    $this->get('/projects/rear-extension')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('project.featuredReview.body', 'Newer review.')
        ->where('project.testimonials', fn ($reviews) => collect($reviews)->pluck('body')->all() === ['Older review.']));

    $project->update(['featured_testimonial_id' => $older->id]);

    $this->get('/projects/rear-extension')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('project.featuredReview.body', 'Older review.')
        ->where('project.testimonials', fn ($reviews) => collect($reviews)->pluck('body')->all() === ['Newer review.']));

    // A chosen review that is withdrawn, or belongs to another project, is not featured.
    $older->update(['status' => ReviewStatus::Rejected]);
    $this->get('/projects/rear-extension')->assertInertia(fn (AssertableInertia $page) => $page->where('project.featuredReview.body', 'Newer review.'));

    $project->update(['featured_testimonial_id' => Testimonial::factory()->create(['body' => 'Elsewhere.'])->id]);
    $this->get('/projects/rear-extension')->assertInertia(fn (AssertableInertia $page) => $page->where('project.featuredReview.body', 'Newer review.'));
});

test('example projects never show a review', function () {
    $project = caseStudy(['type' => ProjectType::Example]);
    $project->update(['featured_testimonial_id' => Testimonial::factory()->for($project)->create()->id]);

    $this->get('/projects/rear-extension')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('project.featuredReview', null)
        ->where('project.testimonials', []));
});

test('"Planning a similar project?" links to the quote form with the service and project', function () {
    caseStudy();
    $href = "/quote?service={$this->service->id}&project=rear-extension";

    $this->get('/projects/rear-extension')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('project.similar.heading', 'Planning a similar project?')
        ->where('project.similar.cta.href', $href)
        ->where('project.cta.href', $href));

    $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
        ->where('initial.service_id', $this->service->id)
        ->where('initial.similar_project', 'rear-extension')
        ->where('similarProject', ['slug' => 'rear-extension', 'title' => 'Rear extension']));
});

test('an unknown or unpublished project in the quote link is ignored', function (string $slug) {
    caseStudy(['slug' => 'hidden', 'is_published' => false]);

    $this->get("/quote?project={$slug}")->assertInertia(fn (AssertableInertia $page) => $page
        ->where('similarProject', null)
        ->where('initial.similar_project', null));
})->with(['unknown' => ['no-such-project'], 'unpublished' => ['hidden']]);

test('the lead records the project it came from, and the company email links to it', function () {
    Mail::fake();
    fakeServices();
    $project = caseStudy();

    $this->post('/quote', validQuote(['similar_project' => 'rear-extension']))->assertRedirect('/quote/thanks');
    $lead = Lead::query()->sole();

    expect($lead->similar_project_id)->toBe($project->id)
        ->and((new LeadReceived($lead))->render())->toContain('Asked about a project like')->toContain('/projects/rear-extension');

    // An unknown project is dropped, not an error.
    $this->post('/quote', validQuote(['similar_project' => 'no-such-project', 'email' => 'other@example.org']))->assertRedirect('/quote/thanks');
    expect(Lead::query()->latest('id')->first()->similar_project_id)->toBeNull();
});

test('a timeline photo needs its alt text in the admin', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->owner()->withTwoFactor()->create());
    $project = caseStudy(['completed_on' => '2026-06-01']);

    $undoRepeaterFake = Repeater::fake();
    $step = ['stage_label' => 'Week 1', 'title' => 'Groundworks', 'body' => null, 'photo' => [UploadedFile::fake()->image('ground.jpg', 1200, 900)]];

    Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
        ->fillForm(['timelineSteps' => [[...$step, 'photo_alt' => null]]])
        ->call('save')
        ->assertHasFormErrors(['timelineSteps.0.photo_alt' => 'required']);

    Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
        ->fillForm(['timelineSteps' => [[...$step, 'photo_alt' => 'Trench foundations']]])
        ->call('save')
        ->assertHasNoFormErrors();
    $undoRepeaterFake();

    $step = $project->timelineSteps()->sole();
    expect($step->title)->toBe('Groundworks')
        ->and($step->getFirstMedia(ProjectTimelineStep::PHOTO))->not->toBeNull();
});
