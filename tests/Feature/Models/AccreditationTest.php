<?php

use App\Models\Accreditation;

test('only published, unexpired accreditations are visible on the site', function () {
    $this->freezeTime();
    $noExpiry = Accreditation::factory()->create(['expires_at' => null]);
    $expiresToday = Accreditation::factory()->create(['expires_at' => today()]);
    Accreditation::factory()->expired()->create();
    Accreditation::factory()->create(['is_published' => false]);

    expect(Accreditation::query()->visibleOnSite()->pluck('id')->sort()->values()->all())
        ->toBe([$noExpiry->id, $expiresToday->id]);
});
