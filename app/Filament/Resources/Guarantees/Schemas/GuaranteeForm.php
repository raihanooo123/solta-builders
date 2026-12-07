<?php

namespace App\Filament\Resources\Guarantees\Schemas;

use App\Enums\GuaranteeType;
use App\Models\Guarantee;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Only guarantees actually offered. An insurance-backed guarantee or deposit
 * protection must be a scheme the company is registered with, named with its
 * provider, so visitors can check it. Hidden on the site after the expiry date.
 */
class GuaranteeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('type')->options(GuaranteeType::class)->required()->live(),
            TextInput::make('name')->required()->maxLength(120)->helperText('e.g. “10-year workmanship guarantee”.'),
            Textarea::make('summary')->label('Short summary')->required()->rows(2)->maxLength(300)->columnSpanFull(),
            Textarea::make('terms')->label('What is and isn’t covered')->rows(5)->maxLength(5000)->columnSpanFull()
                ->helperText('Plain words. State any conditions, such as how to claim.'),
            TextInput::make('duration_months')->label('Length (months)')->numeric()->minValue(1)->maxValue(600)
                ->helperText('120 = 10 years. Leave blank if it has no fixed length.'),
            DatePicker::make('expires_at')->label('Offer ends')->helperText('Hidden on the site after this date.'),

            Section::make('Provider')->columns(2)->columnSpanFull()
                ->description(fn (Get $get): ?string => self::isThirdParty($get('type'))
                    ? 'Only list a scheme you are registered with. Visitors must be able to check it with the provider.'
                    : null)
                ->components([
                    TextInput::make('provider')->maxLength(120)
                        ->required(fn (Get $get): bool => self::isThirdParty($get('type'))),
                    TextInput::make('provider_url')->label('Provider’s website')->url()->maxLength(500),
                    TextInput::make('reference')->label('Registration or membership number')->maxLength(60),
                ]),

            SpatieMediaLibraryFileUpload::make('terms_document')->label('Full terms (PDF, public)')
                ->collection(Guarantee::TERMS_DOCUMENT)->acceptedFileTypes(['application/pdf'])->maxSize(10 * 1024),
            Toggle::make('is_published')->label('Published'),
        ]);
    }

    private static function isThirdParty(mixed $type): bool
    {
        $type = $type instanceof GuaranteeType ? $type : GuaranteeType::tryFrom((string) $type);

        return in_array($type, [GuaranteeType::InsuranceBacked, GuaranteeType::DepositProtection], true);
    }
}
