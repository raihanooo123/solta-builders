<?php

use App\Enums\NavigationLinkType;
use App\Enums\NavigationLocation;
use App\Enums\ReviewStatus;
use App\Enums\TestimonialSource;
use App\Models\NavigationItem;
use App\Models\Service;
use App\Models\Testimonial;
use App\Support\Reviews\ReviewModeration;
use App\Support\Reviews\ReviewPhotos;
use Database\Seeders\HomeContentSeeder;
use Database\Seeders\ReviewsContentSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    config(['app.url' => 'https://soltabuilders.co.uk', 'solta.show_demo_data' => false]);
    $this->seed(ReviewsContentSeeder::class);
});

test('the page returns 404, and is left out of menus and the sitemap, until a review is published', function () {
    Testimonial::factory()->pending()->create();
    NavigationItem::query()->create([
        'location' => NavigationLocation::Footer, 'label' => 'Reviews',
        'link_type' => NavigationLinkType::Route, 'route_name' => 'reviews.index', 'sort_order' => 0,
    ]);

    $this->get('/reviews')->assertNotFound();
    expect(NavigationItem::query()->sole()->href())->toBeNull()
        ->and(sitemapLocations($this->get('/sitemap.xml')->getContent()))->not->toContain('https://soltabuilders.co.uk/reviews');

    Testimonial::factory()->create();

    $this->get('/reviews')->assertOk();
    expect(NavigationItem::query()->sole()->href())->toBe('/reviews')
        ->and(sitemapLocations($this->get('/sitemap.xml')->getContent()))->toContain('https://soltabuilders.co.uk/reviews');
});

test('the wall lists published reviews newest first, never by rating, with the summary over all of them', function () {
    $old = Testimonial::factory()->create(['rating' => 5, 'reviewed_on' => '2026-01-10', 'is_featured' => true]);
    $new = Testimonial::factory()->customerSubmitted()->create(['rating' => 2, 'reviewed_on' => '2026-11-01', 'status' => ReviewStatus::Published, 'owner_response' => 'Sorry about the delay.']);
    Testimonial::factory()->customerSubmitted()->create(['body' => 'Awaiting moderation.']);
    Testimonial::factory()->create(['status' => ReviewStatus::Rejected, 'body' => 'Rejected review.']);

    $this->get('/reviews')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('reviews/index')
            ->where('wall.total', 2)
            ->where('wall.verifiedTotal', 1)
            ->where('wall.average', 3.5)
            ->where('wall.distribution.0', ['stars' => 5, 'count' => 1])
            ->where('wall.distribution.3', ['stars' => 2, 'count' => 1])
            ->has('wall.reviews', 2)
            ->where('wall.reviews.0.body', $new->body)
            ->where('wall.reviews.0.verified', true)
            ->where('wall.reviews.0.ownerResponse', 'Sorry about the delay.')
            ->where('wall.reviews.1.body', $old->body)
            ->where('wall.reviews.1.verified', false)
            ->where('wall.policyHtml', fn (string $html) => str_contains($html, 'Verified customer')));
});

test('filters by service, rating and source come from the URL; unknown values are ignored', function () {
    $lofts = Service::factory()->create(['slug' => 'loft-conversions', 'name' => 'Loft Conversions']);
    $kitchens = Service::factory()->create(['slug' => 'kitchens', 'name' => 'Kitchens']);
    $loft = Testimonial::factory()->for($lofts)->create(['rating' => 5, 'source' => TestimonialSource::Google, 'source_url' => 'https://g.page/r/example']);
    Testimonial::factory()->for($kitchens)->create(['rating' => 3, 'source' => TestimonialSource::Checkatrade]);

    $this->get('/reviews?service=loft-conversions&rating=5&source=google')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('wall.service', 'loft-conversions')
            ->where('wall.rating', '5')
            ->where('wall.source', 'google')
            ->has('wall.reviews', 1)
            ->where('wall.reviews.0.body', $loft->body)
            ->where('wall.reviews.0.sourceUrl', 'https://g.page/r/example')
            ->where('wall.resultsLabel', '1 review')
            ->where('seo.canonical', 'https://soltabuilders.co.uk/reviews'));

    $this->get('/reviews?service=nope&rating=9&source=x')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('wall.service', null)
            ->where('wall.rating', null)
            ->where('wall.source', null)
            ->has('wall.reviews', 2));
});

test('reviews are paged 12 at a time with previous and next links, each page canonical to itself', function () {
    Testimonial::factory()->count(13)->create();

    $this->get('/reviews?page=2')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('wall.page', 2)
            ->where('wall.lastPage', 2)
            ->has('wall.reviews', 1)
            ->where('wall.previousHref', '/reviews')
            ->where('wall.nextHref', null)
            ->where('seo.canonical', 'https://soltabuilders.co.uk/reviews?page=2'));
});

test('review sections link to every review once the page exists, and show the verified mark', function () {
    $this->seed(HomeContentSeeder::class);
    Testimonial::factory()->customerSubmitted()->create(['status' => ReviewStatus::Published]);

    $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('sections', fn ($sections) => collect($sections)->contains(fn ($section) => $section['type'] === 'testimonials'
            && $section['allReviewsHref'] === '/reviews'
            && $section['testimonials'][0]['verified'] === true)));
});

test('approved customer photos appear with their review, with alt text', function () {
    Storage::fake('local');
    Storage::fake('public');
    $review = Testimonial::factory()->customerSubmitted()->create(['photo_consent_at' => now(), 'author_name' => 'Sam E.']);
    ReviewPhotos::storeSubmitted($review, new UploadedFile(base_path('tests/Support/fixtures/exif-gps.jpg'), 'photo.jpg', 'image/jpeg', null, true));
    ReviewModeration::approve($review, null, [$review->getMedia(Testimonial::SUBMITTED_PHOTOS)->sole()->id]);

    $this->get('/reviews')->assertInertia(fn (AssertableInertia $page) => $page
        ->has('wall.reviews.0.photos', 1)
        ->where('wall.reviews.0.photos.0.alt', 'Photo from Sam E.’s review'));
});
