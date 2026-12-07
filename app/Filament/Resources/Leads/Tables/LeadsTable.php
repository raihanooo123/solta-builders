<?php

namespace App\Filament\Resources\Leads\Tables;

use App\Enums\CoverageOutcome;
use App\Enums\CustomerType;
use App\Enums\LeadKind;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\Service;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LeadsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('reference')->searchable()->weight('bold'),
                TextColumn::make('kind')->label('Type')->badge(),
                TextColumn::make('created_at')->label('Received')->dateTime('j M Y, H:i')->sortable(),
                TextColumn::make('name')->searchable()->placeholder(__('admin.leads.anonymised')),
                TextColumn::make('service.name')->label('Service')->placeholder('—'),
                TextColumn::make('postcode')->searchable()->placeholder('—'),
                TextColumn::make('coverage_outcome')->label('Coverage')->badge(),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('assignee.name')->label('Assigned')->placeholder('—')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('kind')->label('Type')->options(LeadKind::class),
                SelectFilter::make('service_id')->label('Service')
                    ->options(fn (): array => Service::query()->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('customer_type')->options(CustomerType::class),
                SelectFilter::make('coverage_outcome')->label('Coverage')->options(CoverageOutcome::class),
                Filter::make('anonymised')->label('Anonymised only')
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('anonymised_at')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('setStatus')
                    ->label(__('admin.leads.set_status'))
                    ->icon('heroicon-o-arrow-path')
                    ->visible(fn (Lead $record): bool => $record->anonymised_at === null && auth()->user()?->can('update', $record) === true)
                    ->schema([
                        Select::make('status')->options(LeadStatus::class)->required()->native(false),
                    ])
                    ->fillForm(fn (Lead $record): array => ['status' => $record->status])
                    ->action(fn (Lead $record, array $data) => $record->update(['status' => $data['status']])),
                Action::make('markSpam')
                    ->label(__('admin.leads.mark_spam'))
                    ->icon('heroicon-o-no-symbol')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->visible(fn (Lead $record): bool => $record->status !== LeadStatus::Spam && $record->anonymised_at === null && auth()->user()?->can('update', $record) === true)
                    ->action(fn (Lead $record) => $record->update(['status' => LeadStatus::Spam])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
