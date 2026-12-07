<?php

use App\Enums\GuaranteeType;
use App\Enums\GuideType;
use App\Enums\UserRole;
use App\Filament\Pages\ManageSiteSettings;
use App\Filament\RelationManagers\ImagesRelationManager;
use App\Filament\Resources\Guarantees\Pages\CreateGuarantee;
use App\Filament\Resources\Guides\Pages\CreateGuide;
use App\Filament\Resources\Redirects\Pages\CreateRedirect;
use App\Filament\Resources\Services\Pages\EditService;
use App\Filament\Resources\TeamMembers\Pages\CreateTeamMember;
use App\Filament\Resources\Testimonials\Pages\CreateTestimonial;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Area;
use App\Models\Guarantee;
use App\Models\Guide;
use App\Models\Redirect;
use App\Models\Service;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\User;
use App\Settings\SiteSettings;
use App\Support\ReviewImages\ReviewImages;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    Storage::fake('public');
    Storage::fake('local');
    $this->actingAs(User::factory()->owner()->withTwoFactor()->create());
});

function imagesManager(Service $service)
{
    return Livewire::test(ImagesRelationManager::class, ['ownerRecord' => $service, 'pageClass' => EditService::class]);
}

test('an inspiration image is added with its credit, alt text and source', function () {
    $service = Service::factory()->create();

    imagesManager($service)->callAction(TestAction::make('create')->table(), data: [
        'collection' => 'inspiration',
        'file' => UploadedFile::fake()->image('kitchen.jpg', 1600, 1200),
        'alt' => 'Bright kitchen with an island and pendant lights',
        'caption' => 'Shaker-style units with a quartz worktop',
        'source' => 'Photo by Jane on Unsplash (Unsplash Licence)',
        'credit' => 'Jane',
        'is_own_work' => false,
    ])->assertHasNoFormErrors();

    $media = $service->fresh()?->getFirstMedia('inspiration');
    expect($media?->custom_properties)->toMatchArray([
        'alt' => 'Bright kitchen with an island and pendant lights',
        'caption' => 'Shaker-style units with a quartz worktop',
        'source' => 'Photo by Jane on Unsplash (Unsplash Licence)',
        'credit' => 'Jane',
        'is_own_work' => false,
    ])->and(Activity::query()->where('description', 'image added')->count())->toBe(1);
});

test('alt text or a caption that claims the work as ours is refused unless it is our own work', function () {
    $service = Service::factory()->create();
    $data = [
        'collection' => 'hero',
        'file' => UploadedFile::fake()->image('loft.jpg', 1600, 1200),
        'alt' => 'Our latest loft conversion in Luton',
        'source' => 'Licensed stock',
        'is_own_work' => false,
    ];

    imagesManager($service)->callAction(TestAction::make('create')->table(), data: $data)->assertHasFormErrors(['alt']);
    expect($service->fresh()?->getMedia('hero'))->toBeEmpty();

    imagesManager($service)->callAction(TestAction::make('create')->table(), data: [...$data, 'is_own_work' => true, 'source' => 'Own photo'])->assertHasNoFormErrors();
    expect($service->fresh()?->getMedia('hero'))->toHaveCount(1);
});

test('a source or licence is required, and decorative-only images need no alt text', function () {
    $service = Service::factory()->create();

    imagesManager($service)->callAction(TestAction::make('create')->table(), data: [
        'collection' => 'hero', 'file' => UploadedFile::fake()->image('x.jpg', 800, 600), 'alt' => 'A kitchen', 'source' => '',
    ])->assertHasFormErrors(['source' => 'required']);
});

test('review-only images are flagged in the list', function () {
    $service = Service::factory()->create();
    $service->attachHeroImage(makeTestPng(800, 600, [120, 120, 120], ['x' => 0, 'y' => 0, 'width' => 800, 'height' => 600]), 'Photo by Jane on Unsplash', 'A kitchen')
        ->setCustomProperty(ReviewImages::FLAG, true)->save();

    imagesManager($service)->assertSee(__('admin.images.review_only'));
});

test('editing an image updates its alt text, still under the ownership rule', function () {
    $service = Service::factory()->create();
    $media = $service->attachHeroImage(makeTestPng(800, 600, [120, 120, 120], ['x' => 0, 'y' => 0, 'width' => 800, 'height' => 600]), 'Licensed', 'A kitchen');

    imagesManager($service)->callAction(TestAction::make('edit')->table($media), data: ['alt' => 'We built this kitchen'])->assertHasFormErrors(['alt']);
    imagesManager($service)->callAction(TestAction::make('edit')->table($media), data: ['alt' => 'Kitchen with a central island'])->assertHasNoFormErrors();

    expect($media->fresh()?->getCustomProperty('alt'))->toBe('Kitchen with a central island');
});

test('a testimonial needs the genuine-review confirmation and a link to where it was published', function () {
    $data = ['author_name' => 'Pat', 'rating' => 5, 'reviewed_on' => '2026-11-01', 'body' => 'Great work.', 'source' => 'google', 'source_url' => 'https://g.page/r/abc', 'is_published' => true];

    Livewire::test(CreateTestimonial::class)->fillForm($data)->call('create')->assertHasFormErrors(['genuine' => 'accepted']);
    Livewire::test(CreateTestimonial::class)->fillForm([...$data, 'source_url' => null, 'genuine' => true])->call('create')->assertHasFormErrors(['source_url' => 'required']);
    Livewire::test(CreateTestimonial::class)->fillForm([...$data, 'genuine' => true])->call('create')->assertHasNoFormErrors();

    expect(Testimonial::query()->where('author_name', 'Pat')->exists())->toBeTrue();
});

