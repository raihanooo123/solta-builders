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
