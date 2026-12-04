<?php

namespace App\Console\Commands;

use App\Support\Database\DatabaseBackup;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

#[Signature('solta:db-backup {--reason=manual : Recorded in the file name}')]
#[Description('Dump the local MySQL database to storage/backups (gzipped; the newest 10 are kept)')]
class DbBackupCommand extends Command
{
    public function handle(DatabaseBackup $backup): int
    {
        try {
            $path = $backup->run((string) $this->option('reason'));
        } catch (RuntimeException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info('Backed up to '.str_replace(base_path().'/', '', $path).' ('.round((int) filesize($path) / 1024).' KB).');

        return self::SUCCESS;
    }
}
