<?php

namespace App\Support\Admin;

use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Models\Testimonial;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;

/**
 * In-admin notification (the bell) to everyone who can moderate reviews
 * (owners and editors) when a customer submits one. It holds only the
 * rating, never the text or the customer's details.
 */
final class NewReviewAlert
{
    public static function send(Testimonial $testimonial): void
    {
        $panel = Filament::getPanel('admin');
        $moderators = User::query()->get()
            ->filter(fn (User $user): bool => $user->canAccessPanel($panel) && $user->can('update', $testimonial));

        if ($moderators->isEmpty()) {
            return;
        }

        Notification::make()
            ->title(__('admin.reviews.alert_title', ['rating' => (int) $testimonial->rating]))
            ->body(__('admin.reviews.alert_body'))
            ->icon('heroicon-o-star')
            ->actions([
                Action::make('moderate')
                    ->label(__('admin.reviews.alert_view'))
                    ->url(TestimonialResource::getUrl('edit', ['record' => $testimonial], panel: 'admin')),
            ])
            ->sendToDatabase($moderators);
    }
}
