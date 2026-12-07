<?php

namespace App\Filament\Resources\EstimatorRules\Schemas;

use App\Enums\EstimatorUnit;
use App\Settings\SiteSettings;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Estimator prices. Ranges are rounded on the site; review dates older than
 * six months block launch while the estimator is on.
 */
class EstimatorRuleForm
{
    public static function configure(Schema $schema): Schema
    {
        $finishes = app(SiteSettings::class)->estimator_finishes;

        return $schema->components([
            Section::make('Rule')->columns(2)->columnSpanFull()->components([
                Select::make('service_id')->label('Service')->relationship('service', 'name')->required()->preload(),
                TextInput::make('name')->required()->maxLength(120),
                Select::make('unit')->options(EstimatorUnit::class)->required(),
                TextInput::make('quantity_label')->label('Size question')->maxLength(60)->helperText('E.g. "Floor area".'),
                TextInput::make('min_quantity')->label('Smallest size')->numeric(),
                TextInput::make('max_quantity')->label('Largest size')->numeric(),
            ]),
            Section::make('Prices')->columns(3)->columnSpanFull()->components([
                TextInput::make('rate_low')->label('Rate, low (£ per unit)')->numeric()->required()->prefix('£'),
                TextInput::make('rate_high')->label('Rate, high (£ per unit)')->numeric()->required()->prefix('£')->gte('rate_low'),
                TextInput::make('minimum_charge')->label('Minimum charge')->numeric()->prefix('£'),
                Toggle::make('prices_include_vat')->label('Prices include VAT')
                    ->helperText('If off and the company is VAT registered, 20% is added.'),
                DatePicker::make('last_reviewed_on')->label('Rates last reviewed')->required()->default(now()),
                Toggle::make('is_active')->label('Active'),
            ]),
            Section::make('Finish levels')->columnSpanFull()
                ->description('Multiplier for each site-wide finish level (1 = the base rate).')
                ->columns(count($finishes) ?: 1)
                ->components(array_map(
                    fn (array $finish): TextInput => TextInput::make("finish_multipliers.{$finish['key']}")
                        ->label($finish['label'])->numeric()->minValue(0.5)->maxValue(5)->step(0.05)->default(1),
                    $finishes,
                )),
            Repeater::make('extras')->columnSpanFull()
                ->schema([
                    TextInput::make('key')->required()->alphaDash()->maxLength(40),
                    TextInput::make('label')->required()->maxLength(80),
                    TextInput::make('low')->numeric()->required()->prefix('£'),
                    TextInput::make('high')->numeric()->required()->prefix('£'),
                ])
                ->columns(4)
                ->reorderable(),
            Repeater::make('cost_breakdown')->label('Typical cost breakdown')->columnSpanFull()
                ->helperText('Optional. Where the money typically goes, e.g. "Structure 40%". The percentages must add up to 100. Shown under the estimate as a bar.')
                ->schema([
                    TextInput::make('label')->required()->maxLength(40),
                    TextInput::make('percent')->label('Percent')->numeric()->integer()->required()->minValue(1)->maxValue(100)->suffix('%'),
                ])
                ->columns(2)
                ->defaultItems(0)
                ->maxItems(8)
                ->reorderable()
                ->rules([
                    fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (! is_array($value) || $value === []) {
                            return;
                        }

                        $total = array_sum(array_map(fn (mixed $row): int => is_array($row) ? (int) ($row['percent'] ?? 0) : 0, $value));

                        if ($total !== 100) {
                            $fail("The percentages add up to {$total}; they must add up to 100.");
                        }
                    },
                ]),
            Textarea::make('notes')->label('What the estimate assumes')->rows(3)->columnSpanFull()
                ->helperText('Markdown list, e.g. "- Excludes planning fees".'),
        ]);
    }
}
