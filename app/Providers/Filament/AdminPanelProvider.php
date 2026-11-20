<?php

namespace App\Providers\Filament;

use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('Solta Builders admin')
            // The site's own emerald and gold scales (resources/css/app.css).
            ->colors([
                'primary' => array_map(Color::convertToOklch(...), [
                    50 => '#eef5f2', 100 => '#d5e8e0', 200 => '#a9d0c0', 300 => '#7db8a2', 400 => '#4e9a80',
                    500 => '#1f7a5c', 600 => '#0b6a4e', 700 => '#005c43', 800 => '#004a36', 900 => '#003a2b', 950 => '#00271d',
                ]),
                'warning' => array_map(Color::convertToOklch(...), [
                    50 => '#fbf6e9', 100 => '#f6ebcd', 200 => '#ead39a', 300 => '#d4a63a', 400 => '#c79622',
                    500 => '#b7860b', 600 => '#9a7009', 700 => '#7a5a07', 800 => '#5e4505', 900 => '#4a3604', 950 => '#2e2102',
                ]),
            ])
            // Two-factor sign-in (authenticator app) is required for every admin,
            // with recovery codes; the launch check blocks if anyone has it off.
            ->multiFactorAuthentication([
                AppAuthentication::make()
                    ->recoverable()
                    ->brandName('Solta Builders'),
            ], isRequired: true)
            ->profile(isSimple: false)
            ->databaseNotifications()
            ->databaseNotificationsPolling('60s')
            ->navigationGroups([
                NavigationGroup::make(__('admin.nav.leads')),
                NavigationGroup::make(__('admin.nav.content')),
                NavigationGroup::make(__('admin.nav.projects')),
                NavigationGroup::make(__('admin.nav.business')),
                NavigationGroup::make(__('admin.nav.site')),
                NavigationGroup::make(__('admin.nav.settings')),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
