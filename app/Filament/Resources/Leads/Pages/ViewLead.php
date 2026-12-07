<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use App\Models\User;
use App\Support\Admin\ActivityLog;
use App\Support\Reviews\ReviewInvites;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;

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
        return [
            Action::make('sendReviewInvite')
                ->label(fn (Lead $record): string => $record->reviewInvites()->exists() ? 'Send a new review link' : 'Send review invite')
                ->icon('heroicon-o-star')
                ->color('success')
                ->visible(fn (Lead $record): bool => ReviewInvites::canInvite($record))
                ->requiresConfirmation()
                ->modalHeading('Invite this customer to review their project')
                ->modalDescription(fn (Lead $record): string => sprintf(
                    'An email with a personal review link goes to %s. Invite every customer whose job you complete, not only those you expect to be happy: asking only satisfied customers is banned under the DMCC Act 2024.%s',
                    $record->email,
                    $record->reviewInvites()->open()->exists() ? ' The link sent earlier stops working.' : '',
                ))
                ->modalSubmitActionLabel('Send invite')
                ->action(function (Lead $record, ReviewInvites $invites): void {
                    $user = Auth::user();
                    $invites->send($record, $user instanceof User ? $user : null);
                    Notification::make()->success()->title('Review invite sent')->send();
                }),
            Action::make('cancelReviewInvite')
                ->label('Cancel review link')
                ->icon('heroicon-o-x-circle')
                ->color('gray')
                ->visible(fn (Lead $record): bool => $record->reviewInvites()->open()->exists())
                ->requiresConfirmation()
                ->modalDescription('The link in the customer’s email will stop working.')
                ->action(function (Lead $record, ReviewInvites $invites): void {
                    $invites->cancelOpen($record);
                    Notification::make()->success()->title('Review link cancelled')->send();
                }),
            EditAction::make(),
        ];
    }
}
