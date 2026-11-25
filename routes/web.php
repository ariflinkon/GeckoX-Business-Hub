<?php

use App\Http\Controllers\Site\AccountController;
use App\Http\Controllers\Site\CheckoutController;
use App\Http\Controllers\Site\ContentController;
use App\Http\Controllers\Site\FormController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\SeoController;
use App\Http\Controllers\Site\SetupController;
use Illuminate\Support\Facades\Route;

Route::get('sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [SeoController::class, 'robots']);

Route::middleware('site')->group(function () {
    Route::get('setup', [SetupController::class, 'show'])->middleware('signed')->name('setup');
    Route::post('setup', [SetupController::class, 'store'])->middleware(['signed', 'throttle:5,1']);

    Route::get('/', [PageController::class, 'home'])->name('home');

    Route::get('services', [ContentController::class, 'services'])->name('services.index');
    Route::get('services/{slug}', [ContentController::class, 'service'])->name('services.show');
    Route::get('products', [ContentController::class, 'products'])->name('products.index');
    Route::get('products/{slug}', [ContentController::class, 'product'])->name('products.show');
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
    Route::get('orders/{order}', [CheckoutController::class, 'order'])->name('orders.show');
    Route::get('orders/{order}/invoice', [CheckoutController::class, 'invoice'])->name('orders.invoice');
    Route::match(['get', 'post'], 'payment/eps/{status}', [CheckoutController::class, 'epsCallback'])
        ->whereIn('status', ['success', 'fail', 'cancel'])->name('payment.eps.callback');

    Route::get('currency/{currency}', function (string $currency) {
        session(['currency' => in_array($currency, ['BDT', 'USD'], true) ? $currency : null]);

        return back();
    })->name('currency');

    Route::middleware('guest')->group(function () {
        Route::get('login', [AccountController::class, 'login'])->name('login');
        Route::post('login', [AccountController::class, 'authenticate'])->middleware('throttle:8,1');
        Route::get('register', [AccountController::class, 'register'])->name('register');
        Route::post('register', [AccountController::class, 'storeRegistration'])->middleware('throttle:5,1');
        Route::get('forgot-password', [AccountController::class, 'forgot'])->name('password.request');
        Route::post('forgot-password', [AccountController::class, 'sendReset'])->middleware('throttle:5,1')->name('password.email');
        Route::get('reset-password/{token}', [AccountController::class, 'resetForm'])->name('password.reset');
        Route::post('reset-password', [AccountController::class, 'reset'])->name('password.update');
    });
    Route::middleware('auth')->group(function () {
        Route::get('account', [AccountController::class, 'dashboard'])->name('account.dashboard');
        Route::post('logout', [AccountController::class, 'logout'])->name('logout');
    });

    // Admin-built pages: /about, /contact, /studio, /technology, /privacy-policy, campaign landing pages…
    Route::get('{slug}', [PageController::class, 'show'])->where('slug', '(?!admin|livewire|filament|api/|uploads/|build/|storage/)[A-Za-z0-9\-_/]+')->name('page');
});
