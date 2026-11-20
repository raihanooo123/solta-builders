<?php

namespace App\Filament\Widgets;

use App\Support\Launch\LaunchCheck;
use App\Support\Launch\LaunchIssue;
use Filament\Widgets\Widget;

/**
 * The launch check on the dashboard (php artisan solta:launch-check).
 */
class LaunchCheckWidget extends Widget
{
    protected string $view = 'filament.widgets.launch-check';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 3;

    /**
     * @return array{blockers: list<LaunchIssue>, warnings: list<LaunchIssue>}
     */
    public function getIssues(): array
    {
        $issues = app(LaunchCheck::class)->run();

        return [
            'blockers' => array_values(array_filter($issues, fn (LaunchIssue $issue): bool => $issue->blocking)),
            'warnings' => array_values(array_filter($issues, fn (LaunchIssue $issue): bool => ! $issue->blocking)),
        ];
    }
}
