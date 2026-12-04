<?php

namespace App\Filament\Resources\CoverageRules\Pages;

use App\Actions\Site\CheckCoverage;
use App\Filament\Resources\CoverageRules\CoverageRuleResource;
use App\Settings\SiteSettings;
use App\Support\Postcodes\Postcode;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListCoverageRules extends ListRecords
{
    protected static string $resource = CoverageRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test')
                ->label('Test a postcode')
                ->icon('heroicon-o-magnifying-glass')
                ->schema([TextInput::make('postcode')->required()->maxLength(10)])
                ->action(function (array $data, CheckCoverage $check, SiteSettings $site): void {
                    $postcode = Postcode::parse($data['postcode']);

                    if ($postcode === null) {
                        Notification::make()->title('That is not a valid UK postcode.')->danger()->send();

                        return;
                    }

                    $result = $check($postcode);
                    Notification::make()
                        ->title("{$postcode->formatted}: {$result->outcome->getLabel()}")
                        ->body(($result->rule ? 'Matched rule: '.($result->rule->label ?: $result->rule->type->getLabel().' '.$result->rule->value) : 'No rule matched.').' Message shown: '.$site->coverageMessage($result->outcome))
                        ->info()
                        ->persistent()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
