<?php

use App\Enums\PageSectionType;
use App\Enums\PageType;
use App\Models\Area;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Project;
use App\Models\ProjectComparison;
use App\Models\Service;
use App\Support\Launch\LaunchCheck;
use App\Support\ReviewImages\ReviewImages;
use App\Support\ReviewImages\StockPhoto;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Symfony\Component\Process\Process;

beforeEach(function () {
    $GLOBALS['unsplashRateLimitAfter'] = null;
    Storage::fake('public');
    config(['services.unsplash.access_key' => 'test-unsplash-key', 'services.pexels.api_key' => null]);
});

function testJpeg(): string
{
    $image = imagecreatetruecolor(800, 600);
    imagefill($image, 0, 0, (int) imagecolorallocate($image, 90, 110, 120));
    ob_start();
    imagejpeg($image);

    return (string) ob_get_clean();
}

/**
 * Unsplash answers: three photos per search (IDs unique to the query), the
 * download endpoint, and the image files. Optional: an alt text for every photo.
 */
function fakeUnsplash(?string $alt = 'Glass-roofed kitchen extension at the back of a brick house'): void
{
    $searches = 0;

    Http::fake([
        'api.unsplash.com/search/photos*' => function (Request $request) use ($alt, &$searches) {
            $searches++;
            // Set by a test to simulate the hourly limit (Http::fake can't be replaced once set).
            $rateLimitAfter = $GLOBALS['unsplashRateLimitAfter'] ?? null;

            if ($rateLimitAfter !== null && $searches > $rateLimitAfter) {
                return Http::response('Rate Limit Exceeded', 403);
            }

            $query = (string) ($request->data()['query'] ?? '');

            return Http::response(['results' => array_map(fn (int $i): array => [
                'id' => substr(md5($query), 0, 8)."-{$i}",
                'width' => 4000,
                'alt_description' => $alt,
                'tags' => [['title' => $query]],
                'urls' => ['raw' => 'https://images.unsplash.com/photo-'.substr(md5($query), 0, 8)."-{$i}?ixid=abc"],
                'links' => ['html' => 'https://unsplash.com/photos/'.$i, 'download_location' => 'https://api.unsplash.com/photos/'.$i.'/download?ixid=abc'],
                'user' => ['name' => 'Jane Photographer', 'links' => ['html' => 'https://unsplash.com/@jane']],
            ], [1, 2, 3])]);
        },
        'api.unsplash.com/photos/*' => Http::response(['url' => 'https://images.unsplash.com/x']),
        'images.unsplash.com/*' => Http::response(testJpeg(), 200, ['Content-Type' => 'image/jpeg']),
    ]);
}

/**
 * @return array{home: PageSection, service: Service, area: Area, about: Page, project: Project, comparison: ProjectComparison}
 */
function reviewSlots(): array
{
    $service = Service::factory()->create(['slug' => 'kitchen-renovations', 'name' => 'Kitchen Renovations']);
    $project = Project::factory()->for($service)->create(['is_demo' => true, 'title' => 'Galley kitchen opened up']);

    return [
        'home' => PageSection::factory()->create(['page' => 'home', 'type' => PageSectionType::Hero]),
        'service' => $service,
        'area' => Area::factory()->create(['name' => 'Luton', 'show_page' => true]),
        'about' => Page::factory()->create(['slug' => Page::ABOUT_SLUG, 'title' => 'About Us']),
        'project' => $project,
        'comparison' => ProjectComparison::factory()->for($project)->create(['is_demo' => true, 'caption' => 'Kitchen wall removed']),
    ];
}

test('seeding fills every slot with a credited, review-only photo that is not presented as our work', function () {
    Queue::fake(); // image renditions are not needed here
    config(['solta.show_demo_data' => true]);
    fakeUnsplash();
    $slots = reviewSlots();

    $this->artisan('solta:review-images', ['--seed' => true])->expectsOutputToContain('Added')->assertSuccessful();

    $hero = $slots['service']->fresh()?->heroImage();
    expect($hero)->not->toBeNull()
        ->and($hero?->getCustomProperty('review_only'))->toBeTrue()
        ->and($hero?->getCustomProperty('is_own_work'))->toBeFalse()
        ->and($hero?->getCustomProperty('alt'))->toBe('Glass-roofed kitchen extension at the back of a brick house')
        ->and($hero?->getCustomProperty('source'))->toStartWith('Photo by Jane Photographer on Unsplash (https://unsplash.com/photos/')
        ->toContain('Unsplash Licence. Local review only');

    expect($slots['home']->fresh()?->background()?->getCustomProperty('review_only'))->toBeTrue()
        ->and($slots['area']->fresh()?->heroImage())->not->toBeNull()
        ->and($slots['about']->fresh()?->heroImage())->not->toBeNull()
        ->and($slots['project']->fresh()?->getMedia('cover'))->toHaveCount(1)
        ->and($slots['project']->fresh()?->getMedia('gallery'))->toHaveCount(2)
        ->and($slots['comparison']->fresh()?->getMedia('before'))->toHaveCount(1)
        ->and($slots['comparison']->fresh()?->getMedia('after'))->toHaveCount(1);

    // No photo is used twice, and every one was downloaded through the tracked endpoint (Unsplash guidelines).
    $ids = ReviewImages::existing()->map(fn ($media) => $media->getCustomProperty('photo_id'));
    expect($ids->unique()->count())->toBe($ids->count());
    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/download?') && $request->hasHeader('Authorization', 'Client-ID test-unsplash-key'));
    Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://images.unsplash.com/') && str_contains($request->url(), 'w=2400'));

    expect(Storage::disk('local')->exists('review-images'))->toBeFalse();
});

