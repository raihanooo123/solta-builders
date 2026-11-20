<?php

namespace App\Filament\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

/**
 * Per-record SEO overrides (seo_meta). Anything left empty falls back to the
 * record's own content.
 */
final class SeoFields
{
    public static function section(): Section
    {
        return Section::make('Search and sharing')
            ->description('Leave empty to use the page’s own title and introduction.')
            ->relationship('seoMeta')
            ->collapsed()
            ->columns(2)
            ->components([
                TextInput::make('meta_title')->label('Meta title')->maxLength(70)->helperText('About 60 characters.'),
                TextInput::make('canonical_url')->label('Canonical URL')->url()->maxLength(255)
                    ->helperText('Only if this page duplicates another.'),
                Textarea::make('meta_description')->label('Meta description')->maxLength(320)->rows(2)
                    ->helperText('About 155 characters.')->columnSpanFull(),
                TextInput::make('og_title')->label('Sharing title')->maxLength(90),
                Textarea::make('og_description')->label('Sharing description')->maxLength(320)->rows(2),
                Toggle::make('noindex')->label('Hide from search engines (noindex)'),
            ]);
    }
}
