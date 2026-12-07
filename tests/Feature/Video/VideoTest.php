<?php

use App\Models\Project;
use App\Models\Service;
use App\Support\Video\VideoEmbed;
use Database\Seeders\ProjectsContentSeeder;
use Database\Seeders\ServicesContentSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    config(['app.url' => 'https://soltabuilders.co.uk', 'solta.show_demo_data' => false]);
    Storage::fake('public');
    $this->seed([ServicesContentSeeder::class, ProjectsContentSeeder::class]);
});

function withPoster(Project|Service $owner): void
{
    $owner->addMedia(makeTestPng(1280, 720, [90, 90, 90], ['x' => 0, 'y' => 0, 'width' => 1280, 'height' => 720]))
        ->toMediaCollection($owner::VIDEO_POSTER);
}

function videoSection(string $url): ?array
{
    return collect(test()->get($url)->assertOk()->viewData('page')['props']['sections'])->firstWhere('type', 'video');
}

function videoObject(string $url): ?array
{
    return collect(test()->get($url)->viewData('jsonLd')['@graph'])->firstWhere('@type', 'VideoObject');
}

test('YouTube and Vimeo links are recognised in their usual forms, and play privately', function (string $url, ?string $player) {
    expect(VideoEmbed::parse($url)?->playerUrl())->toBe($player);
})->with([
    'watch' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&rel=0'],
    'short link' => ['https://youtu.be/dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&rel=0'],
    'shorts' => ['https://youtube.com/shorts/dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&rel=0'],
    'vimeo' => ['https://vimeo.com/76979871', 'https://player.vimeo.com/video/76979871?autoplay=1&dnt=1'],
    'vimeo player' => ['https://player.vimeo.com/video/76979871', 'https://player.vimeo.com/video/76979871?autoplay=1&dnt=1'],
    'another site' => ['https://example.com/watch?v=dQw4w9WgXcQ', null],
    'javascript' => ['javascript:alert(1)//youtu.be/dQw4w9WgXcQ', null],
]);

test('a project’s uploaded video loads only its poster with the page, with captions and a VideoObject', function () {
    $project = Project::factory()->create(['slug' => 'rear-extension', 'video_title' => 'The finished extension', 'video_caption' => 'A walk round.', 'video_transcript' => "First part.\n\nSecond part."]);
    withPoster($project);
    $project->addMedia(UploadedFile::fake()->createWithContent('tour.mp4', "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\x00", 64)))->toMediaCollection(Project::VIDEO);
    $project->addMedia(UploadedFile::fake()->createWithContent('tour.vtt', "WEBVTT\n\n00:00.000 --> 00:01.000\nHello"))->toMediaCollection(Project::VIDEO_CAPTIONS);

    $this->get('/projects/rear-extension')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('project.video.title', 'The finished extension')
        ->where('project.video.kind', 'file')
        ->where('project.video.src', fn (string $src) => str_ends_with($src, 'tour.mp4'))
        ->where('project.video.captionsUrl', fn (string $src) => str_ends_with($src, 'tour.vtt'))
        ->where('project.video.poster.srcset', fn (string $srcset) => str_contains($srcset, '1280w'))
        ->where('project.video.transcript', ['First part.', 'Second part.'])
        ->where('project.video.providerNotice', null)
        ->where('project.video.credit', null));

    expect(videoObject('/projects/rear-extension'))
        ->toMatchArray(['name' => 'The finished extension', 'description' => 'A walk round.', 'transcript' => "First part.\n\nSecond part."])
        ->toHaveKey('contentUrl')
        ->not->toHaveKey('embedUrl');
});

test('no video without a title and a poster', function () {
    $project = Project::factory()->create(['slug' => 'rear-extension', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ', 'video_title' => 'Tour']);

    $this->get('/projects/rear-extension')->assertInertia(fn (AssertableInertia $page) => $page->where('project.video', null));
    expect(videoObject('/projects/rear-extension'))->toBeNull();

    withPoster($project);
    $project->update(['video_title' => null]);

    $this->get('/projects/rear-extension')->assertInertia(fn (AssertableInertia $page) => $page->where('project.video', null));
});

test('a service video from YouTube plays from youtube-nocookie, with a notice and embedUrl', function () {
    $service = Service::factory()->create(['slug' => 'house-extensions', 'name' => 'House Extensions', 'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'video_title' => 'Building an extension']);
    withPoster($service);

    expect(videoSection('/services/house-extensions'))
        ->toMatchArray(['heading' => 'See House Extensions in action'])
        ->and(videoSection('/services/house-extensions')['video'])->toMatchArray([
            'kind' => 'youtube',
            'src' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&rel=0',
            'providerNotice' => __('site.video.provider_notice.youtube'),
        ])
        ->and(videoObject('/services/house-extensions'))->toMatchArray(['embedUrl' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ']);
});

test('a service video of someone else’s work is credited and says so; without a credit, or claiming it as ours, it is hidden', function () {
    $service = Service::factory()->create(['slug' => 'house-extensions', 'video_url' => 'https://vimeo.com/76979871', 'video_title' => 'A glazed extension', 'video_is_own_work' => false, 'video_credit' => 'Example Films']);
    withPoster($service);

    expect(videoSection('/services/house-extensions')['video'])->toMatchArray([
        'credit' => 'Video: Example Films',
        'ownershipNotice' => __('site.video.not_our_work'),
    ]);

    $service->update(['video_caption' => 'Our latest extension']);
    expect(videoSection('/services/house-extensions'))->toBeNull()
        ->and(videoObject('/services/house-extensions'))->toBeNull();

    $service->update(['video_caption' => null, 'video_credit' => null]);
    expect(videoSection('/services/house-extensions'))->toBeNull();
});
