<?php

namespace App\Filament\Resources\CoverageRules\Schemas;

use App\Enums\CoverageOutcome;
use App\Enums\CoverageRuleType;
use App\Models\CoverageRule;
use App\Support\Postcodes\Postcode;
use App\Support\Postcodes\PostcodeLookup;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Postcode checker rules. Highest priority wins; at equal priority a
 * district beats an area, which beats a radius. No match = "by request".
 */
class CoverageRuleForm
{
    public static function configure(Schema $schema): Schema
    {
        $type = fn (Get $get): ?CoverageRuleType => $get('type') instanceof CoverageRuleType ? $get('type') : CoverageRuleType::tryFrom((string) $get('type'));

        return $schema->columns(2)->components([
            Select::make('type')->options(CoverageRuleType::class)->required()->live(),
            Select::make('outcome')->options(CoverageOutcome::class)->required(),
            TextInput::make('value')->label(fn (Get $get): string => $type($get) === CoverageRuleType::PostcodeArea ? 'Postcode area (e.g. LU)' : 'Postcode district (e.g. LU1)')
                ->maxLength(8)
                ->visible(fn (Get $get): bool => $type($get) !== CoverageRuleType::Radius)
                ->required(fn (Get $get): bool => $type($get) !== CoverageRuleType::Radius),
            TextInput::make('centre_postcode')->label('Centre postcode')->maxLength(10)
                ->helperText('Its location is looked up when you save.')
                ->visible(fn (Get $get): bool => $type($get) === CoverageRuleType::Radius)
                ->required(fn (Get $get): bool => $type($get) === CoverageRuleType::Radius),
            TextInput::make('radius_miles')->label('Radius (miles)')->numeric()->minValue(1)->maxValue(100)
                ->visible(fn (Get $get): bool => $type($get) === CoverageRuleType::Radius)
                ->required(fn (Get $get): bool => $type($get) === CoverageRuleType::Radius),
            Placeholder::make('map_position')->label('Coverage map position')
                ->content(fn (?CoverageRule $record): string => $record?->map_latitude !== null
                    ? "{$record->map_latitude}, {$record->map_longitude}"
                    : 'Looked up when you save (a postcode area is placed at its first district, e.g. LU1).')
                ->visible(fn (Get $get): bool => $type($get) !== CoverageRuleType::Radius && $type($get) !== null),
            TextInput::make('priority')->numeric()->default(0)->helperText('Higher wins.'),
            Select::make('area_id')->label('Area')->relationship('area', 'name')->searchable()->preload(),
            TextInput::make('label')->maxLength(120),
            Textarea::make('notes')->rows(2)->columnSpanFull(),
            Toggle::make('is_active')->label('Active')->default(true),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public static function withCentre(array $data): array
    {
        $type = $data['type'] instanceof CoverageRuleType ? $data['type'] : CoverageRuleType::tryFrom((string) ($data['type'] ?? ''));

        if ($type !== CoverageRuleType::Radius) {
            return [...$data, 'centre_postcode' => null, 'centre_latitude' => null, 'centre_longitude' => null, 'radius_miles' => null];
        }

        $postcode = Postcode::parse((string) ($data['centre_postcode'] ?? ''));
        $found = $postcode ? app(PostcodeLookup::class)->find($postcode) : null;

        if ($postcode === null || $found === null || ! $found->hasCoordinates()) {
            throw ValidationException::withMessages(['data.centre_postcode' => 'Could not find this postcode’s location (check it, or try again later).']);
        }

        return [...$data, 'value' => null, 'centre_postcode' => $postcode->formatted, 'centre_latitude' => $found->latitude, 'centre_longitude' => $found->longitude];
    }
}
