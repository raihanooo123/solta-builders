<?php

namespace App\Support\Admin;

use App\Enums\UserRole;
use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use App\Models\User;
use App\Support\Postcodes\Postcode;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;

/**
 * In-admin notification (the bell) to every owner when a quote request
 * arrives, alongside the email. It holds only the reference, service and
 * postcode district, never personal details, so nothing personal outlives
 * the lead's retention period in the notifications table.
 */
final class NewLeadAlert
{
    public static function send(Lead $lead): void
    {
        $panel = Filament::getPanel('admin');
        $owners = User::query()->where('role', UserRole::Owner)->get()
            ->filter(fn (User $user): bool => $user->canAccessPanel($panel));

        if ($owners->isEmpty()) {
            return;
        }

        $district = Postcode::parse($lead->postcode)->district ?? null;
        $details = array_filter([$lead->service?->name, $district]);

        Notification::make()
            ->title(__('admin.leads.alert_title', ['reference' => $lead->reference]))
            ->body($details === [] ? null : implode(' · ', $details))
            ->icon('heroicon-o-inbox-arrow-down')
            ->actions([
                Action::make('view')
                    ->label(__('admin.leads.alert_view'))
                    ->url(LeadResource::getUrl('view', ['record' => $lead], panel: 'admin')),
            ])
            ->sendToDatabase($owners);
    }
}
