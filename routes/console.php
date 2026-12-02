<?php

use App\Models\License;
use App\Services\CatalogSync;
use App\Services\OrderFulfillment;
use App\Services\SmsGateway;
use App\Services\StoreApi;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('geckox:sync-catalog', function (CatalogSync $sync, StoreApi $api) {
    if (! $api->configured()) {
        return $this->warn('Store API key not set (Admin → Settings → License server).');
    }
    $s = $sync->run();
    $this->info("Products: {$s['created']} new, {$s['updated']} updated, {$s['hidden']} hidden · plans: {$s['plans_created']} new");
})->purpose('Pull products and plans from the license server');

Artisan::command('geckox:retry-licenses', function (OrderFulfillment $f) {
    $this->info($f->retryPending().' license deliveries completed on retry');
})->purpose('Retry paid orders whose license could not be delivered');

Artisan::command('geckox:sms-maintain', function (SmsGateway $sms) {
    $r = $sms->maintain();
    $this->info("SMS: {$r['released']} put back in the queue, {$r['expired']} expired");
})->purpose('Re-queue SMS a phone did not report on and expire old ones');

Artisan::command('geckox:license-reminders', function (\App\Services\Renewals $renewals) {
    // At the reminder points set in Admin: e-mail (License settings) and SMS / WhatsApp (SMS settings).
    $r = $renewals->run();
    $this->info("{$r['emails']} e-mails, {$r['texts']} texts");
})->purpose('Renewal reminders before licenses end');

Artisan::command('geckox:cart-recovery', function (\App\Services\CartRecovery $carts) {
    $r = $carts->run();
    $this->info("Cart recovery: {$r['emails']} e-mails, {$r['sms']} SMS, {$r['bought']} bought elsewhere, {$r['lost']} marked lost");
})->purpose('Send the reminder steps for unfinished checkouts');

// Hostinger: one cron line runs this every minute (see DEPLOY.md → Cron).
Schedule::command('geckox:sms-maintain')->everyMinute()->withoutOverlapping();
Schedule::command('geckox:retry-licenses')->everyTenMinutes()->withoutOverlapping();
Schedule::command('geckox:marketing')->everyMinute()->withoutOverlapping();
Schedule::command('geckox:cart-recovery')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('model:prune', ['--model' => [\App\Models\TrackingEvent::class]])->daily()->withoutOverlapping();
Schedule::command('geckox:sync-catalog')->hourly()->withoutOverlapping()
    ->when(fn () => (bool) setting('license.auto_sync_catalog', true) && setting('license.driver', 'store') === 'store');
Schedule::command('geckox:usd-rate')->dailyAt('06:00')->timezone((string) setting('general.timezone', 'Asia/Dhaka'))->withoutOverlapping()
    ->when(fn () => (bool) setting('payment.usd_auto', true));
Schedule::command('geckox:license-reminders')->dailyAt('10:00')->timezone((string) setting('general.timezone', 'Asia/Dhaka'))->withoutOverlapping();
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping()
    ->when(fn () => config('queue.default') !== 'sync');

Artisan::command('geckox:usd-rate {--now : Run even if automatic updates are off and accept a big change}', function (\App\Services\UsdRate $usd) {
    $r = $usd->refresh(manual: (bool) $this->option('now'));
    $r['ok'] ? $this->info('USD rate: '.$r['message']) : $this->warn('USD rate: '.$r['message']);
})->purpose('Update the Taka-per-dollar rate from the market (runs daily)');

Artisan::command('geckox:fonts', function () {
    $error = app(\App\Services\FontKit::class)->rebuild();
    $error ? $this->error('Fonts not copied: '.$error) : $this->info('Fonts copied to public/'.\App\Services\FontKit::dir().'.');

    return $error ? 1 : 0;
})->purpose('Copy the fonts picked in Admin → Appearance to this site');

Artisan::command('geckox:marketing', function (\App\Services\Marketing\Campaigns $campaigns) {
    $r = $campaigns->tick();
    $this->info("Campaigns started {$r['started']}, automation messages {$r['automated']}, e-mails sent {$r['emails']}, SMS/WhatsApp handed over {$r['texts']}, e-mails waiting {$r['waiting']}.");
})->purpose('Send marketing campaigns and automations (every minute)');

Artisan::command('geckox:contacts', function (\App\Services\Marketing\Contacts $contacts) {
    $this->info('New contacts: '.$contacts->backfill());
})->purpose('Build the contact list from accounts, orders, subscribers, enquiries and carts (safe to run again)');
