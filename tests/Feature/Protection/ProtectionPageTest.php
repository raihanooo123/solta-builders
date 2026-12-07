<?php

use App\Enums\GuaranteeType;
use App\Enums\InsuranceType;
use App\Enums\NavigationLinkType;
use App\Enums\NavigationLocation;
use App\Models\Accreditation;
use App\Models\Guarantee;
use App\Models\InsurancePolicy;
use App\Models\NavigationItem;
use App\Models\Service;
use Database\Seeders\ProtectionContentSeeder;
use Database\Seeders\ServicesContentSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    config(['app.url' => 'https://soltabuilders.co.uk', 'solta.show_demo_data' => false]);
    Storage::fake('local');
    Storage::fake('public');
    $this->seed(ProtectionContentSeeder::class);
});

function publicCertificatePolicy(array $attributes = []): InsurancePolicy
{
    $policy = InsurancePolicy::factory()->create(['certificate_public' => true, 'policy_number' => 'PL-1234567', ...$attributes]);
    $policy->addMedia(fakeUpload('certificate.pdf', 'pdf'))->toMediaCollection(InsurancePolicy::CERTIFICATE);

    return $policy;
}

test('the page returns 404, and is left out of menus and the sitemap, until there is something to show', function () {
    Guarantee::factory()->unpublished()->create();
    Guarantee::factory()->expired()->create();
    InsurancePolicy::factory()->expired()->create();
    InsurancePolicy::factory()->create(['show_on_site' => false]);
    NavigationItem::query()->create([
        'location' => NavigationLocation::Footer, 'label' => 'Your protection',
        'link_type' => NavigationLinkType::Route, 'route_name' => 'protection.index', 'sort_order' => 0,
    ]);

    $this->get('/your-protection')->assertNotFound();
    expect(NavigationItem::query()->sole()->href())->toBeNull()
        ->and(sitemapLocations($this->get('/sitemap.xml')->getContent()))->not->toContain('https://soltabuilders.co.uk/your-protection');

    Accreditation::factory()->create();

    $this->get('/your-protection')->assertOk();
    expect(NavigationItem::query()->sole()->href())->toBe('/your-protection')
        ->and(sitemapLocations($this->get('/sitemap.xml')->getContent()))->toContain('https://soltabuilders.co.uk/your-protection');
});

test('it shows current guarantees, insurance and memberships in full, with commitments and FAQs', function () {
    Guarantee::factory()->create([
        'name' => '10-year workmanship guarantee', 'duration_months' => 120, 'terms' => 'Covers **defects**.', 'sort_order' => 1,
    ]);
    Guarantee::factory()->create([
        'name' => 'Deposit protection', 'type' => GuaranteeType::DepositProtection, 'duration_months' => 18,
        'provider' => 'Example Scheme', 'provider_url' => 'https://example.com', 'reference' => 'EX-1', 'sort_order' => 0,
    ]);
    Guarantee::factory()->expired()->create(['name' => 'Ended offer']);
    Accreditation::factory()->expired()->create(['name' => 'Lapsed membership']);
    Accreditation::factory()->create(['name' => 'Trade body', 'membership_number' => '12345']);
    InsurancePolicy::factory()->create(['type' => InsuranceType::EmployersLiability, 'policy_number' => 'EL-999', 'cover_amount' => 10_000_000, 'public_summary' => null]);

    $this->get('/your-protection')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('protection')
            ->where('sections.0.type', 'hero')
            ->where('sections.1.type', 'protection')
            ->where('sections.1.compact', false)
            ->has('sections.1.protection.guarantees', 2)
            ->where('sections.1.protection.guarantees.0.name', 'Deposit protection')
            ->where('sections.1.protection.guarantees.0.duration', '18 months')
            ->where('sections.1.protection.guarantees.0.provider', 'Example Scheme')
            ->where('sections.1.protection.guarantees.1.duration', '10 years')
            ->where('sections.1.protection.guarantees.1.termsHtml', fn (string $html) => str_contains($html, '<strong>defects</strong>'))
            ->has('sections.1.protection.insurance', 1)
            ->where('sections.1.protection.insurance.0.cover', '£10m')
            ->where('sections.1.protection.insurance.0.summary', __('site.protection.insurance_summaries.employers_liability'))
            // Not public: no policy number, no certificate.
            ->where('sections.1.protection.insurance.0.policyNumber', null)
            ->where('sections.1.protection.insurance.0.certificateUrl', null)
            ->has('sections.1.protection.accreditations', 1)
            ->where('sections.1.protection.accreditations.0.name', 'Trade body')
            ->where('sections.2.type', 'commitments')
            ->has('sections.2.items', 3)
            ->where('sections.3.type', 'faqs')
            ->where('sections.4.type', 'cta_band'));
});

