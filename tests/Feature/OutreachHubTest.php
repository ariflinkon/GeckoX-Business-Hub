<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings\MailSettings;
use App\Filament\Pages\Settings\SmsSettings;
use App\Filament\Pages\Settings\TemplateSettings;
use App\Filament\Resources\Automations\Pages\ListAutomations;
use App\Filament\Resources\Broadcasts\Pages\CreateBroadcast;
use App\Filament\Resources\Broadcasts\Pages\ListBroadcasts;
use App\Models\Automation;
use App\Models\Broadcast;
use App\Models\SmsMessage;
use App\Models\User;
use App\Services\SmsGateway;
use App\Support\Settings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Livewire\Livewire;
use Tests\TestCase;

class OutreachHubTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_campaigns_and_automations_have_a_tab_per_channel_and_ask_the_channel_first(): void
    {
        $mail = Broadcast::create(['name' => 'Mail', 'channel' => 'email', 'status' => 'sending']);
        $sms = Broadcast::create(['name' => 'Text', 'channel' => 'sms', 'status' => 'draft']);
        Livewire::test(ListBroadcasts::class)->assertCanSeeTableRecords([$mail, $sms])
            ->set('activeTab', 'sms')->assertCanSeeTableRecords([$sms])->assertCanNotSeeTableRecords([$mail])
            ->assertSee('SMS campaign')
            ->set('activeTab', 'email')->assertSee('1 running')->assertDontSee('E-mail settings');
        $this->get('/panel/marketing-campaigns/create?channel=whatsapp')->assertOk();
        Livewire::withQueryParams(['channel' => 'whatsapp'])->test(CreateBroadcast::class)->assertSchemaStateSet(['channel' => 'whatsapp']);

        $on = Automation::create(['name' => 'Welcome', 'trigger' => 'welcome', 'channel' => 'whatsapp', 'is_active' => true, 'delay_days' => 0]);
        $off = Automation::create(['name' => 'Tips', 'trigger' => 'after_purchase', 'channel' => 'email', 'is_active' => false, 'delay_days' => 3]);
        Livewire::test(ListAutomations::class)->set('activeTab', 'whatsapp')->assertCanSeeTableRecords([$on])->assertCanNotSeeTableRecords([$off])
            ->assertSee('WhatsApp automation');
    }

    public function test_templates_have_a_tab_per_channel_and_whatsapp_can_have_its_own_text(): void
    {
        $this->get('/panel/outreach-templates')->assertOk()->assertSee('WhatsApp')->assertSee('E-mail');
        Livewire::test(TemplateSettings::class)
            ->set('data.sms.templates.order_paid.sms', false)
            ->set('data.sms.templates.order_paid.whatsapp', true)
            ->set('data.sms.templates.order_paid.whatsapp_text.en', 'WA: thanks {name}')
            ->set('data.license.renew_email', true)
            ->call('save')->assertHasNoErrors();
        $this->assertTrue((bool) setting('sms.templates.order_paid.enabled'));
        $this->assertTrue((bool) setting('license.renew_email'));
        $this->assertNotEmpty(setting('sms.templates.order_paid.text')); // the SMS text is kept

        $s = app(Settings::class);
        $s->setGroup('sms', ['whatsapp_enabled' => true, 'enabled' => true] + $s->group('sms'));
        app(SmsGateway::class)->template('order_paid', '01711000009', ['name' => 'Rahim'], ['locale' => 'en']);
        $this->assertSame(['whatsapp' => 'WA: thanks Rahim'], SmsMessage::pluck('body', 'channel')->all());
    }

    public function test_settings_are_one_page_with_a_tab_per_channel(): void
    {
        // WhatsApp and SMS share one page; e-mail has its own page (Outreach → Settings → Email).
        $this->get('/panel/outreach-settings')->assertOk()->assertSee('WhatsApp')->assertSee('SMS')->assertDontSee('data.marketing.provider');
        Livewire::test(SmsSettings::class)
            ->set('data.sms.whatsapp_per_minute', 2)
            ->call('save')->assertHasNoErrors();
        $this->assertEquals(2, setting('sms.whatsapp_per_minute'));
        $this->assertNotEmpty(setting('sms.templates.order_paid.text')); // other screens' values are kept

        Livewire::test(MailSettings::class)
            ->set('data.marketing.provider', 'providers')
            ->set('data.mail.brevo_key', 'brevo-secret')
            ->call('save')->assertHasNoErrors();
        $this->assertSame('brevo-secret', Crypt::decryptString(setting('mail.brevo_key_enc')));
        $this->assertNull(setting('mail.brevo_key'));
        $this->assertEquals(2, setting('sms.whatsapp_per_minute')); // the SMS group is untouched
    }
}
