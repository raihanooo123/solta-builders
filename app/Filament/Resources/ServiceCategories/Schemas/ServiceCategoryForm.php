<?php

namespace App\Filament\Resources\ServiceCategories\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ServiceCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->required()->maxLength(120),
            TextInput::make('slug')->maxLength(120)->unique(ignoreRecord: true)->helperText('Leave empty to create from the name.'),
            Textarea::make('summary')->rows(2)->maxLength(300)->columnSpanFull(),
            Toggle::make('is_published')->label('Published')->default(true),
        ]);
    }
}
