<?php

use App\Models\CoverageRule;

test('postcode values are stored upper case without spaces', function () {
    $rule = CoverageRule::factory()->create(['value' => ' lu 1 ']);

    expect($rule->value)->toBe('LU1');
});
