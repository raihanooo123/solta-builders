<?php

use App\Enums\EstimatorUnit;
use App\Enums\PageSectionType;
use App\Mail\LeadReceived;
use App\Models\EstimatorRule;
use App\Models\Lead;
use App\Models\PageSection;
use App\Models\Service;
use App\Settings\SiteSettings;
use App\Support\Estimator\EstimateToken;
use App\Support\PublicCache;
use Database\Seeders\ServicesContentSeeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    config(['solta.show_demo_data' => false]);
    $this->service = Service::factory()->create(['name' => 'House Extensions', 'slug' => 'house-extensions']);
    $this->rule = EstimatorRule::factory()->for($this->service)->create([
        'unit' => EstimatorUnit::SquareMetre, 'quantity_label' => 'Floor area', 'min_quantity' => 10, 'max_quantity' => 80,
        'rate_low' => 1800, 'rate_high' => 2600, 'finish_multipliers' => ['standard' => 1, 'mid' => 1.15, 'premium' => 1.35],
        'extras' => [['key' => 'roof_lights', 'label' => 'Roof lights', 'low' => 1500, 'high' => 3500]],
        'notes' => "- Excludes planning fees\n- Assumes good access",
    ]);
});

function enableEstimator(bool $on = true): void
{
    app(SiteSettings::class)->fill(['estimator_enabled' => $on])->save();
}

test('the estimator is off by default: page and calculation return 404', function () {
    expect(app(SiteSettings::class)->estimator_enabled)->toBeFalse();

    $this->get('/estimate')->assertNotFound();
    $this->postJson('/estimate', ['service_id' => $this->service->id, 'quantity' => 20, 'finish' => 'standard'])->assertNotFound();
});

test('when on, the page lists services with an active rule and the site-wide finish levels', function () {
    enableEstimator();
    EstimatorRule::factory()->create(['is_active' => false]);
    EstimatorRule::factory()->create(['is_demo' => true]);

    $this->get('/estimate?service=house-extensions')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('estimate')
            ->where('selectedServiceId', $this->service->id)
            ->has('estimator.services', 1)
            ->where('estimator.services.0.quantityLabel', 'Floor area')
            ->where('estimator.services.0.quantityUnit', 'm²')
            ->where('estimator.services.0.finishes', fn ($finishes) => collect($finishes)->pluck('label')->all() === ['Standard', 'Mid-range', 'Premium'])
            ->where('estimator.services.0.notesHtml', fn (string $html) => str_contains($html, '<li>Excludes planning fees</li>'))
            ->where('estimator.vatNote', 'No VAT is charged.'));
});

test('a calculation returns the rounded range, the VAT note and a link carrying it to the quote form', function () {
    enableEstimator();

    $response = $this->postJson('/estimate', ['service_id' => $this->service->id, 'quantity' => 20, 'finish' => 'premium', 'extras' => ['roof_lights']])
        ->assertOk()
        ->assertJsonPath('display', '£50,000 to £74,000')
        ->assertJsonPath('vatNote', 'No VAT is charged.');

    parse_str((string) parse_url($response->json('quoteHref'), PHP_URL_QUERY), $query);
    expect(EstimateToken::read($query['estimate'])['low'])->toBe(50000)
        ->and((int) $query['service'])->toBe($this->service->id);
});

test('inputs are validated against the rule', function (array $input, string $field) {
    enableEstimator();

    $this->postJson('/estimate', ['service_id' => $this->service->id, 'quantity' => 20, 'finish' => 'standard', ...$input])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'too small' => [['quantity' => 5], 'quantity'],
    'too large' => [['quantity' => 81], 'quantity'],
    'missing quantity' => [['quantity' => null], 'quantity'],
    'finish not offered' => [['finish' => 'gold'], 'finish'],
    'unknown extra' => [['extras' => ['hot_tub']], 'extras.0'],
    'service without a rule' => [['service_id' => 999], 'service_id'],
]);

