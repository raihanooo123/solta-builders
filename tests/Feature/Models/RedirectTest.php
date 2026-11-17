<?php

use App\Models\Redirect;

test('the source path is normalised before saving', function (string $input, string $expected) {
    $redirect = Redirect::factory()->create(['from_path' => $input]);

    expect($redirect->from_path)->toBe($expected);
})->with([
    'trailing slash and capitals' => ['/Services/Lofts/', '/services/lofts'],
    'missing leading slash' => ['old-page', '/old-page'],
    'query string' => ['/old?page=2', '/old'],
    'full URL' => ['https://soltabuilders.co.uk/About-Us', '/about-us'],
]);
