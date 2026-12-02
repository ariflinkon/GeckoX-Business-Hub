<?php

use App\Http\Controllers\Api\LicenseWebhookController;
use App\Http\Controllers\Api\SmsDeviceController;
use App\Http\Middleware\AuthenticateSmsDevice;
use Illuminate\Support\Facades\Route;

Route::get('ping', fn () => ['ok' => true, 'app' => 'geckox-website']);

// License Panel → website events (license.created/updated/renewed/…); signed with the webhook secret.
Route::post('license/webhook', LicenseWebhookController::class)
    ->middleware('throttle:120,1')->name('api.license.webhook');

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
