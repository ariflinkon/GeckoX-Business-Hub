<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\RelationManagers\CustomPricesRelationManager;
use App\Models\Automation;
use App\Models\CheckoutCart;
use App\Models\Contact;
use App\Models\CustomerPrice;
use App\Models\License;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use App\Services\Marketing\Campaigns;
use App\Services\Marketing\Contacts;
use App\Services\OrderFulfillment;
use App\Services\OrderLifecycle;
use App\Services\Pricing;
use App\Support\Currency;
use App\Support\Settings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/** Spec items 1–4, 6 and the website side of 20–23: names, unpaid orders, renewals, custom prices, three currencies. */
class OrdersRenewalsPricingTest extends TestCase
{
    use RefreshDatabase;

    protected Product $product;

    protected Plan $yearly;

    protected Plan $sixMonths;

    protected Plan $eightMonths;

    protected function setUp(): void
    {
        parent::setUp();
        $this->product = Product::create(['type' => 'saas', 'slug' => 'zz-payroll', 'name' => ['en' => 'Payroll Excel'], 'is_active' => true, 'license_product_code' => 'PSEM']);
        $plan = fn (array $a) => Plan::create($a + ['product_id' => $this->product->id, 'is_active' => true, 'requires_license' => true]);
        $this->yearly = $plan(['name' => ['en' => 'Yearly'], 'price_bdt' => 2500, 'billing_period' => 'yearly', 'license_plan_code' => 'term:12', 'sort' => 1]);
        $this->sixMonths = $plan(['name' => ['en' => '6 months'], 'price_bdt' => 1500, 'billing_period' => 'half_yearly', 'sort' => 2]);
        $this->eightMonths = $plan(['name' => ['en' => '8 months'], 'price_bdt' => 1900, 'billing_period' => 'one_time', 'license_months' => 8, 'sort' => 3]);
        $settings = app(Settings::class);
        $settings->setGroup('payment', ['usd_rate' => 120, 'inr_rate' => 1.4, 'usd_auto' => false] + $settings->group('payment'));
    }

    protected function license(User $user, array $over = []): License
    {
        return License::create(array_replace([
            'user_id' => $user->id, 'license_id' => 'LIC-AB12CD34EF', 'product_code' => 'PSEM', 'product_name' => 'Payroll Excel', 'type' => 'term',
            'status' => 'active', 'term_months' => 12, 'activated_at' => now()->subMonths(11), 'expires_at' => now()->addMonth(),
        ], $over));
    }

    protected function manual(array $extra = []): array
    {
        return ['payment_method' => 'manual', 'manual_method' => 'bKash', 'manual_sender' => '01800000000', 'manual_trx' => 'TRX'.random_int(1000, 9999), 'agree' => '1', 'phone' => '01700000001', 'customer_name' => 'Rahim Uddin'] + $extra;
    }

    // ---------------------------------------------------------------- 6. currencies

    public function test_country_picks_the_currency_and_the_visitor_can_switch(): void
    {
        $this->assertSame('BDT', Currency::forCountry('BD'));
        $this->assertSame('INR', Currency::forCountry('IN'));
        $this->assertSame('USD', Currency::forCountry('DE'));
        $this->assertSame('₹1,25,000', money(125000, 'INR'));

        $this->get('/checkout/'.$this->yearly->id, ['CF-IPCountry' => 'IN'])->assertOk()->assertSee('₹1,786');   // 2500 / 1.4, rounded up
        $this->get('/checkout/'.$this->yearly->id, ['CF-IPCountry' => 'US'])->assertOk()->assertSee('$21');
        $this->yearly->update(['price_inr' => 1799]);
        $this->get('/checkout/'.$this->yearly->id, ['CF-IPCountry' => 'IN'])->assertOk()->assertSee('₹1,799');

        $this->get('/currency/BDT', ['CF-IPCountry' => 'IN'])->assertRedirect()->assertCookie(Currency::COOKIE, 'BDT', false);
        $this->get('/checkout/'.$this->yearly->id, ['CF-IPCountry' => 'IN'])->assertOk()->assertSee('2,500');
    }

