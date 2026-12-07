<?php

namespace App\Filament\Pages;

use App\Enums\AnalyticsProvider;
use App\Settings\SiteSettings;
use BackedEnum;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageSiteSettings extends OwnerSettingsPage
{
    protected static string $settings = SiteSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Site';

    protected static ?string $title = 'Site settings';

    protected static ?int $navigationSort = 2;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make()->columnSpanFull()->tabs([
                Tab::make('Home and search')->columns(2)->components([
                    TextInput::make('home_title')->label('Home page title')->maxLength(70),
                    TextInput::make('cta_label')->label('Quote button wording')->required()->maxLength(40),
                    Textarea::make('home_description')->label('Home page meta description')->maxLength(320)->rows(2)->columnSpanFull(),
                    TextInput::make('portfolio_min_projects')->label('Show the portfolio from (projects)')->numeric()->minValue(0)->required(),
                ]),
                Tab::make('Leads')->columns(2)->components([
                    TagsInput::make('lead_notification_emails')->label('New-lead emails go to')->columnSpanFull()
                        ->nestedRecursiveRules(['email'])->splitKeys(['Enter', ',']),
                    TextInput::make('confirmation_email_subject')->label('Confirmation email subject')->required()->columnSpanFull(),
                    MarkdownEditor::make('confirmation_email_body')->fileAttachments(false)->label('Confirmation email')->required()->columnSpanFull()
                        ->helperText('Use :name and :reference.'),
                    Textarea::make('coverage_message_covered')->label('Postcode covered')->required()->rows(2),
                    Textarea::make('coverage_message_on_request')->label('Postcode by request')->required()->rows(2),
                    Textarea::make('coverage_message_not_covered')->label('Postcode not covered')->required()->rows(2),
                    TextInput::make('coverage_radius_miles')->label('Default radius (miles)')->numeric()->required(),
                    TagsInput::make('callback_slots')->label('Callback times offered')->columnSpanFull()
                        ->splitKeys(['Enter'])->reorderable()
                        ->nestedRecursiveRules(['max:80'])
                        ->helperText('E.g. "Morning (9am to 12pm)". The callback form on the contact page is hidden when this is empty.'),
                    TextInput::make('whatsapp_message')->label('WhatsApp message (general)')->required()->maxLength(300)->columnSpanFull()
                        ->helperText('Typed in for the visitor when they tap a WhatsApp button. They can change it before sending.'),
                    TextInput::make('whatsapp_message_service')->label('WhatsApp message (on a service)')->required()->maxLength(300)->columnSpanFull()
                        ->helperText('Use :service for the service name.'),
                    TextInput::make('whatsapp_message_postcode')->label('Added when a postcode was typed on the page')->required()->maxLength(150)->columnSpanFull()
                        ->helperText('Use :postcode.'),
                ]),
                Tab::make('Reviews')->columns(2)->components([
                    TextInput::make('review_invite_email_subject')->label('Invite email subject')->required()->maxLength(150)->columnSpanFull(),
                    MarkdownEditor::make('review_invite_email_body')->fileAttachments(false)->label('Invite email')->required()->columnSpanFull()
                        ->helperText('Use :name (first name) and :expires (the date the link stops working). The personal link is added as a button below.'),
                    TextInput::make('review_invite_days')->label('Invite links work for (days)')->numeric()->minValue(1)->maxValue(365)->required(),
                    Textarea::make('review_form_intro')->label('Shown above the review form')->required()->rows(2)->maxLength(500)->columnSpanFull(),
                    Textarea::make('review_thanks_message')->label('Shown after a review is sent')->required()->rows(2)->maxLength(500)->columnSpanFull(),
                    MarkdownEditor::make('review_policy')->fileAttachments(false)->label('“How we collect reviews” (shown on the reviews page)')->required()->columnSpanFull()
                        ->helperText('Explain honestly who you invite, which reviews you publish and why you would ever remove one.'),
                ]),
                Tab::make('Retention')->columns(3)->components([
                    TextInput::make('retention_spam_days')->label('Delete spam after (days)')->numeric()->minValue(1)->required(),
                    TextInput::make('retention_lost_months')->label('Anonymise lost leads after (months)')->numeric()->minValue(1)->required()
                        ->helperText('Also open leads with no change for this long.'),
                    TextInput::make('retention_won_years')->label('Anonymise won leads after (years)')->numeric()->minValue(1)->required(),
                ])->extraAttributes(['data-hint' => 'State these periods in the privacy notice.']),
                Tab::make('Estimator')->columns(2)->components([
                    Toggle::make('estimator_enabled')->label('Cost estimator on')->columnSpanFull(),
                    Repeater::make('estimator_finishes')->label('Finish levels')->columnSpanFull()
                        ->schema([
                            TextInput::make('key')->required()->alphaDash()->maxLength(30),
                            TextInput::make('label')->required()->maxLength(40),
                            TextInput::make('description')->required()->maxLength(160),
                        ])->columns(3),
                    Textarea::make('estimator_disclaimer')->label('Shown with every estimate')->required()->rows(3)->columnSpanFull(),
                    TextInput::make('estimate_email_subject')->label('"Email me this estimate" subject')->required()->maxLength(150)->columnSpanFull(),
                    MarkdownEditor::make('estimate_email_body')->fileAttachments(false)->label('"Email me this estimate" message')->required()->columnSpanFull()
                        ->helperText('Shown above the estimate. Use :service. The figures, the disclaimer and a button to request a quote are added below.'),
                ]),
                Tab::make('Guides')->components([
                    Textarea::make('guides_planning_disclaimer')->label('Shown on every planning guide')->required()->rows(3)->maxLength(600)
                        ->helperText('Planning rules change and every property differs: say that the guide is general information, not advice.'),
                ]),
                Tab::make('Analytics and cookies')->columns(2)->components([
                    Select::make('analytics_provider')->label('Cookieless analytics')->options(AnalyticsProvider::class)->placeholder('None'),
                    TextInput::make('analytics_site_id')->label('Site domain or ID')->maxLength(253)
                        ->helperText('Plausible: the domain (soltabuilders.co.uk). Fathom: the site ID.'),
                    Toggle::make('attribution_consent_enabled')->label('Offer "Campaign tracking" (shows the cookie banner)')->columnSpanFull()
                        ->helperText('With consent, the campaign a visitor arrived from is kept for 30 days and saved with their quote request. Describe it in the cookie policy.'),
                ]),
            ]),
        ]);
    }
}
