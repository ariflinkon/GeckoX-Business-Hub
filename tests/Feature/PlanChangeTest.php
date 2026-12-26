<?php

namespace Tests\Feature;

use App\Models\CustomerPrice;
use App\Models\License;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderFulfillment;
use App\Services\PlanChange;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** A bigger package in the middle of a term: the price for the days that are left, and what the license server is asked. */
class PlanChangeTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-26 10:00:00');
        config(['services.gx_store' => ['url' => 'https://license.test', 'key_id' => 'gxk_test', 'secret' => 'store-secret', 'webhook_secret' => 'hook-secret']]);
        $s = app(Settings::class);
        $s->setGroup('license', ['enabled' => true, 'driver' => 'store'] + $s->group('license'));
        $product = Product::where('license_product_code', 'geckox-farm')->sole();
        $product->update(['is_active' => true]);
        foreach (['mobile-s' => [300, 3000], 'mobile-m' => [600, 6000], 'web-s' => [310, 3100], 'web-m' => [650, 6500], 'both-s' => [450, 4500], 'both-m' => [900, 9000]] as $code => [$month, $year]) {
            foreach ([1 => $month, 12 => $year] as $months => $price) {
                Plan::where('product_id', $product->id)->where('license_plan', $code)->where('is_trial', false)->where('license_months', $months)->sole()->update(['price_bdt' => $price, 'is_active' => true]);
            }
        }
        $this->user = User::factory()->create(['role' => 'customer', 'phone' => '01700000001']);
        $this->withHeader('CF-IPCountry', 'BD');
    }

    private function plan(string $code, int $months = 1): Plan
    {
        return Plan::where('license_plan', $code)->where('is_trial', false)->where('license_months', $months)->whereHas('product', fn ($q) => $q->where('license_product_code', 'geckox-farm'))->sole();
    }

    private function license(array $over = []): License
    {
        // A month from 11 December to 11 January: 31 days, of which 16 are left.
        return License::create($over + ['user_id' => $this->user->id, 'license_id' => 'LIC-FARM000001', 'product_code' => 'geckox-farm', 'type' => 'subscription', 'status' => 'active', 'plan_code' => 'mobile-s', 'plan_name' => 'Phone app, small',
            'activated_at' => now()->subDays(15), 'expires_at' => now()->addDays(16), 'synced_at' => now()]);
    }

    private function order(Plan $plan): array
    {
        return ['payment_method' => 'manual', 'manual_method' => 'bKash', 'manual_sender' => '01800000000', 'manual_trx' => 'TRX1234', 'agree' => '1', 'phone' => '01700000001', 'customer_name' => 'Rahim Uddin'];
    }

    private function server(): void
    {
        Http::fake(fn (Request $r) => str_ends_with((string) parse_url($r->url(), PHP_URL_PATH), '/orders')
            ? Http::response(['ok' => true, 'items' => [['line_id' => '1', 'status' => 'renewed', 'action' => 'change:both-s', 'license' => ['license_id' => 'LIC-FARM000001', 'product' => 'geckox-farm', 'type' => 'subscription', 'status' => 'active',
                'plan' => ['code' => 'both-s', 'name' => 'Both, small'], 'expires_at' => now()->addDays(16)->timestamp]]]])
            : Http::response(['ok' => true]));
    }

    public function test_only_a_package_that_holds_the_old_one_counts_as_bigger(): void
    {
        $holds = fn (string $a, string $b) => PlanChange::holds('geckox-farm', $a, $b);
        $this->assertTrue($holds('mobile-s', 'mobile-m'));
        $this->assertTrue($holds('mobile-s', 'both-s'));
        $this->assertTrue($holds('web-s', 'both-l'));
        $this->assertFalse($holds('mobile-m', 'both-s'), 'fewer birds');
        $this->assertFalse($holds('mobile-s', 'web-m'), 'the phone app would stop');
        $this->assertFalse($holds('both-s', 'mobile-l'));
        $this->assertFalse($holds('mobile-s', 'mobile-s'));
        $this->assertFalse($holds('mobile-s', 'dealer'));
        $this->assertFalse(PlanChange::holds('geckox-diag', 'chamber-s', 'both-s'), 'a tool that has not asked for it');
    }

    public function test_the_difference_for_the_days_left_is_shown_first_and_then_charged(): void
    {
        $license = $this->license();
        $both = $this->plan('both-s');
        // (450 - 300) x 16 days of 31 = 77.42, rounded up to a whole taka.
        $quote = app(PlanChange::class)->quote($license, $both);
        $this->assertSame([78.0, 16, 31], [$quote['bdt'], $quote['days'], $quote['of']]);

        $this->actingAs($this->user)->get('/account/licenses/'.$license->license_id)->assertOk()->assertSee(__('portal.change_title', [], 'bn'))->assertSee('৳৭৮')->assertDontSee('"'.route('checkout.show', $this->plan('web-m')).'"', false);
        $this->get('/checkout/'.$both->id)->assertOk()->assertSee('data-plan-change', false)->assertSee('৳৭৮')->assertDontSee('name="coupon"', false);

        $this->server();
        $this->post('/checkout/'.$both->id, $this->order($both))->assertRedirect();
        $order = Order::latest('id')->firstOrFail();
        $this->assertSame([78.0, 'LIC-FARM000001', null, null], [(float) $order->amount, $order->change_license_id, $order->renew_license_id, $order->upgrade_license_id]);

        app(OrderFulfillment::class)->markPaid($order);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/orders') && ($r['items'][0]['change_plan'] ?? null) === 'LIC-FARM000001' && $r['items'][0]['plan'] === 'both-s' && ! isset($r['items'][0]['months'], $r['items'][0]['product']));
        $this->assertSame('completed', $order->fresh()->status);
        $license->refresh();
        $this->assertSame(['both-s', now()->addDays(16)->timestamp], [$license->plan_code, $license->expires_at->timestamp]);
        $this->assertSame(0, CustomerPrice::count());
    }

    public function test_the_term_stays_the_one_that_was_paid(): void
    {
        $license = $this->license(['expires_at' => now()->addDays(100)]);
        Order::create(['number' => 'GXY1', 'user_id' => $this->user->id, 'product_id' => $this->plan('mobile-s')->product_id, 'plan_id' => $this->plan('mobile-s', 12)->id, 'item_name' => 'x', 'customer_name' => 'A', 'email' => 'a@example.test',
            'currency' => 'BDT', 'amount' => 3000, 'payment_status' => 'paid', 'status' => 'completed', 'paid_at' => now()->subDays(265), 'license_ref' => $license->license_id]);

        $this->actingAs($this->user)->get('/checkout/'.$this->plan('both-s')->id)->assertRedirect(route('checkout.show', $this->plan('both-s', 12)));
        // (4500 - 3000) x 100 of 365 days = 410.96
        $this->get('/checkout/'.$this->plan('both-s', 12)->id)->assertOk()->assertSee('৳৪১১');
    }

    public function test_a_smaller_package_waits_for_the_end_of_the_term(): void
    {
        $license = $this->license(['plan_code' => 'both-s']);
        $small = $this->plan('mobile-s');
        $this->actingAs($this->user)->get('/checkout/'.$small->id)->assertRedirect(route('portal.subscription', $license->license_id))->assertSessionHas('status');
        $this->post('/checkout/'.$small->id, $this->order($small))->assertRedirect(route('portal.subscription', $license->license_id));
        $this->assertDatabaseCount('orders', 0);

        $license->update(['expires_at' => now()->subDay(), 'grace_until' => now()->addDays(6), 'status' => 'active']);
        $this->get('/checkout/'.$small->id)->assertOk()->assertSee('৳৩০০')->assertDontSee('data-plan-change', false);
    }

    public function test_an_order_paid_after_a_bigger_change_never_makes_the_package_smaller(): void
    {
        $license = $this->license();
        $medium = $this->plan('mobile-m');
        $this->actingAs($this->user)->post('/checkout/'.$medium->id, $this->order($medium))->assertRedirect();
        $order = Order::latest('id')->firstOrFail();
        $license->update(['plan_code' => 'both-m']);
        $this->server();
        app(OrderFulfillment::class)->markPaid($order);
        Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), '/orders'));
        $this->assertSame('processing', $order->fresh()->status);
        $this->assertStringContainsString('refund', $order->fresh()->license_error);
    }

    public function test_giving_the_difference_back_does_not_stop_the_licence(): void
    {
        $this->license();
        $both = $this->plan('both-s');
        $this->server();
        $this->actingAs($this->user)->post('/checkout/'.$both->id, $this->order($both));
        $order = Order::latest('id')->firstOrFail();
        app(OrderFulfillment::class)->markPaid($order);
        app(OrderFulfillment::class)->reverse($order->fresh(), 'refunded');
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'reverse') || str_contains($r->url(), 'refund'));
        $this->assertSame('refunded', $order->fresh()->payment_status);
        $this->assertStringContainsString('not suspended', $order->fresh()->notes);
    }

    public function test_a_guest_who_signs_in_at_the_order_form_sees_the_right_price_first(): void
    {
        $this->user->update(['password' => 'secret-pass']);
        $this->license();
        $both = $this->plan('both-s');
        $this->post('/checkout/'.$both->id, ['account_mode' => 'login', 'login_email' => $this->user->email, 'login_password' => 'secret-pass'] + $this->order($both))->assertRedirect(route('checkout.show', $both));
        $this->assertDatabaseCount('orders', 0);
    }
}
