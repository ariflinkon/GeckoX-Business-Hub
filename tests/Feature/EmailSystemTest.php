<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings\ChannelSettings;
use App\Filament\Resources\Automations\Pages\ListAutomations;
use App\Filament\Resources\Templates\Pages\EditTemplate;
use App\Filament\Resources\Templates\Pages\ListTemplates;
use App\Mail\TemplatedMail;
use App\Models\Automation;
use App\Models\EmailTemplate;
use App\Models\License;
use App\Models\User;
use App\Services\Mail\AccountMail;
use App\Services\Mail\EmailDesign;
use App\Services\Mail\EmailProviders;
use App\Services\Mail\EmailTemplateLibrary;
use App\Services\Mail\EmailTemplates;
use App\Services\Mail\EmailTemplateTransfer;
use App\Services\Mail\MailSetup;
use App\Services\Marketing\Campaigns;
use App\Services\Marketing\Contacts;
use App\Support\Settings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class EmailSystemTest extends TestCase
{
    use RefreshDatabase;

    /** Order/account e-mail through the API providers, keys saved encrypted like the admin page does. */
    protected function useProviders(array $keys, array $providers): void
    {
        $mail = ['driver' => 'providers', 'from_address' => 'hello@geckox.net', 'from_name' => 'GeckoX', 'providers' => $providers];
        foreach ($keys as $name => $value) {
            $mail[$name.'_enc'] = Crypt::encryptString($value);
        }
        app(Settings::class)->setGroup('mail', $mail + app(Settings::class)->group('mail'));
        MailSetup::refresh();
    }

    protected function send(string $to = 'rina@example.com'): void
    {
        Mail::raw('Your license is ready.', fn (Message $m) => $m->to($to, 'Rina')->subject('Order 1001'));
    }

    public function test_brevo_sends_first_and_mail_moves_to_the_next_provider_at_the_daily_limit(): void
    {
        Http::fake([
            'api.brevo.com/*' => Http::response(['messageId' => '<b@brevo>'], 201),
            'api.mailjet.com/*' => Http::response(['Messages' => [['Status' => 'success', 'To' => [['MessageID' => 77]]]]]),
        ]);
        $this->useProviders(['brevo_key' => 'xkeysib-1', 'mailjet_key' => 'MJ', 'mailjet_secret' => 'MS'], [
            'brevo' => ['enabled' => true, 'priority' => 1, 'daily_limit' => 1],
            'mailjet' => ['enabled' => true, 'priority' => 2],
        ]);

        $this->send();
        $this->send();

        Http::assertSentCount(2);
        Http::assertSent(fn (HttpRequest $r) => $r->url() === 'https://api.brevo.com/v3/smtp/email' && $r->hasHeader('api-key', 'xkeysib-1')
            && $r['sender'] === ['email' => 'hello@geckox.net', 'name' => 'GeckoX']);
        Http::assertSent(fn (HttpRequest $r) => $r->url() === 'https://api.mailjet.com/v3.1/send' && $r->hasHeader('Authorization', 'Basic '.base64_encode('MJ:MS')));
        $this->assertSame(1, EmailProviders::usage('brevo')['daily']);
        $this->assertSame(1, EmailProviders::usage('mailjet')['daily']);
        $this->assertSame('limit', EmailProviders::status(EmailProviders::all()['brevo']));
        $this->assertStringNotContainsString('xkeysib-1', (string) DB::table('settings')->where('key', 'mail')->value('value'));
    }

    public function test_a_quota_error_pauses_the_provider_for_the_day(): void
    {
        Http::fake([
            'api.resend.com/*' => Http::response(['message' => 'Daily quota exceeded'], 429),
            'send.api.mailtrap.io/*' => Http::response(['success' => true, 'message_ids' => ['mt-1']]),
        ]);
        $this->useProviders(['resend_key' => 're_1', 'mailtrap_key' => 'MT'], [
            'resend' => ['enabled' => true, 'priority' => 1],
            'mailtrap' => ['enabled' => true, 'priority' => 2],
        ]);

        $this->send();
        $this->assertSame('paused', EmailProviders::status(EmailProviders::all()['resend']));
        Http::assertSentCount(2);

        $this->send(); // straight to Mailtrap now
        Http::assertSentCount(3);
    }

    public function test_contact_limit_counts_unique_addresses_only(): void
    {
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'b'], 201)]);
        $this->useProviders(['brevo_key' => 'B'], ['brevo' => ['enabled' => true, 'priority' => 1, 'contact_limit' => 1]]);

        $this->send();
        $this->send(); // same person again: allowed
        $this->assertSame(1, DB::table('email_provider_contacts')->count());
        $this->assertSame(EmailProviders::hash('rina@example.com'), DB::table('email_provider_contacts')->value('email_hash'));
        $this->assertSame(64, strlen(EmailProviders::hash('rina@example.com'))); // a SHA-256 hash, never the address

        $this->expectExceptionMessage('No e-mail provider could send');
        $this->send('new@example.com');
    }

    public function test_old_brevo_key_from_campaign_settings_still_works(): void
    {
        app(Settings::class)->setGroup('marketing', ['brevo_key_enc' => Crypt::encryptString('legacy')] + app(Settings::class)->group('marketing'));
        $this->assertSame('legacy', EmailProviders::secret('brevo_key'));
        $this->assertTrue(EmailProviders::all()['brevo']['configured']);
    }

    public function test_every_core_email_has_a_light_and_a_dark_inline_version(): void
    {
        foreach (array_keys(EmailTemplateLibrary::keys()) as $key) {
            foreach (['light' => '#FFFFFF', 'dark' => '#161C1A'] as $theme => $card) {
                $out = EmailTemplates::render($key, 'en', ['name' => 'Rina'], [], ['theme' => $theme]);
                $this->assertSame($theme, $out['theme']);
                $this->assertNotSame('', trim($out['subject']), $key);
                $this->assertStringContainsString($card, $out['html'], "$key $theme");
                $this->assertStringNotContainsString('<style', $out['html'], "$key is inlined");
                $this->assertStringNotContainsString('{name}', $out['html']);
                $this->assertLessThan(100 * 1024, strlen($out['html']), "$key stays small");
            }
        }
        $bn = EmailTemplates::render('order_completed', 'bn', ['order_number' => 'GX-1']);
        $this->assertMatchesRegularExpression('/[\x{0980}-\x{09FF}]/u', $bn['subject'].$bn['html']);
    }

    public function test_templates_export_and_import_as_pre_inlined_json(): void
    {
        $t = app(EmailTemplateTransfer::class);
        $library = json_decode($t->library('dark'), true);
        $this->assertSame(EmailTemplateTransfer::FORMAT, $library['format']);
        $this->assertCount(count(EmailTemplateLibrary::keys()), $library['templates']);

        $result = $t->importJson(json_encode(['templates' => [
            ['key' => 'account_welcome', 'theme' => 'dark', 'subject' => ['en' => 'Hi {name}!'], 'html' => ['en' => '<p class="gx-p">Welcome aboard, {name}.</p>']],
            ['key' => 'not_a_template', 'html' => '<p>x</p>'],
        ]]));
        $this->assertSame(1, $result['created']);
        $this->assertSame(['not_a_template'], $result['skipped']);

        $out = EmailTemplates::render('account_welcome', 'en', ['name' => 'Rina <b>']);
        $this->assertSame('Hi Rina!', $out['subject']);
        $this->assertStringContainsString('Welcome aboard, Rina', $out['html']);
        $this->assertStringNotContainsString('<b>', $out['html']); // names can't inject HTML
        $this->assertSame('dark', $out['theme']);

        $again = json_decode($t->export(), true);
        $this->assertSame('account_welcome', $again['templates'][0]['key']);
        $this->assertSame(['created' => 0, 'updated' => 1, 'skipped' => []], $t->importJson(json_encode($again)));

        $t->importHtml('promo_coupon', '<html><head><style>.big{font-size:30px}</style></head><body><p class="big">Sale</p></body></html>');
        $this->assertStringContainsString('font-size:30px', (string) EmailTemplate::where('key', 'promo_coupon')->first()->html['en']);
    }

    public function test_welcome_email_goes_out_the_moment_someone_registers(): void
    {
        Mail::fake();
        $this->post(route('register'), ['name' => 'Mina', 'email' => 'mina@example.com', 'password' => 'long-password-1', 'password_confirmation' => 'long-password-1'])
            ->assertRedirect(route('account.dashboard'));
        Mail::assertSent(TemplatedMail::class, fn (TemplatedMail $m) => $m->hasTo('mina@example.com') && str_contains($m->rendered['html'], 'Mina'));
    }

    public function test_verification_can_be_required_and_the_link_opens_the_portal(): void
    {
        Mail::fake();
        app(Settings::class)->setGroup('mail', ['require_verification' => true, 'require_verification_since' => now()->subMinute()->toIso8601String()] + app(Settings::class)->group('mail'));

        $this->post(route('register'), ['name' => 'Mina', 'email' => 'mina@example.com', 'password' => 'long-password-1', 'password_confirmation' => 'long-password-1'])
            ->assertRedirect(route('verification.notice'));
        $user = User::where('email', 'mina@example.com')->first();
        $this->assertNull($user->email_verified_at);
        Mail::assertSent(TemplatedMail::class, fn (TemplatedMail $m) => str_contains($m->rendered['html'], '/email/verify/'.$user->id.'/'));
        $this->get(route('account.dashboard'))->assertRedirect(route('verification.notice'));

        $this->get(AccountMail::verifyUrl($user))->assertRedirect();
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->get(route('account.dashboard'))->assertOk();

        // Accounts made before the switch was turned on are not locked out.
        $old = User::factory()->create(['email_verified_at' => null, 'created_at' => now()->subDay()]);
        $this->assertFalse(AccountMail::verificationRequired($old));
    }

    public function test_without_the_toggle_unverified_customers_use_the_portal(): void
    {
        $this->actingAs(User::factory()->create(['email_verified_at' => null]))->get(route('account.dashboard'))->assertOk();
    }

    public function test_admin_can_edit_preview_and_test_send_templates(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Mail::fake();

        $this->get('/panel/outreach-templates?tab=email')->assertOk()->assertSee('Purchase confirmation')->assertSee('Cart reminder');
        $record = EmailTemplate::where('key', 'order_completed')->firstOrFail();
        $this->get('/panel/outreach-templates/'.$record->id.'/edit')->assertOk()->assertSee('Preview');

        Livewire::test(EditTemplate::class, ['record' => $record->id])
            ->fillForm(['theme' => 'dark', 'html.en' => '<p class="gx-p">Thanks {name}, order {order_number}.</p>'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('dark', $record->fresh()->theme);

        Livewire::test(ListTemplates::class)->set('activeTab', 'email')
            ->callTableAction('test', $record, ['to' => 'me@example.com', 'locale' => 'en'])->assertHasNoTableActionErrors();
        Mail::assertSent(TemplatedMail::class, fn (TemplatedMail $m) => $m->hasTo('me@example.com') && str_contains($m->rendered['html'], 'Thanks'));
    }

    public function test_switching_the_site_theme_moves_untouched_templates_along(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->get('/panel/outreach-templates?tab=email')->assertOk(); // creates the rows
        app(EmailTemplateTransfer::class)->importHtml('account_welcome', '<p>Own design</p>');

        Livewire::test(ChannelSettings::class)->set('data.mail.template_theme', 'dark')->call('save')->assertHasNoErrors();

        $this->assertSame('dark', EmailTemplate::where('key', 'order_completed')->value('theme'));
        $this->assertSame('light', EmailTemplate::where('key', 'account_welcome')->value('theme'));
    }

    public function test_ready_made_automations_are_added_switched_off_with_their_designs(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $all = ['channels' => ['email', 'sms', 'whatsapp'], 'presets' => array_keys(Automation::PRESETS)];
        $active = Automation::where('is_active', true)->count(); // renewal reminders that were already on stay on
        Livewire::test(ListAutomations::class)->callAction('presets', $all)->assertHasNoActionErrors();
        $emailOnly = count(array_filter(Automation::PRESETS, fn ($p) => ! isset($p['channels']) || in_array('email', $p['channels'], true)));
        $this->assertSame($emailOnly, Automation::where('channel', 'email')->whereNotNull('template')->count());
        $this->assertSame(count(Automation::PRESETS), Automation::where('channel', 'sms')->whereNotNull('template')->count());
        $this->assertSame(count(Automation::PRESETS), Automation::where('channel', 'whatsapp')->whereNotNull('template')->count());
        $this->assertSame($active, Automation::where('is_active', true)->count());
        $this->assertTrue(Automation::where('trigger', 'license_expiring')->where('delay_days', 1)->exists());
        $this->assertTrue(Automation::where('channel', 'sms')->where('trigger', 'after_purchase')->where('delay_days', 0)->where('template', 'order_completed')->exists());

        // Adding them again changes nothing.
        $before = Automation::count();
        Livewire::test(ListAutomations::class)->callAction('presets', $all);
        $this->assertSame($before, Automation::count());
    }

    public function test_cart_reminders_have_three_different_angles(): void
    {
        $subjects = collect([1, 2, 3])->map(fn ($n) => EmailTemplateLibrary::design("cart_reminder_$n", 'en')['subject']);
        $this->assertCount(3, $subjects->unique());
        $html = EmailTemplates::render('cart_reminder_3', 'en', [], ['coupon_box' => EmailTemplates::couponBox('SAVE10', EmailDesign::palette(), 'en')])['html'];
        $this->assertStringContainsString('SAVE10', $html);
    }

    public function test_license_expiry_automation_sends_the_designed_reminder_once(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.com', 'name' => 'Owner']);
        app(Contacts::class)->touch(['email' => 'owner@example.com', 'name' => 'Owner', 'opt_in' => true], 'subscriber');
        $license = License::create(['user_id' => $user->id, 'license_id' => 'LIC-EXP1', 'product_code' => 'PSEM', 'type' => 'term',
            'status' => 'active', 'expires_at' => now()->addDays(2)]);
        $a = Automation::create(['name' => 'License ends in 3 days', 'trigger' => 'license_expiring', 'delay_days' => 3, 'channel' => 'email',
            'template' => 'license_expiring_soon', 'is_active' => true, 'subject' => ['en' => '', 'bn' => ''], 'body' => ['en' => '', 'bn' => '']]);
        Mail::fake();

        app(Campaigns::class)->tick();
        app(Campaigns::class)->tick();

        $this->assertSame(['license-'.$license->id.'-'.$license->expires_at->format('ymd')], $a->messages()->pluck('ref')->all());
        $this->assertSame('sent', $a->messages()->value('status'));
    }
}
