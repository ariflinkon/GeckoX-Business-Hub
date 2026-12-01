<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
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
use Throwable;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        try {
            $primary = setting('theme.primary', '#2A4E45');
        } catch (Throwable) {
            $primary = '#2A4E45';
        }

        return $panel
            ->default()
            ->id('admin')
            ->path(config('geckox.admin_path', 'panel'))
            ->login()
            ->passwordReset()
            ->profile()
            ->brandName('GeckoX Admin')
            ->favicon(asset('favicon.svg'))
            ->colors(['primary' => Color::hex(preg_match('/^#[0-9a-f]{6}$/i', (string) $primary) ? $primary : '#2A4E45'), 'gray' => Color::Stone])
            ->font('Instrument Sans')
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth('full')
            ->navigationGroups([
                NavigationGroup::make('Website'),
                NavigationGroup::make('Catalog'),
                NavigationGroup::make('Sales'),
                NavigationGroup::make('Marketing'),
                NavigationGroup::make('People'),
                NavigationGroup::make('Settings')->collapsed(),
            ])
            ->navigationItems([
                NavigationItem::make('License server')->url(fn () => route('license-server'), shouldOpenInNewTab: true)->icon('heroicon-o-key')->sort(99)
                    ->visible(fn () => (bool) auth()->user()?->isStaff()),
                NavigationItem::make('View website')->url('/', shouldOpenInNewTab: true)->icon('heroicon-o-globe-alt')->sort(100),
            ])
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([Dashboard::class])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([AccountWidget::class])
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
            ->authMiddleware([Authenticate::class]);
    }
}