    public function test_order_keeps_the_currency_the_customer_saw_and_charges_taka(): void
    {
        $this->withHeader('CF-IPCountry', 'IN')->post('/checkout/'.$this->yearly->id, $this->manual(['account_mode' => 'register', 'email' => 'in@example.test', 'password' => 'secret-pass']))->assertRedirect();
        $order = Order::latest('id')->firstOrFail();
        $this->assertSame('BDT', $order->currency);
        $this->assertSame(2500.0, (float) $order->amount);
        $this->assertSame('INR', $order->display_currency);
        $this->assertSame(1786.0, (float) $order->display_amount);
        app(OrderFulfillment::class)->markPaid($order);
        $this->get($order->invoiceUrl())->assertOk()->assertSee('₹1,786')->assertSee('2,500');
    }

    // ---------------------------------------------------------------- 4. custom prices

    public function test_customer_keeps_their_locked_renewal_rate(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $license = $this->license($user);
        CustomerPrice::create(['user_id' => $user->id, 'plan_id' => $this->yearly->id, 'price_bdt' => 1500, 'applies_to' => 'renewal']);

        $this->actingAs($user)->get('/checkout/'.$this->yearly->id.'?renew_license='.$license->license_id)->assertOk()
            ->assertSee('Your locked renewal rate')->assertSee('1,500');
        // A new customer, or a new purchase, pays the public price.
        $this->assertSame(2500.0, app(Pricing::class)->quote($this->yearly, $user, false, 'BDT')['subtotal_bdt']);

        $this->actingAs($user)->post('/checkout/'.$this->yearly->id, $this->manual(['renew_license' => $license->license_id]))->assertRedirect();
        $order = Order::latest('id')->firstOrFail();
        $this->assertSame(1500.0, (float) $order->subtotal);
        $this->assertNotNull($order->custom_price_id);
        $this->assertSame($license->license_id, $order->renew_license_id);
        $this->assertSame(12, (int) $order->extend_months);
    }

    public function test_first_purchase_price_is_kept_for_renewals_when_switched_on(): void
    {
        $settings = app(Settings::class);
        $settings->setGroup('payment', ['grandfather_renewals' => true] + $settings->group('payment'));
        $user = User::factory()->create(['role' => 'customer']);
        $order = Order::create(['number' => 'GXTEST1', 'user_id' => $user->id, 'product_id' => $this->product->id, 'plan_id' => $this->yearly->id, 'item_name' => 'x',
            'customer_name' => 'A', 'email' => $user->email, 'currency' => 'BDT', 'subtotal' => 2500, 'amount' => 2500, 'payment_method' => 'manual', 'payment_status' => 'pending', 'status' => 'pending']);
        app(OrderFulfillment::class)->markPaid($order);

        $this->yearly->update(['price_bdt' => 3500]);
        $q = app(Pricing::class)->quote($this->yearly->fresh(), $user, true, 'BDT');
        $this->assertSame(2500.0, $q['subtotal_bdt']);
        $this->assertSame('grandfathered', $q['custom']->source);
    }

    // ---------------------------------------------------------------- 3. renew / extend / same package again

    public function test_buying_the_same_package_again_extends_the_existing_license(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $license = $this->license($user);

        $this->actingAs($user)->get('/checkout/'.$this->yearly->id)->assertOk()->assertSee($license->license_id)->assertSee('Buy a separate new license instead');
        $this->actingAs($user)->post('/checkout/'.$this->yearly->id, $this->manual())->assertRedirect();
        $order = Order::latest('id')->firstOrFail();
        $this->assertTrue((bool) $order->is_renewal);
        $this->assertSame($license->license_id, $order->renew_license_id);
        $this->assertSame(['line_id' => '1', 'qty' => 1, 'name' => $order->item_name, 'renew' => $license->license_id, 'months' => 12], OrderFulfillment::storeItem($order));

        // Opting out buys a separate license.
        $this->actingAs($user)->post('/checkout/'.$this->yearly->id, $this->manual(['new_license' => '1']))->assertRedirect();
        $this->assertNull(Order::latest('id')->first()->renew_license_id);
    }

    public function test_every_package_length_can_extend_and_is_sent_as_months(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $license = $this->license($user, ['status' => 'expired', 'expires_at' => now()->subWeek()]);

        $this->assertSame([6, 8, 12], $license->renewPlans()->map->termMonths()->all());
        $this->actingAs($user)->get('/account/licenses/'.$license->license_id)->assertOk()->assertSee('Extend duration')->assertSee('8 months');

        $this->actingAs($user)->post('/checkout/'.$this->eightMonths->id, $this->manual(['renew_license' => $license->license_id]))->assertRedirect();
        $this->assertSame(8, OrderFulfillment::storeItem(Order::latest('id')->first())['months']);
    }

