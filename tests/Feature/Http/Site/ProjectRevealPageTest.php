<?php

use App\Filament\Resources\Projects\Pages\ManageProjectReveal;
use App\Models\Project;
use App\Models\ProjectReveal;
use App\Models\User;
use Database\Seeders\ProjectsContentSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');
    config(['solta.show_demo_data' => false]);
    $this->seed(ProjectsContentSeeder::class);
});

/**
 * A project whose reveal has passed every gate and is published.
 */
function projectWithLiveReveal(array $attributes = []): Project
{
    $project = Project::factory()->create($attributes);
    $reveal = ProjectReveal::factory()->for($project)->create(['is_demo' => $project->is_demo]);

    foreach (['finished', 'behind'] as $collection) {
        $reveal->addMedia(makeTestPng(400, 300, [120, 120, 120], ['x' => 0, 'y' => 0, 'width' => 10, 'height' => 10]))
            ->withCustomProperties(['alt' => "Alt for {$collection}", 'source' => 'Own photo'])
            ->toMediaCollection($collection);
    }

    $reveal->refresh()->confirmAlignment();
    $reveal->savePins([['text' => 'Steel beam', 'x' => 50, 'y' => 30]]);
    $reveal->recordPreview((string) $reveal->contentFingerprint());
    $reveal->publish();

    return $project;
}

function previewUrl(Project $project): string
{
    return URL::temporarySignedRoute('admin.reveal-preview', now()->addMinutes(30), [
        'project' => $project->id,
        'fingerprint' => $project->reveal?->contentFingerprint(),
    ]);
}

test('a live reveal is shown on its own project page only', function () {
    $withReveal = projectWithLiveReveal(['slug' => 'knock-through']);
    Project::factory()->create(['slug' => 'other-project']);

    $this->get('/projects/knock-through')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('project.reveal.pins.0.text', 'Steel beam')
        ->where('project.reveal.behind.alt', 'Alt for behind')
        ->where('project.reveal.behindFrame.scale', 1));

    $this->get('/projects/other-project')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('project.reveal', null));

    expect($withReveal->reveal->project_id)->toBe($withReveal->id);
});

test('a reveal changed since publishing is not shown', function () {
    projectWithLiveReveal(['slug' => 'knock-through']);
    Project::query()->where('slug', 'knock-through')->firstOrFail()->reveal->saveFrames(['scale' => 1.2], []);

    $this->get('/projects/knock-through')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('project.reveal', null));
});

test('a demo reveal never appears when demo data is off, even on a real project', function () {
    $project = projectWithLiveReveal(['slug' => 'real-project']);
    ProjectReveal::query()->whereKey($project->reveal->id)->update(['is_demo' => true]);

    $this->get('/projects/real-project')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('project.reveal', null));
});

test('the preview needs a signed link and a signed-in admin with two-factor sign-in', function () {
    $project = projectWithLiveReveal();
    $url = previewUrl($project);

    $this->get(route('admin.reveal-preview', ['project' => $project->id]))->assertForbidden();
    $this->get($url)->assertRedirect(Filament::getPanel('admin')->getLoginUrl());
    $this->actingAs(User::factory()->editor()->create())->get($url)->assertForbidden();
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();

    $this->actingAs(User::factory()->editor()->withTwoFactor()->create())->get($url)
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('revealPreview', true)
            ->where('project.reveal.pins.0.text', 'Steel beam'));
});

test('a preview link for one project cannot open another project', function () {
    $first = projectWithLiveReveal();
    $second = projectWithLiveReveal();
    $tampered = str_replace("x-ray-preview/{$first->id}", "x-ray-preview/{$second->id}", previewUrl($first));

    $this->actingAs(User::factory()->editor()->withTwoFactor()->create())->get($tampered)->assertForbidden();
});

test('opening the preview shows the unpublished draft and counts as previewing the current version only', function () {
    $project = projectWithLiveReveal();
    $reveal = $project->reveal;
    $reveal->savePins([['text' => 'Insulation', 'x' => 40, 'y' => 10]]);
    $staleUrl = URL::temporarySignedRoute('admin.reveal-preview', now()->addMinutes(30), ['project' => $project->id, 'fingerprint' => 'stale']);
    $this->actingAs(User::factory()->editor()->withTwoFactor()->create());

    $this->get($staleUrl)->assertInertia(fn (AssertableInertia $page) => $page->where('project.reveal.pins.0.text', 'Insulation'));
    expect($reveal->refresh()->blockers())->toBe(['preview']);

    $this->get(previewUrl($project->refresh()));
    expect($reveal->refresh()->blockers())->toBe([]);
});

test('the admin editor changes only its own project’s reveal and enforces the gates', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->editor()->withTwoFactor()->create());
    $first = projectWithLiveReveal();
    $second = projectWithLiveReveal();
    $secondPins = $second->reveal->pins;

    Livewire::test(ManageProjectReveal::class, ['record' => $first->getRouteKey()])
        ->call('savePins', [['text' => 'Cable routes', 'x' => 10, 'y' => 50]])
        ->call('publish')
        ->assertNotified();

    expect($first->reveal->refresh()->pinList())->toBe([['text' => 'Cable routes', 'x' => 10.0, 'y' => 50.0]])
        ->and($first->reveal->isLive())->toBeFalse()
        ->and($second->reveal->refresh()->pins)->toBe($secondPins)
        ->and($second->reveal->isLive())->toBeTrue();
});
