<?php

namespace App\Filament\Resources\InsurancePolicies\Schemas;

use App\Enums\InsuranceType;
use App\Models\InsurancePolicy;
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
 * Only policies actually held. The certificate is stored privately; it (and
 * the policy number) is shown on the site only when "Let visitors view the
 * certificate" is on, and only while the policy is current.
 */
class InsurancePolicyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('type')->options(InsuranceType::class)->required(),
            TextInput::make('insurer')->required()->maxLength(120),
            TextInput::make('policy_number')->maxLength(60)
                ->helperText('Shown on the site only if visitors can view the certificate.'),
            TextInput::make('cover_amount')->label('Cover (£)')->numeric()->prefix('£'),
            DatePicker::make('starts_at')->label('Starts'),
            DatePicker::make('expires_at')->label('Expires')->required()->helperText('Hidden on the site after this date.'),
            Textarea::make('public_summary')->label('What it covers (shown on the site)')->rows(2)->maxLength(300)->columnSpanFull()
                ->helperText('Plain words, e.g. “Covers damage to your property or injury to anyone while we work.” Leave blank for the standard wording.'),
            Textarea::make('notes')->label('Private notes')->rows(2)->columnSpanFull(),

            Section::make('On the site')->columns(2)->columnSpanFull()->components([
                Toggle::make('show_on_site')->label('Show on the site')->live(),
                SpatieMediaLibraryFileUpload::make('certificate')->collection(InsurancePolicy::CERTIFICATE)
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])->maxSize(10 * 1024)
                    ->helperText('Stored privately.'),
                Toggle::make('certificate_public')->label('Let visitors view the certificate')
                    ->visible(fn (Get $get): bool => (bool) $get('show_on_site'))
                    ->helperText('Shows a “View certificate” link and the policy number while the policy is current. Check the certificate shows nothing private before turning this on.')
                    ->columnSpanFull(),
            ]),
        ]);
    }
}
