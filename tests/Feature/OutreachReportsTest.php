<?php

namespace Tests\Feature;

use App\Filament\Pages\OutreachReports;
use App\Models\Automation;
use App\Models\Broadcast;
use App\Models\Contact;
use App\Models\MarketingMessage;
use App\Models\Order;
use App\Models\SmsMessage;
use App\Models\User;
use App\Services\Marketing\OutreachReport;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class OutreachReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    /** One e-mail campaign, one SMS automation and one WhatsApp campaign with known results. */
    protected function seedMessages(): void
    {
        $a = Contact::create(['email' => 'a@example.com', 'name' => 'A', 'phone' => '01711000001', 'email_opt_in' => true]);
        $b = Contact::create(['email' => 'b@example.com', 'name' => 'B', 'phone' => '01711000002', 'email_opt_in' => true]);
        $order = Order::create(['number' => Order::generateNumber(), 'item_name' => 'POS', 'customer_name' => 'A', 'email' => 'a@example.com',
            'phone' => '01711000001', 'amount' => 1500, 'payment_status' => 'paid']);

        $mail = Broadcast::create(['name' => 'Eid mail', 'channel' => 'email', 'status' => 'sent']);
        MarketingMessage::create(['broadcast_id' => $mail->id, 'contact_id' => $a->id, 'channel' => 'email', 'status' => 'sent',
            'sent_at' => now()->subDay(), 'opened_at' => now()->subDay(), 'clicked_at' => now()->subDay(), 'order_id' => $order->id]);
        MarketingMessage::create(['broadcast_id' => $mail->id, 'contact_id' => $b->id, 'channel' => 'email', 'status' => 'failed', 'error' => 'Bounced']);

        $nudge = Automation::create(['name' => 'Cart nudge SMS', 'trigger' => 'after_purchase', 'channel' => 'sms', 'delay_days' => 1, 'is_active' => true]);
        foreach ([[$a, 'delivered'], [$b, 'failed']] as [$c, $status]) {
            $m = MarketingMessage::create(['automation_id' => $nudge->id, 'contact_id' => $c->id, 'channel' => 'sms', 'status' => 'sent', 'sent_at' => now()->subDays(2)]);
            (new SmsMessage)->forceFill(['uuid' => (string) Str::uuid(), 'to' => '88'.$c->phone, 'body' => 'Hi', 'channel' => 'sms', 'purpose' => 'marketing', 'status' => $status,
                'related_type' => $m->getMorphClass(), 'related_id' => $m->id, 'sent_at' => $status === 'failed' ? null : now()->subDays(2),
                'delivered_at' => $status === 'delivered' ? now()->subDays(2) : null])->save();
        }

        $wa = Broadcast::create(['name' => 'WA promo', 'channel' => 'whatsapp', 'status' => 'sent']);
        $m = MarketingMessage::create(['broadcast_id' => $wa->id, 'contact_id' => $a->id, 'channel' => 'whatsapp', 'status' => 'sent', 'sent_at' => now()->subDays(3), 'clicked_at' => now()->subDays(3)]);
        (new SmsMessage)->forceFill(['uuid' => (string) Str::uuid(), 'to' => '8801711000001', 'body' => 'Hi', 'channel' => 'whatsapp', 'purpose' => 'marketing', 'status' => 'delivered',
            'related_type' => $m->getMorphClass(), 'related_id' => $m->id, 'sent_at' => now()->subDays(3), 'delivered_at' => now()->subDays(3),
            'read_at' => now()->subDays(3), 'order_id' => $order->id])->save();

        // Outside the period: not counted.
        MarketingMessage::create(['broadcast_id' => $mail->id, 'contact_id' => $b->id, 'channel' => 'email', 'status' => 'sent', 'sent_at' => now()->subDays(80),
            'created_at' => now()->subDays(80)]);
    }

    public function test_totals_per_channel_and_per_campaign_or_automation(): void
    {
        $this->seedMessages();
        $report = app(OutreachReport::class);
        $sources = $report->sources(now()->subDays(29)->startOfDay()->toImmutable(), now()->endOfDay()->toImmutable());
        $totals = $report->totals($sources);

        $this->assertSame(['sent' => 1, 'delivered' => 1, 'failed' => 1, 'opened' => 1, 'clicked' => 1, 'orders' => 1],
            array_intersect_key($totals['email'], array_flip(['sent', 'delivered', 'failed', 'opened', 'clicked', 'orders'])));
        $this->assertSame(['sent' => 1, 'delivered' => 1, 'failed' => 1, 'orders' => 0],
            array_intersect_key($totals['sms'], array_flip(['sent', 'delivered', 'failed', 'orders'])));
        $this->assertSame(['sent' => 1, 'delivered' => 1, 'seen' => 1, 'clicked' => 1, 'orders' => 1],
            array_intersect_key($totals['whatsapp'], array_flip(['sent', 'delivered', 'seen', 'clicked', 'orders'])));
        $this->assertSame(3, $totals['all']['sent']);
        $this->assertEquals(3000, $totals['all']['revenue']);

        $this->assertSame(['Cart nudge SMS'], $report->sources(null, null, 'sms', 'automation')->pluck('name')->all());
        $this->assertSame(['Eid mail', 'WA promo'], $report->sources(null, null, null, 'campaign')->pluck('name')->sort()->values()->all());
    }

    public function test_dashboard_switches_between_all_and_one_channel(): void
    {
        $this->seedMessages();

        $this->get('/panel/outreach-reports')->assertOk()
            ->assertSee('Channels compared')->assertSee('Eid mail')->assertSee('Cart nudge SMS')->assertSee('WA promo')->assertSee('Opened or seen');
        $this->get('/panel/outreach-reports?channel=sms')->assertOk()
            ->assertSee('SMS funnel')->assertSee('Cart nudge SMS')->assertDontSee('Eid mail')->assertDontSee('WA promo')->assertSee('SMS has no read receipts');
        $this->get('/panel/outreach-reports?channel=email&kind=automation')->assertOk()->assertSee('No campaign or automation messages');
        $this->get('/panel/outreach-reports?channel=whatsapp')->assertOk()->assertSee('WhatsApp funnel')->assertSee('Seen')->assertSee('WA promo');

        Livewire::test(OutreachReports::class)
            ->set('channel', 'email')->assertSee('Email funnel')->assertDontSee('Cart nudge SMS')
            ->set('channel', 'nonsense')->assertSet('channel', 'all')
            ->set('range', 'custom')->set('from', now()->subDays(90)->format('Y-m-d'))->set('to', now()->subDays(60)->format('Y-m-d'))
            ->assertSee('Eid mail')->assertDontSee('WA promo')
            ->call('mountAction', 'export')->assertHasNoErrors();

        // The per-message log is one click away and has no menu item of its own.
        $this->get('/panel/outreach-message-log?channel=sms')->assertOk()->assertSee('Message log');
    }
}
