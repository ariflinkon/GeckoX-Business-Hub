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
        $this->app->scoped(\App\Support\IconSprite::class);
    }

    public function boot(): void
    {
        Paginator::defaultView('pagination::tailwind');

        foreach (\App\Support\AdminCache::WATCH as $model) {
            $model::saved(fn () => \App\Support\AdminCache::bump());
            $model::deleted(fn () => \App\Support\AdminCache::bump());
        }
        MenuItem::saved(fn () => Menu::flush());
        MenuItem::deleted(fn () => Menu::flush());
        Setting::saved(fn () => app(Settings::class)->flush());
        Redirect::saved(fn () => Cache::forget(HandleRedirects::CACHE_KEY));
        Redirect::deleted(fn () => Cache::forget(HandleRedirects::CACHE_KEY));

        \App\Services\Marketing\Contacts::listen();

        // Any change to what visitors see rebuilds the cached pages (orders, leads and users do not).
        foreach ([\App\Models\Campaign::class, \App\Models\CareerOpening::class, \App\Models\Category::class, \App\Models\Client::class, \App\Models\Coupon::class,
            \App\Models\Faq::class, \App\Models\MenuItem::class, \App\Models\Page::class, \App\Models\Plan::class, \App\Models\Post::class, \App\Models\Product::class,
            \App\Models\ProductCategory::class, \App\Models\Project::class, \App\Models\Redirect::class, \App\Models\Service::class, \App\Models\Setting::class,
            \App\Models\TeamMember::class, \App\Models\Testimonial::class] as $model) {
            $model::saved(fn () => \App\Support\PageCache::flush());
            $model::deleted(fn () => \App\Support\PageCache::flush());
        }

        // Force https links when the site is served behind Hostinger's proxy with APP_URL=https://…
        if (str_starts_with((string) config('app.url'), 'https://')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
    }
}
