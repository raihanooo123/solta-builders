<?php

use App\Support\Database\DatabaseBackup;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

beforeEach(function () {
    $this->dir = sys_get_temp_dir().'/solta-backups-'.uniqid();
    config([
        'solta.db_backup_path' => $this->dir,
        'solta.mysqldump_path' => '/usr/bin/mysqldump',
        'database.connections.mysql' => [
            'driver' => 'mysql', 'host' => '127.0.0.1', 'port' => '8889',
            'database' => 'solta_builders', 'username' => 'root', 'password' => 'secret-pass',
        ],
    ]);
});

afterEach(fn () => File::deleteDirectory($this->dir));

test('a backup is a gzipped mysqldump, with the password passed privately', function () {
    Process::fake(['*' => Process::result(output: "-- MySQL dump\nCREATE TABLE `services` ...;\n")]);

    $path = app(DatabaseBackup::class)->run('before migrate', 'mysql');

    expect($path)->toStartWith($this->dir.'/solta_builders-')->toEndWith('-before-migrate.sql.gz')
        ->and(gzdecode((string) file_get_contents($path)))->toContain('CREATE TABLE `services`');

    Process::assertRan(function (PendingProcess $process): bool {
        $command = implode(' ', (array) $process->command);

        return str_starts_with($command, '/usr/bin/mysqldump --single-transaction')
            && str_contains($command, '--port=8889') && str_ends_with($command, 'solta_builders')
            && ! str_contains($command, 'secret-pass')
            && ($process->environment['MYSQL_PWD'] ?? null) === 'secret-pass';
    });
});

test('only the newest ten backups are kept', function () {
    Process::fake(['*' => Process::result(output: '-- dump')]);
    File::ensureDirectoryExists($this->dir);

    foreach (range(1, 12) as $n) {
        $file = $this->dir."/solta_builders-old-{$n}.sql.gz";
        file_put_contents($file, 'x');
        touch($file, now()->subDays(20 - $n)->timestamp);
    }

    app(DatabaseBackup::class)->run('manual', 'mysql');

    $kept = collect(File::glob($this->dir.'/*.sql.gz'))->map(fn (string $f): string => basename($f));
    expect($kept)->toHaveCount(10)
        ->and($kept)->not->toContain('solta_builders-old-1.sql.gz', 'solta_builders-old-2.sql.gz', 'solta_builders-old-3.sql.gz')
        ->and($kept)->toContain('solta_builders-old-12.sql.gz');
});

test('a failed dump is an error and writes nothing', function () {
    Process::fake(['*' => Process::result(output: '', errorOutput: 'Access denied', exitCode: 2)]);

    expect(fn () => app(DatabaseBackup::class)->run('manual', 'mysql'))->toThrow(RuntimeException::class, 'Database backup failed: Access denied')
        ->and(File::glob($this->dir.'/*.sql.gz'))->toBe([]);
});

test('only MySQL is backed up; the command reports failures', function () {
    expect(fn () => app(DatabaseBackup::class)->run())->toThrow(RuntimeException::class, 'current connection is sqlite');

    $this->artisan('solta:db-backup')->expectsOutputToContain('current connection is sqlite')->assertFailed();
});

test('automatic backups are only for migrate, seed, wipe and reset, and never in tests', function () {
    $backup = app(DatabaseBackup::class);

    expect($backup->shouldBackUpBefore('cache:clear'))->toBeFalse()
        ->and($backup->shouldBackUpBefore('list'))->toBeFalse()
        // Tests run on in-memory SQLite: RefreshDatabase's migrate:fresh never backs up.
        ->and($backup->shouldBackUpBefore('migrate:fresh'))->toBeFalse()
        ->and(DatabaseBackup::GUARDED_COMMANDS)->toContain('migrate', 'migrate:fresh', 'migrate:refresh', 'migrate:reset', 'migrate:rollback', 'db:seed', 'db:wipe');
});
