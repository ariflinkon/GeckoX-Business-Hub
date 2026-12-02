<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings\PaymentSettings;
use App\Models\User;
use App\Services\UsdRate;
use App\Support\Settings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class UsdRateTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function payment(array $values): void
    {
        $s = app(Settings::class);
        $s->setGroup('payment', $values + $s->group('payment'));
    }

    public function test_daily_update_takes_the_market_rate_plus_the_adjustment(): void
    {
        $this->payment(['usd_rate' => 122, 'usd_auto' => true, 'usd_rate_adjust' => 1.5, 'eps_username' => 'kept']);
        Http::fake(['open.er-api.com/*' => Http::response(['rates' => ['BDT' => 122.4]])]);

        $r = app(UsdRate::class)->refresh();

        $this->assertTrue($r['ok']);
        $this->assertSame(123.9, (float) setting('payment.usd_rate'));
        $this->assertSame('open.er-api.com', setting('payment.usd_rate_source'));
        $this->assertSame('kept', setting('payment.eps_username'));   // other payment settings untouched
        $this->artisan('geckox:usd-rate')->assertSuccessful();
    }

    public function test_falls_back_to_the_next_source_and_ignores_nonsense(): void
    {
        $this->payment(['usd_rate' => 122, 'usd_auto' => true, 'usd_rate_adjust' => 0]);
        Http::fake([
            'open.er-api.com/*' => Http::response(['rates' => ['BDT' => 0.0081]]),   // outside the sane range
            'latest.currency-api.pages.dev/*' => Http::response([], 500),
            'cdn.jsdelivr.net/*' => Http::response(['usd' => ['bdt' => 121.73]]),
        ]);

        $this->assertTrue(app(UsdRate::class)->refresh()['ok']);
        $this->assertSame(121.73, (float) setting('payment.usd_rate'));
    }

    public function test_a_big_jump_waits_for_the_admin_and_off_means_off(): void
    {
        $this->payment(['usd_rate' => 122, 'usd_auto' => true, 'usd_rate_adjust' => 0]);
        Http::fake(['open.er-api.com/*' => Http::response(['rates' => ['BDT' => 160]])]);

        $this->assertFalse(app(UsdRate::class)->refresh()['ok']);
        $this->assertSame(122.0, (float) setting('payment.usd_rate'));
        $this->assertSame(160.0, (float) setting('payment.usd_rate_held'));

        $this->assertTrue(app(UsdRate::class)->refresh(manual: true)['ok']);   // "Update USD rate now"
        $this->assertSame(160.0, (float) setting('payment.usd_rate'));

        $this->payment(['usd_auto' => false, 'usd_rate' => 125]);
        $this->assertFalse(app(UsdRate::class)->refresh()['ok']);
        $this->assertSame(125.0, (float) setting('payment.usd_rate'));
    }

    public function test_no_source_answers_keeps_the_rate(): void
    {
        $this->payment(['usd_rate' => 125, 'usd_auto' => true]);
        Http::fake(['*' => Http::response('down', 503)]);

        $this->assertFalse(app(UsdRate::class)->refresh()['ok']);
        $this->assertSame(125.0, (float) setting('payment.usd_rate'));
    }

    public function test_settings_page_button_updates_the_rate(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->payment(['usd_rate' => 122, 'usd_auto' => true, 'usd_rate_adjust' => 0]);
        Http::fake(['open.er-api.com/*' => Http::response(['rates' => ['BDT' => 122.55]])]);

        Livewire::test(PaymentSettings::class)->assertOk()->callAction('usdRate')->assertSet('data.usd_rate', 122.55);
        $this->assertSame(122.55, (float) setting('payment.usd_rate'));
    }
}