test('while any review image exists the launch check blocks, and --remove clears them all', function () {
    Queue::fake(); // image renditions are not needed here
    fakeUnsplash();
    reviewSlots();
    $this->artisan('solta:review-images', ['--seed' => true])->assertSuccessful();

    $messages = collect(app(LaunchCheck::class)->run())->filter->blocking->pluck('message')->implode("\n");
    expect($messages)->toMatch('/\d+ review-only stock images are still attached: run php artisan solta:review-images --remove\./');

    $this->artisan('solta:review-images', ['--remove' => true])->expectsOutputToContain('review-only images removed')->assertSuccessful();

    expect(ReviewImages::existing())->toBeEmpty()
        ->and(collect(app(LaunchCheck::class)->run())->pluck('check'))->not->toContain('Review images');
});

test('slots that already have an image are left alone, and a rate-limited run can be continued', function () {
    Queue::fake();
    $GLOBALS['unsplashRateLimitAfter'] = 2;
    fakeUnsplash();
    $slots = reviewSlots();
    $real = $slots['area']->attachHeroImage(makeTestPng(800, 600, [120, 120, 120], ['x' => 0, 'y' => 0, 'width' => 800, 'height' => 600]), 'Commissioned photo', 'Luton town centre');

    $this->artisan('solta:review-images', ['--seed' => true])->expectsOutputToContain('run the command again later')->assertFailed();
    $firstRun = ReviewImages::existing()->count();
    expect($firstRun)->toBeGreaterThan(0);

    $GLOBALS['unsplashRateLimitAfter'] = null;
    $this->artisan('solta:review-images', ['--seed' => true])->assertSuccessful();

    expect(ReviewImages::existing()->count())->toBeGreaterThan($firstRun)
        ->and($slots['area']->fresh()?->heroImage()?->id)->toBe($real->id);
});

test('alt text that would claim the work as ours is replaced by a neutral description', function () {
    Queue::fake(); // image renditions are not needed here
    fakeUnsplash(alt: 'Our latest kitchen project');
    $slots = reviewSlots();

    $this->artisan('solta:review-images', ['--seed' => true])->assertSuccessful();

    expect($slots['service']->fresh()?->heroImage()?->getCustomProperty('alt'))->toBe('Kitchen Renovations')
        ->and(ReviewImages::altText(null, 'View of Luton'))->toBe('View of Luton')
        ->and(ReviewImages::altText('  a  red brick house.', 'x'))->toBe('A red brick house');
});

test('Pexels is used when only its key is set', function () {
    Queue::fake(); // image renditions are not needed here
    config(['services.unsplash.access_key' => null, 'services.pexels.api_key' => 'test-pexels-key']);
    Http::fake([
        'api.pexels.com/v1/search*' => fn (Request $request) => Http::response(['photos' => array_map(fn (int $i): array => [
            'id' => crc32((string) $request->data()['query']) + $i,
            'width' => 5000,
            'alt' => 'Freshly pointed brick wall',
            'url' => "https://www.pexels.com/photo/{$i}/",
            'photographer' => 'Sam Lens',
            'photographer_url' => 'https://www.pexels.com/@sam',
            'src' => ['original' => "https://images.pexels.com/photos/{$i}/photo.jpeg"],
        ], [1, 2, 3])]),
        'images.pexels.com/*' => Http::response(testJpeg(), 200, ['Content-Type' => 'image/jpeg']),
    ]);
    $service = Service::factory()->create(['slug' => 'brickwork', 'name' => 'Brickwork']);

    $this->artisan('solta:review-images', ['--seed' => true])->expectsOutputToContain('from Pexels')->assertSuccessful();

    expect($service->fresh()?->heroImage()?->getCustomProperty('source'))->toStartWith('Photo by Sam Lens on Pexels (https://www.pexels.com/photo/')
        ->toContain('Pexels Licence');
    Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'test-pexels-key'));
});

