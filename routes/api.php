<?php

use Illuminate\Support\Facades\Route;

Route::get('ping', fn () => ['ok' => true, 'app' => 'geckox-website']);

// License Panel → website events (license.created/updated/renewed/…); signed with the webhook secret.
Route::post('license/webhook', \App\Http\Controllers\Api\LicenseWebhookController::class)
    ->middleware('throttle:120,1')->name('api.license.webhook');

// Own SMS gateway: Android phones with a SIM fetch and send the site's SMS (docs/sms-gateway-api.md).
Route::prefix('sms/v1')->group(function () {
    Route::post('pair', [\App\Http\Controllers\Api\SmsDeviceController::class, 'pair'])->middleware('throttle:10,1')->name('api.sms.pair');
    Route::middleware([\App\Http\Middleware\AuthenticateSmsDevice::class, 'throttle:120,1'])->group(function () {
        Route::post('heartbeat', [\App\Http\Controllers\Api\SmsDeviceController::class, 'heartbeat'])->name('api.sms.heartbeat');
        Route::post('messages/claim', [\App\Http\Controllers\Api\SmsDeviceController::class, 'claim'])->name('api.sms.claim');
        Route::post('messages/report', [\App\Http\Controllers\Api\SmsDeviceController::class, 'report'])->name('api.sms.report');
        Route::post('inbox', [\App\Http\Controllers\Api\SmsDeviceController::class, 'inbox'])->name('api.sms.inbox');
    });
});
