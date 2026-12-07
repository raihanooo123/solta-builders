<?php

use App\Enums\EstimatorUnit;
use App\Filament\Resources\EstimatorRules\Pages\CreateEstimatorRule;
use App\Mail\EstimateEmail;
use App\Models\EstimatorRule;
use App\Models\Lead;
use App\Models\Service;
use App\Models\User;
use App\Settings\SiteSettings;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
use Livewire\Livewire;

beforeEach(function () {
    config(['solta.show_demo_data' => false]);
    Mail::fake();
    fakeServices();
    app(SiteSettings::class)->fill(['estimator_enabled' => true])->save();
    $this->service = Service::factory()->create(['name' => 'House Extensions', 'slug' => 'house-extensions']);
    $this->rule = EstimatorRule::factory()->for($this->service)->create([
        'unit' => EstimatorUnit::SquareMetre, 'min_quantity' => 10, 'max_quantity' => 80,
        'rate_low' => 1800, 'rate_high' => 2600, 'finish_multipliers' => ['standard' => 1, 'mid' => 1.15],
        'extras' => [['key' => 'roof_lights', 'label' => 'Roof lights', 'low' => 1500, 'high' => 3500]],
        'cost_breakdown' => [
            ['label' => 'Groundwork', 'percent' => 20],
            ['label' => 'Structure and roof', 'percent' => 35],
            ['label' => 'Windows and doors', 'percent' => 15],
            ['label' => 'Finishing', 'percent' => 30],
        ],
    ]);
});

/**
 * @return array<string, mixed>
 */
function calculateEstimate(array $input = []): array
{
    return test()->postJson('/estimate', ['service_id' => test()->service->id, 'quantity' => 20, 'finish' => 'standard', ...$input])
        ->assertOk()
        ->json();
}

test('the estimator offers the measurements helper for m² and linear-metre rules', function () {
    $this->get('/estimate')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('estimator.services.0.unit', 'sqm')
        ->where('estimator.emailEndpoint', '/estimate/email'));
});

test('the typical cost breakdown is applied to the range, rounded to £50', function () {
    $result = calculateEstimate();

    expect($result['display'])->toBe('£36,000 to £52,000')
        ->and($result['breakdown'][0])->toBe(['label' => 'Groundwork', 'percent' => 20, 'low' => 7200, 'high' => 10400, 'display' => '£7,200 to £10,400'])
        ->and($result['breakdown'][1])->toMatchArray(['low' => 12600, 'high' => 18200])
        ->and(collect($result['breakdown'])->pluck('percent')->sum())->toBe(100);
});

test('a breakdown that does not add up to 100 is not shown', function (?array $breakdown) {
    $this->rule->update(['cost_breakdown' => $breakdown]);

    expect(calculateEstimate()['breakdown'])->toBe([]);
})->with([
    'none' => [null],
    'adds up to 90' => [[['label' => 'Structure', 'percent' => 60], ['label' => 'Finishing', 'percent' => 30]]],
]);

test('the quote form gets a summary of the estimate inputs', function () {
    $token = calculateEstimate(['quantity' => 28, 'extras' => ['roof_lights']])['token'];

    $this->get('/quote?estimate='.urlencode($token))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('estimate.summary', '28 m², standard finish, roof lights'));
});

test('"Email me this estimate" sends the shown estimate once and keeps nothing', function () {
    $token = calculateEstimate()['token'];

    $this->postJson('/estimate/email', ['token' => $token, 'email' => 'sam@example.org', 'consent' => true, 'turnstile_token' => 'token'])
        ->assertOk()
        ->assertJson(['message' => __('site.estimate.email.sent')]);

    Mail::assertSent(EstimateEmail::class, function (EstimateEmail $mail) use ($token) {
        $mail->assertSeeInHtml('Structure and roof');

        return $mail->hasTo('sam@example.org')
            && $mail->display === '£36,000 to £52,000'
            && $mail->envelope()->subject === app(SiteSettings::class)->estimate_email_subject
            && str_contains($mail->quoteUrl, '/quote?service='.$this->service->id.'&estimate='.urlencode($token));
    });
    Mail::assertNothingQueued();
    expect(Lead::query()->count())->toBe(0);
});

test('the estimate email needs an address, consent, a passed spam check and a current estimate', function (Closure $setup, array $input, string $field) {
    $setup();
    $token = calculateEstimate()['token'];
    $this->travel(31)->days();

    $this->postJson('/estimate/email', ['token' => $token, 'email' => 'sam@example.org', 'consent' => true, 'turnstile_token' => 'token', ...$input])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    Mail::assertNothingSent();
})->with([
    'expired estimate' => [fn () => null, [], 'email'],
    'no address' => [fn () => test()->travelBack(), ['email' => ''], 'email'],
    'no consent' => [fn () => test()->travelBack(), ['consent' => false], 'consent'],
    'Turnstile fails' => [fn () => fakeServices(['turnstile' => false]), [], 'turnstile_token'],
    'tampered estimate' => [fn () => test()->travelBack(), ['token' => 'abc'], 'email'],
]);

test('estimate emails are limited per address and per IP address', function () {
    $token = calculateEstimate()['token'];
    $send = fn (string $email) => $this->postJson('/estimate/email', ['token' => $token, 'email' => $email, 'consent' => true, 'turnstile_token' => 'token']);

    foreach (range(1, 3) as $i) {
        $send('Sam@Example.org')->assertOk();
    }
    $send('sam@example.org')->assertTooManyRequests();

    $send('one@example.org')->assertOk();
    $send('two@example.org')->assertOk();
    $send('three@example.org')->assertTooManyRequests();

    Mail::assertSent(EstimateEmail::class, 5);
});

test('the estimate email is not available while the estimator is off', function () {
    $token = calculateEstimate()['token'];
    app(SiteSettings::class)->fill(['estimator_enabled' => false])->save();

    $this->postJson('/estimate/email', ['token' => $token, 'email' => 'sam@example.org', 'consent' => true, 'turnstile_token' => 'token'])->assertNotFound();
});

test('in the admin, a cost breakdown must add up to 100', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->owner()->withTwoFactor()->create());
    Repeater::fake();

    $data = [
        'service_id' => $this->service->id, 'name' => 'Rear extension', 'unit' => EstimatorUnit::SquareMetre->value,
        'rate_low' => 1800, 'rate_high' => 2600, 'last_reviewed_on' => now()->toDateString(), 'extras' => [],
    ];

    Livewire::test(CreateEstimatorRule::class)
        ->fillForm([...$data, 'cost_breakdown' => [['label' => 'Structure', 'percent' => 60], ['label' => 'Finishing', 'percent' => 30]]])
        ->call('create')
        ->assertHasFormErrors(['cost_breakdown']);

    Livewire::test(CreateEstimatorRule::class)
        ->fillForm([...$data, 'cost_breakdown' => [['label' => 'Structure', 'percent' => 70], ['label' => 'Finishing', 'percent' => 30]]])
        ->call('create')
        ->assertHasNoFormErrors();
});
