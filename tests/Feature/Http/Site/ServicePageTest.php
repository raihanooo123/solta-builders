<?php

use App\Enums\PageSectionType;
use App\Enums\ProjectType;
use App\Models\Faq;
use App\Models\PageSection;
use App\Models\Project;
use App\Models\SeoMeta;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Testimonial;
use App\Settings\SiteSettings;
use App\Support\OwnershipWording;
use App\Support\PublicCache;
use Database\Seeders\ServicesContentSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->seed(ServicesContentSeeder::class);
    $this->category = ServiceCategory::factory()->create(['name' => 'Extensions & Conversions']);
    $this->service = Service::factory()->for($this->category, 'category')->create([
        'name' => 'Loft Conversions',
        'slug' => 'loft-conversions',
        'summary' => 'Dormer and mansard lofts.',
        'intro' => 'Turn your loft into a bedroom.',
        'body' => "## How it works\n\nWe survey first.",
        'included' => ['Structural calculations', 'Building control', ''],
    ]);
});

function servicePage(): string
{
    return '/services/loft-conversions';
}

test('a published service page renders its hero, main text and template sections', function () {
    $this->get(servicePage())
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('services/show')
            ->where('hero.heading', 'Loft Conversions')
            ->where('hero.eyebrow', 'Extensions & Conversions')
            ->where('hero.intro', 'Turn your loft into a bedroom.')
            ->where('hero.breadcrumbs.0.href', '/')
            ->where('hero.breadcrumbs.1.href', '/services')
            ->where('hero.breadcrumbs.2.href', null)
            ->where('bodyHtml', fn (string $html) => str_contains($html, '<h2>How it works</h2>'))
            ->where('sections.0.type', 'included')
            ->where('sections.0.items', ['Structural calculations', 'Building control'])
            ->where('seo.title', 'Loft Conversions | Solta Builders')
            ->where('seo.description', 'Turn your loft into a bedroom.')
            ->where('seo.noindex', false));
});

test('the headline overrides the H1 and template tokens are filled in', function () {
    $this->service->update(['headline' => 'Loft conversions in Luton']);
    Faq::factory()->create(['faqable_type' => 'service', 'faqable_id' => $this->service->id]);
    Service::factory()->for($this->category, 'category')->create(['name' => 'Garage Conversions']);

    $this->get(servicePage())->assertInertia(fn (AssertableInertia $page) => $page
        ->where('hero.heading', 'Loft conversions in Luton')
        ->where('sections', fn ($sections) => collect($sections)->pluck('heading')->contains('Questions about Loft Conversions')
            && collect($sections)->pluck('heading')->contains('Other Extensions & Conversions services')));
});

test('unpublished services, services in unpublished categories and unknown slugs return 404', function () {
    $this->service->update(['is_published' => false]);
    $this->get(servicePage())->assertNotFound();

    $hidden = Service::factory()->for(ServiceCategory::factory()->create(['is_published' => false]), 'category')->create();
    $this->get('/services/'.$hidden->slug)->assertNotFound();

    $this->get('/services/does-not-exist')->assertNotFound();
});

test('demo services are hidden when demo data is off', function () {
    config(['solta.show_demo_data' => false]);
    $demo = Service::factory()->demo()->for($this->category, 'category')->create();

    $this->get('/services/'.$demo->slug)->assertNotFound();
});

test('empty template sections are left out, and switched-off sections never show', function () {
    $this->service->update(['included' => []]);
    $this->get(servicePage())->assertInertia(fn (AssertableInertia $page) => $page
        ->where('sections', fn ($sections) => ! collect($sections)->pluck('type')->contains('included')
            && ! collect($sections)->pluck('type')->contains('faqs')
            && ! collect($sections)->pluck('type')->contains('testimonials')
            && collect($sections)->pluck('type')->contains('cta_band')));

    PageSection::query()->where('page', 'service-template')->where('type', PageSectionType::CtaBand)->update(['is_enabled' => false]);
    PublicCache::flush();
    $this->get(servicePage())->assertInertia(fn (AssertableInertia $page) => $page
        ->where('sections', fn ($sections) => ! collect($sections)->pluck('type')->contains('cta_band')));
});

