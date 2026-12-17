<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings\ChannelSettings;
use App\Filament\Resources\Automations\Pages\ListAutomations;
use App\Filament\Resources\Broadcasts\Pages\CreateBroadcast;
use App\Filament\Resources\Broadcasts\Pages\ListBroadcasts;
use App\Filament\Resources\Templates\Pages\EditTemplate;
use App\Filament\Resources\Templates\Pages\ListTemplates;
use App\Models\Automation;
use App\Models\Broadcast;
use App\Models\Contact;
use App\Models\MarketingMessage;
use App\Models\MessageTemplate;
use App\Models\User;
use App\Services\Marketing\Campaigns;
use App\Services\Templates\TemplateCatalog;
use App\Services\Templates\TextTemplateLibrary;
use App\Support\SmsText;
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
        $this->get('/panel/outreach-templates')->assertOk()->assertSee('WhatsApp')->assertSee('SMS')->assertSee('Email');
        $this->get('/panel/email-templates')->assertRedirect('/panel/outreach-templates?tab=email'); // old menu item

        // Every channel has the same categories and flows.
        foreach (['whatsapp', 'sms', 'email'] as $channel) {
            $categories = MessageTemplate::query()->where('channel', $channel)->pluck('category', 'key');
            $this->assertNotEmpty($categories, $channel);
            foreach ([TemplateCatalog::CART, TemplateCatalog::PRODUCT_FLOW, TemplateCatalog::CUSTOMER_FLOW, TemplateCatalog::FUNNEL, TemplateCatalog::PRODUCT_CATEGORY] as $category) {
                $this->assertContains($category, collect(MessageTemplate::options($channel))->keys()->map(fn ($label) => array_search($label, TemplateCatalog::CATEGORIES, true))->all(), "$channel has $category");
            }
        }
        $wa = MessageTemplate::query()->where('channel', 'whatsapp')->where('key', 'order_completed')->firstOrFail();
        Livewire::test(ListTemplates::class)->set('activeTab', 'whatsapp')->assertCanSeeTableRecords([$wa]);
        $this->get('/panel/outreach-templates/'.$wa->id.'/edit')->assertOk();

        Livewire::test(EditTemplate::class, ['record' => $wa->id])->set('data.body.en', 'WA: thanks {name}')->call('save')->assertHasNoErrors();
        $this->assertSame('WA: thanks {name}', MessageTemplate::textFor('whatsapp', 'order_completed', 'en'));
        $this->assertNotSame('WA: thanks {name}', MessageTemplate::textFor('sms', 'order_completed', 'en'));

        // A WhatsApp automation that picks the template sends its text.
        $a = Automation::create(['name' => 'Paid', 'trigger' => 'after_purchase', 'channel' => 'whatsapp', 'template' => 'order_completed', 'is_active' => true, 'delay_days' => 0]);
        $m = new MarketingMessage(['channel' => 'whatsapp']);
        $m->setRelation('contact', new Contact(['name' => 'Rahim Uddin', 'phone' => '01711000009', 'locale' => 'en']));
        $this->assertSame('WA: thanks Rahim', app(Campaigns::class)->textFor($a, $m));
        $this->assertTrue($a->isService(), 'an order confirmation is a service message');
    }

    public function test_sms_templates_fit_one_sms_and_carry_no_opt_out_line(): void
    {
        $this->assertSame(['limit' => 160, 'single' => true], array_intersect_key(SmsText::analyze(str_repeat('a', 160)), ['limit' => 1, 'single' => 1]));
        $this->assertFalse(SmsText::analyze(str_repeat('a', 161))['single']);
        $this->assertSame(['limit' => 70, 'single' => true], array_intersect_key(SmsText::analyze(str_repeat('ক', 70)), ['limit' => 1, 'single' => 1]));
        $this->assertFalse(SmsText::analyze(str_repeat('ক', 71))['single']);
        $this->assertSame(2, SmsText::parts(str_repeat('ক', 71)));
        foreach (array_keys(TextTemplateLibrary::keys('sms')) as $key) {
            foreach (['en', 'bn'] as $locale) {
                $text = TextTemplateLibrary::text('sms', $key, $locale);
                $this->assertTrue(SmsText::analyze($text)['single'], "$key ($locale) fits one SMS");
                $this->assertDoesNotMatchRegularExpression('/\bSTOP\b|unsubscribe|বন্ধ করতে/iu', $text, "$key ($locale) has no opt-out line");
            }
        }

        MessageTemplate::ensureRows('sms');
        $sms = MessageTemplate::query()->where('channel', 'sms')->where('key', 'promo_coupon')->firstOrFail();
        $this->get('/panel/outreach-templates/'.$sms->id.'/edit')->assertOk()->assertSee('characters');
        Livewire::test(EditTemplate::class, ['record' => $sms->id])->set('data.body.en', str_repeat('a', 161))->call('save')->assertHasErrors(['data.body.en']);
        Livewire::test(EditTemplate::class, ['record' => $sms->id])->set('data.body.bn', str_repeat('ক', 71))->call('save')->assertHasErrors(['data.body.bn']);
        Livewire::test(EditTemplate::class, ['record' => $sms->id])->set('data.body.en', 'Eid offer: 20% off with {coupon}. Reply STOP to opt out')->call('save')->assertHasErrors(['data.body.en']);
        Livewire::test(EditTemplate::class, ['record' => $sms->id])->set('data.body.en', 'Eid offer: 20% off with {coupon} {link}')->call('save')->assertHasNoErrors();
        $this->assertSame('Eid offer: 20% off with {coupon} {link}', MessageTemplate::textFor('sms', 'promo_coupon', 'en'));
    }

    public function test_settings_are_one_page_with_a_tab_per_channel(): void
    {
        // WhatsApp, SMS (with the phone / SIM connection) and Email on one page.
        $this->get('/panel/outreach-settings')->assertOk()->assertSee('WhatsApp')->assertSee('SMS')->assertSee('Email')
            ->assertSee('Connect a phone')->assertSee('Sending service');
        $this->get('/panel/mail-settings')->assertRedirect('/panel/outreach-settings?channel=email');
        $this->get('/panel/mobile-app')->assertRedirect('/panel/outreach-settings?channel=sms');

        Livewire::test(ChannelSettings::class)
            ->set('data.sms.whatsapp_per_minute', 2)
            ->call('save')->assertHasNoErrors();
        $this->assertEquals(2, setting('sms.whatsapp_per_minute'));

        Livewire::test(ChannelSettings::class)
            ->set('data.marketing.provider', 'providers')
            ->set('data.mail.brevo_key', 'brevo-secret')
            ->call('save')->assertHasNoErrors();
        $this->assertSame('brevo-secret', Crypt::decryptString(setting('mail.brevo_key_enc')));
        $this->assertNull(setting('mail.brevo_key'));
        $this->assertEquals(2, setting('sms.whatsapp_per_minute')); // still saved
    }
}
