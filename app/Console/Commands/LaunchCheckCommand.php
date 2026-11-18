<?php

namespace App\Console\Commands;

use App\Support\Launch\LaunchCheck;
use App\Support\Launch\LaunchIssue;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('solta:launch-check {--json : Output machine-readable JSON}')]
#[Description('List launch blockers; exits non-zero if any exist (run during deployment)')]
class LaunchCheckCommand extends Command
{
    public function handle(LaunchCheck $check): int
    {
        $issues = $check->run();
        $blockers = array_values(array_filter($issues, fn (LaunchIssue $issue): bool => $issue->blocking));
        $warnings = array_values(array_filter($issues, fn (LaunchIssue $issue): bool => ! $issue->blocking));

        if ($this->option('json')) {
            $this->line((string) json_encode([
                'ready' => $blockers === [],
                'blockers' => array_map(fn (LaunchIssue $issue): array => ['check' => $issue->check, 'message' => $issue->message], $blockers),
                'warnings' => array_map(fn (LaunchIssue $issue): array => ['check' => $issue->check, 'message' => $issue->message], $warnings),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            return $blockers === [] ? self::SUCCESS : self::FAILURE;
        }

        foreach ($this->grouped($blockers) as $group => $messages) {
            $this->newLine();
            $this->components->twoColumnDetail('<fg=red;options=bold>'.$group.'</>', '<fg=red>'.count($messages).' blocking</>');
            foreach ($messages as $message) {
                $this->line('  <fg=red>✗</> '.$message);
            }
        }

        foreach ($this->grouped($warnings) as $group => $messages) {
            $this->newLine();
            $this->components->twoColumnDetail('<fg=yellow;options=bold>'.$group.'</>', '<fg=yellow>'.count($messages).' warning</>');
            foreach ($messages as $message) {
                $this->line('  <fg=yellow>!</> '.$message);
            }
        }

        $this->newLine();

        if ($blockers === []) {
            $this->components->info('Ready to launch'.($warnings === [] ? '.' : ', with '.count($warnings).' warning(s).'));

            return self::SUCCESS;
        }

        $this->components->error(count($blockers).' launch blocker(s). Fix these before going live.');

        return self::FAILURE;
    }

    /**
     * @param  list<LaunchIssue>  $issues
     * @return array<string, list<string>>
     */
    private function grouped(array $issues): array
    {
        $groups = [];

        foreach ($issues as $issue) {
            $groups[$issue->check][] = $issue->message;
        }

        return $groups;
    }
}
