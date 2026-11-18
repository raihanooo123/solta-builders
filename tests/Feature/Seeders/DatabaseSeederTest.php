<?php

use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

test('production seeding creates no demo content', function () {
    app()['env'] = 'production';

    $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])->assertSuccessful();

    expect(Service::query()->withoutGlobalScopes()->count())->toBeGreaterThan(0)
        ->and(Project::query()->withoutGlobalScopes()->count())->toBe(0)
        ->and(Testimonial::query()->withoutGlobalScopes()->count())->toBe(0);
});

test('every seeded project and testimonial is flagged as demo content', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Project::query()->withoutGlobalScopes()->where('is_demo', false)->count())->toBe(0)
        ->and(Testimonial::query()->withoutGlobalScopes()->where('is_demo', false)->count())->toBe(0);
});

test('seeding twice does not duplicate records', function () {
    $this->seed(DatabaseSeeder::class);
    $services = Service::query()->withoutGlobalScopes()->count();
    $projects = Project::query()->withoutGlobalScopes()->count();

    $this->seed(DatabaseSeeder::class);

    expect(Service::query()->withoutGlobalScopes()->count())->toBe($services)
        ->and(Project::query()->withoutGlobalScopes()->count())->toBe($projects);
});