test('the structured data has breadcrumbs and the FAQs', function () {
    Accreditation::factory()->create();

    $html = (string) $this->get('/your-protection')->getContent();
    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $match);
    $graph = collect(json_decode($match[1], true, flags: JSON_THROW_ON_ERROR)['@graph'])->keyBy('@type');

    expect($graph->get('BreadcrumbList')['itemListElement'][1]['name'])->toBe('Your protection')
        ->and($graph->get('FAQPage')['mainEntity'])->toHaveCount(2)
        ->and($html)->toContain('<link rel="canonical" href="https://soltabuilders.co.uk/your-protection"');
});

test('a public certificate is served from the private disk, with the policy number shown', function () {
    $policy = publicCertificatePolicy();

    $this->get('/your-protection')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('sections.1.protection.insurance.0.policyNumber', 'PL-1234567')
        ->where('sections.1.protection.insurance.0.certificateUrl', "/insurance/{$policy->id}/certificate"));

    app()['env'] = 'production';
    $response = $this->get("/insurance/{$policy->id}/certificate")->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex');

    expect($response->headers->get('Content-Disposition'))->toStartWith('inline');
    expect($policy->getFirstMedia(InsurancePolicy::CERTIFICATE)->disk)->toBe('local');
});

test('a certificate is never served unless it is public, shown and current', function (array $state) {
    $policy = publicCertificatePolicy($state);

    $this->get("/insurance/{$policy->id}/certificate")->assertNotFound();
})->with([
    'not public' => [['certificate_public' => false]],
    'hidden from the site' => [['show_on_site' => false]],
    'expired' => [['starts_at' => now()->subYear(), 'expires_at' => now()->subDay()]],
    'demo record' => [['is_demo' => true]],
]);

test('a policy marked public with no certificate uploaded gets no link and a 404', function () {
    $policy = InsurancePolicy::factory()->create(['certificate_public' => true, 'policy_number' => 'PL-1']);

    $this->get('/your-protection')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('sections.1.protection.insurance.0.certificateUrl', null)
        ->where('sections.1.protection.insurance.0.policyNumber', null));
    $this->get("/insurance/{$policy->id}/certificate")->assertNotFound();
});

test('service pages and the quote form show a compact panel, left out when there is nothing to show', function () {
    $this->seed(ServicesContentSeeder::class);
    $service = Service::factory()->create();

    $this->get("/services/{$service->slug}")->assertInertia(fn (AssertableInertia $page) => $page
        ->where('sections', fn ($sections) => collect($sections)->doesntContain('type', 'protection')));
    $this->get('/quote')->assertInertia(fn (AssertableInertia $page) => $page->where('protection', null));

    Guarantee::factory()->create(['name' => 'Workmanship guarantee']);

    $this->get("/services/{$service->slug}")->assertInertia(fn (AssertableInertia $page) => $page
        ->where('sections', function ($sections) {
            $protection = collect($sections)->firstWhere('type', 'protection');

            return $protection['compact'] === true
                && $protection['protection']['guarantees'][0]['name'] === 'Workmanship guarantee'
                && $protection['protection']['href'] === '/your-protection';
        }));
    $this->get('/quote')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('protection.guarantees.0.name', 'Workmanship guarantee')
        ->where('protection.href', '/your-protection'));
});
