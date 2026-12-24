<?php

use App\Models\SmsDevice;
use App\Models\TrackingEvent;
use App\Services\CartRecovery;
use App\Services\CatalogSync;
use App\Services\CustomerNames;
use App\Services\FontKit;
use App\Services\Marketing\Campaigns;
use App\Services\Marketing\Contacts;
use App\Services\OrderFulfillment;
use App\Services\OrderLifecycle;
use App\Services\SmsGateway;
use App\Services\StoreApi;
use App\Services\ToolFonts;
use App\Services\ToolMessages;
use App\Services\ToolPrices;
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
        return $this->warn('Store API key not set (Admin → System Settings → License server).');
    }
    $s = $sync->run();
    $this->info("Products: {$s['created']} new, {$s['updated']} updated, {$s['hidden']} hidden · plans: {$s['plans_created']} new");
})->purpose('Pull products and plans from the license server');

Artisan::command('geckox:tool-prices', function (ToolPrices $prices) {
    foreach (array_keys(array_filter((array) config('tools'), fn (array $tool) => $tool['prices'] ?? false)) as $code) {
        $r = $prices->sync($code);
        $r === null ? $this->warn("$code: no answer, prices stay as they are") : $this->info("$code: {$r['new']} new, {$r['changed']} changed, {$r['hidden']} hidden");
    }
})->purpose('Copy the price table of tools that keep their own');

Artisan::command('geckox:retry-licenses', function (OrderFulfillment $f) {
    $this->info($f->retryPending().' license deliveries completed on retry');
})->purpose('Retry paid orders whose license could not be delivered');

Artisan::command('orders:cancel-expired-pending', function (OrderLifecycle $orders) {
    if (! $orders->timeout()) {
        return $this->line('Unpaid orders are never cancelled automatically (Admin → Payments → "Cancel unpaid orders after" is 0).');
    }
    $r = $orders->expire();
    $this->info("Unpaid orders older than {$orders->timeout()} minutes: {$r['cancelled']} cancelled, {$r['paid']} found paid at EPS");
})->purpose('Cancel online orders left unpaid longer than the timeout in Admin → Payments (like WooCommerce)');

Artisan::command('geckox:fix-customer-names {--dry-run : Only list what would change} {--no-push : Do not send corrected profiles to the license server} {--all : Send every customer with a license or paid order to the license server}', function (CustomerNames $names) {
    $r = $names->fix(dryRun: (bool) $this->option('dry-run'), push: ! $this->option('no-push'), pushAll: (bool) $this->option('all'));
    foreach ($r['changes'] as $line) {
        $this->line($line);
    }
    $this->info(($this->option('dry-run') ? 'Would fix' : 'Fixed')." {$r['users']} accounts and {$r['contacts']} contacts; {$r['pushed']} sent to the license server".($r['failed'] ? ", {$r['failed']} failed" : '').'.');
})->purpose('One-time clean-up: keep the person\'s name and the business name apart on accounts, contacts and the license server');

Artisan::command('geckox:sms-maintain', function (SmsGateway $sms) {
    $r = $sms->maintain();
    $this->info("SMS: {$r['released']} put back in the queue, {$r['expired']} expired");
})->purpose('Re-queue SMS a phone did not report on and expire old ones');

Artisan::command('geckox:tool-mail', function (ToolMessages $messages) {
    $this->info($messages->sendMail().' e-mails sent for online tools');
})->purpose('Send the e-mails that online tools asked for');

// Built-in WhatsApp server: the per-minute cron keeps it running on the website's own hosting (docs/whatsapp-gateway-api.md).
Artisan::command('geckox:whatsapp {--stop : Switch the built-in servers off until the next run}', function (WhatsappRunner $runner) {
    if ($this->option('stop')) {
        foreach (SmsDevice::where('channel', 'whatsapp')->where('runs_here', true)->get() as $d) {
            $runner->disable($d);
            $this->line($d->name.': stopping');
        }

        return;
    }
    foreach ($runner->tick() as $id => $state) {
        $this->line("WhatsApp server #$id: $state");
    }
    $this->line('Keep-alive cron job (hPanel, every minute): '.WhatsappRunner::cronCommand());
})->purpose('Prepare the built-in WhatsApp servers for whatsapp-server/run.sh and report their state');

