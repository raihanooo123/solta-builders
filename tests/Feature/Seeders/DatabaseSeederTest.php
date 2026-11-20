<?php

use App\Enums\ProjectType;
use App\Jobs\GenerateLogoVariants;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    // Logo light/dark versions are covered in BrandTest; skip the heavy job here.
    Queue::fake([GenerateLogoVariants::class]);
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

test('demo projects are never presented as completed work: only prior-team and example types', function () {
    $this->seed(DatabaseSeeder::class);

    $types = Project::query()->withoutGlobalScopes()->where('is_demo', true)->get()->map(fn (Project $project) => $project->type);

    expect($types)->not->toBeEmpty()
        ->and($types->contains(ProjectType::Completed))->toBeFalse()
        ->and($types->contains(ProjectType::PriorTeam))->toBeTrue()
        ->and($types->contains(ProjectType::Example))->toBeTrue()
        ->and(Project::query()->withoutGlobalScopes()->where('type', ProjectType::Example)->whereNotNull('location_label')->exists())->toBeFalse();
});
