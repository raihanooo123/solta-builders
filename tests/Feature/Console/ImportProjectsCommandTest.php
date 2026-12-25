<?php

use App\Enums\ProjectType;
use App\Models\Project;
use App\Models\ProjectTimelineStep;
use Database\Seeders\AreaSeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\PendingCommand;

beforeEach(function () {
    Storage::fake('public');
    Queue::fake(); // image sizes are made by the queue; not needed here
    $this->seed([ServiceSeeder::class, AreaSeeder::class]);
    $this->importRoot = sys_get_temp_dir().'/solta-import-test-'.uniqid();
    File::ensureDirectoryExists($this->importRoot);
});

afterEach(function () {
    File::deleteDirectory($this->importRoot);
});

/**
 * A JPEG carrying a metadata segment, as phone photos do.
 */
function photoWithMetadata(): string
{
    $image = imagecreatetruecolor(400, 300);
    ob_start();
    imagejpeg($image);
    $jpeg = (string) ob_get_clean();
    $comment = 'GPS 51.8787 -0.4200';

    return "\xFF\xD8\xFF\xFE".pack('n', strlen($comment) + 2).$comment.substr($jpeg, 2);
}

/**
 * @param  array<string, mixed>  $overrides
 * @param  list<string>  $files
 */
function projectFolder(string $name, array $overrides = [], array $files = ['cover.jpg', 'kitchen.jpg', 'before.jpg', 'after.jpg', 'slab.jpg', 'poster.jpg']): string
{
    $folder = test()->importRoot.'/'.$name;
    File::ensureDirectoryExists($folder);

    foreach ($files as $file) {
        File::put("{$folder}/{$file}", photoWithMetadata());
    }

    File::put("{$folder}/project.json", json_encode(array_merge([
        'title' => 'Rear extension in Luton',
        'type' => 'completed',
        'customer_permission' => true,
        'service' => 'house-extensions',
        'area' => 'luton',
        'location_label' => 'Luton, Bedfordshire',
        'completed_on' => '2025-06-01',
        'budget_band' => '50k_100k',
        'duration_weeks' => 12,
        'summary' => 'A single-storey rear extension for a larger kitchen.',
        'timeline' => [['when' => 'Week 1', 'title' => 'Foundations', 'photo' => 'slab.jpg', 'photo_alt' => 'The new slab poured']],
        'cover' => ['file' => 'cover.jpg', 'alt' => 'The finished extension from the garden'],
        'gallery' => [['file' => 'kitchen.jpg', 'alt' => 'The new kitchen', 'caption' => 'Roof lights over the island']],
        'before_after' => [['before' => 'before.jpg', 'before_alt' => 'The old lean-to', 'after' => 'after.jpg', 'after_alt' => 'The extension in its place']],
        'video' => ['url' => 'https://youtu.be/dQw4w9WgXcQ', 'poster' => 'poster.jpg', 'title' => 'A walk round the extension'],
    ], $overrides)));

    return $folder;
}

function runImport(string ...$options): PendingCommand
{
    return test()->artisan('solta:import-projects', ['--path' => test()->importRoot, ...array_fill_keys($options, true)]);
}

test('a project folder becomes an unpublished real project with its photos, before/after pair, timeline and video', function () {
    projectFolder('rear-extension-luton');

    runImport()->assertSuccessful();

    $project = Project::query()->withoutGlobalScopes()->where('slug', 'rear-extension-luton')->firstOrFail();

    expect($project->type)->toBe(ProjectType::Completed)
        ->and($project->is_demo)->toBeFalse()
        ->and($project->is_published)->toBeFalse()
        ->and($project->service?->slug)->toBe('house-extensions')
        ->and($project->area?->slug)->toBe('luton')
        ->and($project->video_url)->toBe('https://youtu.be/dQw4w9WgXcQ')
        ->and($project->hasVideo())->toBeTrue()
        ->and($project->getFirstMedia('cover')?->custom_properties)->toMatchArray(['alt' => 'The finished extension from the garden', 'source' => 'Own photo', 'is_own_work' => true])
        ->and($project->getFirstMedia('gallery')?->getCustomProperty('caption'))->toBe('Roof lights over the island');

    $comparison = $project->comparisons()->sole();
    expect($comparison->getFirstMedia('before')?->getCustomProperty('alt'))->toBe('The old lean-to')
        ->and($comparison->getFirstMedia('after')?->getCustomProperty('alt'))->toBe('The extension in its place');

    $step = $project->timelineSteps()->sole();
    expect($step->title)->toBe('Foundations')
        ->and($step->getFirstMedia(ProjectTimelineStep::PHOTO))->not->toBeNull();
});