test('nothing is downloaded in production, or without an API key', function () {
    Http::fake();
    Service::factory()->create();

    app()['env'] = 'production';
    $this->artisan('solta:review-images', ['--seed' => true])->expectsOutputToContain('cannot be added in production')->assertFailed();

    app()['env'] = 'local';
    config(['services.unsplash.access_key' => null]);
    $this->artisan('solta:review-images', ['--seed' => true])->expectsOutputToContain('Set UNSPLASH_ACCESS_KEY or PEXELS_API_KEY')->assertFailed();

    $this->artisan('solta:review-images')->expectsOutputToContain('exactly one of --seed or --remove')->assertExitCode(2);
    Http::assertNothingSent();
});

test('the About page shows its hero image; legal pages never do', function () {
    fakeUnsplash();
    Page::factory()->create(['slug' => 'privacy-notice', 'type' => PageType::Legal])
        ->attachHeroImage(makeTestPng(800, 600, [120, 120, 120], ['x' => 0, 'y' => 0, 'width' => 800, 'height' => 600]), 'Licensed', 'A desk');
    Page::factory()->create(['slug' => Page::ABOUT_SLUG, 'type' => PageType::Content]);
    $this->artisan('solta:review-images', ['--seed' => true])->assertSuccessful();

    $this->get('/about-us')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('page.image.alt', 'Glass-roofed kitchen extension at the back of a brick house')
        ->has('seo.image.url'));
    $this->get('/privacy-notice')->assertInertia(fn (AssertableInertia $page) => $page->where('page.image', null)->where('seo.image', null));
});

test('downloaded files are ignored by git', function () {
    foreach (['storage/app/review-images/photo.jpg', 'storage/app/public/1/photo.jpg'] as $path) {
        $process = new Process(['git', 'check-ignore', '-q', $path], base_path());
        $process->run();

        expect($process->getExitCode())->toBe(0, "{$path} is not ignored by git");
    }
});

test('--limit keeps a run within the request budget, in priority order, and lists what is left', function () {
    Queue::fake();
    config(['solta.show_demo_data' => true]);
    fakeUnsplash();
    $service = Service::factory()->create(['name' => 'Extensions', 'slug' => 'extensions']);
    $bedford = Area::factory()->create(['name' => 'Bedford']); // created first, seeded last
    $luton = Area::factory()->create(['name' => 'Luton']);
    $project = Project::factory()->for($service)->create(['is_demo' => true, 'title' => 'Rear extension']);
    $home = PageSection::factory()->create(['page' => 'home', 'type' => PageSectionType::Hero]);
    $about = Page::factory()->create(['slug' => Page::ABOUT_SLUG]);

    // Home, About, the service and Luton: a search plus a download call each.
    expect(Artisan::call('solta:review-images', ['--seed' => true, '--limit' => 8]))->toBe(0)
        ->and(Artisan::output())
        ->toContain('8 API requests')
        ->toContain('8 slots left for a later run')
        ->toContain('Inspiration 1: Extensions')
        ->toContain('Demo project cover: Rear extension')
        ->toContain('Area: Bedford');

    expect(Http::recorded(fn (Request $request) => str_starts_with($request->url(), 'https://api.unsplash.com/')))->toHaveCount(8)
        ->and($home->fresh()?->background())->not->toBeNull()
        ->and($about->fresh()?->getMedia('hero'))->toHaveCount(1)
        ->and($service->fresh()?->getMedia('hero'))->toHaveCount(1)
        ->and($luton->fresh()?->getMedia('hero'))->toHaveCount(1)
        ->and($project->fresh()?->getMedia('cover'))->toHaveCount(0)
        ->and($bedford->fresh()?->getMedia('hero'))->toHaveCount(0);

    // The next run carries on in priority order: the service's inspiration photos first.
    $this->artisan('solta:review-images', ['--seed' => true, '--limit' => 2])->assertSuccessful();
    expect($service->fresh()?->getMedia('inspiration'))->toHaveCount(1)
        ->and($project->fresh()?->getMedia('cover'))->toHaveCount(0)
        ->and($bedford->fresh()?->getMedia('hero'))->toHaveCount(0);
});

test('photos showing people, workers or rubble are skipped', function (string $description, bool $excluded) {
    $photo = new StockPhoto('Unsplash', 'x', 4000, 'https://images.unsplash.com/x', 'https://unsplash.com/photos/x', 'Jane', 'https://unsplash.com/@jane', $description, keywords: $description);

    expect(ReviewImages::excluded($photo))->toBe($excluded);
})->with([
    ['A man is standing in a large empty building', true],
    ['Group of construction workers on site', true],
    ['Pile of rubble after demolition', true],
    ['Hands holding a trowel', true],
    ['Bright kitchen with white cabinets', false],
    ['Manhattan skyline in daylight', false], // whole words only ("man")
    ['A house at night with festive lights', true],
    ['Modern bathroom with walk-in shower', false],
]);

