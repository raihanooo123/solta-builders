<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** The latest five leads (owners only). */
class LatestLeads extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isOwner();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Latest leads')
            ->query(Lead::query()->latest()->limit(5))
            ->paginated(false)
            ->recordUrl(fn (Lead $record): string => LeadResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('reference'),
                TextColumn::make('created_at')->label('Received')->since(),
                TextColumn::make('service.name')->label('Service')->placeholder('—'),
                TextColumn::make('postcode'),
                TextColumn::make('status')->badge(),
            ]);
    }
}
