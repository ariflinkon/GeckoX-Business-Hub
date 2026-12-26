<?php

namespace Tests\Feature;

use App\Filament\Resources\Software\Pages\Branding;
use App\Filament\Resources\Software\Pages\ChannelControl;
use App\Filament\Resources\Software\Pages\ChannelReport;
use App\Filament\Resources\Software\SoftwareResource;
use App\Mail\OrderCompleted;
use App\Mail\TemplatedMail;
use App\Models\License;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\ToolAudit;
use App\Models\User;
use App\Services\Mail\AccountMail;
use App\Support\Settings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** An online tool with a name, logo and colours of its own: what customers see here, and the pages where an administrator sets it and its message channels. */
class ToolFaceTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const TOOL = 'geckox-travel';

    private const START = '/tools/'.self::TOOL.'/start';

    /** @var array<string, mixed> what the tool answers, by address */
    private array $answers;

    protected function setUp(): void
    {
        parent::setUp();
        config(['tools.'.self::TOOL.'.url' => 'https://geckox.test/travel', 'tools.'.self::TOOL.'.secret' => 'travel-secret']);
        $picture = fn (string $name): string => "https://geckox.test/travel/brand/$name";
        $face = ['name' => 'সফর', 'name_en' => 'Safar', 'pictures' => ['light' => $picture('light.svg'), 'dark' => null, 'icon' => null, 'favicon' => $picture('tab.png'), 'mail' => $picture('mail.png')], 'colours' => config('tools.'.self::TOOL.'.face.colours')];
        $plans = array_fill_keys(['starter', 'pro', 'business'], ['on' => false, 'quota' => null]);
        $this->answers = [
            'face' => $face,
            'fonts' => ['ok' => true],
            'setup' => ['ready' => false, 'member' => false, 'fields' => []],
            'admin/branding' => $face + ['font' => 'store', 'fonts' => ['anek' => 'Anek Bangla', 'baloo' => 'Baloo Da 2'], 'before' => ['name' => 'আগের নাম', 'name_en' => 'Old name', 'pictures' => array_fill_keys(array_keys($face['pictures']), null)]],
            'admin/channels' => ['channels' => array_fill_keys(['whatsapp', 'sms', 'email'], ['mode' => 'off', 'cost' => 35, 'plans' => $plans]) + ['share' => ['mode' => 'on', 'cost' => 0, 'plans' => array_map(fn (array $plan): array => ['on' => true] + $plan, $plans)]],
                'plans' => array_keys($plans), 'agencies' => ['pro' => 4], 'carriers' => ['whatsapp' => ['ready' => false, 'has_key' => false], 'sms' => ['ready' => false, 'has_key' => true, 'url' => 'https://sms.test/send', 'method' => 'POST', 'fields' => 'to={to}']]],
            'admin/report' => ['months' => ['2026-12', '2026-11'], 'month' => '2026-12', 'rows' => [['agency' => 'Al Noor', 'owner' => 'noor@example.com', 'owner_id' => 5, 'plan' => 'pro', 'channel' => 'sms', 'messages' => 12, 'parts' => 20, 'cost' => 700, 'test' => 3, 'failed' => 1]]],
        ];
        Http::preventStrayRequests();
        Http::fake(['https://geckox.test/travel/site/*' => function (Request $request) {
            $path = preg_replace('#/(save|back)$#', '', explode('/site/', $request->url(), 2)[1]);

            return isset($this->answers[$path]) ? Http::response($this->answers[$path]) : Http::response([], 503);
        }]);
        Product::where('license_product_code', self::TOOL)->sole()->update(['is_active' => true]);
    }

    /** @return array<string, mixed> */
    private function lastSent(string $path): array
    {
        return Http::recorded(fn (Request $request): bool => str_ends_with($request->url(), "/site/$path"))->last()[0]->data();
    }

    private function admin(): string
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        return (string) Product::where('license_product_code', self::TOOL)->sole()->getRouteKey();
    }

    public function test_sign_in_shows_the_tool_the_visitor_came_from_and_geckox_otherwise(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('Safar')->assertDontSee('#0B4F5C');
        $this->get(self::START)->assertRedirect('/login');
        foreach (['/login', '/register', '/forgot-password'] as $page) {
            $this->get($page.'?lang=en')->assertOk()->assertSee('Safar')->assertSee('brand/light.svg')->assertSee('brand/tab.png')->assertSee('#0B4F5C')->assertDontSee('GeckoX');
        }
        // Asked once, not on every page.
        Http::assertSentCount(1);
        // Somebody who signs in to order is in the shop.
        $plan = Product::where('license_product_code', self::TOOL)->sole()->activePlans()->where('is_trial', false)->first();
        $this->withSession(['url.intended' => url("/checkout/{$plan->id}")])->get('/login?lang=en')->assertOk()->assertDontSee('Safar');
    }

    public function test_a_silent_tool_keeps_its_last_face_and_has_one_before_the_first(): void
    {
        unset($this->answers['face']);
        // Only some folders of public are linked on the live server, and one named "tools" would hide the page /tools.
        $this->assertFileExists(public_path('images/tools/geckox-travel.svg'));
        $this->assertDirectoryDoesNotExist(public_path('tools'));
        $login = '/login?lang=en&tool='.self::TOOL;
        $this->get($login)->assertOk()->assertSee('Travel &amp; Umrah', false)->assertSee('images/tools/geckox-travel.svg')->assertSee('#0B4F5C');
        $this->get($login);
        Http::assertSentCount(1);
        Cache::forever('tool-face:'.self::TOOL, ['at' => 0, 'data' => ['name_en' => 'Kept name', 'pictures' => ['light' => 'javascript:alert(1)'], 'colours' => ['main' => 'red;}body{display:none']]]);
        $this->get($login)->assertOk()->assertSee('Kept name')->assertDontSee('javascript:alert')->assertDontSee('display:none');
    }

    public function test_the_shop_keeps_the_look_of_geckox_and_the_setup_has_the_face(): void
    {
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $plan = $product->activePlans()->where('license_plan', 'pro')->where('is_trial', false)->first();
        $user = User::factory()->create(['role' => 'customer']);
        $order = Order::create(['number' => 'GX-1', 'user_id' => $user->id, 'plan_id' => $plan->id, 'customer_name' => 'Karim', 'email' => $user->email, 'item_name' => 'Travel & Umrah, Pro', 'amount' => 2499, 'currency' => 'BDT', 'payment_status' => 'pending', 'payment_method' => 'manual']);
        foreach (['/travel-umrah', "/checkout/{$plan->id}", $order->statusUrl()] as $page) {
            $this->actingAs($user)->get($page)->assertOk()->assertDontSee('brand/light.svg')->assertDontSee('#0B4F5C')->assertSee(setting('theme.primary'));
        }
        // The same menu and the same footer as every other product.
        $other = Product::where('is_active', true)->where('type', 'saas')->whereKeyNot($product->id)->first();
        $part = fn (string $slug, string $tag): string => preg_replace(['/\s+/', '/'.$slug.'/'], ' ', (string) str($this->get("/$slug?lang=en")->assertOk()->getContent())->between("<$tag", "</$tag>"));
        foreach (['header', 'footer'] as $tag) {
            $this->assertSame(strip_tags($part($other->slug, $tag)), strip_tags($part('travel-umrah', $tag)));
        }
        $this->get(self::START)->assertOk()->assertSee('brand/light.svg')->assertDontSee('pt-side');
    }

    public function test_account_mails_look_like_the_tool_and_lead_back_to_it(): void
    {
        app(Settings::class)->setGroup('mail', ['require_verification' => true, 'require_verification_since' => now()->subYear()->toIso8601String()]);
        Mail::fake();
        $user = User::factory()->create(['role' => 'customer', 'email' => 'karim@example.com', 'email_verified_at' => null]);
        // From geckox.net itself: as before.
        $this->post('/forgot-password', ['email' => $user->email]);
        Mail::assertSent(TemplatedMail::class, fn (TemplatedMail $mail): bool => ! isset($mail->rendered['from_name']) && ! str_contains($mail->rendered['html'], 'Safar') && ! str_contains($mail->rendered['html'], 'tool='));

        $this->travel(5)->minutes();
        Mail::fake();
        $this->get(self::START);
        $this->post('/forgot-password', ['email' => $user->email]);
        $reset = null;
        Mail::assertSent(TemplatedMail::class, function (TemplatedMail $mail) use (&$reset): bool {
            preg_match('#href="([^"]+reset-password[^"]+)"#', $mail->rendered['html'], $found);
            $reset = html_entity_decode($found[1]);

            return in_array($mail->rendered['from_name'], ['সফর', 'Safar'], true) && $mail->envelope()->from->name === $mail->rendered['from_name'] && str_contains($mail->rendered['html'], 'brand/mail.png') && ! str_contains($mail->rendered['html'].$mail->rendered['text'].$mail->rendered['subject'], 'GeckoX');
        });
        // Opened in another browser.
        $this->flushSession();
        $this->get($reset)->assertOk()->assertSee('brand/light.svg');
        $this->get('/login')->assertOk()->assertSee('brand/light.svg');

        $url = null;
        Mail::fake();
        $this->withSession(['url.intended' => url(self::START)])->actingAs($user)->post('/account/verify-email')->assertSessionHas('status');
        Mail::assertSent(TemplatedMail::class, function (TemplatedMail $mail) use (&$url): bool {
            preg_match('#href="([^"]+email/verify[^"]+)"#', $mail->rendered['html'], $found);

            return ($url = html_entity_decode($found[1] ?? '')) !== '';
        });
        $this->flushSession();
        auth()->logout();
        $this->get($url)->assertRedirect(url(self::START));
        $this->assertTrue($user->refresh()->hasVerifiedEmail());
    }

    public function test_the_order_mail_looks_like_the_product(): void
    {
        $plan = fn (string $code): Plan => Plan::whereHas('product', fn ($query) => $query->where('license_product_code', $code))->where('is_trial', false)->first();
        $user = User::factory()->create(['role' => 'customer']);
        $order = fn (string $number, string $code): Order => Order::create(['number' => $number, 'user_id' => $user->id, 'plan_id' => $plan($code)->id, 'customer_name' => 'Karim', 'email' => $user->email, 'item_name' => 'Pro', 'amount' => 100, 'currency' => 'BDT', 'payment_status' => 'paid', 'payment_method' => 'manual', 'locale' => 'en']);
        $own = OrderCompleted::compose($order('GX-2', self::TOOL)->refresh());
        $this->assertSame('Safar', $own['from_name']);
        $this->assertStringContainsString('brand/mail.png', $own['html']);
        config(['tools.geckox-jewel.face' => null]);
        $this->assertArrayNotHasKey('from_name', OrderCompleted::compose($order('GX-3', 'geckox-jewel')->refresh()));
        $this->assertArrayNotHasKey('tool', (fn () => AccountMail::tool())->bindTo(null, AccountMail::class)());
    }

    public function test_an_administrator_changes_the_logo_and_everybody_sees_it_at_once(): void
    {
        Storage::fake('local');
        $record = $this->admin();
        $page = Livewire::test(Branding::class, ['record' => $record])->assertSee('সফর')->assertFormSet(['name_en' => 'Safar'])->assertSee('brand/light.svg')->assertSee('images/tools/geckox-travel.svg')->assertActionVisible('back');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 30 10"><path d="M0 0h30v10H0z"/></svg>';
        $page->fillForm(['name' => 'নতুন', 'name_en' => 'New name', 'light' => UploadedFile::fake()->createWithContent('logo.svg', $svg)])->assertSee('data:image/svg+xml;base64,'.base64_encode($svg), false);
        $page->set('mail', base64_encode('png'));
        $this->answers['admin/branding'] = ['name' => 'নতুন', 'name_en' => 'New name', 'pictures' => ['light' => 'https://geckox.test/travel/brand/new.svg'] + $this->answers['face']['pictures']] + $this->answers['admin/branding'];
        $page->callAction('save', ['reason' => 'A logo of our own'])->assertHasNoFormErrors()->assertNotified('Everybody sees it now');

        $sent = $this->lastSent('admin/branding/save');
        $this->assertSame(['New name', ['light' => base64_encode($svg), 'mail' => base64_encode('png')], 'A logo of our own'], [$sent['name_en'], $sent['pictures'], $sent['reason']]);
        $audit = ToolAudit::sole();
        $this->assertSame(['light' => 'new', 'mail' => 'new'], $audit->details['pictures']);
        $this->assertSame('New name', Product::where('license_product_code', self::TOOL)->sole()->tr('name', 'en'));
        auth()->logout();
        $this->app->forgetScopedInstances();
        $this->get('/travel-umrah?lang=en')->assertSee('New name')->assertDontSee('brand/new.svg');
        $this->get('/login?lang=en&tool='.self::TOOL)->assertSee('New name')->assertSee('brand/new.svg')->assertDontSee('Safar');
        Http::assertSentCount(2);
    }

    public function test_an_administrator_gives_the_tool_a_font_of_its_own(): void
    {
        $page = Livewire::test(Branding::class, ['record' => $this->admin()])->assertFormSet(['font' => 'store']);
        $this->answers['admin/branding']['font'] = 'baloo';
        $page->fillForm(['font' => 'nothing'])->mountAction('save')->assertHasFormErrors(['font']);
        $page->fillForm(['font' => 'baloo'])->callAction('save', ['reason' => 'Easier to read'])->assertHasNoFormErrors()->assertFormSet(['font' => 'baloo']);
        $this->assertSame('baloo', $this->lastSent('admin/branding/save')['font']);
        $this->assertSame('baloo', ToolAudit::sole()->details['font']);
    }

    /** What a tool answers whose look can be changed as a whole. */
    private function wholeLook(): void
    {
        $extra = ['title' => null, 'title_en' => null];
        $this->answers['face'] = ['pictures' => ['mark' => 'https://geckox.test/travel/brand/mark/0B4F5C-C8963E-svg'] + $this->answers['face']['pictures']] + $this->answers['face'] + $extra;
        $this->answers['admin/branding'] = ['pictures' => $this->answers['admin/branding']['pictures'] + ['app' => null], 'main' => '#0B4F5C', 'accent' => '#C8963E', 'font_en' => 'store', 'fonts_en' => ['inter' => 'Inter'], 'mark' => 'https://geckox.test/travel/brand/mark/{main}-{accent}-svg',
            'themes' => [['name' => 'Teal', 'main' => '#0B4F5C', 'accent' => '#C8963E'], ['name' => 'Maroon', 'main' => '#7A1F35', 'accent' => '#D8A24A']]] + $extra + $this->answers['admin/branding'];
    }

    public function test_an_administrator_chooses_a_theme_titles_and_two_fonts(): void
    {
        $this->wholeLook();
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><path d="M0 0h10v10H0z"/></svg>';
        $page = Livewire::test(Branding::class, ['record' => $this->admin()])->assertSee('Maroon')->assertSee('Browser title in Bangla')->assertSee('mark/0B4F5C-C8963E-svg');
        // One click changes the preview, and nothing else until it is saved.
        $page->call('theme', 9)->assertFormSet(['main' => '#0B4F5C'])->call('theme', 1)->assertFormSet(['main' => '#7A1F35', 'accent' => '#D8A24A'])->assertSee('mark/7A1F35-D8A24A-svg');
        Http::assertSentCount(1);
        $page->fillForm(['accent' => 'red'])->mountAction('save')->assertHasFormErrors(['accent']);
        $page->fillForm(['title' => 'সফর, এজেন্সির সফটওয়্যার', 'accent' => '#D8A24A', 'font_en' => 'inter', 'icon' => UploadedFile::fake()->createWithContent('icon.svg', $svg)])->set('app', base64_encode('png'))
            ->callAction('save', ['reason' => 'Our own colours'])->assertHasNoFormErrors()->assertNotified('Everybody sees it now');

        $sent = $this->lastSent('admin/branding/save');
        $this->assertSame(['সফর, এজেন্সির সফটওয়্যার', null, '#7A1F35', '#D8A24A', 'store', 'inter'], [$sent['title'], $sent['title_en'], $sent['main'], $sent['accent'], $sent['font'], $sent['font_en']]);
        $this->assertSame(['icon' => base64_encode($svg), 'app' => base64_encode('png')], $sent['pictures']);
        $this->assertSame('#D8A24A', ToolAudit::sole()->details['accent']);
    }

    public function test_a_tool_without_themes_keeps_its_page_and_gets_nothing_new(): void
    {
        $page = Livewire::test(Branding::class, ['record' => $this->admin()])->assertSee('Font inside the software');
        foreach (['Colour theme', 'Browser title', 'Supporting colour', 'English letters', 'Buttons, links and marks'] as $words) {
            $page->assertDontSee($words);
        }
        $page->fillForm(['name_en' => 'Safar 2'])->callAction('save', ['reason' => 'A new name'])->assertHasNoFormErrors();
        $this->assertSame([], array_intersect(['title', 'title_en', 'main', 'accent', 'font_en'], array_keys($this->lastSent('admin/branding/save'))));
    }

    public function test_the_tab_shows_the_title_and_the_mark_of_the_tool(): void
    {
        $this->wholeLook();
        $this->answers['face'] = ['title_en' => 'Safar for agencies', 'pictures' => ['favicon' => null] + $this->answers['face']['pictures']] + $this->answers['face'];
        $this->get('/login?lang=en&tool='.self::TOOL)->assertOk()->assertSee('Safar for agencies</title>', false)->assertSee('mark/0B4F5C-C8963E-svg');
        $this->get('/login?lang=bn&tool='.self::TOOL)->assertOk()->assertSee('সফর</title>', false);
    }

    public function test_the_logo_stands_beside_the_licence_in_my_account(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $license = fn (string $id, string $code): License => License::create(['license_id' => $id, 'user_id' => $user->id, 'product_code' => $code, 'product_name' => 'GeckoX '.$code, 'status' => 'active']);
        $license('LIC-1', self::TOOL);
        $license('LIC-2', 'geckox-jewel');
        config(['tools.geckox-jewel.face' => null]);
        $this->actingAs($user)->get(route('portal.subscriptions').'?lang=en')->assertOk()->assertSee('Safar')->assertSee('brand/tab.png')->assertDontSee('GeckoX '.self::TOOL)->assertSee('GeckoX geckox-jewel');
        $this->get(route('portal.license', 'LIC-1').'?lang=en')->assertOk()->assertSee('brand/light.svg');
        $this->get(route('portal.license', 'LIC-2').'?lang=en')->assertOk()->assertDontSee('brand/light.svg');
    }

    public function test_the_logo_before_comes_back_and_a_wrong_file_is_refused(): void
    {
        $record = $this->admin();
        Livewire::test(Branding::class, ['record' => $record])->fillForm(['light' => UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf')])->mountAction('save')->assertHasFormErrors(['light']);
        Livewire::test(Branding::class, ['record' => $record])->fillForm(['light' => UploadedFile::fake()->create('logo.png', 2100, 'image/png')])->mountAction('save')->assertHasFormErrors(['light']);
        $this->assertSame(0, ToolAudit::count());
        $this->answers['admin/branding'] = ['name' => 'আগের নাম', 'name_en' => 'Old name', 'before' => null] + $this->answers['admin/branding'];
        Livewire::test(Branding::class, ['record' => $record])->assertActionHidden('back');
        $this->answers['admin/branding']['before'] = $this->answers['face'];
        Livewire::test(Branding::class, ['record' => $record])->callAction('back', ['reason' => 'The new one is too wide'])->assertNotified('The one before is back');
        $this->assertSame('The new one is too wide', $this->lastSent('admin/branding/back')['reason']);
        $this->assertSame('Old name', Product::where('license_product_code', self::TOOL)->sole()->tr('name', 'en'));
    }

    public function test_channels_are_switched_by_package_with_a_quota(): void
    {
        $page = Livewire::test(ChannelControl::class, ['record' => $this->admin()])->assertSee('Automatic WhatsApp')->assertSee('4 agencies')->assertFormSet(['channels.sms.mode' => 'off', 'channels.sms.cost' => '0.35']);
        $page->fillForm(['channels' => ['sms' => ['mode' => 'test', 'cost' => '0.40', 'plans' => ['pro' => ['on' => true, 'quota' => 500]]]], 'carriers' => ['sms' => ['key' => 'very-secret']]]);
        $page->callAction('save', ['reason' => 'Trying SMS'])->assertNotified('Saved. It counts from now on');
        $sent = $this->lastSent('admin/channels/save');
        $this->assertSame(['mode' => 'test', 'cost' => 40], array_diff_key($sent['channels']['sms'], ['plans' => 1]));
        $this->assertSame([false, true, false], array_column($sent['channels']['sms']['plans'], 'on'));
        $this->assertSame([null, 500, null], array_column($sent['channels']['sms']['plans'], 'quota'));
        $this->assertSame(['off', 'off', 'on'], [$sent['channels']['whatsapp']['mode'], $sent['channels']['email']['mode'], $sent['channels']['share']['mode']]);
        $this->assertSame([true, true, true], array_column($sent['channels']['share']['plans'], 'on'));
        $this->assertSame('very-secret', $sent['carriers']['sms']['key']);
        $this->assertStringNotContainsString('very-secret', json_encode(ToolAudit::sole()->details));
        $page->assertDontSee('very-secret');
    }

    public function test_a_tool_that_has_voice_and_a_forecast_is_switched_on_the_same_page(): void
    {
        Livewire::test(ChannelControl::class, ['record' => $this->admin()])->assertDontSee('Booking by voice')->assertDontSee('Forecast of busy days')->callAction('save', ['reason' => 'Nothing new'])->assertNotified('Saved. It counts from now on');
        $this->assertArrayNotHasKey('extras', $this->lastSent('admin/channels/save'));

        $plans = array_fill_keys(['starter', 'pro', 'business'], ['on' => false, 'quota' => null]);
        $this->answers['admin/channels']['extras'] = ['voice' => ['mode' => 'off', 'plans' => $plans], 'forecast' => ['mode' => 'off', 'plans' => $plans], 'later' => ['mode' => 'on', 'plans' => $plans]];
        $this->answers['admin/channels']['carriers']['ai'] = ['ready' => false, 'has_key' => false];
        $page = Livewire::test(ChannelControl::class, ['record' => $this->admin()])->assertSee('Booking by voice (AI)')->assertSee('Forecast of busy days')->assertFormSet(['extras.voice.mode' => 'off']);
        $page->fillForm(['extras' => ['voice' => ['mode' => 'on', 'plans' => ['pro' => ['on' => true, 'quota' => 300]]]], 'carriers' => ['ai' => ['key' => 'ai-secret']]]);
        $page->callAction('save', ['reason' => 'Trying voice'])->assertNotified('Saved. It counts from now on');
        $sent = $this->lastSent('admin/channels/save');
        $this->assertSame(['voice', 'forecast'], array_keys($sent['extras']));
        $this->assertSame(['on', true, 300, 'off'], [$sent['extras']['voice']['mode'], $sent['extras']['voice']['plans']['pro']['on'], $sent['extras']['voice']['plans']['pro']['quota'], $sent['extras']['forecast']['mode']]);
        $this->assertSame('ai-secret', $sent['carriers']['ai']['key']);
        $this->assertStringNotContainsString('ai-secret', json_encode(ToolAudit::pluck('details')));
        $page->assertDontSee('ai-secret');
    }

    public function test_report_shows_who_sent_how_much(): void
    {
        $page = Livewire::test(ChannelReport::class, ['record' => $this->admin()])->assertSee('Al Noor')->assertSee('noor@example.com')->assertSee('৳7.00')->assertSee('December 2026');
        $page->set('month', '2026-11');
        $this->assertSame('2026-11', $this->lastSent('admin/report')['month']);
        unset($this->answers['admin/report']);
        $page->set('month', '2026-12')->assertSee('No report to show');
    }

    public function test_the_pages_are_only_there_for_a_tool_that_has_them_and_for_administrators(): void
    {
        $this->admin();
        $jewel = Product::where('license_product_code', 'geckox-jewel')->sole();
        config(['tools.geckox-jewel.admin' => ['overview']]);
        $travel = Product::where('license_product_code', self::TOOL)->sole();
        foreach (['branding', 'channels', 'channel-report'] as $page) {
            $this->get(SoftwareResource::getUrl($page, ['record' => $travel]))->assertOk();
            $this->get(SoftwareResource::getUrl($page, ['record' => $jewel]))->assertForbidden();
        }
        $this->actingAs(User::factory()->create(['role' => 'editor']))->get(SoftwareResource::getUrl('branding', ['record' => $travel]))->assertForbidden();
    }

    public function test_migration_renames_and_keeps_what_an_administrator_typed(): void
    {
        $migration = require database_path('migrations/2026_12_24_200000_travel_tool_own_name.php');
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $line = fn (string $en, string $bn): array => ['text' => ['en' => $en, 'bn' => $bn], 'included' => true];
        $plan = $product->plans()->where('license_plan', 'business')->first();
        $plan->update(['features' => [$line('50 GB for papers, 3,000 messages a month', 'কাগজপত্রে ৫০ GB, মাসে ৩,০০০ মেসেজ'), $line('Own words about messages', 'নিজের লেখা মেসেজ')]]);
        $product->update(['name' => ['en' => 'My own name', 'bn' => 'GeckoX ট্রাভেল']]);
        $migration->up();
        $this->assertSame(['en' => 'My own name', 'bn' => 'ট্রাভেল ও উমরাহ'], $product->refresh()->name);
        $this->assertSame([['en' => '50 GB for papers', 'bn' => 'কাগজপত্রে ৫০ GB'], ['en' => 'Own words about messages', 'bn' => 'নিজের লেখা মেসেজ']], array_column($plan->refresh()->features, 'text'));
        $this->assertStringNotContainsString('মেসেজ', json_encode($product->plans()->where('license_plan', 'pro')->pluck('features'), JSON_UNESCAPED_UNICODE));
    }
}
