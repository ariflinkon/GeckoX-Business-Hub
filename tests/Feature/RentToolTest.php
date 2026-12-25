<?php

namespace Tests\Feature;

use App\Filament\Resources\Software\Pages\AiLog;
use App\Filament\Resources\Software\Pages\ChannelControl;
use App\Filament\Resources\Software\Pages\Customers;
use App\Filament\Resources\Software\Pages\Overview;
use App\Filament\Resources\Software\Pages\Settings as SettingsPage;
use App\Mail\TemplatedMail;
use App\Models\License;
use App\Models\Plan;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductNiche;
use App\Models\SmsDevice;
use App\Models\SmsMessage;
use App\Models\SmsOptout;
use App\Models\ToolAudit;
use App\Models\ToolMessage;
use App\Models\User;
use App\Services\OnlineTools;
use App\Services\ToolMessages;
use App\Support\Menu;
use App\Support\ProductMenu;
use App\Support\Settings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

/** GeckoX Landlord & Rent Manager: its product and niche, messages through this website, and its pages in the admin. */
class RentToolTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const TOOL = 'geckox-rent';

    protected function setUp(): void
    {
        parent::setUp();
        config(['tools.'.self::TOOL.'.url' => 'https://geckox.test/rent', 'tools.'.self::TOOL.'.secret' => 'rent-secret', 'tools.geckox-estimate.secret' => 'other-secret']);
        $s = app(Settings::class);
        $s->setGroup('sms', ['enabled' => true, 'whatsapp_enabled' => true] + $s->group('sms'));
        Http::preventStrayRequests();
    }

    private function ask(string $path, array $body, string $secret = 'rent-secret', ?int $at = null, string $direction = 'tool-to-site', string $tool = self::TOOL): TestResponse
    {
        $path = "/api/tools/$tool/$path";
        $raw = json_encode($body);
        $at = (string) ($at ?? time());

        return $this->call('POST', $path, [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_GX_TIMESTAMP' => $at,
            'HTTP_X_GX_SIGNATURE' => OnlineTools::signature($secret, $direction, $path, $at, $raw)], $raw);
    }

    private function licence(array $extra = []): License
    {
        $user = User::factory()->create(['role' => 'customer', 'licenses_synced_at' => now()]);

        return License::create($extra + ['license_id' => 'LIC-R'.$user->id, 'user_id' => $user->id, 'product_code' => self::TOOL, 'product_name' => 'GeckoX Landlord & Rent Manager', 'category' => 'cloud', 'type' => 'subscription', 'status' => 'active',
            'plan_code' => 'pro', 'plan_name' => 'Pro', 'issued_at' => now()->subDays(3), 'activated_at' => now()->subDays(3), 'expires_at' => now()->addMonth(), 'grace_until' => now()->addMonth()->addDays(7), 'max_devices' => 1]);
    }

    private function phone(string $channel = 'sms', int $perDay = 200): SmsDevice
    {
        return SmsDevice::create(['name' => $channel, 'channel' => $channel, 'per_minute' => 10, 'per_day' => $perDay, 'is_active' => true, 'allow_marketing' => false]);
    }

    /** @return array{id: string, channel: string, to: string, body: string} */
    private function message(array $extra = []): array
    {
        return $extra + ['id' => (string) Str::uuid(), 'channel' => 'sms', 'to' => '01712345678', 'body' => 'শাপলা ভিলা: ডিসেম্বরের বিল ৳১৭,৩৪২.৫০'];
    }

    private function send(License $licence, array ...$messages): TestResponse
    {
        return $this->ask('messages', ['user' => $licence->user_id, 'license' => $licence->license_id, 'messages' => $messages]);
    }

    // ------------------------------------------------------------------ product

    public function test_product_is_hidden_until_it_is_switched_on_and_then_stands_under_products(): void
    {
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $this->assertSame([false, 'landlord-rent-manager'], [$product->is_active, $product->slug]);
        $this->assertSame('cloud', ProductCategory::find($product->product_category_id)->slug);
        $niche = ProductNiche::find($product->product_niche_id);
        $this->assertSame(['property', 'home-modern', 'বাড়ি ও প্রপার্টি'], [$niche->slug, $niche->icon, $niche->tr('name', 'bn')]);
        $this->get('/landlord-rent-manager')->assertNotFound();

        $product->forceFill(['is_active' => true])->saveQuietly();
        Menu::flush();
        $prices = $product->activePlans()->where('is_trial', false)->orderBy('sort')->get()->groupBy('license_plan')->map(fn ($plans) => $plans->pluck('price_bdt', 'license_months')->map(fn ($p) => (int) $p)->all())->all();
        $this->assertSame(['starter' => [1 => 299, 6 => 1599, 12 => 2990], 'pro' => [1 => 699, 6 => 3799, 12 => 6990], 'business' => [1 => 1999, 6 => 10999, 12 => 19990]], $prices);
        $this->assertSame('pro', $product->activePlans()->where('is_trial', true)->sole()->license_plan);
        $this->assertContains('/landlord-rent-manager', array_column(ProductMenu::rows('products'), 'url'));
        $this->assertNotContains('/landlord-rent-manager', array_column(ProductMenu::rows('tools'), 'url'));
        $this->get('/products?lang=bn')->assertOk()->assertSee('জেকোএক্স বাড়িওয়ালা ও ভাড়া ম্যানেজার');

        $trial = $product->activePlans()->where('is_trial', true)->sole();
        $bn = $this->get('/landlord-rent-manager?lang=bn')->assertOk()->assertSee('উদাহরণ')->assertSee('কেয়ারটেকারের হাতে')->assertSee('৳১৭,৩৪২.৫০')->assertSee('১৪ দিন')->assertDontSee('৭ দিন')
            ->assertSee(route('checkout.show', $trial), false)->assertSee('/tools/'.self::TOOL.'/start', false);
        $en = $this->get('/landlord-rent-manager?lang=en')->assertOk()->assertSee('Try free for 14 days')->assertDontSee('7 days')->assertSee('made up')->assertDontSee('tools.geckox')->assertDontSee('rent.sample');
        foreach ([$bn, $en] as $page) {
            // No promise of an assistant that no package has.
            preg_match('~<main.*</main>~s', (string) $page->getContent(), $main);
            $this->assertDoesNotMatchRegularExpression('/\bAI\b|Gemini|voice|ভয়েস/ui', strip_tags((string) preg_replace('~<(script|style)\b.*?</\1>~s', '', $main[0])));
        }
    }

    public function test_migration_fills_an_empty_shell_and_never_overwrites(): void
    {
        $migration = require database_path('migrations/2026_12_23_400000_rent_tool_product.php');
        $old = Product::where('license_product_code', self::TOOL)->sole();
        Plan::where('product_id', $old->id)->delete();
        $old->delete();
        $shell = Product::create(['division' => 'technology', 'type' => 'saas', 'source' => 'license', 'name' => ['en' => 'GeckoX Landlord & Rent Manager', 'bn' => 'GeckoX Landlord & Rent Manager'], 'slug' => 'geckox-landlord-rent-manager',
            'license_product_code' => self::TOOL, 'product_category_id' => ProductCategory::where('slug', 'tools')->sole()->id, 'is_active' => false, 'sort' => 100, 'license_kind' => 'subscription', 'hosting' => 'cloud']);
        $niches = ProductNiche::count();
        $migration->up();
        $migration->up();
        $shell->refresh();
        $this->assertSame(['landlord-rent-manager', 'জেকোএক্স বাড়িওয়ালা ও ভাড়া ম্যানেজার', false], [$shell->slug, $shell->tr('name', 'bn'), $shell->is_active]);
        $this->assertSame('cloud', ProductCategory::find($shell->product_category_id)->slug);
        $this->assertSame([10, $niches], [Plan::where('product_id', $shell->id)->count(), ProductNiche::count()]);

        $shell->forceFill(['name' => ['en' => 'My name', 'bn' => 'আমার নাম']])->saveQuietly();
        Plan::where('product_id', $shell->id)->where('license_plan', 'pro')->update(['price_bdt' => 777]);
        $migration->up();
        $this->assertSame('My name', $shell->refresh()->tr('name', 'en'));
        $this->assertSame(4, Plan::where('product_id', $shell->id)->where('price_bdt', 777)->count());
    }

    // ------------------------------------------------------------------ messages

    public function test_only_the_tool_itself_may_send(): void
    {
        $this->phone();
        $licence = $this->licence();
        $body = ['user' => $licence->user_id, 'license' => $licence->license_id, 'messages' => [$this->message()]];
        $this->ask('messages', $body, 'wrong')->assertUnauthorized();
        $this->ask('messages', $body, at: time() - 61)->assertUnauthorized();
        $this->ask('messages', $body, direction: 'site-to-tool')->assertUnauthorized();
        // A tool without the switch in config/tools.php.
        $this->ask('messages', $body, 'other-secret', tool: 'geckox-estimate')->assertUnauthorized();
        $this->ask('messages/status', ['user' => $licence->user_id, 'ids' => []], 'other-secret', tool: 'geckox-estimate')->assertUnauthorized();
        $this->assertSame(0, SmsMessage::count());
        $this->ask('messages', $body)->assertOk()->assertJsonPath('messages.0.state', 'queued');
    }

    public function test_the_licence_must_run_and_belong_to_the_customer(): void
    {
        $this->phone();
        $mine = $this->licence();
        $other = $this->licence();
        $send = fn (int $user, string $license) => $this->ask('messages', ['user' => $user, 'license' => $license, 'messages' => [$this->message()]]);
        $send($mine->user_id, $other->license_id)->assertNotFound();
        $send(999999, $mine->license_id)->assertNotFound();
        $mine->update(['status' => 'suspended']);
        $send($mine->user_id, $mine->license_id)->assertNotFound();
        $mine->update(['status' => 'active', 'expires_at' => now()->subDay(), 'grace_until' => now()->addDay()]);
        $send($mine->user_id, $mine->license_id)->assertOk();
        $mine->update(['grace_until' => now()->subHour()]);
        $send($mine->user_id, $mine->license_id)->assertNotFound();
        $other->update(['product_code' => 'geckox-estimate']);
        $send($other->user_id, $other->license_id)->assertNotFound();
        $this->assertSame(1, ToolMessage::count());
    }

    public function test_the_same_id_is_never_sent_twice_and_the_state_follows_the_phone(): void
    {
        $this->phone();
        $licence = $this->licence();
        $one = $this->message(['channel' => 'sms']);
        $this->send($licence, $one)->assertOk();
        $this->send($licence, ['body' => 'Something else'] + $one)->assertOk()->assertJsonPath('messages.0.state', 'queued');
        $sms = SmsMessage::sole();
        $this->assertSame(['transactional', '8801712345678', $one['body'], $licence->user_id], [$sms->purpose, $sms->to, $sms->body, $sms->user_id]);

        $state = fn (?int $user = null) => $this->ask('messages/status', ['user' => $user ?? $licence->user_id, 'ids' => [strtoupper($one['id'])]])->assertOk()->json('messages');
        $this->assertSame('queued', $state()[0]['state']);
        foreach (['sending' => 'queued', 'sent' => 'sent', 'delivered' => 'delivered', 'failed' => 'failed'] as $status => $expected) {
            $sms->update(['status' => $status, 'error' => $status === 'failed' ? 'NOT_ON_WHATSAPP' : null]);
            $this->assertSame($expected, $state()[0]['state']);
        }
        $this->assertSame('NOT_ON_WHATSAPP', $state()[0]['reason']);
        // Another customer learns nothing about it, and cannot take the id.
        $other = $this->licence();
        $this->assertSame([], $state($other->user_id));
        $this->send($other, $one)->assertJsonPath('messages.0.reason', 'ID_TAKEN');
        $this->assertSame(1, SmsMessage::count());
    }

    public function test_limits_leave_room_for_the_websites_own_notices(): void
    {
        $this->phone('sms', 6);
        [$first, $second] = [$this->licence(), $this->licence()];
        $s = app(Settings::class);
        $s->setGroup('tools', ['messages_per_license' => 2]);
        $answers = $this->send($first, $a = $this->message(), $this->message(), $c = $this->message())->json('messages');
        $this->assertSame([['queued', null], ['queued', null], ['refused', 'LICENSE_LIMIT']], array_map(fn ($m) => [$m['state'], $m['reason']], $answers));
        // Half of 6 is 3 for the whole tool.
        $this->assertSame(['queued', 'refused'], array_column($this->send($second, $this->message(), $this->message())->json('messages'), 'state'));
        $this->assertSame('TOOL_LIMIT', $this->send($second, $this->message())->json('messages.0.reason'));
        $this->assertSame(3, SmsMessage::count());
        // Tomorrow the refused one may go with the same id; the sent one still not.
        $this->travel(1)->days();
        $this->assertSame(['queued', 'queued'], array_column($this->send($first, $a, $c)->json('messages'), 'state'));
        $this->assertSame(4, SmsMessage::count());
        // A number chosen by the administrator wins, also zero.
        $s->setGroup('tools', ['sms_per_tool' => 0]);
        $this->assertSame('TOOL_LIMIT', $this->send($second, $this->message())->json('messages.0.reason'));
    }

    public function test_an_administrator_closes_a_way_of_sending_by_package_and_gives_it_a_number_a_month(): void
    {
        $this->phone('sms', 100);
        $this->phone('whatsapp', 100);
        $licence = $this->licence();
        $reason = fn (string $channel) => $this->send($licence, $this->message(['channel' => $channel]))->assertOk()->json('messages.0.reason');
        // Nothing was chosen yet, so all is as it was.
        $this->assertNull($reason('sms'));
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $page = Livewire::test(ChannelControl::class, ['record' => (string) Product::where('license_product_code', self::TOOL)->sole()->getRouteKey()])
            ->assertSee('Automatic WhatsApp')->assertDontSee('Account at the SMS company')->assertDontSee('Share on WhatsApp')->assertFormSet(['channels.sms.mode' => 'on', "channels.sms.plans.{$licence->plan_code}.on" => true]);
        $page->fillForm(['channels.whatsapp.mode' => 'off', "channels.sms.plans.{$licence->plan_code}.quota" => 2])->callAction('save', ['reason' => 'Costs too much'])->assertHasNoFormErrors()->assertNotified('Saved. It counts from now on');
        $this->assertSame('CHANNEL_OFF', $reason('whatsapp'));
        $this->assertSame([null, 'MONTH_LIMIT'], [$reason('sms'), $reason('sms')]);
        $page->fillForm(["channels.sms.plans.{$licence->plan_code}.on" => false])->callAction('save', ['reason' => 'Not in this package'])->assertHasNoFormErrors();
        $this->assertSame('CHANNEL_OFF', $reason('sms'));
        $this->assertSame(['channels/save', 'channels/save'], ToolAudit::where('product_code', self::TOOL)->pluck('action')->all());
        $this->travelTo(now()->addMonthNoOverflow()->startOfMonth()->addDays(2));
        $page->fillForm(["channels.sms.plans.{$licence->plan_code}.on" => true])->callAction('save', ['reason' => 'Open again'])->assertHasNoFormErrors();
        $this->assertNull($reason('sms'));
    }

    public function test_stop_a_wrong_number_and_a_closed_channel_are_refused(): void
    {
        $this->phone();
        $this->phone('whatsapp');
        $licence = $this->licence();
        SmsOptout::create(['phone' => '8801712345678', 'source' => 'reply']);
        $reason = fn (array $extra) => $this->send($licence, $this->message($extra))->assertOk()->json('messages.0.reason');
        $this->assertSame('OPTED_OUT', $reason([]));
        $this->assertSame('OPTED_OUT', $reason(['channel' => 'whatsapp', 'to' => '+88 01712-345678']));
        $this->assertSame('BAD_ADDRESS', $reason(['to' => '123']));
        $this->assertSame('BAD_ADDRESS', $reason(['channel' => 'email', 'to' => 'nobody']));
        $this->assertNull($reason(['channel' => 'whatsapp', 'to' => '01812345678']));
        $s = app(Settings::class);
        $s->setGroup('sms', ['whatsapp_enabled' => false] + $s->group('sms'));
        $this->assertSame('CHANNEL_OFF', $reason(['channel' => 'whatsapp', 'to' => '01812345678']));
        $this->send($licence, $this->message(['channel' => 'fax']))->assertUnprocessable();
        $this->send($licence, ...array_map(fn () => $this->message(), range(1, 51)))->assertUnprocessable();
    }

    public function test_an_email_is_sent_once_and_its_text_is_not_kept(): void
    {
        Mail::fake();
        $licence = $this->licence();
        $mail = $this->message(['channel' => 'email', 'to' => 'tenant@example.com', 'subject' => 'Bill', 'body' => "Shapla Villa\n<b>17,342.50</b>"]);
        $this->send($licence, $mail)->assertJsonPath('messages.0.state', 'queued');
        $this->assertStringNotContainsString('Shapla', (string) ToolMessage::sole()->getRawOriginal('mail'));
        $this->artisan('geckox:tool-mail')->assertSuccessful();
        $this->artisan('geckox:tool-mail')->assertSuccessful();
        $this->send($licence, $mail)->assertJsonPath('messages.0.state', 'sent');
        Mail::assertSent(TemplatedMail::class, 1);
        Mail::assertSent(fn (TemplatedMail $m) => $m->hasTo('tenant@example.com') && $m->rendered['subject'] === 'Bill' && str_contains($m->rendered['html'], '&lt;b&gt;'));
        $this->assertNull(ToolMessage::sole()->mail);
    }

    public function test_an_email_that_fails_is_tried_three_times(): void
    {
        $licence = $this->licence();
        $this->send($licence, $this->message(['channel' => 'email', 'to' => 'tenant@example.com']));
        Mail::shouldReceive('to')->times(3)->andThrow(new RuntimeException('down'));
        foreach (range(1, 4) as $run) {
            app(ToolMessages::class)->sendMail();
        }
        $row = ToolMessage::sole();
        $this->assertSame(['failed', 'MAIL', null], [$row->state, $row->reason, $row->mail]);
    }

    // ------------------------------------------------------------------ admin

    public function test_admin_pages_show_live_numbers_and_save_rules_and_limits(): void
    {
        $answers = json_decode((string) file_get_contents(base_path('tests/Fixtures/rent-admin.json')), true);
        Http::fake(fn (Request $r) => Http::response($answers[str($r->url())->after('/site/admin/')->toString()] ?? $answers['settings']));
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $record = ['record' => Product::where('license_product_code', self::TOOL)->sole()->id];

        Livewire::test(Overview::class, $record)->assertSee('Units in use')->assertSee('BACKUP_KEY')->assertSee('Receipts')->assertDontSee('AI cost')->assertDontSee('rent-secret');
        $id = $answers['customers']['items'][0]['id'];
        Livewire::test(Customers::class, $record)->assertSee('শাপলা ভিলা')->assertSee('12 / 30')->assertDontSee('Voice min')->assertTableActionHidden('extra', $id)->mountTableAction('details', $id)->assertMountedActionModalSee('Messages through GeckoX');
        Livewire::test(Customers::class, $record)->callTableAction('suspend', $id, ['reason' => 'Payment was reversed'])->assertNotified('Customer suspended');
        $this->get(AiLog::getUrl($record))->assertForbidden();

        Livewire::test(SettingsPage::class, $record)->assertSee('Rent rules by area')->assertDontSee('Voice notes')->fillForm(['messages_per_license' => 40, 'sms_per_tool' => 25, 'assist_on' => true])
            ->callAction('save', ['reason' => 'Fewer messages'])->assertHasNoActionErrors()->assertNotified('Saved');
        $sent = json_decode(Http::recorded(fn (Request $r) => str_ends_with($r->url(), 'settings/save'))->last()[0]->body(), true);
        $this->assertSame(true, $sent['settings']['assist_on']);
        $this->assertEquals($answers['settings']['settings']['rule_sets'], $sent['settings']['rule_sets']);
        $this->assertEquals($answers['settings']['settings']['tax_rules'], $sent['settings']['tax_rules']);
        $this->assertSame([40, 25], [ToolMessages::perLicense(), ToolMessages::perTool('sms')]);
        $this->assertSame(['customer/suspend', 'settings/save'], ToolAudit::orderBy('id')->pluck('action')->all());
    }
}
