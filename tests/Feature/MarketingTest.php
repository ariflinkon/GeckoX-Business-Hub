<?php

namespace Tests\Feature;

use App\Models\Automation;
use App\Models\Broadcast;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\MarketingMessage;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Segment;
use App\Models\SmsDevice;
use App\Models\SmsMessage;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\Marketing\Audience;
use App\Services\Marketing\Campaigns;
use App\Services\Marketing\Contacts;
use App\Services\SmsGateway;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MarketingTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function emailCampaign(array $rules = ['consent' => 'opted_in']): Broadcast
    {
        return Broadcast::create([
            'name' => 'Eid offer', 'channel' => 'email', 'segment_id' => Segment::create(['name' => 'Test', 'rules' => $rules])->id,
            'subject' => ['en' => 'Hello {name}', 'bn' => '{name}, শুভেচ্ছা'],
            'body' => ['en' => '<p>Hi {name}, see <a href="https://geckox.net/products">our software</a>.</p>', 'bn' => '<p>দেখুন <a href="/products">সফটওয়্যার</a></p>'],
        ]);
    }

    protected function paidOrder(string $email, array $extra = []): Order
    {
        $plan = Plan::where('is_active', true)->firstOrFail();

        return Order::create($extra + ['number' => 'GX-M'.random_int(1000, 9999), 'product_id' => $plan->product_id, 'plan_id' => $plan->id, 'item_name' => 'Test',
            'customer_name' => 'Rafi Ahmed', 'email' => $email, 'phone' => '01711000001', 'currency' => 'BDT', 'subtotal' => 900, 'amount' => 900,
            'payment_method' => 'manual', 'payment_status' => 'paid', 'paid_at' => now()]);
    }

    public function test_contacts_come_from_newsletter_leads_and_orders(): void
    {
        $this->post(route('subscribe'), ['email' => 'Nadia@Example.com'])->assertRedirect();
        Lead::create(['name' => 'Karim', 'phone' => '01811000000', 'email' => 'karim@example.com', 'source' => 'contact']);
        $this->paidOrder('rafi@example.com');

        $nadia = Contact::where('email', 'nadia@example.com')->sole();
        $this->assertTrue($nadia->email_opt_in);
        $this->assertSame(['subscriber'], $nadia->sources);

        $this->assertFalse(Contact::where('email', 'karim@example.com')->sole()->email_opt_in);

        $rafi = Contact::where('email', 'rafi@example.com')->sole();
        $this->assertSame(1, $rafi->orders_count);
        $this->assertEquals(900, $rafi->total_spent);
        $this->assertContains('customer', $rafi->sources);

        // Who a campaign reaches depends on permission.
        $a = app(Audience::class);
        $this->assertSame(['nadia@example.com'], $a->query(['consent' => 'opted_in'])->pluck('email')->all());
        $this->assertEqualsCanonicalizing(['nadia@example.com', 'rafi@example.com'], $a->query(['consent' => 'customers'])->pluck('email')->all());
        $this->assertSame(['rafi@example.com'], $a->query(['consent' => 'customers', 'bought' => 'yes'])->pluck('email')->all());
    }

    public function test_email_campaign_tracks_opens_clicks_and_unsubscribes(): void
    {
        app(Contacts::class)->touch(['email' => 'one@example.com', 'name' => 'Mitu Akter', 'locale' => 'en', 'opt_in' => true], 'subscriber');
        app(Contacts::class)->touch(['email' => 'two@example.com', 'opt_in' => true], 'subscriber');
        $b = $this->emailCampaign();

        $campaigns = app(Campaigns::class);
        $this->assertSame(2, $campaigns->start($b));
        $this->assertSame('sending', $b->fresh()->status);

        $r = $campaigns->tick();
        $this->assertSame(2, $r['emails']);
        $this->assertSame('sent', $b->fresh()->status);

        $m = MarketingMessage::whereHas('contact', fn ($q) => $q->where('email', 'one@example.com'))->sole();
        [$subject, $html] = $campaigns->render($b, $m);
        $this->assertSame('Hello Mitu', $subject);
        $this->assertStringContainsString(route('marketing.open', $m->token), $html);
        $this->assertStringNotContainsString('href="https://geckox.net/products"', $html);

        // Open pixel and a signed link.
        $this->get(route('marketing.open', $m->token))->assertOk()->assertHeader('Content-Type', 'image/gif');
        $this->get(Campaigns::clickUrl($m, 'https://geckox.net/products'))->assertRedirect('https://geckox.net/products');
        $this->get(route('marketing.click', ['token' => $m->token, 'u' => 'https://evil.example', 's' => 'x']))->assertRedirect('/');
        $m->refresh();
        $this->assertNotNull($m->opened_at);
        $this->assertNotNull($m->clicked_at);

        // Unsubscribe: the page asks, the button (or a mail app's one-click POST) does it.
        $this->get($m->unsubscribeUrl())->assertOk()->assertSee('one@example.com');
        $this->assertNull($m->contact->fresh()->unsubscribed_at);
        $this->post($m->unsubscribeUrl(), ['List-Unsubscribe' => 'One-Click'])->assertNoContent();
        $this->assertNotNull($m->contact->fresh()->unsubscribed_at);
        $this->assertSame(1, $b->stats()['unsubscribed']);

        $this->assertSame(1, $campaigns->start($this->emailCampaign()), 'unsubscribed people are left out next time');
    }

    public function test_sending_stays_within_limits_and_uses_the_fallback(): void
    {
        foreach (['a', 'b', 'c'] as $x) {
            app(Contacts::class)->touch(['email' => "$x@example.com", 'opt_in' => true], 'subscriber');
        }
        $s = app(Settings::class);
        $s->setGroup('marketing', ['provider' => 'smtp', 'smtp_per_minute' => 1, 'smtp_per_day' => 100] + $s->group('marketing'));
        $campaigns = app(Campaigns::class);
        $campaigns->start($this->emailCampaign());

        $r = $campaigns->tick();
        $this->assertSame(1, $r['emails']);
        $this->assertSame(2, $r['waiting']);

        // Brevo takes over when the mailbox is at its limit.
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => '<abc@brevo>'], 201)]);
        $s->setGroup('marketing', ['fallback' => 'brevo', 'brevo_key_enc' => Crypt::encryptString('k-123')] + $s->group('marketing'));
        $r = $campaigns->tick();
        $this->assertSame(2, $r['emails']);
        Http::assertSent(fn (ClientRequest $req) => $req->hasHeader('api-key', 'k-123') && $req['subject'] !== '' && isset($req['headers']['List-Unsubscribe']));
        $this->assertSame(2, MarketingMessage::where('provider', 'brevo')->where('provider_id', '<abc@brevo>')->count());
    }

    public function test_whatsapp_campaign_goes_to_the_whatsapp_server_only(): void
    {
        $s = app(Settings::class);
        $s->setGroup('sms', ['enabled' => true, 'whatsapp_enabled' => true, 'quiet_from' => '', 'quiet_to' => '', 'whatsapp_quiet_from' => '', 'whatsapp_quiet_to' => ''] + $s->group('sms'));
        app(Contacts::class)->touch(['phone' => '01711000009', 'name' => 'Sumi', 'opt_in' => true], 'subscriber');
        $b = Broadcast::create(['name' => 'WA', 'channel' => 'whatsapp', 'segment_id' => Segment::create(['name' => 'All', 'rules' => []])->id,
            'sms_text' => ['en' => 'Hi {name}, new update', 'bn' => '{name}, নতুন আপডেট']]);
        $campaigns = app(Campaigns::class);
        $campaigns->start($b);
        $this->assertSame(1, $campaigns->tick()['texts']);

        $wa = SmsMessage::sole();
        $this->assertSame('whatsapp', $wa->channel);
        $this->assertStringContainsString('Sumi', $wa->body);

        $sms = SmsDevice::create(['name' => 'SIM', 'channel' => 'sms', 'per_minute' => 10, 'per_day' => 100, 'allow_marketing' => true, 'is_active' => true]);
        $server = SmsDevice::create(['name' => 'WA server', 'channel' => 'whatsapp', 'per_minute' => 10, 'per_day' => 100, 'allow_marketing' => true, 'is_active' => true]);
        $gateway = app(SmsGateway::class);
        $this->assertCount(0, $gateway->claim($sms));
        $this->assertSame([$wa->id], $gateway->claim($server)->pluck('id')->all());
    }

    public function test_automations_reach_only_people_after_they_are_switched_on(): void
    {
        $welcome = Automation::where('trigger', 'welcome')->sole();
        $after = Automation::where('trigger', 'after_purchase')->sole();
        $winBack = Automation::where('trigger', 'win_back')->sole();
        $campaigns = app(Campaigns::class);

        Subscriber::create(['email' => 'early@example.com', 'locale' => 'en']);
        $this->travel(1)->minutes();
        $welcome->update(['is_active' => true]);
        $after->update(['is_active' => true, 'delay_days' => 0]);
        $winBack->update(['is_active' => true]);
        $this->travel(1)->minutes();

        Subscriber::create(['email' => 'new@example.com', 'locale' => 'bn']);
        $order = $this->paidOrder('buyer@example.com');
        $this->travel(1)->minutes();

        $campaigns->tick();
        $this->assertSame(['new@example.com'], $welcome->messages()->with('contact')->get()->pluck('contact.email')->all());
        $this->assertSame('order-'.$order->id, $after->messages()->sole()->ref);
        $this->assertSame(0, $winBack->messages()->count());
        $this->assertSame(2, MarketingMessage::where('status', 'sent')->count());

        $campaigns->tick();
        $this->assertSame(2, MarketingMessage::count(), 'nobody gets the same automation twice');

        // Six months later with no new order: one win-back.
        $this->travel(181)->days();
        $campaigns->tick();
        $campaigns->tick();
        $this->assertSame(1, $winBack->messages()->count());
    }

    public function test_admin_marketing_pages_open(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        app(Contacts::class)->touch(['email' => 'list@example.com', 'name' => 'Listed', 'opt_in' => true], 'subscriber');
        $b = $this->emailCampaign();

        $this->get('/panel/contacts')->assertOk()->assertSee('list@example.com');
        $this->get('/panel/segments')->assertOk()->assertSee('Everyone who agreed to get offers');
        $this->get('/panel/segments/create')->assertOk();
        $this->get('/panel/marketing-campaigns')->assertOk()->assertSee('Eid offer');
        $this->get('/panel/marketing-campaigns/create')->assertOk();
        $this->get('/panel/marketing-campaigns/'.$b->id.'/edit')->assertOk();
        $this->get('/panel/automations')->assertOk()->assertSee('Welcome');
        $this->get('/panel/automations/'.Automation::first()->id.'/edit')->assertOk();
        $this->get('/panel/outreach-settings?channel=email')->assertOk()->assertSee('Campaigns and automations go through');
        $this->get('/panel/outreach-templates?tab=email')->assertOk()->assertSee('Purchase confirmation');
        $this->get('/panel/outreach-reports')->assertOk()->assertSee('Channels compared');
    }

    public function test_text_campaign_links_become_short_tracked_links(): void
    {
        $s = app(Settings::class);
        $s->setGroup('sms', ['enabled' => true, 'quiet_from' => '', 'quiet_to' => ''] + $s->group('sms'));
        app(Contacts::class)->touch(['phone' => '01711000010', 'name' => 'Rumi', 'opt_in' => true, 'locale' => 'bn'], 'subscriber');
        $b = Broadcast::create(['name' => 'Eid SMS', 'channel' => 'sms', 'segment_id' => Segment::create(['name' => 'All', 'rules' => []])->id,
            'sms_text' => ['en' => 'Offer: https://geckox.net/eid', 'bn' => '{name}, ঈদ অফার: https://geckox.net/eid?utm_source=sms। দেখুন']]);
        $campaigns = app(Campaigns::class);
        $campaigns->start($b);
        $campaigns->tick();

        $m = MarketingMessage::where('broadcast_id', $b->id)->sole();
        $body = SmsMessage::sole()->body;
        $short = route('marketing.short', substr($m->token, 0, 12).'0');
        $this->assertStringContainsString($short.'। দেখুন', $body);
        $this->assertStringNotContainsString('utm_source', $body);

        $this->get($short)->assertRedirect('https://geckox.net/eid?utm_source=sms');
        $this->assertNotNull($m->fresh()->clicked_at);
        $this->get(route('marketing.short', substr($m->token, 0, 12).'5'))->assertRedirect('/');
        $this->assertSame(1, $b->fresh()->stats()['clicked']);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $b->update(['status' => 'sent']);
        $this->get('/panel/marketing-campaigns/'.$b->id.'/edit')->assertOk()->assertSee('Recipients')->assertSee('Clicked a link');
        $this->get('/panel/reports')->assertOk()->assertSee('Marketing messages');
    }
}