test('--redo replaces the review image in matching slots and never touches real images', function () {
    Queue::fake();
    fakeUnsplash();
    $renovations = Service::factory()->create(['name' => 'House Renovations', 'slug' => 'house-renovations']);
    $kitchens = Service::factory()->create(['name' => 'Kitchen Renovations', 'slug' => 'kitchen-renovations']);
    $this->artisan('solta:review-images', ['--seed' => true])->assertSuccessful();
    $before = $renovations->fresh()?->heroImage()?->getCustomProperty('photo_id');
    $real = $kitchens->fresh()?->getFirstMedia('hero');
    $real?->setCustomProperty('review_only', false)->save(); // stands in for a real, owner-supplied image

    $this->artisan('solta:review-images', ['--seed' => true, '--redo' => ['Service: House Renovations']])
        ->expectsOutputToContain('1 review images cleared for replacement.')
        ->assertSuccessful();

    expect($renovations->fresh()?->heroImage()?->getCustomProperty('photo_id'))->not->toBe($before)->not->toBeNull()
        ->and($kitchens->fresh()?->getFirstMedia('hero')?->id)->toBe($real?->id);
});

test('area photos must name the place (or its county) in their description or tags', function () {
    $photo = fn (string $text) => new StockPhoto('Unsplash', 'x', 4000, 'https://images.unsplash.com/x', 'https://unsplash.com/photos/x', 'Jane', 'https://unsplash.com/@jane', $text, keywords: $text);

    expect(ReviewImages::mentions($photo('A close up of a bunch of white flowers'), ['Luton', 'Bedfordshire']))->toBeFalse()
        ->and(ReviewImages::mentions($photo('Wardown House, Luton, on a sunny day'), ['Luton', 'Bedfordshire']))->toBeTrue()
        ->and(ReviewImages::mentions($photo('Fields near Ampthill, Bedfordshire'), ['Luton', 'Bedfordshire']))->toBeTrue()
        ->and(ReviewImages::mentions($photo('Anything at all'), []))->toBeTrue();
});

test('--redo on several photos in one collection replaces exactly those photos', function () {
    Queue::fake();
    fakeUnsplash();
    $service = Service::factory()->create(['name' => 'Loft Conversions', 'slug' => 'loft-conversions']);
    $this->artisan('solta:review-images', ['--seed' => true])->assertSuccessful();
    $before = $service->fresh()?->getMedia('inspiration')->map(fn ($media) => $media->getCustomProperty('photo_id'))->all();

    $this->artisan('solta:review-images', ['--seed' => true, '--redo' => ['Inspiration 1: Loft', 'Inspiration 2: Loft']])
        ->expectsOutputToContain('2 review images cleared for replacement.')
        ->assertSuccessful();

    $after = $service->fresh()?->getMedia('inspiration')->map(fn ($media) => $media->getCustomProperty('photo_id'))->all();

    // Photos 3 and 4 are untouched; 1 and 2 are gone and replaced.
    expect($after)->toHaveCount(4)
        ->and($after)->toContain($before[2], $before[3])
        ->not->toContain($before[0])
        ->not->toContain($before[1]);
});

test('a photo replaced with --redo is never chosen again, even in later runs', function () {
    Queue::fake();
    fakeUnsplash();
    $rejected = storage_path('app/review-images-rejected.json');
    $backup = is_file($rejected) ? file_get_contents($rejected) : null;
    @unlink($rejected);

    try {
        $service = Service::factory()->create(['name' => 'Brickwork', 'slug' => 'brickwork']);
        $this->artisan('solta:review-images', ['--seed' => true])->assertSuccessful();
        $first = $service->fresh()?->heroImage()?->getCustomProperty('photo_id');

        $this->artisan('solta:review-images', ['--seed' => true, '--redo' => ['Service: Brickwork']])->assertSuccessful();
        expect(json_decode((string) file_get_contents($rejected), true))->toContain($first);

        // A fresh process forgets nothing: clearing by hand and seeding again skips it.
        $service->fresh()?->getFirstMedia('hero')?->delete();
        $this->artisan('solta:review-images', ['--seed' => true])->assertSuccessful();
        expect($service->fresh()?->heroImage()?->getCustomProperty('photo_id'))->not->toBe($first);
    } finally {
        $backup === null ? @unlink($rejected) : file_put_contents($rejected, $backup);
    }
});
