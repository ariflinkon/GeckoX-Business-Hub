<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Order;
use App\Models\Plan;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\Tracking;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConversionLogTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function configure(): void
    {
        app(Settings::class)->setGroup('tracking', [
            'meta_pixel_id' => '123', 'meta_capi_token' => 'SECRET-TOKEN',
            'ga4_id' => 'G-TEST', 'ga4_api_secret' => 'ga-secret',
        ]);
    }

    public function test_ga_cookie_becomes_a_client_id(): void
    {
        $this->assertSame('1234567.1700000000', Tracking::gaClientId('GA1.1.1234567.1700000000'));
        $this->assertNull(Tracking::gaClientId('junk'));
    }

    public function test_lead_is_sent_to_meta_only_and_logged(): void
    {
        $this->configure();
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1]), '*' => Http::response('', 204)]);

        $this->withUnencryptedCookie('_fbp', 'fb.1.111.222')
            ->post(route('leads.store'), ['name' => 'Sadia', 'phone' => '01711000000', 'email' => 'sadia@example.com'])
            ->assertRedirect();

        $log = TrackingEvent::sole();
        $this->assertSame(['meta', 'Lead', 'sent'], [$log->platform, $log->event, $log->status]);
        $this->assertInstanceOf(Lead::class, $log->subject);
        Http::assertSent(fn (ClientRequest $r) => str_contains($r->url(), 'graph.facebook.com') && $r['data'][0]['user_data']['fbp'] === 'fb.1.111.222');
        Http::assertNotSent(fn (ClientRequest $r) => str_contains($r->url(), 'google-analytics.com'));
    }

    public function test_purchase_goes_to_ga4_with_saved_browser_ids_and_failures_are_logged_without_tokens(): void
    {
        $this->configure();
        $this->withoutDefer();
        Http::fake([
            'graph.facebook.com/*' => Http::response(['error' => ['message' => 'Invalid token SECRET-TOKEN']], 400),
            'www.google-analytics.com/*' => Http::response('', 204),
        ]);
        $plan = Plan::where('is_active', true)->firstOrFail();
        $order = Order::create(['number' => 'GX-T9', 'product_id' => $plan->product_id, 'plan_id' => $plan->id, 'item_name' => 'Test', 'customer_name' => 'Tanvir',
            'email' => 'tanvir@example.com', 'phone' => '01700000000', 'currency' => 'BDT', 'subtotal' => 500, 'amount' => 500, 'payment_method' => 'manual',
            'tracking' => ['ga' => '555.1700000000', 'fbp' => 'fb.1.9.9']]);

        app(Tracking::class)->send('Purchase', ['email' => $order->email] + $order->tracking, ['value' => 500.0, 'currency' => 'BDT', 'content_ids' => [(string) $plan->id]], 'purchase-GX-T9', null, $order);

        Http::assertSent(fn (ClientRequest $r) => str_contains($r->url(), 'google-analytics.com/mp/collect') && $r['client_id'] === '555.1700000000'
            && $r['events'][0]['params']['transaction_id'] === 'purchase-GX-T9');
        $meta = TrackingEvent::where('platform', 'meta')->sole();
        $this->assertSame('failed', $meta->status);
        $this->assertSame(400, $meta->http_status);
        $this->assertStringNotContainsString('SECRET-TOKEN', $meta->response);
        $this->assertSame('sent', TrackingEvent::where('platform', 'ga4')->sole()->status);
    }

    public function test_nothing_is_sent_without_keys_and_log_page_opens(): void
    {
        Http::fake();
        $this->withoutDefer();
        app(Tracking::class)->send('Purchase', [], ['value' => 1], 'x');
        Http::assertNothingSent();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/panel/tracking-events')->assertOk()->assertSee('No server-side events yet');
        $this->get('/panel/tracking-settings')->assertOk()->assertSee('Measurement Protocol API secret');
    }
}
