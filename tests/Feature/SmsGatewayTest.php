<?php

namespace Tests\Feature;

use App\Filament\Pages\MessageReports;
use App\Filament\Pages\Outbox;
use App\Filament\Resources\SmsDevices\Pages\CreateSmsDevice;
use App\Filament\Resources\SmsDevices\Pages\ListSmsDevices;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Broadcast;
use App\Models\Contact;
use App\Models\MarketingMessage;
use App\Models\Order;
use App\Models\SmsDevice;
use App\Models\SmsMessage;
use App\Models\User;
use App\Services\OrderFulfillment;
use App\Services\SmsGateway;
use App\Services\WhatsappRunner;
use App\Support\Settings;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class SmsGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $s = app(Settings::class);
        $s->setGroup('sms', ['enabled' => true, 'quiet_from' => '', 'quiet_to' => '', 'whatsapp_quiet_from' => '', 'whatsapp_quiet_to' => ''] + $s->group('sms'));
    }

    protected function pairedPhone(array $attrs = []): array
    {
        $device = SmsDevice::create(['name' => 'Office GP'] + $attrs);
        $code = $device->startPairing();
        $res = $this->postJson('/api/sms/v1/pair', ['code' => strtolower($code), 'device_model' => 'Pixel 6', 'app_version' => '1.0.0', 'operator' => 'GP'])
            ->assertOk()->assertJsonPath('ok', true);

        return [$device->refresh(), $res->json('token')];
    }

    public function test_phone_pairs_once_with_the_code(): void
    {
        [$device, $token] = $this->pairedPhone();
        $this->assertStringStartsWith('gxsms_', $token);
        $this->assertSame('Pixel 6', $device->device_model);
        $this->assertNotSame($token, $device->token_hash);

        // The code is single-use; a wrong token is refused.
        $this->postJson('/api/sms/v1/pair', ['code' => 'XXXX-YYYY'])->assertStatus(422)->assertJsonPath('error.code', 'BAD_CODE');
        $this->withToken('gxsms_wrong')->postJson('/api/sms/v1/heartbeat')->assertStatus(401);
        $this->withToken($token)->postJson('/api/sms/v1/heartbeat', ['battery' => 64, 'charging' => true])->assertOk()->assertJsonPath('config.enabled', true);
        $this->assertSame(64, $device->refresh()->battery);
    }

    public function test_claim_order_limits_and_reports(): void
    {
        [$device, $token] = $this->pairedPhone(['per_minute' => 3, 'per_day' => 100]);
        $sms = app(SmsGateway::class);
        $m1 = $sms->queue('01711000001', 'Promo', 'marketing');
        $m2 = $sms->queue('01711000002', 'Your order is paid', 'transactional');
        $m3 = $sms->queue('+8801711000003', 'Renewal reminder', 'transactional');
        $m4 = $sms->queue('01711000004', 'Second transactional', 'transactional');
        $this->assertSame('8801711000001', $m1->to);

        $res = $this->withToken($token)->postJson('/api/sms/v1/messages/claim', ['max' => 10])->assertOk();
        $this->assertSame([$m2->uuid, $m3->uuid, $m4->uuid], array_column($res->json('messages'), 'id'));   // service notices first, per-minute limit 3
        $this->assertSame('+8801711000002', $res->json('messages.0.to'));
        $this->assertSame('marketing', $sms->queue('01711000005', 'Hello', 'otp')->purpose);   // there is no OTP lane
        $this->assertSame([], $this->withToken($token)->postJson('/api/sms/v1/messages/claim')->json('messages'));

        $this->withToken($token)->postJson('/api/sms/v1/messages/report', ['reports' => [
            ['id' => $m3->uuid, 'status' => 'sent'], ['id' => $m2->uuid, 'status' => 'delivered'], ['id' => $m4->uuid, 'status' => 'failed', 'error' => 'No signal'], ['id' => 'nope', 'status' => 'sent'],
        ]])->assertOk()->assertJsonPath('unknown', ['nope']);

        $this->assertSame('sent', $m3->refresh()->status);
        $this->assertSame('delivered', $m2->refresh()->status);
        $this->assertSame('queued', $m4->refresh()->status);           // retried later
        $this->assertNotNull($m4->send_after);
        $this->assertSame('queued', $m1->refresh()->status);
    }

    public function test_stop_reply_opts_out_of_marketing(): void
    {
        [$device, $token] = $this->pairedPhone();
        $sms = app(SmsGateway::class);
        $queued = $sms->queue('01711000009', 'Offer', 'marketing');

        $this->withToken($token)->postJson('/api/sms/v1/inbox', ['messages' => [['from' => '+8801711000009', 'body' => 'STOP']]])
            ->assertOk()->assertJsonPath('actions', ['unsubscribed']);

        $this->assertSame('cancelled', $queued->refresh()->status);
        $this->assertNull($sms->queue('01711000009', 'Another offer', 'marketing'));
        $this->assertNotNull($sms->queue('01711000009', 'Your order is paid', 'transactional'));
    }

    public function test_unreported_claims_go_back_to_the_queue(): void
    {
        [$device] = $this->pairedPhone();
        $sms = app(SmsGateway::class);
        $m = $sms->queue('01711000010', 'Hello', 'transactional');
        $sms->claim($device);
        $this->assertSame('sending', $m->refresh()->status);

        $m->forceFill(['claimed_at' => now()->subHour()])->save();
        $this->assertSame(1, $sms->maintain()['released']);
        $this->assertSame('queued', $m->refresh()->status);
        $this->assertNull($m->sms_device_id);
    }

    public function test_admin_screens_render(): void
    {
        $this->pairedPhone();
        $admin = User::factory()->create(['role' => 'admin']);
        foreach (['/panel/senders', '/panel/senders/create', '/panel/outbox', '/panel/outbox?channel=email', '/panel/outreach-settings', '/panel/outreach-templates'] as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
        }
        $phone = SmsDevice::create(['name' => 'Second']);
        Livewire::actingAs($admin)->test(ListSmsDevices::class)
            ->mountTableAction('pair', $phone)->assertHasNoErrors();
        $this->assertNotNull($phone->refresh()->pairing_code_hash);
        $this->assertSame(1, SmsMessage::partsFor(str_repeat('a', 160)));
        $this->assertSame(2, SmsMessage::partsFor(str_repeat('ক', 71)));
    }

    public function test_one_senders_list_and_one_outbox_with_a_channel_switch(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $phone = SmsDevice::create(['name' => 'Office GP']);
        $wa = SmsDevice::create(['name' => 'WA server', 'channel' => 'whatsapp']);
        $gateway = app(SmsGateway::class);
        $gateway->queue('01711000001', 'Hello by SMS', 'transactional', ['force' => true]);
        $gateway->queue('01711000002', 'Hello on WhatsApp', 'transactional', ['force' => true, 'channel' => 'whatsapp']);

        // One list of senders, with a switch for WhatsApp numbers and SMS phones.
        Livewire::actingAs($admin)->test(ListSmsDevices::class)->assertCanSeeTableRecords([$phone, $wa])
            ->set('activeTab', 'whatsapp')->assertCanSeeTableRecords([$wa])->assertCanNotSeeTableRecords([$phone])
            ->set('activeTab', 'sms')->assertCanSeeTableRecords([$phone])->assertCanNotSeeTableRecords([$wa]);

        // A WhatsApp number added in the admin runs on the built-in server, so linking shows a QR.
        Livewire::withQueryParams(['tab' => 'whatsapp'])->actingAs($admin)->test(CreateSmsDevice::class)
            ->fillForm(['name' => 'Second WA', 'per_minute' => 3, 'per_day' => 100])->call('create')->assertHasNoFormErrors();
        $second = SmsDevice::where('name', 'Second WA')->first();
        $this->assertSame('whatsapp', $second->channel);
        $this->assertTrue($second->runs_here);

        // One outbox: WhatsApp, SMS and e-mail behind a switch inside the page.
        $this->actingAs($admin)->get('/panel/outbox')->assertOk()->assertSee('Hello on WhatsApp')->assertDontSee('Hello by SMS')->assertSee('E-mail');
        $this->actingAs($admin)->get('/panel/outbox?channel=sms')->assertOk()->assertSee('Hello by SMS')->assertDontSee('Hello on WhatsApp');
        Livewire::actingAs($admin)->test(Outbox::class)->set('channel', 'email')->assertSee('No e-mails yet')
            ->set('channel', 'nonsense')->assertSet('channel', 'whatsapp')
            ->callAction('send', ['channel' => 'whatsapp', 'to' => '01711000003', 'body' => 'Typed in admin', 'purpose' => 'transactional']);
        $this->assertSame('whatsapp', SmsMessage::where('body', 'Typed in admin')->value('channel'));
    }

    public function test_the_site_always_keeps_an_administrator(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $this->assertFalse($admin->canBeDeletedBy($admin));
        $this->assertTrue($customer->canBeDeletedBy($admin));

        // The last admin can't be deleted or demoted, not even outside the admin screens.
        $this->assertThrows(fn () => $admin->delete(), ValidationException::class);
        $this->assertThrows(fn () => $admin->update(['role' => 'customer']), ValidationException::class);
        $this->assertSame('admin', $admin->refresh()->role);

        // The bulk delete skips your own account.
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(ListUsers::class)->assertOk()->assertCanSeeTableRecords([$admin, $customer])->selectTableRecords([$admin->getKey(), $customer->getKey()])
            ->callAction(TestAction::make('delete')->table()->bulk());
        $this->assertNotNull($admin->fresh());
        $this->assertNull($customer->fresh());

        // With a second admin, one can delete the other, but still never themselves.
        $other = User::factory()->create(['role' => 'admin']);
        $this->assertFalse($admin->canBeDeletedBy($admin));
        $this->assertTrue($other->canBeDeletedBy($admin));
        $other->delete();
        $this->assertNull($other->fresh());
    }

    public function test_whatsapp_server_reports_seen_and_the_report_shows_seen_and_clicks(): void
    {
        $s = app(Settings::class);
        $s->setGroup('sms', ['whatsapp_enabled' => true] + $s->group('sms'));
        [$server, $token] = $this->pairedPhone(['name' => 'WA', 'channel' => 'whatsapp']);
        $contact = Contact::create(['name' => 'Rahim', 'phone' => '01711000005']);
        $mm = MarketingMessage::create(['contact_id' => $contact->id, 'channel' => 'whatsapp', 'token' => str_repeat('a', 32), 'status' => 'sent']);
        $msg = app(SmsGateway::class)->queue('01711000005', 'Eid offer', 'marketing', ['channel' => 'whatsapp', 'related' => $mm, 'force' => true]);
        $claimed = $this->withToken($token)->postJson('/api/sms/v1/messages/claim')->assertOk()->json('messages');
        $this->assertSame($msg->uuid, $claimed[0]['id']);
        $this->withToken($token)->postJson('/api/sms/v1/messages/report', ['reports' => [['id' => $msg->uuid, 'status' => 'read']]])
            ->assertOk()->assertJsonPath('accepted.0', $msg->uuid);
        $msg->refresh();
        $this->assertNotNull($msg->read_at);
        $this->assertNotNull($msg->delivered_at);
        $this->assertNotNull($mm->refresh()->opened_at);
        $mm->forceFill(['clicked_at' => now()])->save();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/panel/outreach-reports?channel=whatsapp')->assertOk()->assertSee('Seen')->assertSee('8801711000005')->assertSee('Rahim');
        $this->actingAs($admin)->get('/panel/outreach-reports?channel=sms')->assertOk()->assertSee('SMS has no read receipts');
        Livewire::actingAs($admin)->test(MessageReports::class, ['channel' => 'whatsapp'])
            ->assertCanSeeTableRecords([$msg])
            ->filterTable('clicked', true)->assertCanSeeTableRecords([$msg])
            ->filterTable('clicked', false)->assertCanNotSeeTableRecords([$msg]);
        $page = new MessageReports;
        $page->channel = 'whatsapp';
        $this->assertSame(['seen' => 1, 'clicked' => 1, 'numbers' => 1], array_intersect_key($page->stats(), ['seen' => 0, 'clicked' => 0, 'numbers' => 0]));
    }

    public function test_a_paid_order_after_a_message_shows_as_bought_and_every_filter_narrows_the_report(): void
    {
        $s = app(Settings::class);
        $s->setGroup('sms', ['whatsapp_enabled' => true] + $s->group('sms'));
        $gw = app(SmsGateway::class);
        $sms = $gw->queue('01711000007', 'Sale today', 'marketing', ['force' => true]);
        $wa = $gw->queue('01711000008', 'Sale today', 'marketing', ['channel' => 'whatsapp', 'force' => true]);
        $old = $gw->queue('01711000007', 'Old offer', 'marketing', ['force' => true]);
        $sms->forceFill(['status' => 'delivered', 'sent_at' => now()->subDay(), 'delivered_at' => now()->subDay()])->save();
        $wa->forceFill(['status' => 'sent', 'sent_at' => now()->subDay()])->save();
        $old->forceFill(['status' => 'delivered', 'sent_at' => now()->subDays(20), 'created_at' => now()->subDays(20)])->save();

        $order = Order::create(['number' => Order::generateNumber(), 'item_name' => 'POS', 'customer_name' => 'Karim', 'email' => 'k@example.com',
            'phone' => '+880 1711-000007', 'amount' => 1500, 'payment_status' => 'pending']);
        app(OrderFulfillment::class)->markPaid($order);

        $this->assertSame($order->id, $sms->refresh()->order_id);
        $this->assertNotNull($sms->purchased_at);
        $this->assertNull($old->refresh()->order_id); // sent long before the order: not credited
        $this->assertNull($wa->refresh()->order_id); // another number

        $admin = User::factory()->create(['role' => 'admin']);
        Livewire::actingAs($admin)->test(MessageReports::class, ['channel' => 'sms'])
            ->assertCanSeeTableRecords([$sms, $old])->assertCanNotSeeTableRecords([$wa])
            ->filterTable('bought', true)->assertCanSeeTableRecords([$sms])->assertCanNotSeeTableRecords([$old])
            ->set('tableFilters.bought.value', null)
            ->filterTable('state', ['delivered'])->assertCanSeeTableRecords([$sms, $old])
            ->set('tableFilters.state.values', [])
            ->filterTable('number', ['number' => '01711000007'])->assertCanSeeTableRecords([$sms])
            ->set('tableFilters.number.number', null)
            ->filterTable('source', ['manual'])->assertCanSeeTableRecords([$sms])
            ->set('range', '7d')->assertCanNotSeeTableRecords([$old])
            ->set('range', 'custom')->set('from', now()->subDays(25)->format('Y-m-d'))->set('to', now()->subDays(15)->format('Y-m-d'))
            ->assertCanSeeTableRecords([$old])->assertCanNotSeeTableRecords([$sms])
            ->set('channel', 'whatsapp')->set('range', '30d')->assertCanSeeTableRecords([$wa])->assertCanNotSeeTableRecords([$sms])
            ->filterTable('state', ['sent'])->assertCanSeeTableRecords([$wa]);

        $page = new MessageReports;
        $page->channel = 'sms';
        $this->assertEquals(['bought' => 1, 'numbers' => 1], array_intersect_key($page->stats(), ['bought' => 0, 'numbers' => 0]));
        $this->actingAs($admin)->get('/panel/outreach-reports?channel=sms')->assertOk()->assertSee('Bought')->assertSee($order->number);
        $this->actingAs($admin)->get('/panel/outreach-reports?channel=all')->assertOk(); // old links land on WhatsApp
    }

    public function test_the_email_report_shows_opens_clicks_and_purchases(): void
    {
        $contact = Contact::create(['email' => 'buyer@example.com', 'name' => 'Buyer', 'email_opt_in' => true]);
        $broadcast = Broadcast::create(['name' => 'Eid offer', 'channel' => 'email', 'status' => 'sent']);
        $opened = MarketingMessage::create(['broadcast_id' => $broadcast->id, 'contact_id' => $contact->id, 'channel' => 'email', 'status' => 'sent',
            'sent_at' => now()->subDay(), 'opened_at' => now()->subDay(), 'clicked_at' => now()->subDay()]);
        $other = Contact::create(['email' => 'quiet@example.com', 'name' => 'Quiet', 'email_opt_in' => true]);
        $unopened = MarketingMessage::create(['broadcast_id' => $broadcast->id, 'contact_id' => $other->id, 'channel' => 'email', 'status' => 'sent', 'sent_at' => now()->subDay()]);

        $order = Order::create(['number' => Order::generateNumber(), 'item_name' => 'POS', 'customer_name' => 'Buyer', 'email' => 'buyer@example.com',
            'phone' => '01700000000', 'amount' => 900, 'payment_status' => 'pending']);
        app(OrderFulfillment::class)->markPaid($order);
        $this->assertSame($order->id, $opened->refresh()->order_id);
        $this->assertNull($unopened->refresh()->order_id);

        $admin = User::factory()->create(['role' => 'admin']);
        Livewire::actingAs($admin)->test(MessageReports::class, ['channel' => 'email'])
            ->assertCanSeeTableRecords([$opened, $unopened])
            ->filterTable('opened', true)->assertCanSeeTableRecords([$opened])->assertCanNotSeeTableRecords([$unopened])
            ->set('tableFilters.opened.value', null)
            ->filterTable('bought', true)->assertCanSeeTableRecords([$opened])->assertCanNotSeeTableRecords([$unopened])
            ->call('mountAction', 'export')->assertHasNoErrors();
        $page = new MessageReports;
        $page->channel = 'email';
        $this->assertEquals(['opened' => 1, 'clicked' => 1, 'bought' => 1, 'people' => 2], array_intersect_key($page->stats(), ['opened' => 0, 'clicked' => 0, 'bought' => 0, 'people' => 0]));
        $this->actingAs($admin)->get('/panel/outreach-reports?channel=email')->assertOk()->assertSee('buyer@example.com')->assertSee('Opened')->assertSee('Unsubscribed');
    }

    public function test_built_in_whatsapp_server_gets_its_own_token_and_shows_its_qr_in_the_admin(): void
    {
        $device = SmsDevice::create(['name' => 'WA here', 'channel' => 'whatsapp', 'runs_here' => true]);
        $runner = app(WhatsappRunner::class);
        $runner->provision($device);
        $config = json_decode(file_get_contents($runner->dir($device).'/config.json'), true);
        $this->assertStringStartsWith('gxsms_', $config['token']);
        $this->assertSame(SmsDevice::hashToken($config['token']), $device->refresh()->token_hash);
        $runner->provision($device); // second time: same token
        $this->assertSame($config, json_decode(file_get_contents($runner->dir($device).'/config.json'), true));

        // Nobody is linking yet.
        $this->withToken($config['token'])->postJson('/api/sms/v1/whatsapp/link', ['state' => 'idle'])->assertOk()->assertJsonPath('want_link', false);
        $this->assertSame('idle', $device->refresh()->linkState());

        // The admin opens "Link WhatsApp": the server is asked for a QR and the window shows it.
        $admin = User::factory()->create(['role' => 'admin']);
        $device->forceFill(['link_requested_at' => now()])->save();
        $this->withToken($config['token'])->postJson('/api/sms/v1/whatsapp/link', ['state' => 'qr', 'qr' => '2@abc,def,ghi'])->assertOk()->assertJsonPath('want_link', true);
        Livewire::actingAs($admin)->test(ListSmsDevices::class)
            ->assertCanSeeTableRecords([$device])->assertSee('Waiting for scan')
            ->mountTableAction('link', $device)->assertMountedActionModalSee('Linked devices')->assertMountedActionModalSeeHtml('<svg');
        $this->assertFileExists($runner->dir($device).'/enabled'); // opening the window lets run.sh start it at once
        $this->assertSame([$device->id => 'starting'], $runner->tick());
        // Switched off in the admin: the "enabled" file goes, and the Node process stops by itself.
        $device->update(['is_active' => false]);
        $this->assertSame([$device->id => 'off'], $runner->tick());
        $this->assertFileDoesNotExist($runner->dir($device).'/enabled');
        $device->update(['is_active' => true]);
        // No heartbeat for long after it was added: the admin is told to add the cron job.
        $device->forceFill(['created_at' => now()->subMinutes(10)])->save();
        $this->assertSame([$device->id => 'no_runner'], $runner->tick());
        $this->assertSame('no_runner', $device->refresh()->linkState());
        file_put_contents($runner->dir($device).'/alive', (string) time());
        file_put_contents($runner->dir($device).'/worker.pid', '1');
        $this->assertSame([$device->id => 'running'], $runner->tick());

        // A pairing code instead of a QR.
        $device->forceFill(['link_phone' => '8801711000001', 'link_command' => 'restart'])->save();
        $this->withToken($config['token'])->postJson('/api/sms/v1/whatsapp/link', ['state' => 'qr', 'qr' => 'x'])
            ->assertJsonPath('pair_phone', '8801711000001')->assertJsonPath('command', 'restart');
        $this->assertNull($device->refresh()->link_command); // a command is handed out once

        // Linked: the number shows, and "Unlink" sends a logout command.
        $this->withToken($config['token'])->postJson('/api/sms/v1/whatsapp/link', ['state' => 'connected', 'phone' => '8801711000001'])->assertOk();
        $device->refresh();
        $this->assertSame('connected', $device->linkState());
        $this->assertSame('+8801711000001', $device->phone_number);
        Livewire::actingAs($admin)->test(ListSmsDevices::class)->assertSee('Linked')
            ->callTableAction('unlink', $device);
        $this->withToken($config['token'])->postJson('/api/sms/v1/whatsapp/link', ['state' => 'connected', 'phone' => '8801711000001'])->assertJsonPath('command', 'logout');

        // An SMS phone cannot use the WhatsApp endpoint; a server that stops reporting shows as stopped.
        [, $smsToken] = $this->pairedPhone();
        $this->withToken($smsToken)->postJson('/api/sms/v1/whatsapp/link', ['state' => 'idle'])->assertStatus(422);
        $device->forceFill(['link_updated_at' => now()->subHour()])->save();
        $this->assertSame('stopped', $device->refresh()->linkState());
        File::deleteDirectory($runner->dir($device));
    }

    public function test_scheduled_tasks_run_inside_the_scheduler_because_the_host_blocks_new_processes(): void
    {
        $events = app(Schedule::class)->events();
        $this->assertNotEmpty($events);
        foreach ($events as $event) {
            $this->assertInstanceOf(CallbackEvent::class, $event, 'Runs as a separate process: '.$event->command);
        }
        $names = array_map(fn ($e) => $e->description, $events);
        foreach (['geckox:marketing', 'geckox:sms-maintain', 'geckox:whatsapp', 'geckox:usd-rate', 'queue:work'] as $name) {
            $this->assertContains($name, $names);
        }
    }

    public function test_quiet_hours_default_to_night_and_switch_off_when_cleared(): void
    {
        $gateway = app(SmsGateway::class);
        $night = now()->setTimezone('Asia/Dhaka')->setTime(22, 30);
        $day = now()->setTimezone('Asia/Dhaka')->setTime(14, 0);
        $s = app(Settings::class);

        $this->assertFalse($gateway->quietHours($night)); // cleared in setUp: no quiet hours at all

        $group = $s->group('sms');
        unset($group['quiet_from'], $group['quiet_to']);
        $s->setGroup('sms', $group);
        $this->assertTrue($gateway->quietHours($night)); // never saved: 21:00–09:00
        $this->assertFalse($gateway->quietHours($day));

        $s->setGroup('sms', ['quiet_from' => '13:00:00', 'quiet_to' => '15:00:00'] + $group); // TimePicker saves seconds
        $this->assertTrue($gateway->quietHours($day));
        $this->assertFalse($gateway->quietHours($night));

        // Each channel has its own: SMS quiet hours do not hold WhatsApp or e-mail back.
        $this->assertFalse($gateway->quietHours($day, 'whatsapp'));
        $this->assertFalse($gateway->quietHours($day, 'email')); // e-mail: any time until the admin sets hours
        $m = app(Settings::class);
        $m->setGroup('marketing', ['quiet_from' => '13:00', 'quiet_to' => '15:00'] + $m->group('marketing'));
        $this->assertTrue($gateway->quietHours($day, 'email'));
        $this->assertFalse($gateway->quietHours($night, 'email'));

        // Each channel's settings have their own quiet hours: WhatsApp and SMS here, e-mail on the e-mail page.
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/panel/outreach-settings')->assertOk()
            ->assertSeeInOrder(['Quiet hours', 'Quiet hours']);
        $this->get('/panel/mail-settings')->assertOk()->assertSee('Quiet hours');
    }

    public function test_marketing_waits_out_quiet_hours_with_the_reason_shown_and_can_be_sent_now_or_deleted(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $admin = User::factory()->create(['role' => 'admin']);
        $wa = SmsDevice::create(['name' => 'WA server', 'channel' => 'whatsapp'])->refresh();
        $s = app(Settings::class);
        $s->setGroup('sms', ['whatsapp_enabled' => true, 'whatsapp_quiet_from' => '21:00', 'whatsapp_quiet_to' => '09:00'] + $s->group('sms'));
        $this->travelTo(now()->setTimezone('Asia/Dhaka')->setTime(3, 0));
        $gateway = app(SmsGateway::class);

        $promo = $gateway->queue('01711000010', 'Night promo', 'marketing', ['force' => true, 'channel' => 'whatsapp']);
        $notice = $gateway->queue('01711000011', 'Order paid', 'transactional', ['force' => true, 'channel' => 'whatsapp']);
        $this->assertSame([$notice->id], $gateway->claim($wa)->pluck('id')->all()); // marketing waits for the morning
        $this->assertFalse($gateway->quietHours(null, 'sms')); // each channel has its own quiet hours
        $this->assertFalse($gateway->quietHours(null, 'email'));
        $this->assertStringContainsString('09:00', $gateway->waitReason($promo, ['any' => true, 'marketing' => true]));
        $this->assertStringContainsString('marketing', $gateway->waitReason($promo, ['any' => true, 'marketing' => false]));
        $this->assertStringContainsString('No active', $gateway->waitReason($promo, ['any' => false, 'marketing' => false]));

        Livewire::actingAs($admin)->test(Outbox::class)->assertSee('Quiet hours: goes out after 09:00')
            ->callTableAction('sendNow', $promo);
        $this->assertSame([$promo->id], $gateway->claim($wa)->pluck('id')->all());

        // Typed in the admin: goes out at once unless the admin switches "Send now" off.
        Livewire::actingAs($admin)->test(Outbox::class)
            ->callAction('send', ['channel' => 'whatsapp', 'to' => '01711000012', 'body' => 'Typed promo', 'purpose' => 'marketing', 'now' => true]);
        $this->assertTrue(SmsMessage::where('body', 'like', 'Typed promo%')->value('skip_quiet_hours'));

        // Mistakes can be deleted, one at a time or several at once, and e-mails too.
        $oops = $gateway->queue('01711000013', 'Oops', 'marketing', ['force' => true, 'channel' => 'whatsapp']);
        $oops2 = $gateway->queue('01711000014', 'Oops 2', 'marketing', ['force' => true, 'channel' => 'whatsapp']);
        $page = Livewire::actingAs($admin)->test(Outbox::class)->callTableAction('delete', $oops);
        $this->assertModelMissing($oops);
        $page->selectTableRecords([$oops2->id, $notice->id])->callAction(TestAction::make('delete')->table()->bulk());
        $this->assertModelMissing($oops2);
        $this->assertModelMissing($notice);
        $this->assertModelExists($promo);

        $contact = Contact::create(['email' => 'oops@example.com', 'name' => 'Oops', 'email_opt_in' => true]);
        $mail = MarketingMessage::create(['contact_id' => $contact->id, 'channel' => 'email', 'token' => str_repeat('b', 32), 'status' => 'queued']);
        Livewire::actingAs($admin)->test(Outbox::class)->set('channel', 'email')->callTableAction('delete', $mail);
        $this->assertModelMissing($mail);
    }
}
