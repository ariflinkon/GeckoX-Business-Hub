<?php

use App\Http\Controllers\Api\LicenseWebhookController;
use App\Http\Controllers\Api\MobileAppController;
use App\Http\Controllers\Api\SmsDeviceController;
use App\Http\Controllers\Api\ToolApiController;
use App\Http\Middleware\AuthenticateAppToken;
use App\Http\Middleware\AuthenticateSmsDevice;
use Illuminate\Support\Facades\Route;

Route::get('ping', fn () => ['ok' => true, 'app' => 'geckox-website']);

// License Panel → website events (license.created/updated/renewed/…); signed with the webhook secret.
Route::post('license/webhook', LicenseWebhookController::class)
    ->middleware('throttle:120,1')->name('api.license.webhook');

// Online tools (docs/online-tools.md): signed calls from the tool's own server.
Route::post('tools/{tool}/session', [ToolApiController::class, 'session'])->middleware('throttle:300,1')->name('api.tools.session');
Route::post('tools/{tool}/access', [ToolApiController::class, 'access'])->middleware('throttle:600,1')->name('api.tools.access');
Route::post('tools/{tool}/devices', [ToolApiController::class, 'device'])->middleware('throttle:300,1')->name('api.tools.devices');
Route::post('tools/{tool}/devices/sign-out', [ToolApiController::class, 'signOutDevice'])->middleware('throttle:300,1')->name('api.tools.devices.sign-out');
Route::post('tools/{tool}/devices/release', [ToolApiController::class, 'releaseDevice'])->middleware('throttle:300,1')->name('api.tools.devices.release');
Route::post('tools/{tool}/releases', [ToolApiController::class, 'releases'])->middleware('throttle:300,1')->name('api.tools.releases');
Route::post('tools/{tool}/messages', [ToolApiController::class, 'messages'])->middleware('throttle:300,1')->name('api.tools.messages');
Route::post('tools/{tool}/messages/status', [ToolApiController::class, 'messageStatus'])->middleware('throttle:300,1')->name('api.tools.messages.status');
Route::post('tools/{tool}/branding', [ToolApiController::class, 'branding'])->middleware('throttle:300,1')->name('api.tools.branding');
Route::post('tools/{tool}/referral', [ToolApiController::class, 'referral'])->middleware('throttle:60,1')->name('api.tools.referral');

// Own SMS gateway: Android phones with a SIM fetch and send the site's SMS (docs/sms-gateway-api.md).
Route::prefix('sms/v1')->group(function () {
    Route::post('pair', [SmsDeviceController::class, 'pair'])->middleware('throttle:10,1')->name('api.sms.pair');
    Route::middleware([AuthenticateSmsDevice::class, 'throttle:120,1'])->group(function () {
        Route::post('heartbeat', [SmsDeviceController::class, 'heartbeat'])->name('api.sms.heartbeat');
        Route::post('messages/claim', [SmsDeviceController::class, 'claim'])->name('api.sms.claim');
        Route::post('messages/report', [SmsDeviceController::class, 'report'])->name('api.sms.report');
        Route::post('inbox', [SmsDeviceController::class, 'inbox'])->name('api.sms.inbox');
        Route::post('whatsapp/link', [SmsDeviceController::class, 'whatsappLink'])->name('api.sms.whatsapp-link');
    });
});

// GeckoX mobile app, business side (docs/mobile-app-api.md): an admin connects the phone from Outreach → Channel Settings → SMS → Connect a phone.
Route::prefix('app/v1')->group(function () {
    Route::post('pair', [MobileAppController::class, 'pair'])->middleware('throttle:10,1')->name('api.app.pair');
    Route::middleware([AuthenticateAppToken::class, 'throttle:120,1'])->group(function () {
        Route::get('me', [MobileAppController::class, 'me'])->name('api.app.me');
        Route::post('disconnect', [MobileAppController::class, 'disconnect'])->name('api.app.disconnect');
        Route::get('summary', [MobileAppController::class, 'summary'])->name('api.app.summary');
        Route::get('orders', [MobileAppController::class, 'orders'])->name('api.app.orders');
        Route::post('orders', [MobileAppController::class, 'createOrder'])->middleware('throttle:20,1')->name('api.app.orders.create');
        Route::get('orders/{number}', [MobileAppController::class, 'order'])->name('api.app.order');
        Route::post('orders/{number}/approve', [MobileAppController::class, 'approve'])->middleware('throttle:30,1')->name('api.app.order.approve');
        Route::post('orders/{number}/reject', [MobileAppController::class, 'reject'])->middleware('throttle:30,1')->name('api.app.order.reject');
        Route::post('orders/{number}/send-link', [MobileAppController::class, 'sendLink'])->middleware('throttle:20,1')->name('api.app.order.send-link');
        Route::get('catalog', [MobileAppController::class, 'catalog'])->name('api.app.catalog');
        Route::get('sms-devices', [MobileAppController::class, 'smsDevices'])->name('api.app.sms-devices');
        Route::post('sms-devices', [MobileAppController::class, 'addSmsDevice'])->middleware('throttle:10,1')->name('api.app.sms-devices.add');
        Route::post('sms-devices/{id}/unpair', [MobileAppController::class, 'unpairSmsDevice'])->whereNumber('id')->name('api.app.sms-devices.unpair');
        Route::get('customers', [MobileAppController::class, 'customers'])->name('api.app.customers');
        Route::get('campaigns', [MobileAppController::class, 'campaigns'])->name('api.app.campaigns');
    });
});