    public function test_trial_upgrade_asks_the_server_to_convert_the_trial(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $trial = $this->license($user, ['license_id' => 'LIC-TRIAL00001', 'type' => 'trial', 'term_months' => null]);

        $this->actingAs($user)->get('/account/licenses/'.$trial->license_id)->assertOk()->assertSee('Upgrade this trial');
        $this->actingAs($user)->post('/checkout/'.$this->yearly->id, $this->manual(['upgrade_license' => $trial->license_id]))->assertRedirect();
        $order = Order::latest('id')->firstOrFail();
        $this->assertSame('LIC-TRIAL00001', $order->upgrade_license_id);
        $this->assertSame(['line_id' => '1', 'qty' => 1, 'name' => $order->item_name, 'convert_trial' => 'LIC-TRIAL00001', 'product' => 'PSEM', 'license' => 'term:12'], OrderFulfillment::storeItem($order));
    }

    // ---------------------------------------------------------------- 2. unpaid orders

    public function test_a_new_order_closes_older_unpaid_ones_and_old_orders_expire(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $make = fn (array $a) => Order::create($a + ['number' => Order::generateNumber(), 'user_id' => $user->id, 'product_id' => $this->product->id, 'plan_id' => $this->yearly->id, 'item_name' => 'x',
            'customer_name' => 'A', 'email' => $user->email, 'currency' => 'BDT', 'amount' => 2500, 'payment_status' => 'pending', 'status' => 'pending']);
        $abandoned = $make(['payment_method' => 'eps']);
        $waiting = $make(['payment_method' => 'manual', 'manual_trx' => 'TRXPAID1']);

        $this->actingAs($user)->post('/checkout/'.$this->yearly->id, $this->manual(['new_license' => '1']))->assertRedirect();
        $this->assertSame('superseded', $abandoned->fresh()->cancel_reason);
        $this->assertSame('cancelled', $abandoned->fresh()->payment_status);
        $this->assertSame('pending', $waiting->fresh()->payment_status, 'a manual payment waiting for the admin is never closed');

        $old = $make(['payment_method' => 'eps', 'plan_id' => $this->sixMonths->id]);
        $fresh = $make(['payment_method' => 'eps', 'plan_id' => $this->eightMonths->id]);
        Order::whereKey($old->id)->update(['updated_at' => now()->subHours(2)]);
        $this->artisan('orders:cancel-expired-pending')->assertSuccessful();
        $this->assertSame('unpaid_timeout', $old->fresh()->cancel_reason);
        $this->assertSame('pending', $fresh->fresh()->payment_status);

        // The order page offers a new order instead of a dead end.
        $this->get($old->fresh()->statusUrl())->assertOk()->assertSee('Try again');
        $this->get($fresh->statusUrl())->assertOk()->assertSee('Start a new order');
    }

    public function test_leaving_the_gateway_cancels_and_paying_late_still_counts(): void
    {
        $order = Order::create(['number' => 'GXGATE1', 'plan_id' => $this->sixMonths->id, 'item_name' => 'x', 'customer_name' => 'A', 'email' => 'a@example.test',
            'currency' => 'BDT', 'amount' => 1500, 'payment_method' => 'eps', 'payment_status' => 'pending', 'status' => 'pending']);
        app(OrderLifecycle::class)->gatewayClosed($order, 'cancel');
        $this->assertSame(['cancelled', 'cancelled'], [$order->payment_status, $order->status]);
        app(OrderLifecycle::class)->gatewayClosed($order->fresh(), 'fail');
        $this->assertSame(['failed', 'failed'], [$order->fresh()->payment_status, $order->fresh()->status]);

        app(OrderFulfillment::class)->markPaid($order->fresh());
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertNull($order->fresh()->cancel_reason);
    }

    public function test_recovery_link_of_an_unpaid_order_reopens_checkout(): void
    {
        $order = Order::create(['number' => 'GXCART1', 'plan_id' => $this->yearly->id, 'item_name' => 'x', 'customer_name' => 'A', 'email' => 'a@example.test',
            'currency' => 'BDT', 'amount' => 2500, 'payment_method' => 'eps', 'payment_status' => 'pending', 'status' => 'pending']);
        $cart = CheckoutCart::create(['plan_id' => $this->yearly->id, 'product_id' => $this->product->id, 'email' => 'a@example.test', 'status' => 'converted', 'order_id' => $order->id, 'locale' => 'en']);

        $this->get('/checkout/continue/'.$cart->token)->assertRedirect(route('checkout.show', $this->yearly));
    }

