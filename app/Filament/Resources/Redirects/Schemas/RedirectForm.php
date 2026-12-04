<?php

namespace App\Filament\Resources\Redirects\Schemas;

use App\Models\Redirect;
use App\Support\Redirects\RedirectRules;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Applied only when the old address would otherwise be a 404. Loops are
 * refused and chains collapsed (RedirectRules), shown here as form errors.
 */
class RedirectForm
{
    public static function configure(Schema $schema): Schema
    {
        $gone = fn (Get $get): bool => (int) $get('status_code') === 410;

        return $schema->columns(2)->components([
            TextInput::make('from_path')->label('Old address')->required()->maxLength(255)
                ->helperText('A path such as /old-page (case and trailing slash ignored).'),
            Select::make('status_code')->label('Type')->required()->default(301)->live()
                ->options([301 => '301 Moved permanently', 302 => '302 Temporary', 410 => '410 Gone']),
            TextInput::make('to_path')->label('New address')->maxLength(255)
                ->helperText('A path on this site, or a full https:// address.')
                ->required(fn (Get $get): bool => ! $gone($get))
                ->hidden($gone)
                ->rules([fn (Get $get, ?Redirect $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                    $probe = new Redirect(['from_path' => (string) $get('from_path'), 'to_path' => $value, 'status_code' => (int) $get('status_code')]);

                    if ($record?->exists) {
                        $probe->id = $record->id;
                        $probe->exists = true;
                    }

                    try {
                        app(RedirectRules::class)->prepare($probe);
                    } catch (ValidationException $exception) {
                        $fail((string) collect($exception->errors())->flatten()->first());
                    }
                }]),
            Toggle::make('is_active')->label('Active')->default(true),
        ]);
    }
}
