<?php

use App\Models\Service;

test('demo records are hidden when demo data is disabled', function () {
    config(['solta.show_demo_data' => false]);
    $real = Service::factory()->create();
    Service::factory()->demo()->create();

    expect(Service::query()->pluck('id')->all())->toBe([$real->id]);
});

test('demo records are included when demo data is enabled', function () {
    config(['solta.show_demo_data' => true]);
    Service::factory()->create();
    Service::factory()->demo()->create();

    expect(Service::query()->count())->toBe(2);
});
