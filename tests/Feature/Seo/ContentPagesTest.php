<?php

use App\Enums\PageType;
use App\Models\Page;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    config(['app.url' => 'https://soltabuilders.co.uk', 'solta.show_demo_data' => false]);
});

function legalPage(array $attributes = []): Page
{
    return Page::factory()->create([
        'type' => PageType::Legal,
        'title' => 'Privacy Notice',
        'slug' => 'privacy-notice',
        'summary' => 'How we use your personal data.',
        'last_reviewed_on' => '2026-11-20',
        'body' => "# Who we are\n\nText.\n\n# What we collect\n\nMore.\n\n# Your rights\n\nEven more.",
        ...$attributes,
    ]);
}

test('a published legal page renders with its text, contents, review date and breadcrumbs', function () {
    legalPage();

    $this->get('/privacy-notice')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('pages/show')
            ->where('page.title', 'Privacy Notice')
            ->where('page.isLegal', true)
            ->where('page.lastReviewed', '20 November 2026')
            ->where('page.lastReviewedIso', '2026-11-20')
            ->where('page.contents', [
                ['id' => 'who-we-are', 'text' => 'Who we are'],
                ['id' => 'what-we-collect', 'text' => 'What we collect'],
                ['id' => 'your-rights', 'text' => 'Your rights'],
            ])
            ->where('page.bodyHtml', fn (string $html) => str_contains($html, '<h2 id="who-we-are">Who we are</h2>'))
            ->where('page.breadcrumbs', [['label' => 'Home', 'href' => '/'], ['label' => 'Privacy Notice', 'href' => null]])
            ->where('seo.title', 'Privacy Notice | Solta Builders')
            ->where('seo.description', 'How we use your personal data.')
            ->where('seo.canonical', 'https://soltabuilders.co.uk/privacy-notice'));
});

test('unpublished and demo pages are not found', function () {
    legalPage(['is_published' => false]);
    Page::factory()->create(['slug' => 'sample', 'is_demo' => true]);

    $this->get('/privacy-notice')->assertNotFound();
    $this->get('/sample')->assertNotFound();
});

test('raw HTML and unsafe links in the text are not rendered', function () {
    legalPage(['body' => "Hello <script>alert(1)</script>\n\n[Click](javascript:alert(1))"]);

    $this->get('/privacy-notice')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('page.bodyHtml', fn (string $html) => ! str_contains($html, '<script') && ! str_contains($html, 'javascript:')));
});

test('short pages have no table of contents; repeated headings get unique ids', function () {
    legalPage(['body' => "# Terms\n\nA\n\n# Terms\n\nB"]);

    $this->get('/privacy-notice')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('page.contents', [])
        ->where('page.bodyHtml', fn (string $html) => str_contains($html, 'id="terms"') && str_contains($html, 'id="terms-2"')));
});

test('content pages such as About use the template without a review date', function () {
    Page::factory()->create(['type' => PageType::Content, 'title' => 'About Us', 'slug' => Page::ABOUT_SLUG, 'last_reviewed_on' => '2026-01-01', 'summary' => null, 'body' => 'We build extensions.']);

    $response = $this->get('/about-us')->assertOk();

    $response->assertInertia(fn (AssertableInertia $page) => $page
        ->where('page.isLegal', false)
        ->where('page.lastReviewed', null)
        ->where('seo.description', 'We build extensions.'));
    expect((string) $response->getContent())->toContain('"@type":"AboutPage"');
});

test('a page with no text yet still renders (the launch check blocks it)', function () {
    legalPage(['body' => null, 'summary' => null]);

    $this->get('/privacy-notice')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('page.bodyHtml', null)
        ->where('seo.description', null));
});

test('SEO fields override the defaults', function () {
    legalPage()->seoMeta()->create([
        'meta_title' => 'Privacy at Solta', 'meta_description' => 'Custom description.',
        'og_title' => 'Share title', 'og_description' => 'Share description.', 'noindex' => true,
    ]);

    $this->get('/privacy-notice')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('seo.title', 'Privacy at Solta')
        ->where('seo.description', 'Custom description.')
        ->where('seo.ogTitle', 'Share title')
        ->where('seo.ogDescription', 'Share description.')
        ->where('seo.noindex', true));
});

test('the structured data describes the page and its breadcrumbs', function () {
    legalPage();

    $html = (string) $this->get('/privacy-notice')->getContent();
    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $match);
    $graph = collect(json_decode($match[1] ?? '{}', true)['@graph'] ?? []);

    expect($graph->firstWhere('@type', 'WebPage'))->toMatchArray([
        'url' => 'https://soltabuilders.co.uk/privacy-notice',
        'name' => 'Privacy Notice',
        'lastReviewed' => '2026-11-20',
        'inLanguage' => 'en-GB',
    ])->and($graph->firstWhere('@type', 'BreadcrumbList'))->not->toBeNull()
        ->and($graph->firstWhere('@type', 'GeneralContractor'))->not->toBeNull();
});
