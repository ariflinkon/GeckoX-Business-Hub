<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderFulfillment;
use App\Support\Settings;
use App\Support\TrackEvents;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TrackEventsTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function paidOrder(array $plan = []): Order
    {
        app(Settings::class)->setGroup('tracking', ['meta_pixel_id' => '123', 'meta_capi_token' => 'T', 'tiktok_pixel_id' => 'TT', 'tiktok_events_token' => 'TT-T', 'ga4_id' => 'G-1', 'ga4_api_secret' => 'S']);
        Http::fake(['business-api.tiktok.com/*' => Http::response(['code' => 0]), '*' => Http::response(['ok' => true])]);
        Mail::fake();
        $this->withoutDefer();
        $product = Product::create(['type' => 'saas', 'slug' => 'zz-track-clinic', 'name' => ['en' => 'Clinic Manager'], 'delivery' => 'download', 'is_active' => true]);
        $plan = Plan::create($plan + ['product_id' => $product->id, 'name' => ['en' => 'Business'], 'billing_period' => 'yearly', 'price_bdt' => 9000, 'is_active' => true]);
        $user = User::factory()->create(['role' => 'customer']);
        $order = Order::create(['number' => 'GX1ZZ', 'user_id' => $user->id, 'product_id' => $product->id, 'plan_id' => $plan->id, 'item_name' => 'Clinic',
            'customer_name' => 'Karim', 'email' => $user->email, 'amount' => 9000, 'currency' => 'BDT', 'payment_method' => 'manual', 'payment_status' => 'pending', 'status' => 'pending', 'locale' => 'en']);

        return app(OrderFulfillment::class)->markPaid($order);
    }

    public function test_purchase_reaches_each_platform_in_its_own_shape_with_a_subscription(): void
    {
        $this->paidOrder();

        Http::assertSent(fn (ClientRequest $r) => str_contains($r->url(), 'graph.facebook.com') && $r['data'][0]['event_name'] === 'Purchase'
            && $r['data'][0]['custom_data']['contents'][0] === ['id' => (string) Order::where('number', 'GX1ZZ')->value('plan_id'), 'quantity' => 1, 'item_price' => 9000.0]
            && $r['data'][0]['custom_data']['order_id'] === 'GX1ZZ');
        Http::assertSent(fn (ClientRequest $r) => str_contains($r->url(), 'tiktok') && $r['data'][0]['event'] === 'CompletePayment'
            && $r['data'][0]['properties']['contents'][0]['content_name'] === 'Clinic Manager');
        Http::assertSent(fn (ClientRequest $r) => str_contains($r->url(), 'google-analytics') && $r['events'][0]['name'] === 'purchase'
            && $r['events'][0]['params']['transaction_id'] === 'GX1ZZ' && $r['events'][0]['params']['items'][0]['item_variant'] === 'Business · yearly');
        // A yearly plan renews, so it is also a subscription start.
        Http::assertSent(fn (ClientRequest $r) => str_contains($r->url(), 'graph.facebook.com') && $r['data'][0]['event_name'] === 'Subscribe' && $r['data'][0]['event_id'] === 'sub-GX1ZZ');
    }

    public function test_trial_plans_send_start_trial_and_switched_off_events_stay_quiet(): void
    {
        $this->paidOrder(['is_trial' => true, 'price_bdt' => 0]);
        Http::assertSent(fn (ClientRequest $r) => str_contains($r->url(), 'graph.facebook.com') && $r['data'][0]['event_name'] === 'StartTrial');

        app(Settings::class)->setGroup('tracking', ['meta_pixel_id' => '123', 'meta_capi_token' => 'T', 'events' => ['Lead']]);
        $this->assertFalse(TrackEvents::enabled('Purchase'));
        $this->assertTrue(TrackEvents::enabled('Lead'));
    }

    public function test_signup_fires_complete_registration_in_the_browser(): void
    {
        $this->post(route('register'), ['name' => 'Mina', 'email' => 'mina@example.com', 'phone' => '01711000009', 'password' => 'long-password-1', 'password_confirmation' => 'long-password-1']);
        $this->assertSame('CompleteRegistration', session('gx_track')[0]['event'] ?? null);
    }
}
