<?php

namespace App\Console\Commands;

use App\Support\Portfolio\ProjectImport;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

#[Signature('solta:import-projects {--path= : Folder holding one folder per project (default: storage/app/import/projects)} {--only=* : Import only these project folders} {--dry-run : Check every folder without changing anything}')]
#[Description('Import real projects (details, photos, before/after pairs and video) from folders; importing again updates them')]
class ImportProjectsCommand extends Command
{
    public function handle(): int
    {
        $root = (string) ($this->option('path') ?: storage_path('app/import/projects'));

        if (! File::isDirectory($root)) {
            $this->components->error("No folder at {$root}. Put one folder per project there, each with a ".ProjectImport::FILE.'.');

            return self::FAILURE;
        }

        /** @var list<string> $only */
        $only = array_values(array_filter((array) $this->option('only'), 'is_string'));
        $folders = collect(File::directories($root))
            ->reject(fn (string $folder): bool => str_starts_with(basename($folder), '_'))
            ->filter(fn (string $folder): bool => $only === [] || in_array(basename($folder), $only, true))
            ->sort()
            ->values();

        if ($folders->isEmpty()) {
            $this->components->warn('No project folders found.');

            return self::FAILURE;
        }

        $imports = [];
        $failed = false;

        foreach ($folders as $folder) {
            ['import' => $import, 'errors' => $errors] = ProjectImport::read($folder);

            if ($import === null) {
                $failed = true;
                $this->components->error(basename($folder));
                $this->components->bulletList($errors);

                continue;
            }

            $imports[] = $import;
        }

        if ($failed) {
            $this->components->error('Nothing was imported: fix the folders above and run the command again.');

            return self::FAILURE;
        }

        foreach ($imports as $import) {
            $label = "{$import->title()} ({$import->slug()})";

            if ($this->option('dry-run')) {
                $this->components->twoColumnDetail($label, $import->exists() ? 'would update' : 'would create');

                continue;
            }

            $existed = $import->exists();

            $this->components->task($label, fn () => $import->import());

            $this->line('  '.($existed ? 'Updated' : 'Created').'.');

            foreach ($import->warnings() as $warning) {
                $this->components->warn($warning);
            }
        }

        if (! $this->option('dry-run')) {
            $this->components->info('Done. Image sizes are made by the queue: keep a queue worker running (php artisan queue:work).');
        }

        return self::SUCCESS;
    }
}
