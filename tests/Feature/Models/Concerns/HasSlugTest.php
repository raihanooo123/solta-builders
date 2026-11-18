<?php

use App\Models\Project;
use App\Models\Service;

test('a slug is generated from the source attribute', function () {
    $project = Project::factory()->create(['title' => 'Loft Conversion in Luton']);

    expect($project->slug)->toBe('loft-conversion-in-luton');
});

test('a numeric suffix is added when the slug is taken, including by hidden demo records', function () {
    config(['solta.show_demo_data' => false]);
    Service::factory()->demo()->create(['name' => 'Loft Conversions']);
    Service::factory()->create(['name' => 'Loft Conversions']);

    $third = Service::factory()->create(['name' => 'Loft Conversions']);

    expect($third->slug)->toBe('loft-conversions-3');
});

test('a slug provided explicitly is kept', function () {
    $service = Service::factory()->create(['name' => 'House Extensions', 'slug' => 'extensions']);

    expect($service->slug)->toBe('extensions');
});
