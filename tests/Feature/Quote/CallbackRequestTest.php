<?php

use App\Enums\CoverageOutcome;
use App\Enums\LeadKind;
use App\Mail\LeadConfirmation;
use App\Mail\LeadReceived;
use App\Models\CoverageRule;
use App\Models\Lead;
use App\Models\PageSection;
use App\Models\Service;
use App\Settings\SiteSettings;
use Database\Seeders\ContactContentSeeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    Mail::fake();
    fakeServices();
    app(SiteSettings::class)->fill([
        'lead_notification_emails' => ['leads@example.org'],
        'callback_slots' => ['Morning (9am to 12pm)', 'Afternoon (12pm to 5pm)'],
    ])->save();
    $this->seed(ContactContentSeeder::class);
});

function validCallback(array $overrides = []): array
{
    $overrides = array_map(fn ($value) => $value instanceof Closure ? $value() : $value, $overrides);

    return [
        'name' => 'Sam Example',
        'phone' => '07700 900123',
        'slot' => 'Morning (9am to 12pm)',
        'service_id' => null,
        'postcode' => '',
        'note' => '',
        'contact_consent' => '1',
        'turnstile_token' => 'token',
        'website' => '',
        'form_token' => Crypt::encryptString((string) now()->subMinute()->timestamp),
        ...$overrides,
    ];
}

test('the contact page offers the callback form with the times from Site settings', function () {
    $this->get('/contact')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('sections.2.type', 'callback')
        ->where('sections.2.heading', 'Request a callback')
        ->where('sections.2.slots', ['Morning (9am to 12pm)', 'Afternoon (12pm to 5pm)'])
        ->has('callback.formToken')
        ->where('callback.reference', null));
});

test('the callback form is left out while no callback times are set', function () {
    app(SiteSettings::class)->fill(['callback_slots' => []])->save();

    $this->get('/contact')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('sections', fn ($sections) => collect($sections)->doesntContain('type', 'callback'))
        ->where('callback', null)
        ->where('company.callbackHref', null));
});

test('a callback request is saved as a callback lead and the company is told, but not the visitor', function () {
    $service = Service::factory()->create();
    CoverageRule::factory()->create(['value' => 'LU', 'outcome' => CoverageOutcome::Covered]);

    $this->post('/callback', validCallback(['service_id' => $service->id, 'postcode' => 'lu1 1aa', 'note' => 'About a loft.']))
        ->assertRedirect('/contact')
        ->assertSessionHas('callback_reference');

    $lead = Lead::query()->sole();

    expect($lead->kind)->toBe(LeadKind::Callback)
        ->and($lead->callback_slot)->toBe('Morning (9am to 12pm)')
        ->and($lead->phone)->toBe('07700 900123')
        ->and($lead->email)->toBeNull()
        ->and($lead->customer_type)->toBeNull()
        ->and($lead->postcode)->toBe('LU1 1AA')
        ->and($lead->coverage_outcome)->toBe(CoverageOutcome::Covered)
        ->and($lead->service_id)->toBe($service->id)
        ->and($lead->description)->toBe('About a loft.')
        ->and($lead->contact_consent_at)->not->toBeNull();

    Mail::assertQueued(LeadReceived::class, function (LeadReceived $mail) use ($lead) {
        $mail->assertSeeInHtml('Please call back: Morning (9am to 12pm).');

        return $mail->hasTo('leads@example.org')
            && $mail->envelope()->subject === "Callback request {$lead->reference} (Morning (9am to 12pm))";
    });
    Mail::assertNotQueued(LeadConfirmation::class);
});

test('only name, phone and a time are needed', function () {
    $this->post('/callback', validCallback())->assertRedirect('/contact');

    $lead = Lead::query()->sole();
    expect($lead->postcode)->toBeNull()
        ->and($lead->coverage_outcome)->toBeNull()
        ->and($lead->service_id)->toBeNull();
});

test('after sending, the contact page shows the reference and what happens next', function () {
    $this->withSession(['callback_reference' => 'SB-2612-ABCDE'])
        ->get('/contact')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('callback.reference', 'SB-2612-ABCDE')
            ->where('callback.nextSteps.heading', 'What happens next?')
            ->has('callback.nextSteps.steps', 4));
});

test('callback requests are validated and spam is refused', function (Closure $setup, array $overrides, string $field) {
    $setup();

    $this->post('/callback', validCallback($overrides))->assertSessionHasErrors($field);
    expect(Lead::query()->count())->toBe(0);
})->with([
    'no name' => [fn () => null, ['name' => ''], 'name'],
    'no phone' => [fn () => null, ['phone' => ''], 'phone'],
    'unreadable phone' => [fn () => null, ['phone' => 'call me'], 'phone'],
    'no time' => [fn () => null, ['slot' => ''], 'slot'],
    'a time not offered' => [fn () => null, ['slot' => 'Midnight'], 'slot'],
    'bad postcode' => [fn () => null, ['postcode' => 'nope'], 'postcode'],
    'unpublished service' => [fn () => null, ['service_id' => fn () => Service::factory()->unpublished()->create()->id], 'service_id'],
    'no consent' => [fn () => null, ['contact_consent' => '0'], 'contact_consent'],
    'honeypot filled' => [fn () => null, ['website' => 'https://spam.example'], 'website'],
    'sent too fast' => [fn () => null, ['form_token' => fn () => Crypt::encryptString((string) now()->timestamp)], 'form_token'],
    'Turnstile fails' => [fn () => fakeServices(['turnstile' => false]), [], 'turnstile_token'],
]);

test('callback requests are limited per IP address like quote requests', function () {
    config(['solta.quote_rate_limit' => 2]);

    $this->post('/callback', validCallback())->assertRedirect('/contact');
    $this->post('/callback', validCallback())->assertRedirect('/contact');
    $this->post('/callback', validCallback())->assertTooManyRequests();

    expect(Lead::query()->count())->toBe(2);
});

test('"Request a callback" is offered with the opening status only while the form is on the contact page', function () {
    $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->where('company.callbackHref', '/contact#callback'));

    PageSection::query()->where('page', 'contact')->where('type', 'callback')->sole()->update(['is_enabled' => false]);

    $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->where('company.callbackHref', null));
});
