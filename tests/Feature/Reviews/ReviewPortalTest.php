<?php

use App\Actions\Site\SubmitReview;
use App\Enums\ReviewStatus;
use App\Enums\TestimonialSource;
use App\Mail\ReviewSubmitted;
use App\Models\Lead;
use App\Models\ReviewInvite;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use App\Settings\SiteSettings;
use App\Support\Admin\LeadRetention;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

const REVIEW_TOKEN = 'review-token-for-tests-0000000000000000000000000';

beforeEach(function () {
    Mail::fake();
    Storage::fake('local');
    Storage::fake('public');
    fakeServices();
    app(SiteSettings::class)->fill(['lead_notification_emails' => ['leads@example.org']])->save();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validReview(array $overrides = []): array
{
    return [
        'rating' => '4',
        'body' => 'Tidy, on time and friendly. The extension is great.',
        'service_id' => null,
        'name_format' => 'short',
        'author_location' => 'Luton',
        'review_consent' => '1',
        'photo_consent' => '0',
        'turnstile_token' => 'token',
        'website' => '',
        'form_token' => Crypt::encryptString((string) now()->subMinute()->timestamp),
        ...$overrides,
    ];
}

function openInvite(array $leadState = []): ReviewInvite
{
    return ReviewInvite::factory()
        ->withToken(REVIEW_TOKEN)
        ->for(Lead::factory()->won()->state(['name' => 'Sam Example', ...$leadState]))
        ->create();
}

/** A JPEG with EXIF data, including a GPS position. */
function jpegWithExif(): UploadedFile
{
    $path = base_path('tests/Support/fixtures/exif-gps.jpg');

    return new UploadedFile($path, 'IMG_0001.jpg', 'image/jpeg', null, true);
}

test('an open link shows the form with the customer’s name choices, records the first visit and is private', function () {
    $invite = openInvite();

    $this->get('/review/'.REVIEW_TOKEN)
        ->assertOk()
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertHeader('X-Robots-Tag')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('reviews/create')
            ->where('firstName', 'Sam')
            ->where('nameOptions', [['value' => 'short', 'label' => 'Sam E.'], ['value' => 'full', 'label' => 'Sam Example']])
            ->where('seo.noindex', true)
            ->where('uploads.maxFiles', 5));

    expect($invite->fresh()->opened_at)->not->toBeNull();
    expect($this->get('/review/'.REVIEW_TOKEN)->headers->get('Cache-Control'))->toContain('no-store');
});

test('used, cancelled and expired links are refused with 410 and the reason; unknown links with 404', function (Closure $state, int $status, string $reason) {
    $state();

    $this->get('/review/'.REVIEW_TOKEN)
        ->assertStatus($status)
        ->assertInertia(fn (AssertableInertia $page) => $page->component('reviews/unavailable')->where('reason', $reason));
})->with([
    'used' => [fn () => ReviewInvite::factory()->withToken(REVIEW_TOKEN)->used()->create(), 410, 'used'],
    'cancelled' => [fn () => ReviewInvite::factory()->withToken(REVIEW_TOKEN)->cancelled()->create(), 410, 'cancelled'],
    'expired' => [fn () => ReviewInvite::factory()->withToken(REVIEW_TOKEN)->expired()->create(), 410, 'expired'],
    'unknown' => [fn () => null, 404, 'unknown'],
]);

test('a valid review is saved as verified and pending, the link is used up, and moderators are told', function () {
    $service = Service::factory()->create();
    $invite = openInvite(['service_id' => $service->id]);
    $owner = User::factory()->owner()->withTwoFactor()->create();

    $this->post('/review/'.REVIEW_TOKEN, validReview())
        ->assertRedirect('/review/thanks')
        ->assertSessionHas('review_submitted', true);

    $review = Testimonial::query()->sole();

    expect($review->status)->toBe(ReviewStatus::Pending)
        ->and($review->lead_id)->toBe($invite->lead_id)
        ->and($review->author_name)->toBe('Sam E.')
        ->and($review->author_location)->toBe('Luton')
        ->and($review->rating)->toBe(4)
        ->and($review->source)->toBe(TestimonialSource::Direct)
        ->and($review->service_id)->toBe($service->id)
        ->and($review->verified_at)->not->toBeNull()
        ->and($review->review_consent_at)->not->toBeNull()
        ->and($review->photo_consent_at)->toBeNull()
        ->and($invite->fresh()->used_at)->not->toBeNull()
        ->and($owner->notifications()->count())->toBe(1);

    Mail::assertQueued(ReviewSubmitted::class, fn (ReviewSubmitted $mail) => $mail->hasTo('leads@example.org'));
});

test('the customer can show their full name', function () {
    openInvite();

    $this->post('/review/'.REVIEW_TOKEN, validReview(['name_format' => 'full']));

    expect(Testimonial::query()->sole()->author_name)->toBe('Sam Example');
});

test('a link works only once', function () {
    openInvite();

    $this->post('/review/'.REVIEW_TOKEN, validReview())->assertRedirect('/review/thanks');
    $this->post('/review/'.REVIEW_TOKEN, validReview())->assertRedirect('/review/'.REVIEW_TOKEN);

    expect(Testimonial::query()->count())->toBe(1);
});

test('a closed link saves nothing', function () {
    ReviewInvite::factory()->withToken(REVIEW_TOKEN)->expired()->create();

    $this->post('/review/'.REVIEW_TOKEN, validReview())->assertRedirect('/review/'.REVIEW_TOKEN);

    expect(Testimonial::query()->count())->toBe(0);
    Mail::assertNothingQueued();
});

test('rating, review text, name format and consent are required, with clear messages', function (array $overrides, string $field, string $message) {
    openInvite();

    $this->post('/review/'.REVIEW_TOKEN, validReview($overrides))->assertSessionHasErrors([$field => $message]);

    expect(Testimonial::query()->count())->toBe(0);
})->with([
    'no rating' => [['rating' => ''], 'rating', 'Choose a rating from 1 to 5 stars.'],
    'rating out of range' => [['rating' => '6'], 'rating', 'The rating field must be between 1 and 5.'],
    'short review' => [['body' => 'Good'], 'body', 'The review field must be at least 10 characters.'],
    'unknown name format' => [['name_format' => 'email'], 'name_format', 'The selected how to show your name is invalid.'],
    'no consent' => [['review_consent' => '0'], 'review_consent', 'Please confirm you agree to your review being published.'],
    'honeypot filled' => [['website' => 'http://spam.example'], 'website', 'This request could not be sent.'],
]);

test('photos are only kept with photo consent, privately, with their location data removed', function () {
    openInvite();
    $photo = jpegWithExif();
    expect(exif_read_data($photo->getRealPath()))->toHaveKey('GPSLatitude');

    $this->post('/review/'.REVIEW_TOKEN, validReview(['photos' => [$photo], 'photo_consent' => '1']))->assertRedirect('/review/thanks');

    $review = Testimonial::query()->sole();
    $media = $review->getMedia(Testimonial::SUBMITTED_PHOTOS)->sole();

    expect($review->photo_consent_at)->not->toBeNull()
        ->and($media->disk)->toBe('local')
        ->and($review->getMedia(Testimonial::PHOTOS))->toHaveCount(0)
        ->and(@exif_read_data($media->getPath()) ?: [])->not->toHaveKey('GPSLatitude');
});

test('photos sent without photo consent are thrown away', function () {
    openInvite();

    $this->post('/review/'.REVIEW_TOKEN, validReview(['photos' => [jpegWithExif()], 'photo_consent' => '0']))
        ->assertRedirect('/review/thanks');

    $review = Testimonial::query()->sole();

    expect($review->getMedia(Testimonial::SUBMITTED_PHOTOS))->toHaveCount(0)
        ->and($review->photo_consent_at)->toBeNull();
});

test('only JPEG, PNG and WebP photos are accepted', function () {
    openInvite();

    $this->post('/review/'.REVIEW_TOKEN, validReview(['photos' => [fakeUpload('plan.pdf', 'pdf')], 'photo_consent' => '1']))
        ->assertSessionHasErrors(['photos.0' => 'Photos must be JPEG, PNG or WebP.']);
});

test('the thank-you page needs a submitted review', function () {
    $this->get('/review/thanks')->assertRedirect('/');
});

test('an unpublished review never reaches the site, and the review email escapes what the customer wrote', function () {
    openInvite();

    $this->post('/review/'.REVIEW_TOKEN, validReview(['body' => 'Great work <script>alert("x")</script> all round.']));

    $review = Testimonial::query()->sole();
    $html = (new ReviewSubmitted($review))->render();

    expect($html)->toContain('&lt;script&gt;')->not->toContain('<script>alert')
        ->and(Testimonial::query()->published()->count())->toBe(0);
});

test('anonymising a lead cancels its open review link', function () {
    $invite = openInvite();

    app(LeadRetention::class)->anonymise($invite->lead);

    expect($invite->fresh()->cancelled_at)->not->toBeNull();
    $this->get('/review/'.REVIEW_TOKEN)->assertStatus(410);
});

test('display names use the first name and the initial of the last name', function (string $name, string $expected) {
    expect(SubmitReview::displayName($name, 'short'))->toBe($expected);
})->with([
    'two names' => ['Sam Example', 'Sam E.'],
    'middle name' => ['Sam James  example', 'Sam E.'],
    'one name' => ['Cher', 'Cher'],
]);

test('only the hash of the token is stored', function () {
    openInvite();

    expect(ReviewInvite::query()->sole()->token_hash)->toBe(hash('sha256', REVIEW_TOKEN));
});
