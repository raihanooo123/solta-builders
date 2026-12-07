<?php

namespace App\Filament\Resources\Leads\Schemas;

use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Models\Lead;
use App\Models\ReviewInvite;
use App\Models\Testimonial;
use App\Support\Estimator\Estimate;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\URL;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Everything the customer sent, as in the new-lead email.
 */
class LeadInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Text::make(__('admin.leads.anonymised_notice'))
                ->visible(fn (Lead $record): bool => $record->anonymised_at !== null)
                ->color('warning')
                ->columnSpanFull(),

            Section::make('Request')->columns(2)->components([
                TextEntry::make('reference')->copyable(),
                TextEntry::make('status')->badge(),
                TextEntry::make('kind')->label('Type')->badge(),
                TextEntry::make('callback_slot')->label('Call back')
                    ->visible(fn (Lead $record): bool => $record->callback_slot !== null),
                TextEntry::make('created_at')->label('Received')->dateTime('j M Y, H:i'),
                TextEntry::make('service.name')->label('Service')->placeholder('Not chosen'),
                TextEntry::make('similarProject.title')->label('Asked about a project like')
                    ->url(fn (Lead $record): ?string => $record->similarProject ? route('projects.show', $record->similarProject->slug) : null, shouldOpenInNewTab: true)
                    ->visible(fn (Lead $record): bool => $record->similar_project_id !== null),
                TextEntry::make('customer_type')->label('Customer type')->placeholder('Not given'),
                TextEntry::make('budget_band')->label('Budget')->placeholder('Not given'),
                TextEntry::make('timeframe')->placeholder('Not given'),
                TextEntry::make('description')->columnSpanFull()->placeholder('—'),
            ]),

            Section::make('Contact')->columns(2)->components([
                TextEntry::make('name')->placeholder(__('admin.leads.anonymised')),
                TextEntry::make('email')->copyable()->placeholder(fn (Lead $record): string => $record->anonymised_at !== null ? __('admin.leads.anonymised') : 'Not given'),
                TextEntry::make('phone')->copyable()->placeholder('—'),
                TextEntry::make('preferred_contact_method')->label('Prefers')->placeholder('—'),
                TextEntry::make('postcode')->placeholder('Not given'),
                TextEntry::make('coverage_outcome')->label('Coverage')->badge(),
                TextEntry::make('address')->placeholder('—')->columnSpanFull(),
            ]),

            Section::make('Estimate shown')
                ->visible(fn (Lead $record): bool => $record->estimate_low !== null)
                ->components([
                    TextEntry::make('estimate_low')->label('Range')
                        ->formatStateUsing(fn (Lead $record): string => Estimate::money((int) round((float) $record->estimate_low)).' to '.Estimate::money((int) round((float) $record->estimate_high))),
                ]),

            Section::make(__('admin.leads.attachments'))
                ->visible(fn (Lead $record): bool => $record->getMedia('attachments')->isNotEmpty())
                ->components([
                    // Short-lived signed links to the owner-only download route.
                    TextEntry::make('attachment_links')
                        ->hiddenLabel()
                        ->state(fn (Lead $record): string => $record->getMedia('attachments')->map(fn (Media $media): string => sprintf(
                            '<a href="%s" target="_blank" rel="noopener" class="underline">%s</a> <span class="text-gray-500">(%s)</span>',
                            e(URL::temporarySignedRoute('admin.lead-attachments.show', now()->addMinutes(30), ['media' => $media->id])),
                            e((string) $media->getCustomProperty('original_name', $media->file_name)),
                            e($media->human_readable_size),
                        ))->implode('<br>'))
                        ->html(),
                ]),

            Section::make('Pipeline')->columns(2)->components([
                TextEntry::make('assignee.name')->label('Assigned to')->placeholder('Unassigned'),
                TextEntry::make('contacted_at')->label('First contacted')->dateTime('j M Y')->placeholder('—'),
                TextEntry::make('closed_at')->label('Closed')->dateTime('j M Y')->placeholder('—'),
                TextEntry::make('anonymised_at')->label('Anonymised')->dateTime('j M Y')->placeholder('—'),
                TextEntry::make('internal_notes')->columnSpanFull()->placeholder('—'),
            ]),

            Section::make('Review invites')
                ->visible(fn (Lead $record): bool => $record->reviewInvites()->exists() || $record->testimonials()->exists())
                ->components([
                    TextEntry::make('review_invite_history')
                        ->hiddenLabel()
                        ->state(fn (Lead $record): string => $record->reviewInvites()->with('sender')->get()->map(fn (ReviewInvite $invite): string => sprintf(
                            '%s: <strong>%s</strong>%s',
                            e($invite->created_at?->timezone('Europe/London')->format('j M Y, H:i') ?? ''),
                            e($invite->stateLabel()),
                            $invite->isOpen() ? e(' (works until '.$invite->expires_at->timezone('Europe/London')->format('j M Y').')') : '',
                        ).($invite->sender ? e(' · sent by '.$invite->sender->name) : ''))->implode('<br>'))
                        ->html(),
                    TextEntry::make('review_received')
                        ->label('Review')
                        ->visible(fn (Lead $record): bool => $record->testimonials()->exists())
                        ->state(fn (Lead $record): string => $record->testimonials->map(fn (Testimonial $testimonial): string => sprintf(
                            '<a href="%s" class="underline">%s, %s</a>',
                            e(TestimonialResource::getUrl('edit', ['record' => $testimonial])),
                            e(str_repeat('★', (int) $testimonial->rating)),
                            e($testimonial->status->getLabel()),
                        ))->implode('<br>'))
                        ->html(),
                ]),

            Section::make('Consent and source')->columns(2)->collapsed()->components([
                TextEntry::make('contact_consent_at')->label('Contact consent')->dateTime('j M Y, H:i'),
                TextEntry::make('marketing_consent_at')->label('Marketing consent')->dateTime('j M Y, H:i')->placeholder('No'),
                TextEntry::make('privacy_notice_version')->label('Privacy notice version')->placeholder('—'),
                TextEntry::make('utm_source')->label('UTM source')->placeholder('—'),
                TextEntry::make('utm_medium')->label('UTM medium')->placeholder('—'),
                TextEntry::make('utm_campaign')->label('UTM campaign')->placeholder('—'),
                TextEntry::make('landing_page')->placeholder('—'),
                TextEntry::make('referrer')->placeholder('—'),
            ]),
        ]);
    }
}