test('photos are stored without their metadata, so nobody can read where they were taken', function () {
    projectFolder('rear-extension-luton');

    runImport()->assertSuccessful();

    $cover = Project::query()->withoutGlobalScopes()->sole()->getFirstMedia('cover');

    expect(file_get_contents((string) $cover?->getPath()))->not->toContain('GPS 51.8787');
});

test('importing again updates the project and replaces its images instead of adding more', function () {
    $folder = projectFolder('rear-extension-luton');
    runImport()->assertSuccessful();

    File::put("{$folder}/project.json", str_replace('A single-storey rear extension', 'A rear extension', File::get("{$folder}/project.json")));
    runImport()->assertSuccessful();

    $project = Project::query()->withoutGlobalScopes()->sole();

    expect($project->summary)->toStartWith('A rear extension')
        ->and($project->getMedia('gallery'))->toHaveCount(1)
        ->and($project->comparisons()->count())->toBe(1)
        ->and($project->timelineSteps()->count())->toBe(1);
});

test('a folder with a problem stops the whole import and says what to fix', function (array $overrides, string $error) {
    projectFolder('a-good-one', ['title' => 'A good one']);
    projectFolder('the-bad-one', $overrides, ['cover.jpg', 'kitchen.jpg', 'before.jpg', 'after.jpg', 'slab.jpg', 'poster.jpg', 'photo.heic']);

    runImport()->expectsOutputToContain($error)->assertFailed();

    expect(Project::query()->withoutGlobalScopes()->count())->toBe(0);
})->with([
    'no customer permission' => [['customer_permission' => false], 'customer agreed'],
    'not real work' => [['type' => 'example'], 'The type must be'],
    'a missing photo' => [['cover' => ['file' => 'missing.jpg', 'alt' => 'x']], '"missing.jpg" is not a file in the project folder'],
    'a file outside the folder' => [['cover' => ['file' => '../a-good-one/cover.jpg', 'alt' => 'x']], 'is not a file in the project folder'],
    'a HEIC photo' => [['gallery' => [['file' => 'photo.heic', 'alt' => 'x']]], 'export HEIC photos as JPEG first'],
    'a photo without alt text' => [['gallery' => [['file' => 'kitchen.jpg']]], 'gallery.0.alt'],
    'a link that is not YouTube or Vimeo' => [['video' => ['url' => 'https://example.com/v.mp4', 'poster' => 'poster.jpg', 'title' => 'x']], 'must be a YouTube or Vimeo video'],
    'an unknown service' => [['service' => 'roofing'], 'service is invalid'],
]);

test('a project without a video is imported', function () {
    projectFolder('rear-extension-luton', ['video' => null]);

    runImport()->assertSuccessful();

    expect(Project::query()->withoutGlobalScopes()->sole()->hasVideo())->toBeFalse();
});

test('a dry run checks the folders without changing anything', function () {
    projectFolder('rear-extension-luton');

    runImport('--dry-run')->expectsOutputToContain('would create')->assertSuccessful();

    expect(Project::query()->withoutGlobalScopes()->count())->toBe(0);
});

test('a demo project is never overwritten by an import', function () {
    Project::factory()->create(['slug' => 'rear-extension-luton', 'is_demo' => true]);
    projectFolder('rear-extension-luton');

    runImport()->expectsOutputToContain('is a demo project')->assertFailed();
});
