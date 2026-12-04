<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use App\Support\Admin\ActivityLog;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewLead extends ViewRecord
{
    protected static string $resource = LeadResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        // Viewing personal data is recorded too.
        ActivityLog::record('viewed', $this->getRecord());
    }

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
}
