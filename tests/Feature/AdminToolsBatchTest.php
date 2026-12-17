<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings\ChannelSettings;
use App\Filament\Resources\Campaigns\Pages\CreateCampaign;
use App\Filament\Resources\CheckoutCarts\Pages\ListCheckoutCarts;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\CheckoutCart;
use App\Models\Order;
use App\Models\SmsMessage;
use App\Models\User;
use App\Services\Mail\MailSetup;
use App\Support\Settings;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class AdminToolsBatchTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true; // other test classes expect the demo catalog when this one migrates first

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'email' => 'boss@geckox.net']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        // No real DNS in tests: geckox.net has Hostinger MX and SPF, but no DKIM or DMARC yet.
        $this->app->bind(MailSetup::class, fn () => new MailSetup(fn (string $name, int $type) => match (true) {
            $name === 'geckox.net' && $type === DNS_MX => [['target' => 'mx1.hostinger.com']],
            $name === 'geckox.net' && $type === DNS_TXT => [['txt' => 'v=spf1 include:_spf.mail.hostinger.com ~all']],
            default => [],
        }));
    }

    protected function cart(string $name): CheckoutCart
    {
        return CheckoutCart::create(['token' => Str::random(40), 'name' => $name, 'email' => Str::slug($name).'@example.com', 'status' => 'open', 'amount' => 100, 'last_activity_at' => now()]);
    }

    public function test_abandoned_carts_can_be_deleted_one_or_many(): void
    {
        [$a, $b, $c] = [$this->cart('One'), $this->cart('Two'), $this->cart('Three')];
        $page = Livewire::test(ListCheckoutCarts::class)->callTableAction('delete', $a);
        $this->assertModelMissing($a);
        $page->selectTableRecords([$b->id])->callAction(TestAction::make('delete')->table()->bulk());
        $this->assertModelMissing($b);
        $this->assertModelExists($c);
    }

    public function test_exports_start_with_name_phone_and_email(): void
    {
        Order::create(['number' => Order::generateNumber(), 'item_name' => 'POS', 'customer_name' => 'Rahim', 'email' => 'rahim@example.com', 'phone' => '8801711000000',
            'amount' => 500, 'payment_method' => 'manual', 'payment_status' => 'paid', 'status' => 'pending', 'kind' => 'product']);
        $res = Livewire::test(ListOrders::class)->callAction('sheetExport', data: ['format' => 'csv']);
        $lines = preg_split('/\r?\n/', trim(preg_replace('/^\xEF\xBB\xBF/', '', base64_decode($res->effects['download']['content']))));
        $this->assertSame(['Name', 'Phone', 'E-mail'], array_slice(str_getcsv($lines[0]), 0, 3));
        $this->assertSame(['Rahim', '8801711000000', 'rahim@example.com'], array_slice(str_getcsv($lines[1]), 0, 3));
        $this->assertNotContains('Customer name', str_getcsv($lines[0])); // not repeated further on

        $cartCsv = base64_decode(Livewire::test(ListCheckoutCarts::class)->set('tableFilters.status.value', null)->callAction('sheetExport', data: ['format' => 'csv'])->effects['download']['content'] ?? '');
        $this->assertStringContainsString('Name,Phone,E-mail', $cartCsv);
    }

    public function test_ad_campaign_form_saves(): void
    {
        $this->get('/panel/campaigns/create')->assertOk()->assertSee('Landing page, budget and dates');
        Livewire::test(CreateCampaign::class)->fillForm(['name' => 'Nov', 'utm_campaign' => 'nov-ecom', 'platform' => 'meta', 'status' => 'active', 'budget' => 5000])
            ->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseHas('campaigns', ['utm_campaign' => 'nov-ecom']);
    }

    public function test_own_mail_server_is_set_in_admin_with_a_spam_check(): void
    {
        $this->get('/panel/outreach-settings?channel=email')->assertOk()->assertSee('Sending service')->assertSee('Spam check')->assertSee('E-mail API providers', false)
            ->assertSee('DKIM')->assertSee('_dmarc')->assertSee('v=DMARC1; p=quarantine');

        Livewire::test(ChannelSettings::class)->fillForm([
            'mail.driver' => 'smtp', 'mail.smtp_host' => 'smtp.hostinger.com', 'mail.smtp_encryption' => 'ssl', 'mail.smtp_port' => 465,
            'mail.smtp_username' => 'hello@geckox.net', 'mail.smtp_password' => 'secret-pass', 'mail.from_name' => 'GeckoX',
        ])->call('save')->assertHasNoFormErrors();
        $saved = app(Settings::class)->group('mail');
        $this->assertArrayNotHasKey('smtp_password', $saved);
        $this->assertSame('secret-pass', Crypt::decryptString($saved['smtp_password_enc']));

        MailSetup::refresh();
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('hello@geckox.net', config('mail.from.address'));
        $this->assertSame('secret-pass', config('mail.mailers.smtp.password'));

        // Saving again without a password keeps the saved one.
        Livewire::test(ChannelSettings::class)->fillForm(['mail.driver' => 'smtp', 'mail.smtp_host' => 'smtp.hostinger.com', 'mail.smtp_username' => 'hello@geckox.net'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('secret-pass', Crypt::decryptString(app(Settings::class)->group('mail')['smtp_password_enc']));

        $rows = collect(app(MailSetup::class)->check('geckox.net', true))->keyBy('key');
        $this->assertTrue($rows['spf']['ok']);
        $this->assertFalse($rows['dkim']['ok']);
        $this->assertFalse($rows['dmarc']['ok']);
        $this->assertTrue($rows['from']['ok']);

        Mail::fake();
        Livewire::test(ChannelSettings::class)->callAction(TestAction::make('test_email')->schemaComponent('test-email', 'form'), ['to' => 'me@example.com'])->assertNotified('Sent to me@example.com');
    }

    public function test_each_channel_tab_has_its_own_test_button(): void
    {
        $s = app(Settings::class);
        $s->setGroup('sms', ['whatsapp_enabled' => true, 'enabled' => true] + $s->group('sms'));
        // One page, one tab per channel, each with its own test button.
        $this->get('/panel/outreach-settings')->assertOk()->assertSee('Send test WhatsApp')->assertSee('Send test SMS')->assertSee('Send test e-mail');

        Livewire::test(ChannelSettings::class)->callAction(TestAction::make('test_whatsapp')->schemaComponent('test-whatsapp', 'form'), ['to' => '01711000020']);
        $this->assertSame('whatsapp', SmsMessage::where('to', '8801711000020')->value('channel'));
        Livewire::test(ChannelSettings::class)->callAction(TestAction::make('test_sms')->schemaComponent('test-sms', 'form'), ['to' => '01711000021']);
        $this->assertSame('sms', SmsMessage::where('to', '8801711000021')->value('channel'));
    }
}
