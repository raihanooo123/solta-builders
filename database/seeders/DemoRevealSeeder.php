<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\ProjectReveal;
use Illuminate\Database\Seeder;

/**
 * Demo X-ray Reveal on the demo knock-through project: two drawn
 * illustrations (marked "Demo illustration · not a photo"), never photos.
 * Local only: flagged `is_demo`, hidden unless SHOW_DEMO_DATA=true, and this
 * seeder refuses to run in production. It goes through the same gates as
 * the editor (confirm alignment, pins, preview, publish).
 */
class DemoRevealSeeder extends Seeder
{
    public const string PROJECT_SLUG = 'demo-knock-through-to-create-an-open-plan-ground-floor';

    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        ProjectReveal::query()->withoutGlobalScopes()->where('is_demo', true)->get()->each->delete();

        $project = Project::query()->withoutGlobalScopes()->where('is_demo', true)->where('slug', self::PROJECT_SLUG)->first();

        if ($project === null) {
            return;
        }

        // Generate the image sizes now, so the demo works without a queue worker.
        config(['media-library.queue_conversions_by_default' => false]);

        $reveal = ProjectReveal::query()->create(['project_id' => $project->id, 'is_demo' => true]);

        foreach ([
            'finished' => 'Demo illustration: finished open-plan room with a wide opening into the dining area',
            'behind' => 'Demo illustration: the same view before finishing, showing the steel beam, ceiling insulation and cable and pipe routes',
        ] as $collection => $alt) {
            $reveal->addMedia(database_path("seeders/demo/x-ray-{$collection}.jpg"))
                ->preservingOriginal()
                ->withCustomProperties(['alt' => $alt, 'source' => 'Demo illustration (local review only)', 'is_own_work' => false])
                ->toMediaCollection($collection);
        }

        $reveal->refresh();
        $reveal->saveFrames(['x' => 0, 'y' => 0, 'scale' => 1, 'rotate' => 0], ['x' => 0, 'y' => 0, 'scale' => 1, 'rotate' => 0]);
        $reveal->confirmAlignment();
        $reveal->savePins([
            ['text' => 'Steel beam on padstones', 'x' => 50, 'y' => 30.5],
            ['text' => 'Ceiling insulation', 'x' => 40, 'y' => 9],
            ['text' => 'Cable and pipe routes', 'x' => 9, 'y' => 50],
        ]);
        $reveal->recordPreview((string) $reveal->contentFingerprint());
        $reveal->publish();
    }
}
