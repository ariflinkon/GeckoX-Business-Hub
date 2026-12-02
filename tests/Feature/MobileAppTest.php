<?php

namespace Tests\Feature;

use App\Filament\Pages\MobileApp;
use App\Models\AppToken;
use App\Models\Broadcast;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\SmsDevice;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MobileAppTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function connected(?User $admin = null): array
    {
        $admin ??= User::factory()->create(['role' => 'admin']);
        [, $code] = AppToken::startPairing($admin);
        $res = $this->postJson('/api/app/v1/pair', ['code' => strtolower($code), 'device_model' => 'Galaxy A10', 'app_version' => '1.0.0'])
            ->assertOk()->assertJsonPath('ok', true)->assertJsonPath('user.id', $admin->id);

        return [$admin, $res->json('token')];
    }

    protected function plan(string $type = 'saas', float $price = 1500): Plan
    {
        $product = Product::create(['type' => $type, 'slug' => 'zz-app-'.$type.'-'.uniqid(), 'name' => ['en' => 'App Book '.$type], 'is_active' => true, 'delivery' => 'download']);

        return Plan::create(['product_id' => $product->id, 'name' => ['en' => 'Lifetime'], 'billing_period' => 'lifetime', 'price_bdt' => $price, 'requires_license' => false, 'is_active' => true]);
    }

    protected function order(array $attrs = []): Order
    {
        return Order::create($attrs + ['number' => Order::generateNumber(), 'item_name' => 'Thing', 'customer_name' => 'Rahim', 'email' => 'rahim@example.com',
            'phone' => '01711000000', 'currency' => 'BDT', 'amount' => 1000, 'payment_method' => 'manual', 'manual_method' => 'bKash',
            'manual_trx' => 'TRX1', 'payment_status' => 'pending', 'status' => 'pending']);
    }

    public function test_pairing_is_single_use_and_admin_only(): void
    {
        [$admin, $token] = $this->connected();
        $this->assertStringStartsWith('gxapp_', $token);
        $this->assertSame('Galaxy A10', AppToken::where('user_id', $admin->id)->value('name'));
        $this->postJson('/api/app/v1/pair', ['code' => 'AXXX-YYYY'])->assertStatus(422)->assertJsonPath('error.code', 'BAD_CODE');

        $this->withToken($token)->getJson('/api/app/v1/me')->assertOk()->assertJsonPath('site.url', url('/'));
        // SMS phone tokens and wrong tokens cannot read business data.
        $this->withToken('gxsms_whatever')->getJson('/api/app/v1/orders')->assertStatus(401);
        $this->withToken('gxapp_wrong')->getJson('/api/app/v1/orders')->assertStatus(401);

        // An admin who stops being admin loses the app at once; disconnecting in the admin too.
        $other = User::factory()->create(['role' => 'admin']);
        [, $t2] = $this->connected($other);
        $other->update(['role' => 'customer']);
        $this->withToken($t2)->getJson('/api/app/v1/me')->assertStatus(401);
        AppToken::where('user_id', $admin->id)->delete();
        $this->withToken($token)->getJson('/api/app/v1/me')->assertStatus(401);
    }

    public function test_orders_list_approve_and_reject(): void
    {
        [, $token] = $this->connected();
        $product = $this->order(['kind' => 'product']);
        $service = $this->order(['kind' => 'service', 'customer_name' => 'Karim']);
        $this->order(['kind' => 'product', 'payment_status' => 'paid', 'paid_at' => now(), 'status' => 'completed']);

        $this->withToken($token)->getJson('/api/app/v1/orders')->assertOk()->assertJsonPath('total', 3);
        $this->withToken($token)->getJson('/api/app/v1/orders?kind=service')->assertJsonPath('total', 1)->assertJsonPath('orders.0.customer', 'Karim');
        $this->withToken($token)->getJson('/api/app/v1/orders?status=attention')->assertJsonPath('total', 2);
        $this->withToken($token)->getJson('/api/app/v1/orders?q=karim')->assertJsonPath('total', 1);
        $this->withToken($token)->getJson('/api/app/v1/me')->assertJsonPath('attention.product', 1)->assertJsonPath('attention.service', 1);

        $this->withToken($token)->postJson('/api/app/v1/orders/'.$product->number.'/approve')->assertOk()->assertJsonPath('order.payment_status', 'paid');
        $this->assertTrue($product->refresh()->isPaid());
        $this->withToken($token)->postJson('/api/app/v1/orders/'.$product->number.'/approve')->assertStatus(409);

        $this->withToken($token)->postJson('/api/app/v1/orders/'.$service->number.'/reject', ['reason' => 'Wrong TrxID'])->assertOk();
        $this->assertSame('cancelled', $service->refresh()->payment_status);
        $this->assertStringContainsString('Wrong TrxID', $service->notes);
        $this->withToken($token)->getJson('/api/app/v1/orders/NOPE')->assertStatus(404);
    }

    public function test_create_order_paid_or_pending(): void
    {
        [, $token] = $this->connected();
        $plan = $this->plan();
        $package = $this->plan('package', 20000);
        $this->withToken($token)->getJson('/api/app/v1/catalog')->assertOk()->assertJsonFragment(['id' => $plan->id]);

        $res = $this->withToken($token)->postJson('/api/app/v1/orders', ['plan_id' => $plan->id, 'customer_name' => 'New Buyer', 'email' => 'Buyer@Example.com',
            'phone' => '01811000000', 'amount' => 1200, 'paid' => true, 'method' => 'Cash'])->assertCreated();
        $order = Order::where('number', $res->json('order.number'))->firstOrFail();
        $this->assertTrue($order->isPaid());
        $this->assertSame('300.00', $order->discount);
        $this->assertSame('customer', User::where('email', 'buyer@example.com')->value('role'));

        $res = $this->withToken($token)->postJson('/api/app/v1/orders', ['plan_id' => $package->id, 'customer_name' => 'New Buyer', 'email' => 'buyer@example.com',
            'phone' => '01811000000', 'paid' => false])->assertCreated()->assertJsonPath('order.kind', 'service')->assertJsonPath('order.payment_status', 'pending');
        $this->assertSame(1, User::where('email', 'buyer@example.com')->count());

        $this->withToken($token)->getJson('/api/app/v1/customers?q=buyer')->assertOk()->assertJsonPath('customers.0.orders', 1);
        $this->withToken($token)->postJson('/api/app/v1/orders', ['plan_id' => $plan->id])->assertStatus(422);
    }

    public function test_reports_and_campaigns(): void
    {
        [, $token] = $this->connected();
        $this->order(['kind' => 'product', 'payment_status' => 'paid', 'paid_at' => now(), 'status' => 'completed', 'amount' => 1500]);
        $this->order(['kind' => 'service', 'payment_status' => 'paid', 'paid_at' => now(), 'status' => 'completed', 'amount' => 20000]);
        Broadcast::create(['name' => 'Eid offer', 'channel' => 'sms', 'status' => 'sent', 'started_at' => now()]);

        $res = $this->withToken($token)->getJson('/api/app/v1/summary?range=this_month')->assertOk();
        $this->assertEquals(21500, $res->json('summary.gross'));
        $this->assertEquals(20000, $res->json('services.revenue'));
        $this->assertSame(1, $res->json('products.orders'));
        $this->assertCount(12, $res->json('months'));

        foreach (['whatsapp', 'sms', 'email'] as $channel) {
            $this->withToken($token)->getJson('/api/app/v1/campaigns?channel='.$channel.'&range=30d')->assertOk()->assertJsonPath('channel', $channel);
        }
        $this->withToken($token)->getJson('/api/app/v1/campaigns?channel=sms&range=all')->assertJsonPath('campaigns.0.name', 'Eid offer');
    }

    public function test_admin_page_shows_one_qr_for_the_app_and_the_sms_phone(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        Filament::setCurrentPanel('admin');

        $page = Livewire::test(MobileApp::class)->callAction('connect', ['sms' => true, 'sms_name' => 'Office phone'])->assertHasNoErrors();
        $this->assertNotNull($page->get('qrSvg'));
        $this->assertStringStartsWith('A', $page->get('code'));
        $device = SmsDevice::where('name', 'Office phone')->firstOrFail();

        // The app pairs both: the business side and the SMS sender.
        $this->postJson('/api/app/v1/pair', ['code' => $page->get('code')])->assertOk();
        $this->postJson('/api/sms/v1/pair', ['code' => $page->get('smsCode')])->assertOk()->assertJsonPath('site.url', url('/'));
        $this->assertTrue($device->refresh()->isPaired());
        $page->call('disconnect', AppToken::whereNotNull('token_hash')->value('id'));
        $this->assertSame(0, AppToken::whereNotNull('token_hash')->count());
    }
}
