<?php

namespace App\Filament\Pages;

use App\Enums\Weekday;
use App\Settings\CompanySettings;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Legal and contact details (footer, contact page, structured data).
 */
class ManageCompanySettings extends OwnerSettingsPage
{
    protected static string $settings = CompanySettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $navigationLabel = 'Company';

    protected static ?string $title = 'Company details';

    protected static ?int $navigationSort = 1;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Legal identity')->description('Shown in the footer (Companies Act disclosure).')->columns(2)->components([
                TextInput::make('legal_name')->label('Registered name')->required(),
                TextInput::make('trading_name')->required(),
                TextInput::make('company_number')->required(),
                TextInput::make('place_of_registration')->required(),
                Textarea::make('registered_office')->rows(2)->columnSpanFull()
                    ->helperText('A legal disclosure only: the site shows "Based in …" as the visible location.'),
                Toggle::make('vat_registered')->label('VAT registered')->live()
                    ->helperText('Estimates say "including VAT at 20%" when on, "No VAT is charged" when off.'),
                TextInput::make('vat_number')->label('VAT number')
                    ->required(fn (Get $get): bool => (bool) $get('vat_registered')),
            ]),
            Section::make('Contact')->columns(2)->components([
                TextInput::make('phone')->tel(),
                TextInput::make('whatsapp')->label('WhatsApp')->tel(),
                TextInput::make('email')->email(),
                TextInput::make('base_town')->label('Based in (town)')->required(),
                TextInput::make('base_postcode')->label('Base postcode'),
                TextInput::make('service_area_label')->label('Area covered')->required()->helperText('E.g. "London & the Home Counties".'),
            ]),
            Section::make('Opening hours')->components([
                Repeater::make('opening_hours')->hiddenLabel()
                    ->schema([
                        Select::make('day')->options(Weekday::class)->required(),
                        Toggle::make('closed')->live()->inline(false),
                        Repeater::make('periods')->label('Open')
                            ->schema([
                                TimePicker::make('opens')->seconds(false)->required(),
                                TimePicker::make('closes')->seconds(false)->required()->after('opens'),
                            ])
                            ->columns(2)
                            ->defaultItems(1)
                            ->hidden(fn (Get $get): bool => (bool) $get('closed'))
                            ->helperText('Add a second period for split hours.'),
                    ])
                    ->columns(3)
                    ->reorderable(false)
                    ->maxItems(7),
            ]),
            Section::make('Holiday closures')
                ->description('Days the office is closed (e.g. bank holidays, Christmas). The live open/closed status shows "Closed" on these dates.')
                ->components([
                    Repeater::make('closures')->hiddenLabel()
                        ->schema([
                            DatePicker::make('date')->required()->native(false)->displayFormat('j M Y'),
                            TextInput::make('label')->maxLength(60)->placeholder('E.g. Christmas Day'),
                        ])
                        ->columns(2)
                        ->defaultItems(0)
                        ->addActionLabel('Add a closed day'),
                ]),
            Section::make('Social profiles')->components([
                KeyValue::make('socials')->hiddenLabel()->keyLabel('Network (e.g. facebook)')->valueLabel('Profile address (https://)'),
            ]),
        ]);
    }
}
