<?php

namespace Tests\Feature;

use App\Filament\Resources\SmsDevices\Pages\ListSmsDevices;
use App\Filament\Resources\WhatsappDevices\Pages\CreateWhatsappDevice;
use App\Filament\Resources\WhatsappMessages\Pages\ListWhatsappMessages;
use App\Models\SmsDevice;
use App\Models\SmsMessage;
use App\Models\User;
use App\Services\SmsGateway;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $s->setGroup('sms', ['enabled' => true, 'quiet_from' => '', 'quiet_to' => ''] + $s->group('sms'));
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
        foreach (['/panel/sms-devices', '/panel/sms-devices/create', '/panel/sms-messages', '/panel/sms-settings'] as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
        }
        $phone = SmsDevice::create(['name' => 'Second']);
        Livewire::actingAs($admin)->test(ListSmsDevices::class)
            ->mountTableAction('pair', $phone)->assertHasNoErrors();
        $this->assertNotNull($phone->refresh()->pairing_code_hash);
        $this->assertSame(1, SmsMessage::partsFor(str_repeat('a', 160)));
        $this->assertSame(2, SmsMessage::partsFor(str_repeat('ক', 71)));
    }

    public function test_sms_and_whatsapp_have_their_own_lists_and_outboxes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        SmsDevice::create(['name' => 'Office GP']);
        SmsDevice::create(['name' => 'WA server', 'channel' => 'whatsapp']);
        $gateway = app(SmsGateway::class);
        $gateway->queue('01711000001', 'Hello by SMS', 'transactional', ['force' => true]);
        $gateway->queue('01711000002', 'Hello on WhatsApp', 'transactional', ['force' => true, 'channel' => 'whatsapp']);

        $this->actingAs($admin)->get('/panel/sms-devices')->assertOk()->assertSee('Office GP')->assertDontSee('WA server');
        $this->actingAs($admin)->get('/panel/whatsapp-servers')->assertOk()->assertSee('WA server')->assertDontSee('Office GP');
        $this->actingAs($admin)->get('/panel/whatsapp-servers/create')->assertOk();
        $this->actingAs($admin)->get('/panel/sms-messages')->assertOk()->assertSee('SMS outbox')->assertSee('Hello by SMS')->assertDontSee('Hello on WhatsApp');
        $this->actingAs($admin)->get('/panel/whatsapp-outbox')->assertOk()->assertSee('WhatsApp outbox')->assertSee('Hello on WhatsApp')->assertDontSee('Hello by SMS');

        // A server added on the WhatsApp page is a WhatsApp server; the send button there queues WhatsApp.
        Livewire::actingAs($admin)->test(CreateWhatsappDevice::class)
            ->fillForm(['name' => 'Second WA', 'per_minute' => 3, 'per_day' => 100])->call('create')->assertHasNoFormErrors();
        $this->assertSame('whatsapp', SmsDevice::where('name', 'Second WA')->value('channel'));
        Livewire::actingAs($admin)->test(ListWhatsappMessages::class)
            ->callAction('send', ['to' => '01711000003', 'body' => 'Typed in admin', 'purpose' => 'transactional']);
        $this->assertSame('whatsapp', SmsMessage::where('body', 'Typed in admin')->value('channel'));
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
    }
}
