<?php

namespace Tests\Feature;

use App\Models\Automation;
use App\Models\License;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use App\Services\Marketing\Campaigns;
use App\Services\OrderFulfillment;
use App\Services\Reports;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function order(float $amount, array $extra = []): Order
    {
        $plan = Plan::where('is_active', true)->firstOrFail();

        return Order::create($extra + ['number' => 'GX-T'.random_int(10000, 99999), 'product_id' => $plan->product_id, 'plan_id' => $plan->id, 'item_name' => 'Test',
            'customer_name' => 'Rafi', 'email' => 'rafi@example.com', 'phone' => '01711000001', 'currency' => 'BDT', 'subtotal' => $amount, 'amount' => $amount,
            'payment_method' => 'eps', 'payment_status' => 'paid', 'paid_at' => now()]);
    }

    public function test_part_and_full_refunds_are_counted_in_net_revenue(): void
    {
        $a = $this->order(1000);
        $b = $this->order(500, ['email' => 'nila@example.com']);
        $f = app(OrderFulfillment::class);

        $f->reverse($a, 'refunded', 300, 'Paid twice', false);
        $this->assertSame('paid', $a->fresh()->payment_status, 'a part refund keeps the order paid');
        $this->assertEquals(300, $a->fresh()->refunded_amount);

        $f->reverse($b, 'refunded');
        $this->assertSame('refunded', $b->fresh()->payment_status);
        $this->assertEquals(500, $b->fresh()->refunded_amount);

        [$from, $to] = Reports::period('this_month');
        $s = app(Reports::class)->summary($from, $to);
        $this->assertEquals(1500, $s['gross']);
        $this->assertEquals(800, $s['refunds']);
        $this->assertEquals(700, $s['net']);
        $this->assertSame(2, $s['orders']);
        $this->assertSame(2, $s['new_customers']);
        $this->assertEquals(700, collect(app(Reports::class)->months())->last()['net']);
    }

    public function test_recurring_revenue_and_renewal_reminders(): void
    {
        // Fixed hour: the license ends at 12:00, so before noon (UTC) "14 days before" had not been reached yet and the test failed.
        $this->travelTo(now()->setTime(13, 0));
        Mail::fake();
        $user = User::factory()->create(['role' => 'customer', 'email' => 'buyer@example.com']);
        $order = $this->order(12000, ['user_id' => $user->id]);
        License::create(['user_id' => $user->id, 'order_id' => $order->id, 'license_id' => 'LIC-YEAR1', 'product_code' => 'pos', 'product_name' => 'Shop POS',
            'type' => 'term', 'term_months' => 12, 'status' => 'active', 'expires_at' => now()->addDays(14)->setTime(12, 0)]);

        $r = app(Reports::class)->recurring();
        $this->assertEquals(1000, $r['mrr']);
        $this->assertEquals(12000, $r['arr']);
        $this->assertSame(1, $r['due']);

        // Renewal reminders are automations (Outreach → Campaigns → Automations) using the license_expiring template.
        Automation::where('trigger', 'license_expiring')->delete();
        $a = Automation::create(['name' => 'Renewal reminder: 14 days before', 'trigger' => 'license_expiring', 'delay_days' => 14, 'channel' => 'email',
            'template' => 'license_expiring', 'is_active' => true, 'subject' => ['en' => '', 'bn' => ''], 'body' => ['en' => '', 'bn' => '']]);
        app(Campaigns::class)->tick();
        app(Campaigns::class)->tick();
        $this->assertSame(['sent'], $a->messages()->pluck('status')->all(), 'once per license and step');
        $this->assertSame('buyer@example.com', $a->messages()->first()->contact->email);
    }

    public function test_reports_page_opens_for_admins_only(): void
    {
        $this->order(2500, ['utm' => ['source' => 'facebook', 'campaign' => 'eid']]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/panel/reports')->assertOk()->assertSee('Net revenue')->assertSee('facebook · eid');
        $this->get('/panel/reports?range=last_year')->assertOk();

        $this->actingAs(User::factory()->create(['role' => 'editor']));
        $this->get('/panel/reports')->assertForbidden();
    }
}
