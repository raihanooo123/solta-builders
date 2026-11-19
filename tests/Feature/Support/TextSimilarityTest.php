<?php

use App\Support\TextSimilarity;

test('words are counted in the rendered text, not the Markdown syntax', function () {
    expect(TextSimilarity::wordCount("## Loft conversions\n\nWe **build** [dormers](https://example.com/very/long/url).\n\n- One\n- Two"))
        ->toBe(7)
        ->and(TextSimilarity::wordCount(null))->toBe(0);
});

test('identical text scores 1 and unrelated text scores close to 0', function () {
    $text = 'Many homes in the town are Victorian terraces with narrow side returns and long gardens.';

    expect(TextSimilarity::similarity($text, $text))->toBe(1.0)
        ->and(TextSimilarity::similarity($text, 'Planning rules for conservation areas are strict about roof extensions and materials.'))->toBeLessThan(0.05);
});

test('swapping only the place name does not hide a copied page', function () {
    $template = 'Homeowners in :name often extend into the loft. Most houses in :name are 1930s semis, and the council in :name usually allows rear dormers under permitted development.';
    $a = str_replace(':name', 'St Albans', $template);
    $b = str_replace(':name', 'Harpenden', $template);

    expect(TextSimilarity::similarity($a, $b))->toBeLessThan(0.6)
        ->and(TextSimilarity::similarity($a, $b, ['St Albans', 'Harpenden']))->toBe(1.0);
});

test('partly rewritten text scores in between', function () {
    $a = 'Most houses here are Victorian terraces with narrow side returns. We often build side-return extensions with roof glazing to bring light into the kitchen.';
    $b = 'Most houses here are Victorian terraces with narrow side returns. Planning officers expect brickwork to match the original, and rear dormers are common in the conservation area.';
    $score = TextSimilarity::similarity($a, $b);

    expect($score)->toBeGreaterThan(0.1)->toBeLessThan(0.6);
});
