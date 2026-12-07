<?php

use App\Enums\PageType;
use App\Models\Page;
use App\Models\Service;
use App\Models\TeamMember;
use Database\Seeders\HomeContentSeeder;
use Database\Seeders\ProtectionContentSeeder;
use Database\Seeders\ServicesContentSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    config(['solta.show_demo_data' => false]);
    Storage::fake('public');
});

test('a member cannot be published without their recorded consent', function () {
    $member = TeamMember::factory()->withoutConsent()->create(['is_published' => true]);

    expect($member->fresh()->is_published)->toBeFalse();

    $member->update(['publish_consent_at' => now(), 'is_published' => true]);
    expect($member->fresh()->is_published)->toBeTrue();

    // Withdrawing consent unpublishes them.
    $member->update(['publish_consent_at' => null]);
    expect($member->fresh()->is_published)->toBeFalse();
});

test('the home page shows published members in order, with initials when there is no photo', function () {
    $this->seed(HomeContentSeeder::class);
    TeamMember::factory()->create(['name' => 'Sam Example', 'role' => 'Site manager', 'years_experience' => 1, 'qualifications' => ['CSCS Gold card', ''], 'sort_order' => 1]);
    TeamMember::factory()->create(['name' => 'Alex Jordan-Smith', 'sort_order' => 0]);
    TeamMember::factory()->unpublished()->create(['name' => 'Not Published']);
    TeamMember::factory()->create(['name' => 'Demo Person', 'is_demo' => true]);

    $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('sections', function ($sections) {
            $team = collect($sections)->firstWhere('type', 'team');

            return $team['heading'] === 'Meet the team'
                && array_column($team['members'], 'name') === ['Alex Jordan-Smith', 'Sam Example']
                && $team['members'][0]['initials'] === 'AJ'
                && $team['members'][1]['experience'] === '1 year in the trade'
                && $team['members'][1]['qualifications'] === ['CSCS Gold card']
                && $team['members'][1]['photo'] === null;
        }));
});

test('the team section is left out when nobody is published', function () {
    $this->seed(HomeContentSeeder::class);
    TeamMember::factory()->withoutConsent()->create();

    $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('sections', fn ($sections) => collect($sections)->doesntContain('type', 'team')));
});

test('a photo is shown with the person named in the alt text', function () {
    $this->seed(HomeContentSeeder::class);
    $member = TeamMember::factory()->create(['name' => 'Sam Example', 'role' => 'Site manager']);
    $member->addMedia(UploadedFile::fake()->image('sam.jpg', 800, 800))->toMediaCollection(TeamMember::PHOTO);

    $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('sections', function ($sections) {
            $photo = collect($sections)->firstWhere('type', 'team')['members'][0]['photo'];

            return $photo['alt'] === 'Sam Example, Site manager' && str_contains($photo['srcset'], '640w');
        }));
});

test('a service page shows only the members who lead that service', function () {
    $this->seed(ServicesContentSeeder::class);
    $service = Service::factory()->create(['name' => 'Loft conversion']);
    TeamMember::factory()->create(['name' => 'Linked'])->services()->attach($service);
    TeamMember::factory()->create(['name' => 'Other work']);

    $this->get("/services/{$service->slug}")->assertInertia(fn (AssertableInertia $page) => $page
        ->where('sections', function ($sections) {
            $team = collect($sections)->firstWhere('type', 'team');

            return $team['heading'] === 'Who will build your Loft conversion'
                && array_column($team['members'], 'name') === ['Linked'];
        }));
});

test('content pages show the team only when switched on; legal pages never do', function () {
    $this->seed(ProtectionContentSeeder::class);
    TeamMember::factory()->create(['name' => 'Sam Example']);
    $about = Page::factory()->create(['type' => PageType::Content, 'slug' => Page::ABOUT_SLUG, 'is_published' => true, 'show_team' => true]);
    $other = Page::factory()->create(['type' => PageType::Content, 'slug' => 'our-story', 'is_published' => true, 'show_team' => false]);
    $legal = Page::factory()->create(['type' => PageType::Legal, 'slug' => 'privacy-notice', 'is_published' => true, 'show_team' => true]);

    $this->get('/'.$about->slug)->assertInertia(fn (AssertableInertia $page) => $page
        ->where('page.team.heading', 'Meet the team')
        ->where('page.team.members.0.name', 'Sam Example'));
    $this->get('/'.$other->slug)->assertInertia(fn (AssertableInertia $page) => $page->where('page.team', null));
    $this->get('/'.$legal->slug)->assertInertia(fn (AssertableInertia $page) => $page->where('page.team', null));
});
