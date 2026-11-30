<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use App\Services\CatalogSync;
use App\Services\OrderFulfillment;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LicenseServerTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gx_store' => ['url' => 'https://license.test', 'key_id' => 'gxk_test', 'secret' => 'store-secret', 'webhook_secret' => 'hook-secret']]);
        $s = app(Settings::class);
        $s->setGroup('license', ['enabled' => true, 'driver' => 'store'] + $s->group('license'));
    }

    public function test_catalog_sync_creates_hidden_products_and_plans(): void
    {
        Http::fake(['license.test/api/store/v1/catalog' => Http::response(['ok' => true, 'products' => [
            ['code' => 'TESTX', 'name' => 'Payroll Excel', 'kind' => 'device', 'categories' => ['excel'], 'license_options' => ['lifetime', 'term:12', 'trial:4320']],
            ['code' => 'test-sub', 'name' => 'GeckoX Jobwork', 'kind' => 'subscription', 'categories' => ['cloud', 'self_hosted'], 'hosting' => 'both', 'plans' => [
                ['code' => 'starter', 'name' => 'Starter', 'billing_months' => 1, 'trial_days' => 14],
                ['code' => 'business', 'name' => 'Business', 'billing_months' => 12, 'trial_days' => 0],
            ]],
        ]])]);

        $stats = app(CatalogSync::class)->run();
        $this->assertSame(2, $stats['created']);

        $excel = Product::where('license_product_code', 'TESTX')->firstOrFail();
        $this->assertFalse($excel->is_active);
        $this->assertSame('device', $excel->license_kind);
        $this->assertEqualsCanonicalizing(['lifetime', 'term:12', 'trial:4320'], $excel->plans()->pluck('license_plan_code')->all());
        $this->assertSame(0, $excel->plans()->where('is_active', true)->count());

        $jobwork = Product::where('license_product_code', 'test-sub')->firstOrFail();
        $this->assertSame(3, $jobwork->plans()->count());   // starter, starter trial, business
        $this->assertTrue($jobwork->plans()->where('license_plan', 'starter')->where('is_trial', true)->exists());

        // Filed under the matching product category for the Products menu.
        $this->assertSame('excel', $excel->category->slug);
        $this->assertSame('cloud', $jobwork->category->slug);
        $this->assertSame('both', $jobwork->hosting);

        // Running again changes nothing and keeps prices set on the website.
        Plan::where('license_plan', 'business')->update(['price_bdt' => 12000, 'is_active' => true]);
        $again = app(CatalogSync::class)->run();
        $this->assertSame(0, $again['created'] + $again['plans_created']);
        $this->assertEquals(12000, Plan::where('license_plan', 'business')->value('price_bdt'));
    }

    public function test_paid_order_is_delivered_through_the_store_api(): void
    {
        $product = Product::create(['division' => 'technology', 'type' => 'saas', 'source' => 'license', 'name' => ['en' => 'Payroll Excel'], 'slug' => 'payroll-excel',
            'license_product_code' => 'PSEM', 'license_kind' => 'device', 'is_active' => true]);
        $plan = Plan::create(['product_id' => $product->id, 'name' => ['en' => '1 year'], 'price_bdt' => 3000, 'billing_period' => 'yearly', 'license_plan_code' => 'term:12', 'requires_license' => true, 'is_active' => true]);
        $user = User::factory()->create(['role' => 'customer']);
        $order = Order::create(['number' => 'GX-T1', 'user_id' => $user->id, 'product_id' => $product->id, 'plan_id' => $plan->id, 'item_name' => 'Payroll Excel — 1 year',
            'customer_name' => $user->name, 'email' => $user->email, 'phone' => '01700000000', 'currency' => 'BDT', 'subtotal' => 3000, 'amount' => 3000, 'payment_method' => 'manual']);

        Http::fake(['license.test/api/store/v1/orders' => Http::response(['ok' => true, 'order' => ['id' => 'x'], 'items' => [[
            'line_id' => '1', 'status' => 'issued', 'action' => 'term:12', 'key' => 'GXPS-AAAA-BBBB-553M',
            'license' => ['license_id' => 'LIC-ZZ11', 'product' => 'PSEM', 'product_name' => 'Payroll Excel', 'category' => 'excel', 'type' => 'term', 'status' => 'active', 'key_hint' => '553M', 'term_months' => 12],
        ]]])]);

        app(OrderFulfillment::class)->markPaid($order);

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/api/store/v1/orders')
            && $r['items'][0]['product'] === 'PSEM' && $r['items'][0]['license'] === 'term:12' && $r['customer']['external_id'] === 'u'.$user->id);
        $order->refresh();
        $this->assertSame('completed', $order->status, (string) $order->license_error);
        $this->assertSame('GXPS-AAAA-BBBB-553M', $order->license_key);
        $this->assertNotSame('GXPS-AAAA-BBBB-553M', \DB::table('orders')->where('id', $order->id)->value('license_key'));  // encrypted at rest
        $this->assertSame('GXPS-AAAA-BBBB-553M', $user->licenses()->first()->key());
    }

    public function test_staff_get_a_signed_link_to_the_license_server(): void
    {
        $this->get('/license-server')->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['role' => 'customer']))->get('/license-server')->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin', 'email' => 'Boss@Example.test']);
        $location = $this->actingAs($admin)->get('/license-server?to=/admin/search&q=LIC-ZZ11')->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith('https://license.test/admin/sso?', $location);
        parse_str(parse_url($location, PHP_URL_QUERY), $q);
        $this->assertSame('boss@example.test', $q['e']);
        $this->assertSame('/admin/search?q=LIC-ZZ11', $q['to']);
        $this->assertSame(hash_hmac('sha256', "sso\n".$q['e']."\n".$q['to']."\n".$q['t']."\n".$q['n'], 'store-secret'), $q['s']);

        // Anything outside the panel admin falls back to /admin.
        $location = $this->actingAs($admin)->get('/license-server?to=https://evil.test')->headers->get('Location');
        parse_str(parse_url($location, PHP_URL_QUERY), $q);
        $this->assertSame('/admin', $q['to']);
    }

    public function test_secrets_typed_in_settings_are_stored_encrypted(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        \Livewire\Livewire::test(\App\Filament\Pages\Settings\LicenseSettings::class)
            ->set('data.driver', 'store')->set('data.store_key_id', 'gxk_abc')->set('data.store_secret', 'super-secret')->set('data.webhook_secret', 'hook-2')
            ->call('save')->assertHasNoErrors();

        $raw = json_decode(\App\Models\Setting::where('key', 'license')->value('value'), true);
        $this->assertSame('gxk_abc', $raw['store_key_id']);
        $this->assertArrayNotHasKey('store_secret', $raw);
        $this->assertStringNotContainsString('super-secret', json_encode($raw));
        $this->assertSame('super-secret', \Illuminate\Support\Facades\Crypt::decryptString($raw['store_secret_enc']));

        // Saving again with the secret left empty keeps the stored one.
        \Livewire\Livewire::test(\App\Filament\Pages\Settings\LicenseSettings::class)->call('save');
        $raw = json_decode(\App\Models\Setting::where('key', 'license')->value('value'), true);
        $this->assertSame('super-secret', \Illuminate\Support\Facades\Crypt::decryptString($raw['store_secret_enc']));
    }
}
