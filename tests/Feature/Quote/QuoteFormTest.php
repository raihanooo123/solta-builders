<?php

use App\Enums\CoverageOutcome;
use App\Mail\LeadConfirmation;
use App\Mail\LeadReceived;
use App\Models\CoverageRule;
use App\Models\Lead;
use App\Models\Service;
use App\Settings\SiteSettings;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    Mail::fake();
    Storage::fake('local');
    fakeServices();
    app(SiteSettings::class)->fill(['lead_notification_emails' => ['leads@example.org', 'office@example.org']])->save();
});

/**
 * @return array<string, mixed>
 */
function validQuote(array $overrides = []): array
{
    $overrides = array_map(fn ($value) => $value instanceof Closure ? $value() : $value, $overrides);

    return [
        'postcode' => 'lu1 1aa',
        'service_id' => null,
        'description' => 'A single-storey rear extension, about 4 by 3 metres.',
        'timeframe' => 'within_3_months',
        'budget_band' => '25k_50k',
        'name' => 'Sam Example',
        'email' => 'sam@example.org',
        'phone' => '07700 900123',
        'preferred_contact_method' => 'whatsapp',
        'customer_type' => 'homeowner',
        'contact_consent' => '1',
        'marketing_consent' => '0',
        'turnstile_token' => 'token',
        'website' => '',
        'form_token' => Crypt::encryptString((string) now()->subMinute()->timestamp),
        ...$overrides,
    ];
}

test('the quote page prefills the postcode and records only UTM parameters from its own URL', function () {
    $this->get('/quote?postcode=lu11aa&utm_source=google&utm_campaign=lofts&gclid=abc&ref=x')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('quote/create')
            ->where('initial.postcode', 'LU1 1AA')
            ->where('initial.utm', ['utm_source' => 'google', 'utm_campaign' => 'lofts'])
            ->has('formToken')
            ->where('turnstile.enabled', true)
            ->where('uploads.maxFiles', 5));
});

test('a valid request is saved with its coverage, consents and attribution, and both emails are queued', function () {
    $service = Service::factory()->create();
    CoverageRule::factory()->create(['value' => 'LU', 'outcome' => CoverageOutcome::Covered]);

    $this->post('/quote', validQuote(['service_id' => $service->id, 'utm_source' => 'google', 'utm_campaign' => 'lofts', 'marketing_consent' => '1']))
        ->assertRedirect('/quote/thanks')
        ->assertSessionHas('lead_reference');

    $lead = Lead::query()->sole();

    expect($lead->postcode)->toBe('LU1 1AA')
        ->and($lead->coverage_outcome)->toBe(CoverageOutcome::Covered)
        ->and($lead->service_id)->toBe($service->id)
        ->and($lead->utm_source)->toBe('google')
        ->and($lead->utm_campaign)->toBe('lofts')
        ->and($lead->landing_page)->toBeNull()
        ->and($lead->referrer)->toBeNull()
        ->and($lead->contact_consent_at)->not->toBeNull()
        ->and($lead->marketing_consent_at)->not->toBeNull()
        ->and($lead->privacy_notice_version)->toBe('unpublished')
        ->and($lead->ip_address)->toBe('127.0.0.1');

    Mail::assertQueued(LeadReceived::class, 2);
    Mail::assertQueued(LeadReceived::class, fn (LeadReceived $mail) => $mail->hasTo('leads@example.org') && $mail->lead->is($lead));
    Mail::assertQueued(LeadConfirmation::class, fn (LeadConfirmation $mail) => $mail->hasTo('sam@example.org'));
});

test('a postcode outside every rule is still accepted, as "by request"', function () {
    $this->post('/quote', validQuote(['postcode' => 'EH1 1AA']))->assertRedirect('/quote/thanks');

    expect(Lead::query()->sole()->coverage_outcome)->toBe(CoverageOutcome::OnRequest);
});

test('required details, consent and a phone for phone/WhatsApp contact are enforced', function (array $overrides, string $field) {
    $this->post('/quote', validQuote($overrides))->assertSessionHasErrors($field);

    expect(Lead::query()->count())->toBe(0);
})->with([
    'no postcode' => [['postcode' => ''], 'postcode'],
    'bad postcode' => [['postcode' => 'nope'], 'postcode'],
    'short description' => [['description' => 'Loft'], 'description'],
    'no name' => [['name' => ''], 'name'],
    'bad email' => [['email' => 'not-an-email'], 'email'],
    'WhatsApp without phone' => [['phone' => ''], 'phone'],
    'unreadable phone' => [['phone' => 'call me'], 'phone'],
    'no consent' => [['contact_consent' => '0'], 'contact_consent'],
    'unknown customer type' => [['customer_type' => 'alien'], 'customer_type'],
    'unpublished service' => [['service_id' => fn () => Service::factory()->unpublished()->create()->id], 'service_id'],
]);

test('email contact needs no phone number', function () {
    $this->post('/quote', validQuote(['preferred_contact_method' => 'email', 'phone' => '']))->assertRedirect('/quote/thanks');
});

