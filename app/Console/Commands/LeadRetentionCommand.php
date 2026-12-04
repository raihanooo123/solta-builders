<?php

namespace App\Console\Commands;

use App\Support\Admin\LeadRetention;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('solta:lead-retention')]
#[Description('Delete old spam leads and anonymise old lost and won leads (runs daily)')]
class LeadRetentionCommand extends Command
{
    public function handle(LeadRetention $retention): int
    {
        $result = $retention->run();
        $this->components->info("Deleted {$result['deleted']} spam leads; anonymised {$result['anonymised']} leads.");

        return self::SUCCESS;
    }
}