test('projects appear only when the portfolio minimum is met and this service has some, with labels', function () {
    app(SiteSettings::class)->fill(['portfolio_min_projects' => 2])->save();
    Project::factory()->withCover()->for($this->service)->create(['type' => ProjectType::PriorTeam, 'title' => 'Earlier loft']);

    $hasProjects = fn () => collect($this->get(servicePage())->viewData('page')['props']['sections'])->pluck('type')->contains('projects');
    expect($hasProjects())->toBeFalse();

    Project::factory()->withCover()->create();
    PublicCache::flush();
    $sections = collect($this->get(servicePage())->viewData('page')['props']['sections']);
    $projects = $sections->firstWhere('type', 'projects');

    expect($projects['projects'])->toHaveCount(1)
        ->and($projects['projects'][0]['badge'])->toBe(ProjectType::PriorTeam->publicBadge())
        ->and($projects['projects'][0]['disclosure'])->toBe(ProjectType::PriorTeam->publicDisclosure());
});

test('only this service’s reviews are shown', function () {
    Testimonial::factory()->create(['service_id' => $this->service->id, 'author_name' => 'Loft customer']);
    Testimonial::factory()->create(['author_name' => 'Kitchen customer']);

    $section = collect($this->get(servicePage())->viewData('page')['props']['sections'])->firstWhere('type', 'testimonials');

    expect(collect($section['testimonials'])->pluck('authorName')->all())->toBe(['Loft customer']);
});

test('SEO fields override the defaults, including noindex', function () {
    SeoMeta::factory()->create([
        'seoable_type' => 'service', 'seoable_id' => $this->service->id,
        'meta_title' => 'Loft conversions in Luton', 'meta_description' => 'Custom description.',
        'canonical_url' => null, 'noindex' => true,
    ]);

    $this->get(servicePage())
        ->assertSee('<title inertia>Loft conversions in Luton</title>', escape: false)
        ->assertSee('<meta name="description" content="Custom description." inertia="description">', escape: false)
        ->assertSee('<meta name="robots" content="noindex" inertia="robots">', escape: false)
        ->assertSee('<link rel="canonical" href="'.rtrim(config('app.url'), '/').'/services/loft-conversions" inertia="canonical">', escape: false);
});

test('structured data has the Service, breadcrumbs and FAQs', function () {
    Faq::factory()->create(['faqable_type' => 'service', 'faqable_id' => $this->service->id, 'question' => 'How long?']);

    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', (string) $this->get(servicePage())->getContent(), $match);
    $graph = collect(json_decode($match[1], true, flags: JSON_THROW_ON_ERROR)['@graph'])->keyBy('@type');

    expect($graph['Service']['name'])->toBe('Loft Conversions')
        ->and($graph['Service']['serviceType'])->toBe('Extensions & Conversions')
        ->and($graph['Service']['provider']['@id'])->toBe($graph['GeneralContractor']['@id'])
        ->and(collect($graph['BreadcrumbList']['itemListElement'])->pluck('name')->all())->toBe(['Home', 'Services', 'Loft Conversions'])
        ->and($graph['BreadcrumbList']['itemListElement'][2])->not->toHaveKey('item')
        ->and($graph['FAQPage']['mainEntity'][0]['name'])->toBe('How long?');
});