    // ---------------------------------------------------------------- 1. person's name vs business name

    public function test_contacts_keep_the_person_and_the_business_apart(): void
    {
        $contacts = app(Contacts::class);
        $c = $contacts->touch(['email' => 'shop@example.test', 'name' => 'Rahim Pharmacy', 'company' => 'Rahim Pharmacy'], 'lead');
        $this->assertNull($c->name);
        $this->assertSame('Rahim Pharmacy', $c->company);
        $c = $contacts->touch(['email' => 'shop@example.test', 'name' => 'Rahim Uddin'], 'customer');
        $this->assertSame('Rahim Uddin', $c->name);

        $user = User::factory()->create(['role' => 'customer', 'email' => 'k@example.test', 'name' => 'Karim', 'company' => 'Karim Traders']);
        $user->update(['name' => 'Karim Hossain']);
        $this->assertSame('Karim Hossain', Contact::where('email', 'k@example.test')->value('name'));
    }

    public function test_clean_up_command_fixes_old_records_and_updates_the_license_server(): void
    {
        config(['services.gx_store' => ['url' => 'https://license.test', 'key_id' => 'gxk_test', 'secret' => 'store-secret', 'webhook_secret' => 'hook-secret']]);
        Http::fake(['license.test/*' => Http::response(['ok' => true, 'customer' => []])]);
        $user = User::factory()->create(['role' => 'customer', 'name' => 'Seba Pharmacy', 'company' => 'Seba Pharmacy']);
        Order::create(['number' => 'GXNAME1', 'user_id' => $user->id, 'item_name' => 'x', 'customer_name' => 'Nasima Akter', 'company' => 'Seba Pharmacy', 'email' => $user->email,
            'currency' => 'BDT', 'amount' => 10, 'payment_method' => 'manual', 'payment_status' => 'pending', 'status' => 'pending']);
        Contact::where('user_id', $user->id)->update(['name' => 'Seba Pharmacy', 'company' => null]);

        $this->artisan('geckox:fix-customer-names')->assertSuccessful();
        $this->assertSame('Nasima Akter', $user->fresh()->name);
        $this->assertSame(['Nasima Akter', 'Seba Pharmacy'], [Contact::where('user_id', $user->id)->value('name'), Contact::where('user_id', $user->id)->value('company')]);
        Http::assertSent(fn ($r) => $r->method() === 'PUT' && $r['name'] === 'Nasima Akter' && $r['business'] === 'Seba Pharmacy');
    }

    // ---------------------------------------------------------------- 20. expiry webhooks + one-click renewal

