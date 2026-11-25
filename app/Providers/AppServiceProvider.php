<?php

namespace App\Providers;

use App\Http\Middleware\HandleRedirects;
use App\Models\MenuItem;
use App\Models\Redirect;
use App\Models\Setting;
use App\Support\Menu;
use App\Support\Settings;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Settings::class);
    }

    public function boot(): void
    {
        Paginator::defaultView('pagination::tailwind');

        MenuItem::saved(fn () => Menu::flush());
        MenuItem::deleted(fn () => Menu::flush());
        Setting::saved(fn () => app(Settings::class)->flush());
        Redirect::saved(fn () => Cache::forget(HandleRedirects::CACHE_KEY));
        Redirect::deleted(fn () => Cache::forget(HandleRedirects::CACHE_KEY));

        // Force https links when the site is served behind Hostinger's proxy with APP_URL=https://…
        if (str_starts_with((string) config('app.url'), 'https://')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
    }
}
