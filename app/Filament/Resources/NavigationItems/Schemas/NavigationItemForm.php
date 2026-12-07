<?php

namespace App\Filament\Resources\NavigationItems\Schemas;

use App\Enums\NavigationLinkType;
use App\Enums\NavigationLocation;
use App\Models\Area;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Service;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Header and footer menu items. Links to a service, area or page follow its
 * address; items pointing at something unpublished are hidden on the site.
 */
class NavigationItemForm
{
    /** Named routes a menu item may link to. */
    public const array ROUTES = [
        'home' => 'Home',
        'services.index' => 'Services',
        'areas.index' => 'Areas we cover',
        'projects.index' => 'Projects',
        'reviews.index' => 'Reviews',
        'protection.index' => 'Your protection',
        'guides.index' => 'Guides',
        'contact' => 'Contact',
        'quote.create' => 'Get a quote',
        'estimate.show' => 'Cost estimator',
    ];

    public static function configure(Schema $schema): Schema
    {
        $type = fn (Get $get): ?NavigationLinkType => $get('link_type') instanceof NavigationLinkType
            ? $get('link_type')
            : NavigationLinkType::tryFrom((string) $get('link_type'));

        return $schema->columns(2)->components([
            Select::make('location')->options(NavigationLocation::class)->required()->live(),
            Select::make('parent_id')->label('Group (footer column)')
                ->options(fn (Get $get): array => NavigationItem::query()
                    ->whereNull('parent_id')->whereNull('link_type')
                    ->where('location', $get('location'))
                    ->pluck('label', 'id')->all())
                ->placeholder('Top level'),
            TextInput::make('label')->maxLength(60)->helperText('Leave empty to use the linked page’s own name.'),
            Select::make('link_type')->label('Links to')->options(NavigationLinkType::class)->live()
                ->placeholder('Nothing (a footer column heading)'),
            Select::make('route_name')->label('Page')->options(self::ROUTES)
                ->visible(fn (Get $get): bool => $type($get) === NavigationLinkType::Route)
                ->required(fn (Get $get): bool => $type($get) === NavigationLinkType::Route),
            Select::make('linkable_id')->label('Item')
                ->options(fn (Get $get): array => match ($type($get)) {
                    NavigationLinkType::Service => Service::query()->orderBy('name')->pluck('name', 'id')->all(),
                    NavigationLinkType::Area => Area::query()->orderBy('name')->pluck('name', 'id')->all(),
                    NavigationLinkType::Page => Page::query()->orderBy('title')->pluck('title', 'id')->all(),
                    default => [],
                })
                ->searchable()
                ->visible(fn (Get $get): bool => in_array($type($get), [NavigationLinkType::Service, NavigationLinkType::Area, NavigationLinkType::Page], true))
                ->required(fn (Get $get): bool => in_array($type($get), [NavigationLinkType::Service, NavigationLinkType::Area, NavigationLinkType::Page], true)),
            TextInput::make('url')->label('Address')->maxLength(255)
                ->helperText('A path such as /quote, or a full https:// address.')
                ->visible(fn (Get $get): bool => $type($get) === NavigationLinkType::Url)
                ->required(fn (Get $get): bool => $type($get) === NavigationLinkType::Url),
            Toggle::make('shows_services_menu')->label('Opens the services menu')
                ->helperText('Header: the mega menu. Footer: a column listing the services.'),
            Toggle::make('is_active')->label('Shown')->default(true),
        ]);
    }

    /**
     * Store the polymorphic target type from the chosen link type.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function withLinkableType(array $data): array
    {
        $type = $data['link_type'] instanceof NavigationLinkType ? $data['link_type'] : NavigationLinkType::tryFrom((string) ($data['link_type'] ?? ''));

        $data['linkable_type'] = match ($type) {
            NavigationLinkType::Service => (new Service)->getMorphClass(),
            NavigationLinkType::Area => (new Area)->getMorphClass(),
            NavigationLinkType::Page => (new Page)->getMorphClass(),
            default => null,
        };

        if ($data['linkable_type'] === null) {
            $data['linkable_id'] = null;
        }

        return $data;
    }
}
