<?php

use App\Models\License;
use App\Models\SmsDevice;
use App\Models\TrackingEvent;
use App\Services\CartRecovery;
use App\Services\CatalogSync;
use App\Services\FontKit;
use App\Services\Marketing\Campaigns;
use App\Services\Marketing\Contacts;
use App\Services\OrderFulfillment;
use App\Services\Renewals;
use App\Services\SmsGateway;
use App\Services\StoreApi;
use App\Services\UsdRate;
use App\Services\WhatsappRunner;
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

// Built-in WhatsApp server: the per-minute cron keeps it running on the website's own hosting (docs/whatsapp-gateway-api.md).
Artisan::command('geckox:whatsapp {--install-node : Download Node.js into storage/app/node} {--stop : Stop the built-in servers}', function (WhatsappRunner $runner) {
    if ($this->option('install-node')) {
        $this->info('Node.js installed: '.$runner->installNode());

        return;
    }
    if ($this->option('stop')) {
        foreach (SmsDevice::where('channel', 'whatsapp')->where('runs_here', true)->get() as $d) {
            $this->line($d->name.': '.($runner->stop($d) ? 'stopped' : 'not running'));
        }

        return;
    }
    foreach ($runner->tick() as $id => $state) {
        $this->line("WhatsApp server #$id: $state");
    }
})->purpose('Start, watch and restart the built-in WhatsApp server');

Artisan::command('geckox:license-reminders', function (Renewals $renewals) {
    // At the reminder points set in Admin: e-mail (License settings) and SMS / WhatsApp (SMS settings).
    $r = $renewals->run();
    $this->info("{$r['emails']} e-mails, {$r['texts']} texts");
})->purpose('Renewal reminders before licenses end');

Artisan::command('geckox:cart-recovery', function (CartRecovery $carts) {
    $r = $carts->run();
    $this->info("Cart recovery: {$r['emails']} e-mails, {$r['sms']} SMS, {$r['bought']} bought elsewhere, {$r['lost']} marked lost");
})->purpose('Send the reminder steps for unfinished checkouts');

// Hostinger: one cron line runs this every minute (see DEPLOY.md → Cron).
Schedule::command('geckox:sms-maintain')->everyMinute()->withoutOverlapping();
Schedule::command('geckox:retry-licenses')->everyTenMinutes()->withoutOverlapping();
Schedule::command('geckox:marketing')->everyMinute()->withoutOverlapping();
Schedule::command('geckox:whatsapp')->everyMinute()->withoutOverlapping(5);
Schedule::command('geckox:cart-recovery')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('model:prune', ['--model' => [TrackingEvent::class]])->daily()->withoutOverlapping();
Schedule::command('geckox:sync-catalog')->hourly()->withoutOverlapping()
    ->when(fn () => (bool) setting('license.auto_sync_catalog', true) && setting('license.driver', 'store') === 'store');
Schedule::command('geckox:usd-rate')->dailyAt('06:00')->timezone((string) setting('general.timezone', 'Asia/Dhaka'))->withoutOverlapping()
    ->when(fn () => (bool) setting('payment.usd_auto', true));
Schedule::command('geckox:license-reminders')->dailyAt('10:00')->timezone((string) setting('general.timezone', 'Asia/Dhaka'))->withoutOverlapping();
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping()
    ->when(fn () => config('queue.default') !== 'sync');

Artisan::command('geckox:usd-rate {--now : Run even if automatic updates are off and accept a big change}', function (UsdRate $usd) {
    $r = $usd->refresh(manual: (bool) $this->option('now'));
    $r['ok'] ? $this->info('USD rate: '.$r['message']) : $this->warn('USD rate: '.$r['message']);
})->purpose('Update the Taka-per-dollar rate from the market (runs daily)');

Artisan::command('geckox:fonts', function () {
    $error = app(FontKit::class)->rebuild();
    $error ? $this->error('Fonts not copied: '.$error) : $this->info('Fonts copied to public/'.FontKit::dir().'.');

    return $error ? 1 : 0;
})->purpose('Copy the fonts picked in Admin → Appearance to this site');

Artisan::command('geckox:marketing', function (Campaigns $campaigns) {
    $r = $campaigns->tick();
    $this->info("Campaigns started {$r['started']}, automation messages {$r['automated']}, e-mails sent {$r['emails']}, SMS/WhatsApp handed over {$r['texts']}, e-mails waiting {$r['waiting']}.");
})->purpose('Send marketing campaigns and automations (every minute)');

Artisan::command('geckox:contacts', function (Contacts $contacts) {
    $this->info('New contacts: '.$contacts->backfill());
})->purpose('Build the contact list from accounts, orders, subscribers, enquiries and carts (safe to run again)');
