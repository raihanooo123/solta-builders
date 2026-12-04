<?php

namespace App\Filament\Resources\Leads\Schemas;

use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Only the pipeline fields are editable; what the customer sent is read-only.
 */
class LeadForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pipeline')
                ->columns(2)
                ->components([
                    Select::make('status')
                        ->options(LeadStatus::class)
                        ->required()
                        ->native(false),
                    Select::make('assigned_to')
                        ->label('Assigned to')
                        ->options(fn (): array => User::query()->where('role', UserRole::Owner)->orderBy('name')->pluck('name', 'id')->all())
                        ->placeholder('Unassigned'),
                    Textarea::make('internal_notes')
                        ->label('Internal notes')
                        ->helperText('Never shared with the customer. Removed when the lead is anonymised.')
                        ->rows(6)
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
