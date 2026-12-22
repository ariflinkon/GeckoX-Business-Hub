<?php

namespace App\Providers\Filament;

use App\Services\OnlineTools;
use Filament\FontProviders\LocalFontProvider;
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
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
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
            // Says which app this is: "Admin" in spark green here, "License Server" in aqua on the License Panel.
            ->brandLogo(fn () => new HtmlString('<span class="gx-brand">GeckoX <span class="gx-app-tag">Admin</span></span>'))
            ->brandLogoHeight('2rem')
            ->favicon(asset('favicon.svg'))
            // Brand colours from Admin → Theme & colours (Leaf for actions); the Pine frame is in filament/brand-style.
            ->colors([
                'primary' => self::brandPalette(preg_match('/^#[0-9a-f]{6}$/i', (string) $primary) ? $primary : '#2A4E45'),
                'gray' => Color::Stone,
                'success' => Color::Green,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
                'info' => Color::Sky,
                'violet' => Color::Violet,
            ])
            // The site's own self-hosted font files (Admin → Appearance), so the admin makes no request to a font CDN.
            // Falls back to Bunny Fonts until the site fonts have been copied.
            ->font('Outfit', provider: str_contains((string) setting('theme.font_faces'), "font-family:'Outfit'") ? LocalFontProvider::class : null)
            // Pages swap in place without reloading the CSS and scripts. Links to the public website stay normal page loads.
            ->spa()
            ->spaUrlExceptions(fn () => self::siteUrls())
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.brand-style'))
            ->sidebarWidth('16rem')            // same 256px as the License Server sidebar, so the content area gets the room
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth('full')
            // Dashboard on top, then one group per job: selling, what is sold, reaching people, the website, people, setup.
            ->navigationGroups([
                NavigationGroup::make('Sales & Orders'),
                NavigationGroup::make('Catalog'),
                NavigationGroup::make('Outreach'),
                NavigationGroup::make('Website & Content'),
                NavigationGroup::make('People'),
                NavigationGroup::make('System Settings')->collapsed(),
            ])
            ->navigationItems([
                NavigationItem::make('Open License Server')->url(fn () => route('license-server'), shouldOpenInNewTab: true)->icon('heroicon-o-key')->sort(99)
                    ->visible(fn () => (bool) auth()->user()?->isStaff()),
                NavigationItem::make('Tender tool: data & rules')->url(fn () => OnlineTools::url('geckox-tender', 'admin'), shouldOpenInNewTab: true)->icon('heroicon-o-clipboard-document-list')->group('Catalog')->sort(90)
                    ->visible(fn () => auth()->user()?->role === 'admin' && app(OnlineTools::class)->ready('geckox-tender')),
                NavigationItem::make('View website')->url('/', shouldOpenInNewTab: true)->icon('heroicon-o-globe-alt')->sort(100),
            ])
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([Dashboard::class])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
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

    /**
     * URL patterns of the public website (everything outside the admin), so SPA mode never tries to open a
     * website page inside the admin frame.
     *
     * @return list<string>
     */
    public static function siteUrls(): array
    {
        $admin = trim((string) config('geckox.admin_path', 'panel'), '/');
        $base = rtrim(url('/'), '/');
        $first = collect(app('router')->getRoutes()->getRoutes())
            ->map(fn ($route) => explode('/', trim($route->uri(), '/'))[0])
            ->merge(['uploads', 'storage', 'build', 'images', 'fonts', 'license'])
            ->reject(fn ($seg) => $seg === '' || $seg === $admin || str_starts_with($seg, '{') || str_starts_with($seg, 'livewire'))
            ->unique()->values();

        return [$base, $base.'/', ...$first->flatMap(fn ($seg) => [$base.'/'.$seg, $base.'/'.$seg.'/*', $base.'/'.$seg.'?*'])->all()];
    }

    /**
     * Filament's own generator turns a deep, muted colour into a bright one (it fixes the lightness
     * and chroma of every shade). Keep the brand colour itself at 600, which buttons and toggles use,
     * and build the lighter and darker steps around its own hue and saturation.
     *
     * @return array<int, string>
     */
    public static function brandPalette(string $hex): array
    {
        [$l, $c, $h] = sscanf(Color::convertToOklch($hex), 'oklch(%f %f %f)');
        $c = max($c, 0.02);
        $steps = [50 => [0.975, 0.25], 100 => [0.945, 0.5], 200 => [0.89, 0.9], 300 => [0.80, 1.3], 400 => [0.68, 1.7], 500 => [0.56, 1.8]];
        $palette = [];
        foreach ($steps as $shade => [$light, $sat]) {
            // A brand colour lighter than the step keeps its own lightness as the floor.
            $palette[$shade] = sprintf('oklch(%.3f %.3f %.3f)', max($light, min($l + 0.08, 0.97)), $c * $sat, $h);
        }
        $palette[600] = sprintf('oklch(%.3f %.3f %.3f)', $l, $c, $h);
        foreach ([700 => 0.86, 800 => 0.74, 900 => 0.62, 950 => 0.48] as $shade => $f) {
            $palette[$shade] = sprintf('oklch(%.3f %.3f %.3f)', $l * $f, $c * $f, $h);
        }

        return $palette;
    }
}
