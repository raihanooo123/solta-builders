<?php

namespace App\Filament\Resources\Testimonials\Actions;

use App\Enums\ReviewRejectionReason;
use App\Enums\ReviewStatus;
use App\Models\Testimonial;
use App\Models\User;
use App\Support\Reviews\ReviewModeration;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Text;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Publish and "Do not publish" actions for reviews (table rows and the edit
 * page). Rejecting asks for an objective reason; criticism or a low rating
 * is never one (DMCC Act 2024).
 */
final class ModerationActions
{
    public static function approve(): Action
    {
        return Action::make('approve')
            ->label('Publish')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(fn (Testimonial $record): bool => $record->status === ReviewStatus::Pending)
            ->modalHeading('Publish this review')
            ->modalDescription('It will appear on the website exactly as the customer wrote it.')
            ->schema(fn (Testimonial $record): array => self::photosAwaiting($record) === [] ? [] : [
                CheckboxList::make('photos')
                    ->label('Photos to publish')
                    ->helperText('The customer agreed to their photos being shown. Untick any that show people, house numbers or anything private; unticked photos are deleted.')
                    ->options(self::photosAwaiting($record))
                    ->default(array_keys(self::photosAwaiting($record)))
                    ->allowHtml()
                    ->columns(2),
            ])
            ->action(function (Testimonial $record, array $data): void {
                ReviewModeration::approve($record, self::user(), array_values(array_map('intval', $data['photos'] ?? [])));
                Notification::make()->success()->title('Review published')->send();
            });
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label(fn (Testimonial $record): string => $record->status === ReviewStatus::Published ? 'Withdraw' : 'Do not publish')
            ->icon('heroicon-o-no-symbol')
            ->color('danger')
            ->visible(fn (Testimonial $record): bool => $record->status !== ReviewStatus::Rejected)
            ->modalHeading('Do not publish this review')
            ->schema([
                Text::make('Reviews may only be held back for one of these reasons. A low rating or criticism is never a reason: publishing negative reviews is a legal requirement (DMCC Act 2024). You can reply publicly instead.'),
                Select::make('reason')
                    ->label('Reason')
                    ->options(ReviewRejectionReason::class)
                    ->required(),
            ])
            ->action(function (Testimonial $record, array $data): void {
                $reason = $data['reason'] instanceof ReviewRejectionReason ? $data['reason'] : ReviewRejectionReason::from((string) $data['reason']);
                ReviewModeration::reject($record, self::user(), $reason);
                Notification::make()->success()->title('Review not published')->send();
            });
    }

    /**
     * Submitted photos as checkbox options, each with a short-lived private preview.
     *
     * @return array<int, string>
     */
    public static function photosAwaiting(Testimonial $record): array
    {
        if ($record->photo_consent_at === null) {
            return [];
        }

        return $record->getMedia(Testimonial::SUBMITTED_PHOTOS)
            ->mapWithKeys(fn (Media $media, int $index): array => [$media->id => sprintf(
                '<img src="%s" alt="Photo %d" class="h-28 w-40 rounded object-cover">',
                e(URL::temporarySignedRoute('admin.review-photos.show', now()->addMinutes(30), ['media' => $media->id])),
                $index + 1,
            )])
            ->all();
    }

    private static function user(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }
}
