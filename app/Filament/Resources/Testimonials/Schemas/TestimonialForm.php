<?php

namespace App\Filament\Resources\Testimonials\Schemas;

use App\Enums\ReviewStatus;
use App\Enums\TestimonialSource;
use App\Filament\Resources\Leads\LeadResource;
use App\Models\Testimonial;
use App\Models\User;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

/**
 * Reviews must be genuine (DMCC Act 2024): real customers, not edited to
 * change meaning, with where they were published. Reviews a customer sent
 * through an invite link are read-only: only links, featuring and the public
 * reply can change, and they are published or held back with the actions.
 */
class TestimonialForm
{
    public static function configure(Schema $schema): Schema
    {
        $submitted = fn (?Testimonial $record): bool => $record?->isCustomerSubmitted() ?? false;

        return $schema->components([
            Section::make('Sent by the customer')
                ->description('Submitted through the customer’s personal review link, so it is marked “Verified customer”. The text cannot be edited.')
                ->columns(3)->columnSpanFull()
                ->visible($submitted)
                ->components([
                    Placeholder::make('status_display')->label('Status')
                        ->content(fn (Testimonial $record): string => $record->status->getLabel()
                            .($record->rejection_reason ? ': '.$record->rejection_reason->getLabel() : '')),
                    Placeholder::make('lead_display')->label('Enquiry')
                        ->content(fn (Testimonial $record): HtmlString|string => self::leadLink($record)),
                    Placeholder::make('verified_display')->label('Received')
                        ->content(fn (Testimonial $record): string => $record->verified_at?->timezone('Europe/London')->format('j M Y, H:i') ?? '—'),
                    Placeholder::make('consent_display')->label('Consent to publish')
                        ->content(fn (Testimonial $record): string => $record->review_consent_at?->timezone('Europe/London')->format('j M Y, H:i') ?? '—'),
                    Placeholder::make('photo_consent_display')->label('Consent to show photos')
                        ->content(fn (Testimonial $record): string => $record->photo_consent_at?->timezone('Europe/London')->format('j M Y, H:i') ?? 'Not given (no photos kept)'),
                    Placeholder::make('awaiting_display')->label('Photos awaiting approval')
                        ->content(fn (Testimonial $record): string => (string) $record->getMedia(Testimonial::SUBMITTED_PHOTOS)->count()),
                ]),

            Section::make('Review')->columns(2)->columnSpanFull()->components([
                TextInput::make('author_name')->label('Customer name (as published)')->required()->maxLength(80)->disabled($submitted),
                TextInput::make('author_location')->label('Location')->maxLength(80)->disabled($submitted),
                Select::make('rating')->options([5 => '5 stars', 4 => '4 stars', 3 => '3 stars', 2 => '2 stars', 1 => '1 star'])->required()->disabled($submitted),
                DatePicker::make('reviewed_on')->label('Review date')->required()->disabled($submitted),
                Textarea::make('body')->label('Review text')->required()->rows(4)->columnSpanFull()->disabled($submitted)
                    ->helperText(fn (?Testimonial $record): string => $submitted($record)
                        ? 'Exactly as the customer wrote it.'
                        : 'Exactly as written. You may shorten it, but never change its meaning.'),
                Select::make('source')->options(TestimonialSource::class)->required()->live()->disabled($submitted),
                TextInput::make('source_url')->label('Link to the review')->url()->maxLength(500)->disabled($submitted)
                    ->required(fn (Get $get, ?Testimonial $record): bool => ! $submitted($record)
                        && ! in_array($get('source'), [TestimonialSource::Direct, TestimonialSource::Direct->value], true)),
                Select::make('service_id')->label('Service')->relationship('service', 'name'),
                Select::make('area_id')->label('Area')->relationship('area', 'name')->searchable()->preload(),
                Select::make('project_id')->label('Project')->relationship('project', 'title')->searchable()->preload(),
            ]),

            Section::make('Public reply')->columnSpanFull()->components([
                Textarea::make('owner_response')->hiddenLabel()->rows(3)->maxLength(1500)
                    ->helperText('Optional. Shown under the review as a reply from the company. Thank the customer, or explain what you did about a problem; never argue or share private details.'),
            ]),

            Section::make('Visibility')->columns(3)->columnSpanFull()->components([
                Select::make('status')
                    ->options([ReviewStatus::Pending->value => ReviewStatus::Pending->getLabel(), ReviewStatus::Published->value => ReviewStatus::Published->getLabel()])
                    ->default(ReviewStatus::Published->value)
                    ->required()
                    ->selectablePlaceholder(false)
                    ->visible(fn (?Testimonial $record): bool => ! $submitted($record) && $record?->status !== ReviewStatus::Rejected),
                Toggle::make('is_featured')->label('Featured'),
                TextInput::make('sort_order')->numeric()->default(0),
                Checkbox::make('genuine')
                    ->label('I confirm this is a genuine review from a real customer, not written, paid for or incentivised by us.')
                    ->accepted()
                    ->dehydrated(false)
                    ->visible(fn (?Testimonial $record): bool => ! $submitted($record))
                    ->columnSpanFull(),
            ]),
        ]);
    }

    /**
     * The lead's reference; a link to it for owners (editors cannot open leads).
     */
    private static function leadLink(Testimonial $record): HtmlString|string
    {
        $lead = $record->lead;

        if ($lead === null) {
            return 'Deleted under the retention rules';
        }

        $user = Auth::user();

        if ($user instanceof User && $user->can('view', $lead)) {
            return new HtmlString(sprintf('<a href="%s" class="underline">%s</a>', e(LeadResource::getUrl('view', ['record' => $lead])), e($lead->reference)));
        }

        return $lead->reference;
    }
}
