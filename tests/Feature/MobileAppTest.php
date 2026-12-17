<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings\ChannelSettings;
use App\Models\AppToken;
use App\Models\Broadcast;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\SmsDevice;
use App\Models\SmsMessage;
use App\Models\User;
use App\Services\SmsGateway;
use App\Support\Settings;
use Filament\Actions\Testing\TestAction;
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

        $page = Livewire::test(ChannelSettings::class)->callAction(TestAction::make('connect')->schemaComponent('connect-phone', 'form'), ['sms' => true, 'sms_name' => 'Office phone'])->assertHasNoErrors();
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

    public function test_payment_link_custom_range_and_series(): void
    {
        [, $token] = $this->connected();
        $plan = $this->plan();
        $res = $this->withToken($token)->postJson('/api/app/v1/orders', ['plan_id' => $plan->id, 'customer_name' => 'Payer', 'email' => 'payer@example.com',
            'phone' => '01811000001', 'paid' => false])->assertCreated();
        $url = $res->json('order.pay_url');
        $this->assertNotNull($url);
        $this->assertMatchesRegularExpression('#/p/[A-Za-z0-9]{10}$#', $url);
        // Without EPS the link lands on the order page; the order stays pending.
        $this->get(parse_url($url, PHP_URL_PATH))->assertRedirect();
        $number = $res->json('order.number');
        $this->assertSame('pending', Order::where('number', $number)->value('payment_status'));
        $this->get('/p/zzzzzzzzzz')->assertNotFound();

        // Texting the link needs the channel switched on.
        $this->withToken($token)->postJson('/api/app/v1/orders/'.$number.'/send-link', ['channel' => 'sms'])->assertStatus(422)->assertJsonPath('error.code', 'CHANNEL_OFF');
        app(Settings::class)->setGroup('sms', ['enabled' => true] + app(Settings::class)->group('sms'));
        $this->withToken($token)->postJson('/api/app/v1/orders/'.$number.'/send-link', ['channel' => 'sms'])->assertOk();
        $this->assertStringContainsString('/p/', SmsMessage::latest('id')->value('body'));

        // Paid orders have no link.
        $this->withToken($token)->postJson('/api/app/v1/orders/'.$number.'/approve')->assertOk()->assertJsonPath('order.pay_url', null);

        $r = $this->withToken($token)->getJson('/api/app/v1/summary?range=custom&from='.now()->subDays(9)->toDateString().'&to='.now()->toDateString())->assertOk();
        $this->assertSame('custom', $r->json('range'));
        $this->assertCount(10, $r->json('series'));
        $this->assertSame(1, array_sum(array_column($r->json('series'), 'orders')));
        $this->withToken($token)->getJson('/api/app/v1/campaigns?channel=sms&range=custom&from=2026-01-01&to=2026-01-31')->assertOk()->assertJsonPath('from', '2026-01-01');
    }

    public function test_app_adds_more_sims_that_send_with_their_own_limits(): void
    {
        [, $token] = $this->connected();
        app(Settings::class)->setGroup('sms', ['enabled' => true, 'quiet_from' => '', 'quiet_to' => ''] + app(Settings::class)->group('sms'));
        $a = $this->withToken($token)->postJson('/api/app/v1/sms-devices', ['sim_slot' => 0, 'operator' => 'GP', 'per_day' => 1, 'device_model' => 'Galaxy'])->assertCreated();
        $b = $this->withToken($token)->postJson('/api/app/v1/sms-devices', ['sim_slot' => 1, 'operator' => 'Robi', 'per_day' => 5])->assertCreated();
        $this->assertSame('Galaxy · SIM 1 GP', $a->json('device.name'));
        $this->withToken($token)->getJson('/api/app/v1/sms-devices')->assertOk()->assertJsonCount(2, 'devices');

        $sms = app(SmsGateway::class);
        foreach (range(1, 3) as $i) {
            $sms->queue('0171100000'.$i, 'Notice '.$i, 'transactional');
        }
        // SIM 1 reaches its daily limit after one; SIM 2 takes the rest.
        $this->assertCount(1, $this->withToken($a->json('token'))->postJson('/api/sms/v1/messages/claim', ['max' => 5])->json('messages'));
        $this->assertCount(0, $this->withToken($a->json('token'))->postJson('/api/sms/v1/messages/claim', ['max' => 5])->json('messages'));
        $this->assertCount(2, $this->withToken($b->json('token'))->postJson('/api/sms/v1/messages/claim', ['max' => 5])->json('messages'));

        $this->withToken($token)->postJson('/api/app/v1/sms-devices/'.$a->json('device.id').'/unpair')->assertOk();
        $this->withToken($a->json('token'))->postJson('/api/sms/v1/heartbeat')->assertStatus(401);
    }
}
