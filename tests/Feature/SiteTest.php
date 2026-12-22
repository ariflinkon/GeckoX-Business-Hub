<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Page;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use App\Services\LicenseClient;
use App\Support\Slugs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_public_pages_render_in_both_languages(): void
    {
        foreach (['/', '/studio', '/technology', '/services', '/products', '/tools', '/pricing', '/about', '/contact', '/faq', '/blog', '/careers', '/work', '/privacy-policy', '/login', '/sitemap.xml', '/robots.txt'] as $path) {
            foreach (['en', 'bn'] as $lang) {
                $this->get($path.(str_contains($path, '.') ? '' : '?lang='.$lang))->assertOk();
            }
        }
        $this->get('/does-not-exist')->assertNotFound();
    }

    public function test_product_pages_live_at_the_top_level_and_old_links_redirect(): void
    {
        $product = Product::create(['type' => 'saas', 'slug' => 'zz-stock-book', 'name' => ['en' => 'Stock Book'], 'is_active' => true]);

        $this->assertSame(url('/zz-stock-book'), $product->url());
        $this->get('/zz-stock-book')->assertOk()->assertSee('Stock Book');
        $this->get('/products/zz-stock-book?plan=3')->assertStatus(301)->assertRedirect(url('/zz-stock-book').'?plan=3');
        $this->get('/products')->assertOk()->assertSee(url('/zz-stock-book'), false)->assertDontSee(url('/products/zz-stock-book'), false);
        $this->get('/sitemap.xml')->assertSee(url('/zz-stock-book'), false);
        $product->update(['is_active' => false]);
        $this->get('/zz-stock-book')->assertNotFound();

        // A product cannot take a built-in address or a page's address, and a page cannot take a product's.
        $check = fn ($rule, $slug) => Validator::make(['slug' => $slug], ['slug' => [$rule]])->fails();
        $this->assertTrue($check(Slugs::forProduct(), 'blog'));
        $this->assertTrue($check(Slugs::forProduct(), 'checkout'));
        $this->assertTrue($check(Slugs::forProduct(), Page::where('is_home', false)->value('slug')));
        $this->assertFalse($check(Slugs::forProduct(), 'zz-new-app'));
        $this->assertTrue($check(Slugs::forPage(), 'zz-stock-book'));
        $this->assertFalse($check(Slugs::forPage(), 'zz-new-page'));
    }

    public function test_bangladesh_visitors_get_bangla(): void
    {
        $this->withHeader('CF-IPCountry', 'BD')->get('/')->assertOk()->assertSee('lang="bn"', false);
        $this->withHeader('CF-IPCountry', 'US')->get('/')->assertOk()->assertSee('lang="en"', false);
    }

    public function test_admin_pages_open_for_admins_only(): void
    {
        $this->get('/panel')->assertRedirect();

        $admin = User::factory()->create(['role' => 'admin']);
        foreach (['/panel', '/panel/pages', '/panel/products', '/panel/orders', '/panel/coupons', '/panel/coupons/create', '/panel/products/1/edit', '/panel/general-settings', '/panel/license-settings', '/panel/payment-settings', '/panel/seo-settings', '/panel/licenses'] as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
        }

        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer)->get('/panel')->assertForbidden();
    }

    public function test_manual_payment_checkout_creates_an_order(): void
    {
        $plan = Plan::where('is_active', true)->where('price_bdt', '>', 0)->firstOrFail();

        $response = $this->post('/checkout/'.$plan->id, [
            'account_mode' => 'register', 'password' => 'long-enough-pass',
            'customer_name' => 'Test Buyer', 'email' => 'buyer@example.test', 'phone' => '01700000000',
            'payment_method' => 'manual', 'manual_method' => 'bKash', 'manual_sender' => '01800000000', 'manual_trx' => 'TRX123TEST', 'agree' => '1',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('orders', ['email' => 'buyer@example.test', 'payment_status' => 'pending', 'manual_trx' => 'TRX123TEST']);
        $buyer = User::where('email', 'buyer@example.test')->firstOrFail();
        $this->assertSame('customer', $buyer->role);
        $this->assertAuthenticatedAs($buyer);
        $this->assertSame($buyer->id, Order::where('email', 'buyer@example.test')->value('user_id'));
    }

    public function test_checkout_needs_an_account(): void
    {
        $plan = Plan::where('is_active', true)->where('price_bdt', '>', 0)->firstOrFail();
        $base = ['payment_method' => 'manual', 'manual_method' => 'bKash', 'manual_sender' => '01800000000', 'manual_trx' => 'TRXACC1', 'agree' => '1'];

        // No account step at all → rejected.
        $this->post('/checkout/'.$plan->id, $base + ['customer_name' => 'X', 'email' => 'x@example.test', 'phone' => '01700000009'])
            ->assertSessionHasErrors(['account_mode', 'password']);

        // An e-mail that already has an account is sent to the log-in tab.
        $existing = User::factory()->create(['email' => 'old@example.test', 'password' => 'right-password', 'role' => 'customer']);
        $this->post('/checkout/'.$plan->id, $base + ['account_mode' => 'register', 'customer_name' => 'Old', 'email' => 'old@example.test', 'phone' => '01700000008', 'password' => 'another-pass'])
            ->assertSessionHasErrors('login_email');
        $this->assertGuest();

        // Wrong password, then the right one.
        $this->post('/checkout/'.$plan->id, $base + ['account_mode' => 'login', 'login_email' => 'old@example.test', 'login_password' => 'nope-nope'])
            ->assertSessionHasErrors('login_email');
        $this->post('/checkout/'.$plan->id, $base + ['account_mode' => 'login', 'login_email' => 'old@example.test', 'login_password' => 'right-password'])
            ->assertRedirect();
        $this->assertAuthenticatedAs($existing);
        $this->assertDatabaseHas('orders', ['user_id' => $existing->id, 'email' => 'old@example.test', 'manual_trx' => 'TRXACC1']);
    }

    public function test_coupon_and_advance_payment_set_the_amount_due(): void
    {
        $plan = Plan::where('deposit_percent', 50)->where('is_active', true)->firstOrFail();
        Coupon::create(['code' => 'SAVE10', 'type' => 'percent', 'value' => 10, 'is_active' => true]);

        $this->get('/checkout/'.$plan->id.'?coupon=save10')->assertOk()->assertSee('SAVE10');

        $this->post('/checkout/'.$plan->id, [
            'account_mode' => 'register', 'password' => 'long-enough-pass',
            'customer_name' => 'Deposit Buyer', 'email' => 'deposit@example.test', 'phone' => '01700000001',
            'payment_method' => 'manual', 'manual_method' => 'bKash', 'manual_sender' => '01800000001', 'manual_trx' => 'TRXDEP1', 'agree' => '1',
            'coupon' => 'save10', 'pay_deposit' => '1',
        ])->assertRedirect();

        $order = Order::where('email', 'deposit@example.test')->firstOrFail();
        $total = $plan->price_bdt * 0.9;
        $this->assertEquals($plan->price_bdt, $order->subtotal);
        $this->assertEquals('SAVE10', $order->coupon_code);
        $this->assertTrue($order->is_deposit);
        $this->assertEquals(round($total / 2), $order->amount);
        $this->assertEquals($total - round($total / 2), $order->balance_due);
        $this->assertSame(1, Coupon::where('code', 'SAVE10')->value('used_count'));

        $order->update(['payment_status' => 'paid']);
        $this->get($order->invoiceUrl())->assertOk()->assertSee($order->number);
    }

    public function test_cost_calculator_and_quote_pages_render(): void
    {
        $this->get('/cost-calculator')->assertOk()->assertSee('data-estimator', false);
        $this->get('/get-a-quote?service=PSEM&demo=1')->assertOk()->assertSee('PSEM');
        $this->get('/technology/pricing')->assertOk();
    }

    public function test_first_admin_is_created_through_the_signed_setup_link(): void
    {
        $this->get('/setup')->assertForbidden();
        $url = URL::temporarySignedRoute('setup', now()->addHour());
        $this->get($url)->assertOk();
        $this->post($url, ['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'long-enough-pass', 'password_confirmation' => 'long-enough-pass'])->assertRedirect('/panel');
        $this->assertSame('admin', User::where('email', 'owner@example.test')->value('role'));
        $this->get($url)->assertNotFound();
    }

    public function test_license_spec_follows_the_billing_period(): void
    {
        $plan = new Plan(['billing_period' => 'yearly']);
        $this->assertSame('term:12', LicenseClient::specFor($plan, false));
        $this->assertSame('renew:12', LicenseClient::specFor($plan, true));
        $this->assertSame('plan:starter', LicenseClient::specFor(new Plan(['billing_period' => 'yearly', 'license_plan_code' => 'plan:starter']), true));
        $this->assertSame('lifetime', LicenseClient::specFor(new Plan(['billing_period' => 'lifetime']), false));
    }
}