    public function test_expiry_webhook_sends_a_one_click_renewal_at_the_customers_price(): void
    {
        config(['services.gx_store' => ['url' => 'https://license.test', 'key_id' => 'gxk_test', 'secret' => 'store-secret', 'webhook_secret' => 'hook-secret']]);
        Mail::fake();
        $user = User::factory()->create(['role' => 'customer']);
        $license = $this->license($user, ['expires_at' => now()->addDays(7)]);
        CustomerPrice::create(['user_id' => $user->id, 'plan_id' => $this->yearly->id, 'price_bdt' => 1500]);
        $json = ['license_id' => $license->license_id, 'product' => 'PSEM', 'type' => 'term', 'status' => 'active', 'term_months' => 12, 'expires_at' => now()->addDays(7)->timestamp];
        Http::fake(['license.test/*' => Http::response(['ok' => true, 'licenses' => [$json]])]);

        Automation::where('trigger', 'license_expiring')->delete();
        $a = Automation::create(['name' => 'Renewal reminder: 7 days before', 'trigger' => 'license_expiring', 'delay_days' => 7, 'channel' => 'email',
            'template' => 'license_expiring', 'is_active' => true, 'subject' => ['en' => '', 'bn' => ''], 'body' => ['en' => '', 'bn' => '']]);

        $body = json_encode(['id' => 'evt_exp7', 'type' => 'license.expiring', 'data' => ['customer' => ['external_id' => 'u'.$user->id], 'license' => $json, 'days_left' => 7]]);
        $ts = (string) time();
        $server = ['HTTP_X_GX_TIMESTAMP' => $ts, 'HTTP_X_GX_SIGNATURE' => hash_hmac('sha256', $ts.'.'.$body, 'hook-secret'), 'CONTENT_TYPE' => 'application/json'];
        $this->call('POST', '/api/license/webhook', [], [], [], $server, $body)->assertNoContent();

        // The webhook queues the reminder (the license holder is reached even without being on the list); the next run sends it.
        $m = $a->messages()->firstOrFail();
        $this->assertSame('license-'.$license->id.'-'.$license->fresh()->expires_at->format('ymd'), $m->ref);
        app(Campaigns::class)->tick();
        $this->assertSame('sent', $m->fresh()->status);
        [, $html] = app(Campaigns::class)->render($a, $m->fresh());
        $this->assertStringContainsString('1,500', $html);
        // Links are click-tracked; the tracked link leads to the one-click renewal.
        $this->assertSame(1, preg_match('#href="([^"]*%2Frenew%2F[^"]*)"#', $html, $found), 'one-click renewal link');
        parse_str((string) parse_url(html_entity_decode($found[1]), PHP_URL_QUERY), $query);
        $link = $query['u'];
        auth()->logout();
        $this->get($link)->assertRedirect(route('checkout.show', ['plan' => $this->yearly->id, 'renew_license' => $license->license_id]));
        $this->assertAuthenticatedAs($user);
        $this->get(str_replace('h=', 'h=x', $link))->assertRedirect(route('login'));
    }

    // ---------------------------------------------------------------- 22. paid orders without a license

    public function test_paid_orders_missing_a_license_are_found(): void
    {
        Order::create(['number' => 'GXMISS1', 'product_id' => $this->product->id, 'plan_id' => $this->yearly->id, 'item_name' => 'x', 'customer_name' => 'A', 'email' => 'a@example.test',
            'currency' => 'BDT', 'amount' => 2500, 'payment_method' => 'eps', 'payment_status' => 'paid', 'status' => 'processing']);
        Order::create(['number' => 'GXMISS2', 'product_id' => $this->product->id, 'plan_id' => $this->yearly->id, 'item_name' => 'x', 'customer_name' => 'A', 'email' => 'a@example.test',
            'currency' => 'BDT', 'amount' => 2500, 'payment_method' => 'eps', 'payment_status' => 'paid', 'status' => 'completed', 'license_ref' => 'LIC-OK']);

        $this->assertSame(['GXMISS1'], Order::licenseMissing()->pluck('number')->all());
        $this->assertTrue(Order::where('number', 'GXMISS1')->first()->needsLicense());
    }

    // ---------------------------------------------------------------- admin screens

    public function test_admin_screens_for_custom_prices_orders_and_payments_open(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        CustomerPrice::create(['user_id' => $customer->id, 'plan_id' => $this->yearly->id, 'price_bdt' => 1500]);
        $order = Order::create(['number' => 'GXADM1', 'user_id' => $customer->id, 'product_id' => $this->product->id, 'plan_id' => $this->yearly->id, 'item_name' => 'x', 'customer_name' => 'A',
            'email' => $customer->email, 'currency' => 'BDT', 'display_currency' => 'INR', 'display_amount' => 1786, 'fx_rate' => 1.4, 'amount' => 2500, 'payment_method' => 'eps',
            'payment_status' => 'cancelled', 'status' => 'cancelled', 'cancel_reason' => 'unpaid_timeout', 'custom_price_id' => CustomerPrice::value('id')]);

        $this->actingAs($admin)->get(admin_url('users/'.$customer->id.'/edit'))->assertOk();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(CustomPricesRelationManager::class, ['ownerRecord' => $customer, 'pageClass' => EditUser::class])->assertOk()->assertSee('1,500');
        $this->actingAs($admin)->get(admin_url('orders/'.$order->id.'/edit'))->assertOk()->assertSee('Not paid in time');
        $this->actingAs($admin)->get(admin_url('orders'))->assertOk();
        $this->actingAs($admin)->get(admin_url('payment-settings'))->assertOk()->assertSee('Cancel unpaid online orders after');
        $this->actingAs($admin)->get(admin_url('contacts'))->assertOk();
    }
}