Artisan::command('geckox:cart-recovery', function (CartRecovery $carts) {
    $r = $carts->run();
    $this->info("Cart recovery: {$r['emails']} e-mails, {$r['sms']} SMS, {$r['bought']} bought elsewhere, {$r['lost']} marked lost");
})->purpose('Send the reminder steps for unfinished checkouts');

// Hostinger: one cron line runs this every minute (see DEPLOY.md → Cron).
// Hostinger turns off proc_open, so the scheduler cannot start tasks as separate processes (Schedule::command):
// every task runs inside the schedule:run process instead. The hPanel cron runs `php artisan schedule:run` every minute.
$task = fn (string $command, array $args = []) => Schedule::call(fn () => Artisan::call($command, $args))->name($command);
$tz = (string) setting('general.timezone', 'Asia/Dhaka');

$task('geckox:sms-maintain')->everyMinute()->withoutOverlapping();
$task('geckox:tool-mail')->everyMinute()->withoutOverlapping(5);
$task('geckox:whatsapp')->everyMinute()->withoutOverlapping(5);
$task('geckox:marketing')->everyMinute()->withoutOverlapping();
$task('geckox:cart-recovery')->everyFiveMinutes()->withoutOverlapping();
$task('geckox:retry-licenses')->everyTenMinutes()->withoutOverlapping();
$task('orders:cancel-expired-pending')->everyFiveMinutes()->withoutOverlapping();
$task('geckox:sync-catalog')->hourly()->withoutOverlapping()
    ->when(fn () => (bool) setting('license.auto_sync_catalog', true) && setting('license.driver', 'store') === 'store');
$task('geckox:tool-prices')->everyTenMinutes()->withoutOverlapping();
$task('geckox:tool-fonts')->hourly()->withoutOverlapping();
$task('geckox:usd-rate')->dailyAt('06:00')->timezone($tz)->withoutOverlapping()
    ->when(fn () => (bool) setting('payment.usd_auto', true));
$task('model:prune', ['--model' => [TrackingEvent::class]])->daily()->withoutOverlapping();
// Last, because it works for up to 50 seconds.
$task('queue:work', ['--stop-when-empty' => true, '--max-time' => 50, '--tries' => 3])->everyMinute()->withoutOverlapping()
    ->when(fn () => config('queue.default') !== 'sync');

Artisan::command('geckox:usd-rate {--now : Run even if automatic updates are off and accept a big change}', function (UsdRate $usd) {
    $r = $usd->refresh(manual: (bool) $this->option('now'));
    $r['ok'] ? $this->info('USD rate: '.$r['message']) : $this->warn('USD rate: '.$r['message']);
})->purpose('Update the Taka-per-dollar rate from the market (runs daily)');

Artisan::command('geckox:fonts', function () {
    $error = app(FontKit::class)->rebuild();
    $error ? $this->error('Fonts not copied: '.$error) : $this->info('Fonts copied to public/'.FontKit::dir().'.');
    $error ?: $this->call('geckox:tool-fonts');

    return $error ? 1 : 0;
})->purpose('Copy the fonts picked in Admin → Appearance to this site');

Artisan::command('geckox:tool-fonts', function (ToolFonts $fonts) {
    $silent = $fonts->send();
    $silent === [] ? $this->info('The online tools have the fonts of this site.') : $this->warn('No answer from: '.implode(', ', $silent));

    return $silent === [] ? 0 : 1;
})->purpose('Tell the online tools which fonts this site uses (hourly, and after a change)');

Artisan::command('geckox:marketing', function (Campaigns $campaigns) {
    $r = $campaigns->tick();
    $this->info("Campaigns started {$r['started']}, automation messages {$r['automated']}, e-mails sent {$r['emails']}, SMS/WhatsApp handed over {$r['texts']}, e-mails waiting {$r['waiting']}.");
})->purpose('Send marketing campaigns and automations (every minute)');

Artisan::command('geckox:contacts', function (Contacts $contacts) {
    $this->info('New contacts: '.$contacts->backfill());
})->purpose('Build the contact list from accounts, orders, subscribers, enquiries and carts (safe to run again)');