test('the redirect form shows loop errors instead of failing', function () {
    Redirect::factory()->create(['from_path' => '/b', 'to_path' => '/a']);

    Livewire::test(CreateRedirect::class)
        ->fillForm(['from_path' => '/a', 'to_path' => '/b', 'status_code' => 301])
        ->call('create')
        ->assertHasFormErrors(['to_path']);
});

test('roles are saved, but the last owner cannot be demoted', function () {
    $editor = User::factory()->editor()->create();

    Livewire::test(EditUser::class, ['record' => $editor->getRouteKey()])->fillForm(['role' => UserRole::Owner->value])->call('save')->assertHasNoFormErrors();
    expect($editor->fresh()?->role)->toBe(UserRole::Owner);

    $editor->forceFill(['role' => UserRole::Editor])->save();
    $me = auth()->user();
    Livewire::test(EditUser::class, ['record' => $me->getRouteKey()])->fillForm(['role' => UserRole::Editor->value])->call('save')->assertHasErrors();
    expect($me->fresh()?->role)->toBe(UserRole::Owner);
});

test('settings saves are logged', function () {
    Livewire::test(ManageSiteSettings::class)
        ->fillForm(['retention_spam_days' => 14])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(SiteSettings::class)->retention_spam_days)->toBe(14)
        ->and(Activity::query()->where('description', 'settings saved')->sole()->properties?->toArray())->toBe(['settings' => 'SiteSettings']);
});

test('Markdown editors cannot upload images (images go through the Images panel and its rules)', function () {
    $service = Service::factory()->create();

    Livewire::test(EditService::class, ['record' => $service->getRouteKey()])
        ->assertFormFieldExists('body', fn ($field): bool => ! $field->hasToolbarButton('attachFiles'));
});

test('a third-party guarantee needs its provider named', function () {
    $data = ['type' => GuaranteeType::InsuranceBacked->value, 'name' => 'Backed guarantee', 'summary' => 'Covers the work if we cease trading.', 'is_published' => true];

    Livewire::test(CreateGuarantee::class)->fillForm($data)->call('create')->assertHasFormErrors(['provider' => 'required']);
    Livewire::test(CreateGuarantee::class)->fillForm([...$data, 'type' => GuaranteeType::Workmanship->value])->call('create')->assertHasNoFormErrors();

    expect(Guarantee::query()->sole()->type)->toBe(GuaranteeType::Workmanship);
});

test('a team member saved without consent stays unpublished', function () {
    $service = Service::factory()->create();

    Livewire::test(CreateTeamMember::class)
        ->fillForm(['name' => 'Sam Example', 'role' => 'Site manager', 'services' => [$service->id], 'is_published' => true])
        ->call('create')
        ->assertHasNoFormErrors();

    $member = TeamMember::query()->sole();
    expect($member->is_published)->toBeFalse()
        ->and($member->services->pluck('id')->all())->toBe([$service->id]);
});

test('a guide is created with its services, areas and author', function () {
    $service = Service::factory()->create();
    $area = Area::factory()->create();
    $author = TeamMember::factory()->create();

    Livewire::test(CreateGuide::class)
        ->fillForm([
            'title' => 'What an extension costs', 'type' => GuideType::Cost->value, 'body' => "# Costs\n\nText.",
            'services' => [$service->id], 'areas' => [$area->id], 'author_id' => $author->id, 'is_published' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $guide = Guide::query()->sole();
    expect($guide->slug)->toBe('what-an-extension-costs')
        ->and($guide->services->pluck('id')->all())->toBe([$service->id])
        ->and($guide->areas->pluck('id')->all())->toBe([$area->id])
        ->and($guide->author_id)->toBe($author->id);
});

test('a video needs a YouTube or Vimeo link, a title and a poster; someone else’s video needs a neutral, credited description', function () {
    $service = Service::factory()->create();
    $edit = fn () => Livewire::test(EditService::class, ['record' => $service->getRouteKey()]);

    $edit()->fillForm(['video_url' => 'https://example.com/video'])->call('save')
        ->assertHasFormErrors(['video_url', 'video_title' => 'required', 'video_poster' => 'required']);

    $edit()->fillForm([
        'video_url' => 'https://youtu.be/dQw4w9WgXcQ', 'video_title' => 'Our new extension', 'video_is_own_work' => false,
        'video_poster' => [UploadedFile::fake()->image('poster.jpg', 1280, 720)],
    ])->call('save')->assertHasFormErrors(['video_title', 'video_credit' => 'required']);

    $edit()->fillForm([
        'video_url' => 'https://youtu.be/dQw4w9WgXcQ', 'video_title' => 'A glazed extension', 'video_is_own_work' => false, 'video_credit' => 'Example Films',
        'video_poster' => [UploadedFile::fake()->image('poster.jpg', 1280, 720)],
    ])->call('save')->assertHasNoFormErrors();

    expect($service->refresh()->video_credit)->toBe('Example Films')
        ->and($service->getFirstMedia(Service::VIDEO_POSTER))->not->toBeNull();
});
