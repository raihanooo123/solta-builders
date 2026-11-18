<?php

use App\Models\InsurancePolicy;

test('only policies marked for display and not yet expired are visible on the site', function () {
    $this->freezeTime();
    $expiresToday = InsurancePolicy::factory()->create(['expires_at' => today()]);
    InsurancePolicy::factory()->expired()->create();
    InsurancePolicy::factory()->create(['show_on_site' => false]);

    expect(InsurancePolicy::query()->visibleOnSite()->pluck('id')->all())->toBe([$expiresToday->id]);
});