test('spam checks: honeypot, too-fast submission, tampered token and a failed Turnstile check', function (Closure $setup, array $overrides, string $field) {
    $setup();

    $this->post('/quote', validQuote($overrides))->assertSessionHasErrors($field);
    expect(Lead::query()->count())->toBe(0);
})->with([
    'honeypot filled' => [fn () => null, ['website' => 'https://spam.example'], 'website'],
    'sent too fast' => [fn () => null, ['form_token' => fn () => Crypt::encryptString((string) now()->timestamp)], 'form_token'],
    'tampered token' => [fn () => null, ['form_token' => 'abc'], 'form_token'],
    'Turnstile fails' => [fn () => fakeServices(['turnstile' => false]), [], 'turnstile_token'],
    'no Turnstile token' => [fn () => null, ['turnstile_token' => ''], 'turnstile_token'],
]);

test('Turnstile is verified server-side with the secret key and the visitor IP', function () {
    config(['services.turnstile.secret_key' => 'secret-123']);

    $this->post('/quote', validQuote(['turnstile_token' => 'abc']));

    Http::assertSent(fn ($request) => str_contains($request->url(), 'challenges.cloudflare.com')
        && $request['secret'] === 'secret-123' && $request['response'] === 'abc' && $request['remoteip'] === '127.0.0.1');
});

test('photos and PDFs are stored privately with their original names, including HEIC unprocessed', function () {
    $this->post('/quote', validQuote(['attachments' => [
        fakeUpload('kitchen.jpg', 'jpeg'),
        fakeUpload('plan.pdf', 'pdf'),
        fakeUpload('IMG_0001.HEIC', 'heic'),
        fakeUpload('IMG_0002.heif', 'heif'),
        fakeUpload('garden.png', 'png'),
    ]]))->assertRedirect('/quote/thanks');

    $media = Lead::query()->sole()->getMedia('attachments');

    expect($media)->toHaveCount(5)
        ->and($media->pluck('disk')->unique()->all())->toBe(['local'])
        ->and($media->pluck('mime_type')->all())->toBe(['image/jpeg', 'application/pdf', 'image/heic', 'image/heif', 'image/png'])
        ->and($media->map(fn ($m) => $m->getCustomProperty('original_name'))->all())->toBe(['kitchen.jpg', 'plan.pdf', 'IMG_0001.HEIC', 'IMG_0002.heif', 'garden.png'])
        ->and($media->first()->getGeneratedConversions()->all())->toBe([]);
    Storage::disk('local')->assertExists($media->first()->getPathRelativeToRoot());
});

test('file types are checked from their contents, and size and count limits apply', function (array $files, string $message) {
    $this->post('/quote', validQuote(['attachments' => $files]))->assertSessionHasErrors();

    expect(implode(' ', session('errors')->all()))->toContain($message)
        ->and(Lead::query()->count())->toBe(0);
})->with([
    'disguised file' => [fn () => [fakeUpload('photo.jpg', 'text')], 'JPEG, PNG, WebP or HEIC'],
    'over 10 MB' => [fn () => [fakeUpload('big.pdf', 'pdf', 10 * 1024 + 1)], '10 MB'],
    'over 30 MB in total' => [fn () => [fakeUpload('a.pdf', 'pdf', 9 * 1024), fakeUpload('b.pdf', 'pdf', 9 * 1024), fakeUpload('c.pdf', 'pdf', 9 * 1024), fakeUpload('d.pdf', 'pdf', 5 * 1024)], '30 MB'],
    'more than 5 files' => [fn () => array_map(fn ($i) => fakeUpload("p{$i}.png", 'png'), range(1, 6)), 'up to 5 files'],
]);

test('step validation (Precognition) checks only the requested fields and saves nothing', function () {
    // As the Inertia client sends them: JSON, with the fields to validate.
    $this->withHeaders(['Precognition' => 'true', 'Precognition-Validate-Only' => 'name,email', 'Accept' => 'application/json'])
        ->post('/quote', ['name' => 'Sam', 'email' => 'not-an-email'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email'])
        ->assertJsonMissingValidationErrors(['postcode', 'description', 'turnstile_token']);

    $this->withHeaders(['Precognition' => 'true', 'Precognition-Validate-Only' => 'name,email', 'Accept' => 'application/json'])
        ->post('/quote', ['name' => 'Sam', 'email' => 'sam@example.org'])
        ->assertNoContent();

    expect(Lead::query()->count())->toBe(0);
});

test('real submissions are limited to 5 an hour per IP address', function () {
    foreach (range(1, 5) as $i) {
        $this->post('/quote', validQuote())->assertRedirect('/quote/thanks');
    }

    $this->post('/quote', validQuote())->assertTooManyRequests();
    expect(Lead::query()->count())->toBe(5);
});

test('the thank-you page shows the reference once and is not indexed', function () {
    $this->get('/quote/thanks')->assertRedirect('/quote');

    $this->withSession(['lead_reference' => 'SB-2611-ABCDE'])
        ->get('/quote/thanks')
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex" inertia="robots">', escape: false)
        ->assertInertia(fn (AssertableInertia $page) => $page->component('quote/thanks')->where('reference', 'SB-2611-ABCDE'));
});

test('attribution is kept across pages only once analytics consent exists')->todo(note: 'Build step 9: cookie consent. Until then only UTM parameters on the quote URL are recorded.');

test('the privacy notice names postcodes.io and Cloudflare Turnstile as processors')->todo(note: 'Build step 9: legal pages.');
