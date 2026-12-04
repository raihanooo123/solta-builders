<?php

use App\Models\Service;
use Database\Seeders\ServicesContentSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    Storage::fake('public');
    $this->seed(ServicesContentSeeder::class);
    $this->service = Service::factory()->create(['name' => 'House Extensions', 'slug' => 'house-extensions']);
});

function addInspiration(Service $service, array $properties): void
{
    $service->addMedia(makeTestPng(1200, 900, [140, 140, 140], ['x' => 0, 'y' => 0, 'width' => 1200, 'height' => 900]))
        ->withCustomProperties(['source' => 'Photo by Jane on Unsplash', 'is_own_work' => false, ...$properties])
        ->toMediaCollection('inspiration');
}

function inspirationSection(): ?array
{
    $section = null;
    test()->get('/services/house-extensions')->assertOk()->assertInertia(function (AssertableInertia $page) use (&$section) {
        $section = collect($page->toArray()['props']['sections'])->firstWhere('type', 'inspiration');
    });

    return $section;
}

test('the strip is hidden when a service has no inspiration images', function () {
    expect(inspirationSection())->toBeNull();
});

test('it shows credited photos with a notice that they are not our work', function () {
    addInspiration($this->service, ['alt' => 'Glazed rear extension', 'caption' => 'Slim aluminium doors', 'credit' => 'Jane']);

    $section = inspirationSection();

    expect($section['heading'])->toBe('Ideas and inspiration for House Extensions')
        ->and($section['notice'])->toContain('not Solta Builders’ work')
        ->and($section['images'][0])->toMatchArray(['caption' => 'Slim aluminium doors', 'credit' => 'Jane'])
        ->and($section['images'][0]['image']['alt'])->toBe('Glazed rear extension');
});

test('a service can have its own heading', function () {
    $this->service->update(['inspiration_heading' => 'Ideas for your extension']);
    addInspiration($this->service, ['alt' => 'Glazed rear extension']);

    expect(inspirationSection()['heading'])->toBe('Ideas for your extension');
});

test('photos without a source, or worded as our work, are left out', function () {
    addInspiration($this->service, ['alt' => 'Our latest extension']);
    addInspiration($this->service, ['alt' => 'Kitchen', 'source' => '']);

    expect(inspirationSection())->toBeNull();
});
