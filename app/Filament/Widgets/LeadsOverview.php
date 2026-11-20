<?php

namespace App\Filament\Widgets;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** New-lead counts (owners only). */
class LeadsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isOwner();
    }

    protected function getStats(): array
    {
        return [
            Stat::make('New leads waiting', Lead::query()->where('status', LeadStatus::New)->count()),
            Stat::make('Received this week', Lead::query()->where('created_at', '>=', now()->startOfWeek())->count()),
            Stat::make('Quoted, awaiting decision', Lead::query()->where('status', LeadStatus::Quoted)->count()),
        ];
    }
}
