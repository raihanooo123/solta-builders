<?php

namespace App\Support\Database;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Local MySQL backups (gzipped mysqldump) in storage/backups, keeping the
 * newest ten. Run by `composer db:backup`, and automatically before any
 * migrate, seed, wipe or reset command on a local MySQL database; if the
 * backup fails, that command does not run.
 */
final class DatabaseBackup
{
    public const int KEEP = 10;

    /** Commands that can change or destroy data. */
    public const array GUARDED_COMMANDS = [
        'migrate', 'migrate:fresh', 'migrate:refresh', 'migrate:reset', 'migrate:rollback',
        'db:seed', 'db:wipe',
    ];

    /** Where mysqldump is looked for when MYSQLDUMP_PATH is not set (MAMP's MySQL 8 first). */
    private const array MYSQLDUMP_CANDIDATES = [
        '/Applications/MAMP/Library/bin/mysql80/bin/mysqldump',
        'mysqldump',
    ];

    public function directory(): string
    {
        return (string) config('solta.db_backup_path', storage_path('backups'));
    }

    /**
     * Whether a command needs a backup first: a guarded command, locally,
     * against MySQL/MariaDB (never in tests, which use in-memory SQLite).
     */
    public function shouldBackUpBefore(?string $command): bool
    {
        if (! in_array($command, self::GUARDED_COMMANDS, true) || ! app()->environment('local') || app()->runningUnitTests()) {
            return false;
        }

        $driver = (string) config('database.connections.'.config('database.default').'.driver');

        return in_array($driver, ['mysql', 'mariadb'], true);
    }

    /**
     * Dump the default connection's database. Returns the file path.
     *
     * @throws RuntimeException when the dump fails
     */
    public function run(string $reason = 'manual', ?string $connectionName = null): string
    {
        $connection = (array) config('database.connections.'.($connectionName ?? config('database.default')));

        if (! in_array($connection['driver'] ?? null, ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('Backups are for the local MySQL database; the current connection is '.($connection['driver'] ?? 'unknown').'.');
        }

        $database = (string) $connection['database'];
        $result = Process::timeout(600)
            ->env(['MYSQL_PWD' => (string) ($connection['password'] ?? '')]) // never on the command line
            ->run([
                $this->mysqldump(),
                '--single-transaction', '--routines', '--triggers', '--no-tablespaces',
                '--host='.($connection['host'] ?? '127.0.0.1'),
                '--port='.($connection['port'] ?? '3306'),
                '--user='.($connection['username'] ?? 'root'),
                $database,
            ]);

        if (! $result->successful() || trim($result->output()) === '') {
            throw new RuntimeException('Database backup failed: '.trim($result->errorOutput() ?: 'mysqldump returned nothing'));
        }

        File::ensureDirectoryExists($this->directory());
        $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower($reason)) ?: 'manual';
        $path = $this->directory().'/'.$database.'-'.now()->format('Ymd-His').'-'.trim($slug, '-').'.sql.gz';
        File::put($path, (string) gzencode($result->output(), 6));

        $this->prune();

        return $path;
    }

    /**
     * Keep the newest backups only.
     */
    public function prune(): void
    {
        $files = collect(File::glob($this->directory().'/*.sql.gz'))
            ->sortByDesc(fn (string $file): int => (int) filemtime($file))
            ->values();

        $files->slice(self::KEEP)->each(fn (string $file) => File::delete($file));
    }

    private function mysqldump(): string
    {
        $configured = (string) config('solta.mysqldump_path');

        if ($configured !== '') {
            return $configured;
        }

        foreach (self::MYSQLDUMP_CANDIDATES as $candidate) {
            if (str_contains($candidate, '/') ? is_executable($candidate) : true) {
                return $candidate;
            }
        }

        return 'mysqldump';
    }
}
