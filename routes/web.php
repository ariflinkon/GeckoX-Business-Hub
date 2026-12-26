<?php

use App\Http\Controllers\Admin\LicensePanelSignInController;
use App\Http\Controllers\Admin\LicenseServerController;
use App\Http\Controllers\Site\AccountController;
use App\Http\Controllers\Site\AppDownloadController;
use App\Http\Controllers\Site\BusinessController;
use App\Http\Controllers\Site\CheckoutController;
use App\Http\Controllers\Site\ContentController;
use App\Http\Controllers\Site\EmailVerificationController;
use App\Http\Controllers\Site\FormController;
use App\Http\Controllers\Site\MarketingController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\PortalController;
use App\Http\Controllers\Site\PromoController;
use App\Http\Controllers\Site\QuoteController;
use App\Http\Controllers\Site\SearchController;
use App\Http\Controllers\Site\SecurityController;
use App\Http\Controllers\Site\SeoController;
use App\Http\Controllers\Site\SetupController;
use App\Http\Controllers\Site\SocialAuthController;
use App\Http\Controllers\Site\SupportController;
use App\Http\Controllers\Site\TenderController;
use App\Http\Controllers\Site\ToolController;
use App\Http\Middleware\SetCurrency;
use App\Models\AppRelease;
use App\Models\Product;
use App\Support\Currency;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Old admin addresses (bookmarks, old e-mails, the app): E-mail templates, E-mail settings and Mobile app moved into
// Outreach → Templates and Outreach → Channel Settings.
Route::prefix(trim((string) config('geckox.admin_path', 'panel'), '/'))->group(function () {
    $admin = '/'.trim((string) config('geckox.admin_path', 'panel'), '/');
    Route::redirect('email-templates', $admin.'/outreach-templates?tab=email', 301);
    Route::get('email-templates/{id}/edit', fn (string $id) => redirect($admin.'/outreach-templates/'.$id.'/edit', 301))->whereNumber('id');
    Route::redirect('mail-settings', $admin.'/outreach-settings?channel=email', 301);
    // Site Log's screens moved into its own page under Products.
    Route::get('site-log/{page?}', function (Request $request, string $page = '') use ($admin) {
        $id = Product::where('license_product_code', 'geckox-sitelog')->value('id');
        $query = $request->getQueryString();

        return redirect($admin.'/software'.($id ? "/$id".($page === '' ? '' : "/$page") : '').($query ? "?$query" : ''));
    })->whereIn('page', ['customers', 'ai-log', 'releases', 'settings']);
    Route::redirect('mobile-app', $admin.'/outreach-settings?channel=sms', 301);
});