describe('hero images', function () {
    beforeEach(fn () => Storage::fake('public'));

    $image = fn () => makeTestPng(800, 600, [120, 120, 120], ['x' => 0, 'y' => 0, 'width' => 800, 'height' => 600]);

    test('a source or licence and descriptive alt text are required', function () use ($image) {
        expect(fn () => $this->service->attachHeroImage($image(), '', 'Dormer loft conversion'))->toThrow(InvalidArgumentException::class)
            ->and(fn () => $this->service->attachHeroImage($image(), 'Licensed stock', ' '))->toThrow(InvalidArgumentException::class);
    });

    test('wording claiming the work is refused unless it is our own work', function () use ($image) {
        expect(fn () => $this->service->attachHeroImage($image(), 'Licensed stock', 'Our dormer loft conversion'))
            ->toThrow(InvalidArgumentException::class)
            ->and(fn () => $this->service->attachHeroImage($image(), 'Licensed stock', 'Dormer loft conversion', caption: 'A loft we built'))
            ->toThrow(InvalidArgumentException::class);

        $this->service->attachHeroImage($image(), 'Taken by our team', 'Our dormer loft conversion in Luton', isOwnWork: true, caption: 'Our work in Luton');

        $this->get(servicePage())->assertInertia(fn (AssertableInertia $page) => $page
            ->where('hero.image.alt', 'Our dormer loft conversion in Luton')
            ->where('hero.caption', 'Our work in Luton'));
    });

    test('a non-own image never shows "our" wording on the page, even if edited in afterwards', function () use ($image) {
        $media = $this->service->attachHeroImage($image(), 'Licensed from Example Stock', 'Dormer loft conversion on a semi-detached house');

        $hero = $this->get(servicePage())->viewData('page')['props']['hero'];
        expect($hero['image']['alt'])->toBe('Dormer loft conversion on a semi-detached house')
            ->and(OwnershipWording::claimsOwnership($hero['image']['alt']))->toBeFalse()
            ->and(OwnershipWording::claimsOwnership($hero['caption']))->toBeFalse();

        // Edited later (e.g. in the admin) to claim the work: the image is withheld.
        $media->setCustomProperty('alt', 'Our dormer loft conversion')->setCustomProperty('caption', 'One of ours')->save();
        PublicCache::flush();

        $html = (string) $this->get(servicePage())->assertInertia(fn (AssertableInertia $page) => $page->where('hero.image', null)->where('hero.caption', null))->getContent();
        expect($html)->not->toContain('Our dormer loft conversion')->not->toContain('One of ours');
    });

    test('the hero image srcset lists only real files with their widths', function () use ($image) {
        $this->service->attachHeroImage($image(), 'Licensed stock', 'Dormer loft conversion');

        $srcset = $this->get(servicePage())->viewData('page')['props']['hero']['image']['srcset'];
        $candidates = array_map('trim', explode(',', $srcset));

        expect($candidates)->not->toBeEmpty()
            ->each->toMatch('#^(https?://\S+|/\S+)\.webp \d+w$#');
    });

    test('phones are only offered the 480w and 640w files, larger screens the full set', function () {
        $this->service->attachHeroImage(makeTestPng(1600, 1200, [120, 120, 120], ['x' => 0, 'y' => 0, 'width' => 1600, 'height' => 1200]), 'Licensed stock', 'Dormer loft conversion');

        $hero = $this->get(servicePage())->viewData('page')['props']['hero']['image'];
        $widths = fn (string $srcset) => array_map(fn ($c) => (int) preg_replace('/.*\s(\d+)w$/', '$1', trim($c)), explode(',', $srcset));

        expect($widths($hero['phoneSrcset']))->toBe([480, 640])
            ->and($widths($hero['srcset']))->toBe([480, 640, 960, 1280, 1600])
            ->and($hero['phoneSizes'])->toBe('100vw')
            ->and($hero['sizes'])->toBe('(min-width: 1024px) 50vw, 100vw');
    });

    test('the hero image is preloaded per screen size, matching the picture sources', function () use ($image) {
        $this->service->attachHeroImage($image(), 'Licensed stock', 'Dormer loft conversion');

        $html = (string) $this->get(servicePage())->getContent();
        preg_match_all('#<link rel="preload" as="image"[^>]*>#', $html, $preloads);

        expect($preloads[0])->toHaveCount(2)
            ->and($preloads[0][0])->toContain('media="(max-width: 639px)"')->toContain('imagesizes="100vw"')->not->toContain('-w960')
            ->and($preloads[0][1])->toContain('media="(min-width: 640px)"')->toContain('fetchpriority="high"');
    });
});
