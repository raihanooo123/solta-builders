<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Enums\LeadStatus;
use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use App\Support\Admin\ActivityLog;
use App\Support\Admin\LeadCsv;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListLeads extends ListRecords
{
    protected static string $resource = LeadResource::class;

    /**
     * One tab per pipeline status, with counts.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $tabs = ['all' => Tab::make('All')];

        foreach (LeadStatus::cases() as $status) {
            $tabs[$status->value] = Tab::make($status->getLabel())
                ->badge(fn (): int => Lead::query()->where('status', $status)->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', $status));
        }

        return $tabs;
    }

    public function getDefaultActiveTab(): string
    {
        return LeadStatus::New->value;
    }

    protected function getHeaderActions(): array
    {
        return [
            // Personal data: owners only, and every export is logged.
            Action::make('export')
                ->label(__('admin.leads.export'))
                ->icon('heroicon-o-arrow-down-tray')
                ->visible(fn (): bool => auth()->user()?->can('export', Lead::class) === true)
                ->action(function (): StreamedResponse {
                    abort_unless(auth()->user()?->can('export', Lead::class) === true, 403);
                    $leads = $this->getFilteredTableQuery()?->with('service')->get() ?? collect();

                    ActivityLog::record('exported leads', properties: ['count' => $leads->count(), 'tab' => $this->activeTab]);

                    return response()->streamDownload(
                        fn () => print (LeadCsv::make($leads)),
                        'leads-'.now()->format('Y-m-d-His').'.csv',
                        ['Content-Type' => 'text/csv; charset=UTF-8'],
                    );
                }),
        ];
    }
}