Route::get('sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [SeoController::class, 'robots']);

Route::middleware('site')->group(function () {
    Route::get('setup', [SetupController::class, 'show'])->middleware('signed')->name('setup');
    Route::post('setup', [SetupController::class, 'store'])->middleware(['signed', 'throttle:5,1']);

    Route::get('/', [PageController::class, 'home'])->name('home');
    Route::get('search', SearchController::class)->name('search')->middleware('throttle:60,1');

    Route::get('services', [ContentController::class, 'services'])->name('services.index');
    Route::get('services/{slug}', [ContentController::class, 'service'])->name('services.show');
    Route::get('products', [ContentController::class, 'products'])->name('products.index');
    Route::get('tools', [ContentController::class, 'products'])->defaults('menu', 'tools')->name('tools.index');
    // Free preview of the Tender tool (its product page is /tenders).
    Route::get('tenders/all', [TenderController::class, 'index'])->middleware('throttle:60,1')->name('tenders.index');
    Route::get('tenders/notice/{tender}', [TenderController::class, 'show'])->whereNumber('tender')->middleware('throttle:60,1')->name('tenders.show');
    // The newest published app of an online tool (Admin → Products → Site Log → App releases).
    Route::get('downloads/{product}/{platform}', AppDownloadController::class)->where('product', '[a-z0-9-]{2,16}')->whereIn('platform', array_keys(AppRelease::PLATFORMS))->middleware('throttle:30,1')->name('app.download');
    // An online tool's "Packages" link (config/tools.php).
    Route::get('tools/{tool}/plans', [ToolController::class, 'plans'])->middleware('throttle:30,1')->name('tools.plans');
    Route::get('tools/{tool}/close', [ToolController::class, 'close'])->middleware('throttle:30,1')->name('tools.close');
    // Product pages moved to geckox.net/<slug>; old /products/<slug> links keep working with a permanent redirect.
    Route::get('products/{slug}', [ContentController::class, 'legacyProduct'])->name('products.legacy');
    Route::get('work', [ContentController::class, 'work'])->name('work.index');
    Route::get('work/{slug}', [ContentController::class, 'project'])->name('work.show');
    Route::get('blog', [ContentController::class, 'blog'])->name('blog.index');
    Route::get('blog/category/{slug}', [ContentController::class, 'blog'])->name('blog.category');
    Route::get('blog/{slug}', [ContentController::class, 'post'])->name('blog.show');
    Route::get('careers', [ContentController::class, 'careers'])->name('careers.index');
    Route::get('careers/{slug}', [ContentController::class, 'career'])->name('careers.show');

    Route::post('leads', [FormController::class, 'lead'])->middleware('throttle:10,1')->name('leads.store');
    Route::post('subscribe', [FormController::class, 'subscribe'])->middleware('throttle:10,1')->name('subscribe');
    Route::post('careers/{slug}/apply', [FormController::class, 'apply'])->middleware('throttle:5,1')->name('careers.apply');

    Route::get('checkout/{plan}', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('checkout/{plan}', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
    Route::post('checkout/{plan}/save', [CheckoutController::class, 'capture'])->middleware('throttle:30,1')->name('checkout.capture');
    Route::get('checkout/continue/{token}', [CheckoutController::class, 'recover'])->middleware('throttle:30,1')->name('cart.recover');
    Route::match(['get', 'post'], 'checkout/continue/{token}/stop', [CheckoutController::class, 'stopReminders'])->middleware('throttle:30,1')->name('cart.stop');
    // Marketing e-mails: open pixel, tracked links, unsubscribe (one-click POST from mail apps too).
    Route::get('m/o/{token}.gif', [MarketingController::class, 'open'])->name('marketing.open');
    Route::get('m/s/{code}', [MarketingController::class, 'short'])->where('code', '[A-Za-z0-9]{13}')->middleware('throttle:60,1')->name('marketing.short');
    Route::get('m/c/{token}', [MarketingController::class, 'click'])->middleware('throttle:60,1')->name('marketing.click');
    Route::match(['get', 'post'], 'm/u/{token}', [MarketingController::class, 'unsubscribe'])->middleware('throttle:30,1')->name('marketing.unsubscribe');
    Route::get('q/{token}', [QuoteController::class, 'show'])->middleware('throttle:60,1')->name('quotes.show');
    Route::post('q/{token}/accept', [QuoteController::class, 'accept'])->middleware('throttle:10,1')->name('quotes.accept');
    Route::post('q/{token}/decline', [QuoteController::class, 'decline'])->middleware('throttle:10,1')->name('quotes.decline');
    Route::post('q/{token}/pay', [QuoteController::class, 'pay'])->middleware('throttle:10,1')->name('quotes.pay');
    Route::get('orders/{order}', [CheckoutController::class, 'order'])->name('orders.show');
    Route::get('p/{token}', [CheckoutController::class, 'payLink'])->where('token', '[A-Za-z0-9]{10}')->middleware('throttle:20,1')->name('orders.pay');
    Route::get('orders/{order}/invoice', [CheckoutController::class, 'invoice'])->name('orders.invoice');
    Route::match(['get', 'post'], 'payment/eps/{status}', [CheckoutController::class, 'epsCallback'])
        ->whereIn('status', ['success', 'fail', 'cancel'])->name('payment.eps.callback');

    // Popup campaigns: view / click counts, and a coupon applied from a popup (kept for the next checkout).
    Route::post('promo/{popup}/hit', [PromoController::class, 'hit'])->whereNumber('popup')->middleware('throttle:60,1')->name('promo.hit');
    Route::get('coupon/{code}', [PromoController::class, 'apply'])->where('code', '[A-Za-z0-9_\-]{1,40}')->middleware('throttle:30,1')->name('coupon.apply');

    // ৳ / ₹ / $ switch: remembered in the session and a cookie (App\Support\Currency).
    Route::get('currency/{currency}', function (Request $request, string $currency) {
        if ($code = Currency::normalize($currency)) {
            SetCurrency::remember($request, $code);
        }

        return back();
    })->name('currency');

    Route::get('license-sso', LicensePanelSignInController::class)->middleware('throttle:20,1')->name('license-sso');
    Route::get('renew/{license}', [PortalController::class, 'quickRenew'])->where('license', 'LIC-[A-Za-z0-9]+')->middleware('throttle:20,1')->name('renew.quick');
    Route::get('account/sign-in/{user}', [AccountController::class, 'magic'])->whereNumber('user')->middleware('throttle:10,1')->name('account.magic');

    Route::middleware('guest')->group(function () {
        Route::get('login', [AccountController::class, 'login'])->name('login');
        Route::post('login', [AccountController::class, 'authenticate'])->middleware('throttle:8,1');
        Route::get('register', [AccountController::class, 'register'])->name('register');
        Route::post('register', [AccountController::class, 'storeRegistration'])->middleware('throttle:5,1');
        Route::get('forgot-password', [AccountController::class, 'forgot'])->name('password.request');
        Route::post('forgot-password', [AccountController::class, 'sendReset'])->middleware('throttle:5,1')->name('password.email');
        Route::get('auth/{provider}', [SocialAuthController::class, 'redirect'])->whereIn('provider', ['google', 'facebook'])->middleware('throttle:20,1')->name('social.redirect');
        Route::get('reset-password/{token}', [AccountController::class, 'resetForm'])->name('password.reset');
        Route::post('reset-password', [AccountController::class, 'reset'])->name('password.update');
    });
    // Google / Facebook send the person back here (also when already signed in on another tab).
    Route::get('auth/{provider}/callback', [SocialAuthController::class, 'callback'])->whereIn('provider', ['google', 'facebook'])->middleware('throttle:20,1')->name('social.callback');

    // E-mail verification (only asked for when Outreach → Channel Settings → Email requires it).
    Route::get('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])->whereNumber('id')->middleware('throttle:10,1')->name('verification.verify');
    Route::middleware('auth')->group(function () {
        Route::get('account/second-step', [SecurityController::class, 'ask'])->name('second-step');
        Route::post('account/second-step', [SecurityController::class, 'answer'])->middleware('throttle:10,1')->name('second-step.answer');
        Route::get('account/verify-email', [EmailVerificationController::class, 'notice'])->name('verification.notice');
        Route::post('account/verify-email', [EmailVerificationController::class, 'resend'])->middleware('throttle:4,1')->name('verification.send');
    });

    Route::middleware(['auth', 'verified.when_required'])->group(function () {
        // Every "Open" button of an online tool, with its first setup when that is still to do.
        Route::get('tools/{tool}/start', [ToolController::class, 'start'])->middleware('throttle:30,1')->name('tools.start');
        Route::post('tools/{tool}/start', [ToolController::class, 'storeSetup'])->middleware('throttle:15,1')->name('tools.setup');
        // An online tool sends its visitors here to sign in with the website account.
        Route::get('tools/{tool}/open', [ToolController::class, 'open'])->middleware('throttle:30,1')->name('tools.open');
        // Customer portal
        Route::get('account', [PortalController::class, 'dashboard'])->name('account.dashboard');
        // Subscriptions and licenses are separate lists of the same records (License::soldAsSubscription()).
        Route::get('account/subscriptions', [PortalController::class, 'subscriptions'])->name('portal.subscriptions');
        Route::get('account/subscriptions/{license}', [PortalController::class, 'license'])->where('license', 'LIC-[A-Za-z0-9]+')->name('portal.subscription');
        Route::get('account/licenses', [PortalController::class, 'licenses'])->name('portal.licenses');
        Route::get('account/licenses/{license}', [PortalController::class, 'license'])->where('license', 'LIC-[A-Za-z0-9]+')->name('portal.license');
        Route::post('account/licenses/{license}/reset-key', [PortalController::class, 'resetKey'])->middleware('throttle:5,1')->name('portal.license.reset');
        Route::post('account/licenses/{license}/devices/{device}/release', [PortalController::class, 'releaseDevice'])->whereNumber('device')->middleware('throttle:10,1')->name('portal.device.release');
        Route::post('account/refresh', [PortalController::class, 'refresh'])->middleware('throttle:6,1')->name('portal.refresh');
        Route::get('account/orders', [PortalController::class, 'orderList'])->name('portal.orders');
        Route::get('account/support', [SupportController::class, 'index'])->name('portal.support');
        Route::get('account/support/new', [SupportController::class, 'create'])->name('portal.support.create');
        Route::post('account/support', [SupportController::class, 'store'])->middleware('throttle:6,1')->name('portal.support.store');
        Route::get('account/support/{ticket:number}', [SupportController::class, 'show'])->where('ticket', 'T-[A-Z0-9]+')->name('portal.support.show');
        Route::post('account/support/{ticket:number}/reply', [SupportController::class, 'reply'])->where('ticket', 'T-[A-Z0-9]+')->middleware('throttle:10,1')->name('portal.support.reply');
        Route::post('account/support/{ticket:number}/close', [SupportController::class, 'close'])->where('ticket', 'T-[A-Z0-9]+')->name('portal.support.close');
        Route::get('account/support/{ticket:number}/files/{message}', [SupportController::class, 'file'])->where('ticket', 'T-[A-Z0-9]+')->whereNumber('message')->name('portal.support.file');
        Route::get('account/profile', [PortalController::class, 'profile'])->name('portal.profile');
        Route::post('account/profile', [PortalController::class, 'updateProfile'])->middleware('throttle:10,1')->name('portal.profile.update');
        Route::post('account/password', [PortalController::class, 'updatePassword'])->middleware('throttle:5,1')->name('portal.password.update');
        Route::get('account/business', [BusinessController::class, 'show'])->name('portal.business');
        Route::post('account/business', [BusinessController::class, 'update'])->middleware('throttle:10,1')->name('portal.business.update');
        Route::get('account/business/{picture}', [BusinessController::class, 'picture'])->whereIn('picture', ['logo', 'signature'])->name('portal.business.picture');
        Route::get('account/security', [SecurityController::class, 'show'])->name('portal.security');
        Route::post('account/security/two-step', [SecurityController::class, 'enable'])->middleware('throttle:10,1')->name('portal.security.enable');
        Route::post('account/security/two-step/off', [SecurityController::class, 'disable'])->middleware('throttle:10,1')->name('portal.security.disable');
        Route::post('account/security/devices', [SecurityController::class, 'endOthers'])->middleware('throttle:5,1')->name('portal.security.devices');
        Route::post('logout', [AccountController::class, 'logout'])->name('logout');
        Route::get('license-server', LicenseServerController::class)->middleware('throttle:20,1')->name('license-server');
    });

    // Admin-built pages: /about, /contact, /studio, /technology, /privacy-policy, campaign landing pages…
    Route::get('{slug}', [PageController::class, 'show'])->where('slug', '(?!admin|auth/|coupon/|promo/|license-server|license-sso|livewire|filament|api/|uploads/|build/|storage/)[A-Za-z0-9\-_/]+')->name('page');
});
