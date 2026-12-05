<?php

use App\Enums\PageSectionType;
use App\Models\PageSection;
use App\Settings\SiteSettings;
use Database\Seeders\HomeContentSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

test('the home page renders its sections with title, description and canonical', function () {
    $this->seed(HomeContentSeeder::class);
    $site = app(SiteSettings::class);
    $site->home_title = 'Builders in Luton | Solta Builders';
    $site->home_description = 'Extensions and renovations.';
    $site->save();

    $this->get('/')
        ->assertOk()
        ->assertSee('<title inertia>Builders in Luton | Solta Builders</title>', escape: false)
        ->assertSee('<meta name="description" content="Extensions and renovations." inertia="description">', escape: false)
        ->assertSee('<link rel="canonical" href="'.rtrim(config('app.url'), '/').'/" inertia="canonical">', escape: false)
        ->assertDontSee('name="robots"', escape: false)
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('home')
            ->where('sections.0.type', 'hero')
            ->where('seo.title', 'Builders in Luton | Solta Builders'));
});

test('the title falls back to the trading name and the description is left out when empty', function () {
    $this->get('/')
        ->assertSee('<title inertia>Solta Builders</title>', escape: false)
        ->assertDontSee('name="description"', escape: false);
});

test('structured data is valid JSON in the initial HTML', function () {
    $this->seed(HomeContentSeeder::class);

    $html = $this->get('/')->getContent();
    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', (string) $html, $match);
    $data = json_decode($match[1] ?? '', true, flags: JSON_THROW_ON_ERROR);

    expect($data['@context'])->toBe('https://schema.org')
        ->and($data['@graph'][0]['@type'])->toBe('GeneralContractor')
        ->and(collect($data['@graph'])->pluck('@type'))->toContain('FAQPage');
});

test('content cannot break out of the structured data script', function () {
    $this->seed(HomeContentSeeder::class);
    PageSection::query()->where('type', PageSectionType::Faqs)->firstOrFail()
        ->faqs()->first()?->update(['answer' => '</script><script>alert(1)</script>']);

    $this->get('/')->assertDontSee('</script><script>alert(1)', escape: false);
});

test('the hero background is preloaded when there is one', function () {
    Storage::fake('public');
    PageSection::factory()->ofType(PageSectionType::Hero)->create()
        ->attachBackground(makeTestPng(1600, 900, [90, 90, 90], ['x' => 0, 'y' => 0, 'width' => 1600, 'height' => 900]), 'Licensed stock image');

    $html = (string) $this->get('/')->assertSee('fetchpriority="high"', escape: false)->getContent();
    preg_match_all('#<link rel="preload" as="image"[^>]*>#', $html, $preloads);

    // Phones preload (and are offered) only the 480 and 640 files.
    expect($preloads[0])->toHaveCount(2)
        ->and($preloads[0][0])->toContain('media="(max-width: 639px)"')->toContain('-w480.webp')->toContain('-w640.webp')->not->toContain('-w960')
        ->and($preloads[0][1])->toContain('media="(min-width: 640px)"')->toContain('-w1600.webp');
});

test('pages send no Link preload headers, so scripts never start ahead of the hero image', function () {
    expect($this->get('/')->headers->has('Link'))->toBeFalse();
});

test('no image is preloaded without a hero background', function () {
    PageSection::factory()->ofType(PageSectionType::Hero)->create();

    $this->get('/')->assertDontSee('rel="preload" as="image"', escape: false);
});
