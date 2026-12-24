<?php

namespace App\Providers;

use App\Filament\Support\LeanAssetManager;
use App\Http\Middleware\AllowLargeAdminUploads;
use App\Http\Middleware\HandleRedirects;
use App\Models\Campaign;
use App\Models\CareerOpening;
use App\Models\Category;
use App\Models\Client;
use App\Models\Coupon;
use App\Models\Faq;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Plan;
use App\Models\PopupCampaign;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductNiche;
use App\Models\Project;
use App\Models\Redirect;
use App\Models\Service;
use App\Models\Setting;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Services\Mail\MailSetup;
use App\Services\Marketing\Contacts;
use App\Services\ToolFace;
use App\Support\AdminCache;
use App\Support\IconSprite;
use App\Support\Menu;
use App\Support\PageCache;
use App\Support\Settings;
use Filament\Support\Assets\AssetManager;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Settings::class);
        $this->app->scoped(IconSprite::class);
        $this->app->scoped(ToolFace::class);
        // Registered after Filament's own binding, so the panel uses the lighter asset list.
        $this->app->scoped(AssetManager::class, fn () => new LeanAssetManager);
        // The admin's mail setup (Outreach → Channel Settings → Email: SMTP, PHP mail or the five API providers with
        // failover), read only when the site first sends mail.
        $this->app->afterResolving('mail.manager', function ($mail) {
            MailSetup::register($mail);
            MailSetup::apply();
        });
    }

    public function boot(): void
    {
        Paginator::defaultView('pagination::tailwind');
        config(['livewire.temporary_file_upload.middleware' => ['throttle:60,1', AllowLargeAdminUploads::class]]);

        foreach (AdminCache::WATCH as $model) {
            $model::saved(fn () => AdminCache::bump());
            $model::deleted(fn () => AdminCache::bump());
        }
        MenuItem::saved(fn () => Menu::flush());
        MenuItem::deleted(fn () => Menu::flush());
        Setting::saved(fn () => app(Settings::class)->flush());
        Redirect::saved(fn () => Cache::forget(HandleRedirects::CACHE_KEY));
        Redirect::deleted(fn () => Cache::forget(HandleRedirects::CACHE_KEY));

        Contacts::listen();

        // Any change to what visitors see rebuilds the cached pages (orders, leads and users do not).
        foreach ([Campaign::class, CareerOpening::class, Category::class, Client::class, Coupon::class,
            Faq::class, MenuItem::class, Page::class, Plan::class, PopupCampaign::class, Post::class, Product::class,
            ProductCategory::class, ProductNiche::class, Project::class, Redirect::class, Service::class, Setting::class,
            TeamMember::class, Testimonial::class] as $model) {
            $model::saved(fn () => PageCache::flush());
            $model::deleted(fn () => PageCache::flush());
        }

        // Force https links when the site is served behind Hostinger's proxy with APP_URL=https://…
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
