<?php

use App\Support\Markdown;

test('Markdown becomes HTML, with "#" headings demoted to H2', function () {
    expect(Markdown::toHtml("# Planning\n\nSome **bold** text.\n\n## Detail\n\n- One\n- Two"))
        ->toContain('<h2>Planning</h2>')
        ->toContain('<strong>bold</strong>')
        ->toContain('<h2>Detail</h2>')
        ->toContain('<li>One</li>')
        ->not->toContain('<h1');
});

test('raw HTML and unsafe links are never rendered', function (string $markdown, string $forbidden) {
    expect((string) Markdown::toHtml($markdown))->not->toContain($forbidden);
})->with([
    'script tag' => ['Hello <script>alert(1)</script>', '<script'],
    'event handler' => ['<img src=x onerror="alert(1)">', 'onerror'],
    'iframe' => ['<iframe src="https://evil.example"></iframe>', '<iframe'],
    'javascript link' => ['[click](javascript:alert(1))', 'javascript:'],
    'data link' => ['[click](data:text/html;base64,PHNjcmlwdD4=)', 'data:text/html'],
    'vbscript link' => ['[click](vbscript:msgbox)', 'vbscript:'],
]);

test('safe links are kept', function () {
    expect(Markdown::toHtml('[Quote](/quote) and [site](https://example.com)'))
        ->toContain('<a href="/quote">Quote</a>')
        ->toContain('<a href="https://example.com">site</a>');
});

test('empty input gives no HTML', function () {
    expect(Markdown::toHtml(null))->toBeNull()->and(Markdown::toHtml("  \n "))->toBeNull();
});