test('demo rules are never used when demo data is hidden', function () {
    enableEstimator();
    $demo = EstimatorRule::factory()->create(['is_demo' => true, 'unit' => EstimatorUnit::Project]);

    $this->postJson('/estimate', ['service_id' => $demo->service_id, 'finish' => 'standard'])->assertUnprocessable()->assertJsonValidationErrors('service_id');
});

test('service pages show the estimator section only when it is on and the service has a rule', function () {
    $this->seed(ServicesContentSeeder::class);
    $this->service->update(['intro' => 'Intro', 'body' => 'Text']);
    $types = fn () => collect($this->get('/services/house-extensions')->viewData('page')['props']['sections'])->pluck('type')->all();

    expect($types())->not->toContain('estimator');

    enableEstimator();
    PublicCache::flush();
    expect($types())->toContain('estimator');

    $this->rule->update(['is_active' => false]);
    PublicCache::flush();
    expect($types())->not->toContain('estimator');

    expect(PageSection::query()->where('page', 'service-template')->where('type', PageSectionType::Estimator)->value('heading'))->toBe('How much does :service cost?');
});

test('the estimate travels to the quote form and is saved on the lead, and the company email shows it', function () {
    enableEstimator();
    Mail::fake();
    fakeServices();
    app(SiteSettings::class)->fill(['lead_notification_emails' => ['leads@example.org']])->save();

    $href = $this->postJson('/estimate', ['service_id' => $this->service->id, 'quantity' => 20, 'finish' => 'standard'])->json('quoteHref');
    parse_str((string) parse_url($href, PHP_URL_QUERY), $query);

    $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
        ->where('estimate.display', '£36,000 to £52,000')
        ->where('initial.service_id', $this->service->id));

    $this->post('/quote', [
        'postcode' => 'LU1 1AA', 'service_id' => $this->service->id, 'description' => 'A rear extension of about twenty square metres.',
        'name' => 'Sam', 'email' => 'sam@example.org', 'preferred_contact_method' => 'email', 'customer_type' => 'homeowner',
        'contact_consent' => '1', 'turnstile_token' => 'x', 'website' => '', 'estimate_token' => $query['estimate'],
        'form_token' => Crypt::encryptString((string) now()->subMinute()->timestamp),
    ])->assertRedirect('/quote/thanks');

    $lead = Lead::query()->sole();
    expect((float) $lead->estimate_low)->toBe(36000.0)
        ->and((float) $lead->estimate_high)->toBe(52000.0)
        ->and($lead->estimate_inputs)->toMatchArray(['quantity' => 20, 'finish' => 'standard', 'vat_registered' => false]);

    Mail::assertQueued(LeadReceived::class, fn ($mail) => str_contains($mail->render(), '£36,000 to £52,000'));
});

test('tampered or expired estimate tokens are ignored, not trusted', function () {
    enableEstimator();
    $token = $this->postJson('/estimate', ['service_id' => $this->service->id, 'quantity' => 20, 'finish' => 'standard'])->json('quoteHref');
    parse_str((string) parse_url($token, PHP_URL_QUERY), $query);

    // Change one character inside the encrypted payload: the integrity check fails.
    $payload = json_decode(base64_decode($query['estimate']), true);
    $payload['value'] = substr_replace($payload['value'], $payload['value'][10] === 'A' ? 'B' : 'A', 10, 1);
    $tampered = base64_encode(json_encode($payload));

    $this->get('/quote?estimate='.urlencode($tampered))->assertInertia(fn (AssertableInertia $page) => $page->where('estimate', null));
    $this->get('/quote?estimate=not-a-token')->assertInertia(fn (AssertableInertia $page) => $page->where('estimate', null));

    $this->travel(31)->days();
    $this->get('/quote?estimate='.urlencode($query['estimate']))->assertInertia(fn (AssertableInertia $page) => $page->where('estimate', null));
});
