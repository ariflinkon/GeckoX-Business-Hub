<?php

namespace Tests\Feature;

use App\Models\AppRelease;
use App\Models\License;
use App\Models\Plan;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\OnlineTools;
use App\Support\Menu;
use App\Support\ProductMenu;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** GeckoX Site Log: its product, what the bridge tells the tool, app devices, pushes and downloads. */
class SiteLogToolTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const TOOL = 'geckox-sitelog';

    private const ENTITLEMENTS = ['ai_logs_month' => 150, 'summary_reports' => true, 'platforms' => ['web', 'android']];

    protected function setUp(): void
    {
        parent::setUp();
        config(['tools.'.self::TOOL => ['url' => 'https://geckox.test/sitelog', 'secret' => 'log-secret', 'apps' => true, 'push' => true],
            'tools.geckox-tender' => ['url' => 'https://geckox.test/tender', 'secret' => 'tool-secret'],
            'services.gx_store' => ['url' => 'https://license.test', 'key_id' => 'k', 'secret' => 's', 'webhook_secret' => 'w']]);
        $s = app(Settings::class);
        $s->setGroup('license', ['enabled' => true, 'driver' => 'store'] + $s->group('license'));
        Http::preventStrayRequests();
    }

    private function ask(string $path, array $body, string $secret = 'log-secret', ?int $at = null, string $direction = 'tool-to-site', string $tool = self::TOOL): TestResponse
    {
        $path = "/api/tools/$tool/$path";
        $raw = json_encode($body);
        $at = (string) ($at ?? time());

        return $this->call('POST', $path, [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_GX_TIMESTAMP' => $at,
            'HTTP_X_GX_SIGNATURE' => OnlineTools::signature($secret, $direction, $path, $at, $raw)], $raw);
    }

    private function customer(array $extra = []): User
    {
        return User::factory()->create(['role' => 'customer', 'licenses_synced_at' => now()] + $extra);
    }

    private function licence(User $user, array $extra = []): License
    {
        return License::create($extra + ['license_id' => 'LIC-LOG1', 'user_id' => $user->id, 'product_code' => self::TOOL, 'product_name' => 'GeckoX Site Log', 'category' => 'cloud', 'type' => 'subscription', 'status' => 'active',
            'plan_code' => 'pro', 'plan_name' => 'Pro', 'issued_at' => now()->subDays(3), 'activated_at' => now()->subDays(3), 'expires_at' => now()->addMonth(), 'grace_until' => now()->addMonth()->addDays(3), 'max_devices' => 1,
            'raw' => ['plan' => ['code' => 'pro', 'name' => 'Pro', 'entitlements' => self::ENTITLEMENTS]]]);
    }

    private function licenceObject(array $extra = []): array
    {
        return $extra + ['license_id' => 'LIC-LOG1', 'product' => self::TOOL, 'product_name' => 'GeckoX Site Log', 'category' => 'cloud', 'type' => 'subscription', 'status' => 'active', 'max_devices' => 1,
            'plan' => ['code' => 'pro', 'name' => 'Pro', 'entitlements' => self::ENTITLEMENTS], 'activated_at' => time(), 'expires_at' => time() + 86400, 'grace_until' => time() + 4 * 86400,
            'devices' => [['id' => 31, 'name' => 'Phone', 'platform' => 'android', 'status' => 'active']], 'active_devices' => 1];
    }

    private function webhook(array $event): TestResponse
    {
        $raw = json_encode($event);
        $at = (string) time();

        return $this->call('POST', '/api/license/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_GX_TIMESTAMP' => $at, 'HTTP_X_GX_SIGNATURE' => hash_hmac('sha256', $at.'.'.$raw, 'w')], $raw);
    }

    // ------------------------------------------------------------------ sign-in

    public function test_the_tool_hears_the_language_the_visitor_reads(): void
    {
        config(['tools.'.self::TOOL.'.visitor_locale' => true]);
        $user = $this->customer();
        $codeFor = function (string $tool) use ($user): string {
            $to = $this->actingAs($user)->withCookie('gx_locale', 'bn')->get("/tools/$tool/open?state=".str_repeat('a', 40))->assertRedirect()->headers->get('Location');
            parse_str((string) parse_url($to, PHP_URL_QUERY), $query);

            return $query['code'];
        };
        [$ours, $tender] = [$codeFor(self::TOOL), $codeFor('geckox-tender')];
        app()->setLocale('en'); // The tool's server asks, and it has no cookie.
        $this->assertSame('bn', $this->ask('session', ['code' => $ours])->assertOk()->json('user.locale'));
        $this->assertSame('en', $this->ask('session', ['code' => $tender], 'tool-secret', tool: 'geckox-tender')->assertOk()->json('user.locale'));
    }

    public function test_a_suspended_licence_does_not_fall_back_to_the_trial(): void
    {
        config(['tools.'.self::TOOL.'.paid_ends_trial' => true]);
        $user = $this->customer();
        $trial = $this->licence($user, ['license_id' => 'LIC-TRIAL', 'type' => 'trial', 'expires_at' => now()->addDays(5), 'grace_until' => null]);
        $access = fn () => app(OnlineTools::class)->access(self::TOOL, $user);
        $this->assertTrue($access()['trial']);
        $paid = $this->licence($user);
        $this->assertSame([false, 'active'], [$access()['trial'], $access()['status']]);
        $paid->update(['status' => 'suspended']);
        $this->assertSame(['LIC-LOG1', false, 'suspended'], [$access()['license'], $access()['active'], $access()['status']]);
        $this->assertSame('active', $trial->refresh()->status);
    }

    // ------------------------------------------------------------------ product

    public function test_product_is_made_hidden_and_its_page_works_once_switched_on(): void
    {
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $this->assertFalse($product->is_active);
        $this->assertSame('construction-management-software', $product->slug);
        $this->assertSame('cloud', ProductCategory::find($product->product_category_id)->slug);
        $this->get('/construction-management-software')->assertNotFound();
        $this->get('/products?lang=en')->assertDontSee('Construction Site Management System');

        $product->forceFill(['is_active' => true])->saveQuietly();
        $this->assertSame(9, $product->activePlans()->where('is_trial', false)->count());
        $trial = $product->activePlans()->where('is_trial', true)->sole();
        $this->assertSame('pro', $trial->license_plan);
        $this->get('/construction-management-software?lang=bn')->assertOk()->assertSee('কনস্ট্রাকশন সাইট ম্যানেজমেন্ট সিস্টেম')->assertSee('উদাহরণ')->assertSee('অ্যাপ খুলুন')->assertSee('উল্লেখ নেই')
            ->assertSee(route('checkout.show', $trial), false)->assertSee('/tools/'.self::TOOL.'/start', false)->assertDontSee('টেন্ডার ম্যাচ ইঞ্জিন চালান');
        $this->get('/construction-management-software?lang=en')->assertOk()->assertSee('Open the app')->assertSee('Everything in the Pro package')->assertSee('made up')->assertDontSee('tools.geckox');
        // Under Products as cloud software, and no promise of an AI that no package has.
        Menu::flush();
        $this->get('/products?lang=en')->assertOk()->assertSee('Construction Site Management System')->assertSee('GeckoX cloud');
        $this->assertContains('/construction-management-software', array_column(ProductMenu::rows('products'), 'url'));
        $this->assertNotContains('/construction-management-software', array_column(ProductMenu::rows('tools'), 'url'));
        foreach (['en', 'bn'] as $lang) {
            preg_match('~<main.*</main>~s', (string) $this->get("/construction-management-software?lang=$lang")->getContent(), $page);
            $words = strip_tags((string) preg_replace('~<(script|style)\b.*?</\1>~s', '', $page[0]));
            preg_match_all('/.{0,60}(?:\bAI\b|\bvoice|ভয়েস).{0,60}/ui', $words, $promises);
            $this->assertSame([], $promises[0]);
        }
    }

    public function test_the_old_address_of_the_product_page_leads_to_the_new_one(): void
    {
        $this->get('/construction-daily-log')->assertStatus(301)->assertRedirect('/construction-management-software');
        $this->get('/construction-daily-log?lang=en&plan=3')->assertRedirect('/construction-management-software?lang=en&plan=3');
        // An address that an administrator chose stays.
        Product::where('license_product_code', self::TOOL)->update(['slug' => 'my-own-address']);
        (require database_path('migrations/2027_01_01_100000_construction_management_address.php'))->up();
        $this->assertSame('my-own-address', Product::where('license_product_code', self::TOOL)->sole()->slug);
    }

    public function test_migration_fills_an_empty_shell_and_never_overwrites(): void
    {
        $migration = require database_path('migrations/2026_12_22_300100_sitelog_tool_product.php');
        $old = Product::where('license_product_code', self::TOOL)->sole();
        Plan::where('product_id', $old->id)->delete();
        $old->delete();
        $cloud = ProductCategory::where('slug', '!=', 'tools')->first();
        // What the hourly catalogue sync makes of a new panel product.
        $shell = Product::create(['division' => 'technology', 'type' => 'saas', 'source' => 'license', 'name' => ['en' => 'GeckoX Site Log', 'bn' => 'GeckoX Site Log'], 'slug' => 'geckox-site-log', 'license_product_code' => self::TOOL,
            'product_category_id' => $cloud?->id, 'is_active' => false, 'sort' => 100, 'license_kind' => 'subscription', 'hosting' => 'cloud']);
        $plan = fn (array $row) => Plan::create($row + ['product_id' => $shell->id, 'name' => ['en' => 'x', 'bn' => 'x'], 'price_bdt' => 0, 'billing_period' => 'monthly', 'license_months' => 1, 'requires_license' => true, 'is_active' => false]);
        $starter = $plan(['license_plan' => 'starter']);
        $priced = $plan(['license_plan' => 'pro', 'price_bdt' => 999]);
        $trial = $plan(['license_plan' => 'pro', 'is_trial' => true, 'billing_period' => 'one_time', 'license_months' => null]);

        $migration->up();
        $migration->up();

        $shell->refresh();
        $this->assertFalse($shell->is_active);
        $this->assertSame(['construction-daily-log', 'জেকোএক্স সাইট লগ', 100], [$shell->slug, $shell->tr('name', 'bn'), $shell->sort]);
        $this->assertSame('tools', ProductCategory::find($shell->product_category_id)->slug);
        $this->assertSame(10, Plan::where('product_id', $shell->id)->count());
        $this->assertEquals([499, true], [$starter->refresh()->price_bdt, $starter->is_active]);
        $this->assertEquals([999, false], [$priced->refresh()->price_bdt, $priced->is_active]);
        $this->assertTrue($trial->refresh()->is_active);

        $shell->forceFill(['name' => ['en' => 'My name', 'bn' => 'আমার নাম'], 'slug' => 'my-page', 'tagline' => null])->saveQuietly();
        $migration->up();
        $shell->refresh();
        $this->assertSame(['my-page', 'My name'], [$shell->slug, $shell->tr('name', 'en')]);
        $this->assertNotEmpty($shell->tr('tagline', 'en'));
        $this->assertSame(1, DB::table('products')->where('license_product_code', self::TOOL)->count());
    }

    public function test_what_an_administrator_wrote_stays_when_the_product_moves(): void
    {
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $other = ProductCategory::where('slug', 'excel')->sole();
        $product->forceFill(['product_category_id' => $other->id, 'tagline' => ['en' => 'My words with AI', 'bn' => 'আমার কথা']])->saveQuietly();
        $plan = Plan::where('product_id', $product->id)->where('license_plan', 'pro')->first();
        $plan->forceFill(['features' => [['text' => ['en' => '10 AI logs', 'bn' => 'x'], 'included' => true], ['text' => ['en' => '150 AI logs and 450 voice minutes a month', 'bn' => 'x'], 'included' => true]]])->saveQuietly();

        (require database_path('migrations/2026_12_22_310000_sitelog_in_products.php'))->up();

        $product->refresh();
        $this->assertSame([$other->id, 'My words with AI'], [$product->product_category_id, $product->tr('tagline', 'en')]);
        $this->assertSame(['10 AI logs'], array_column(array_column($plan->refresh()->features, 'text'), 'en'));
    }

    public function test_the_page_and_the_packages_tell_what_the_software_does_now(): void
    {
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $this->assertStringContainsString('bills', $product->tr('tagline', 'en'));
        $this->assertCount(12, $product->features);
        $line = fn (string $plan): array => array_column(array_column(Plan::where('product_id', $product->id)->where('license_plan', $plan)->where('license_months', 12)->sole()->features, 'text'), 'en');
        $this->assertContains('Expenses, cash and bank books', $line('starter'));
        $this->assertNotContains('Party ledgers, cheques and payment approval', $line('starter'));
        $this->assertContains('BOQ, measurement book, running bills and variations', $line('business'));
        $product->forceFill(['is_active' => true])->save();
        $this->get('/construction-management-software')->assertOk()->assertDontSee('AI logs');

        // A second run changes nothing, and what an administrator took out or wrote stays.
        $plan = Plan::where('product_id', $product->id)->where('license_plan', 'pro')->where('license_months', 1)->sole();
        $plan->forceFill(['features' => [['text' => ['en' => 'Mine', 'bn' => 'আমার'], 'included' => true]]])->saveQuietly();
        $product->forceFill(['tagline' => ['en' => 'My words', 'bn' => 'আমার কথা']])->saveQuietly();
        $before = [$product->refresh()->features, Plan::where('product_id', $product->id)->pluck('features', 'id')->all()];
        (require database_path('migrations/2026_12_23_110000_sitelog_works_texts.php'))->up();
        $this->assertSame('My words', $product->refresh()->tr('tagline', 'en'));
        $this->assertSame($before, [$product->features, Plan::where('product_id', $product->id)->pluck('features', 'id')->all()]);
    }

    // ------------------------------------------------------------------ access

    public function test_access_tells_plan_state_and_entitlements(): void
    {
        $user = $this->customer();
        $licence = $this->licence($user);
        $this->ask('access', ['user' => $user->id])->assertOk()->assertJsonPath('access.plan', 'pro')->assertJsonPath('access.plan_name', 'Pro')->assertJsonPath('access.active', true)
            ->assertJsonPath('access.status', 'active')->assertJsonPath('access.trial', false)->assertJsonPath('access.entitlements', self::ENTITLEMENTS)
            ->assertJsonPath('access.grace_until', $licence->grace_until->timestamp)->assertJsonPath('access.ends_at', $licence->expires_at->timestamp);

        foreach ([['suspended', null, 'suspended'], ['revoked', null, 'revoked'], ['active', now()->subDay(), 'grace']] as [$status, $ends, $want]) {
            $licence->update(['status' => $status] + ($ends ? ['expires_at' => $ends, 'grace_until' => now()->addDays(2)] : []));
            $this->ask('access', ['user' => $user->id])->assertJsonPath('access.status', $want)->assertJsonPath('access.active', false);
        }
        $licence->update(['grace_until' => now()->subHour()]);
        $this->ask('access', ['user' => $user->id])->assertJsonPath('access.status', 'expired');

        // Read before the panel sent entitlements: the last catalogue answers.
        $licence->update(['raw' => ['plan' => ['code' => 'pro', 'name' => 'Pro']]]);
        $this->ask('access', ['user' => $user->id])->assertJsonPath('access.entitlements', null);
        Product::where('license_product_code', self::TOOL)->sole()->forceFill(['license_snapshot' => ['plans' => [['code' => 'starter', 'entitlements' => ['a' => 1]], ['code' => 'pro', 'entitlements' => ['max_users' => 8]]]]])->saveQuietly();
        $this->ask('access', ['user' => $user->id])->assertJsonPath('access.entitlements', ['max_users' => 8]);
    }

    // ------------------------------------------------------------------ devices

    public function test_app_devices_go_through_to_the_licence_server(): void
    {
        $user = $this->customer();
        $this->licence($user);
        $body = ['user' => $user->id, 'license' => 'LIC-LOG1', 'device_id' => 'ABC', 'public_key' => 'KEY', 'platform' => 'android', 'name' => 'Phone', 'app_version' => '1.0.0'];
        Http::fake([
            'license.test/api/store/v1/licenses/LIC-LOG1/devices' => Http::sequence()
                ->push(['ok' => true, 'device' => ['id' => 31, 'device_id' => 'ABC', 'platform' => 'android', 'status' => 'active'], 'license' => $this->licenceObject()])
                ->push(['ok' => false, 'error' => ['code' => 'DEVICE_LIMIT_REACHED', 'message' => 'Full.', 'active_devices' => 8, 'max_devices' => 8]], 403),
            'license.test/api/store/v1/licenses/LIC-LOG1/devices/31/sign-out' => Http::response(['ok' => true, 'license' => $this->licenceObject(['devices' => [], 'active_devices' => 0])]),
            'license.test/api/store/v1/licenses/LIC-LOG1/devices/31/release' => Http::response(['ok' => true, 'license' => $this->licenceObject(['devices' => []]), 'releases_left' => 1]),
        ]);
        $this->ask('devices', $body)->assertOk()->assertJsonPath('device.id', 31)->assertJsonPath('devices.0.platform', 'android');
        Http::assertSent(fn ($r) => $r['customer'] === 'u'.$user->id && $r['platform'] === 'android' && $r['public_key'] === 'KEY');
        $this->assertSame('android', License::where('license_id', 'LIC-LOG1')->sole()->devices[0]['platform']);
        $this->ask('devices', $body)->assertForbidden()->assertJsonPath('error.code', 'DEVICE_LIMIT_REACHED')->assertJsonPath('error.max_devices', 8);
        $this->ask('devices/sign-out', ['user' => $user->id, 'license' => 'LIC-LOG1', 'device' => 31])->assertOk()->assertJsonPath('devices', []);
        $this->ask('devices/release', ['user' => $user->id, 'license' => 'LIC-LOG1', 'device' => 31])->assertOk()->assertJsonPath('releases_left', 1);
    }

    public function test_device_calls_check_signature_owner_and_tool(): void
    {
        $user = $this->customer();
        $this->licence($user);
        License::create(['license_id' => 'LIC-TENDER', 'user_id' => $user->id, 'product_code' => 'geckox-tender', 'type' => 'subscription', 'status' => 'active']);
        Http::fake();
        foreach (['devices', 'devices/sign-out', 'devices/release'] as $path) {
            $body = ['user' => $user->id, 'license' => 'LIC-LOG1', 'device' => 1];
            $this->ask($path, $body, 'wrong')->assertUnauthorized();
            $this->ask($path, $body, at: time() - 120)->assertUnauthorized();
            $this->ask($path, $body, direction: 'site-to-tool')->assertUnauthorized();
            $this->ask($path, ['license' => 'LIC-TENDER'] + $body)->assertNotFound();
            $this->ask($path, ['user' => $this->customer()->id] + $body)->assertNotFound();
            // The Tender tool has no apps, so these calls stay closed to it.
            $this->ask($path, ['license' => 'LIC-TENDER'] + $body, 'tool-secret', tool: 'geckox-tender')->assertUnauthorized();
        }
        Http::assertNothingSent();
    }

    public function test_a_silent_licence_server_is_reported(): void
    {
        $user = $this->customer();
        $this->licence($user);
        Http::fake(fn () => throw new ConnectionException('timeout'));
        $this->ask('devices', ['user' => $user->id, 'license' => 'LIC-LOG1', 'platform' => 'ios'])->assertStatus(503)->assertJsonPath('error.code', 'NETWORK');
    }

    // ------------------------------------------------------------------ push

    public function test_a_licence_change_is_pushed_to_the_tool_and_a_silent_tool_does_no_harm(): void
    {
        $user = $this->customer();
        $object = $this->licenceObject(['status' => 'suspended']);
        $event = fn (string $id) => ['id' => $id, 'type' => 'license.status', 'data' => ['customer' => ['external_id' => 'u'.$user->id], 'license' => array_diff_key($object, ['devices' => 1])]];
        Http::fake(['license.test/*' => Http::response(['ok' => true, 'licenses' => [$object]]),
            'geckox.test/sitelog/site/access-changed' => Http::sequence()->push(['ok' => true])->whenEmpty(Http::failedConnection())]);
        $this->webhook($event('evt_1'))->assertNoContent();
        Http::assertSent(function ($r) use ($user) {
            $time = $r->header('X-GX-Timestamp')[0] ?? '';

            return $r->url() === 'https://geckox.test/sitelog/site/access-changed' && $r['user'] === $user->id
                && $r->header('X-GX-Signature')[0] === OnlineTools::signature('log-secret', 'site-to-tool', '/site/access-changed', $time, $r->body());
        });
        $this->assertSame('suspended', License::where('license_id', 'LIC-LOG1')->sole()->status);
        $this->webhook($event('evt_2'))->assertNoContent();   // the tool does not answer
        $this->assertNull(DB::table('license_webhook_events')->where('event_id', 'evt_2')->value('error'));
        $this->assertNotNull(DB::table('license_webhook_events')->where('event_id', 'evt_2')->value('processed_at'));
    }

    public function test_the_tender_tool_gets_no_push(): void
    {
        $user = $this->customer();
        Http::fake(['license.test/*' => Http::response(['ok' => true, 'licenses' => [$this->licenceObject(['license_id' => 'LIC-T', 'product' => 'geckox-tender'])]])]);
        $this->webhook(['id' => 'evt_3', 'type' => 'license.renewed', 'data' => ['customer' => ['external_id' => 'u'.$user->id], 'license' => null]])->assertNoContent();
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'geckox.test'));
    }

    // ------------------------------------------------------------------ releases

    public function test_the_newest_published_app_is_told_and_downloaded(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('app-releases/a.apk', 'apk-bytes');
        $make = fn (array $row) => AppRelease::create($row + ['product_code' => self::TOOL, 'platform' => 'android', 'version' => '1.0.'.$row['build'], 'status' => 'published', 'published_at' => now(),
            'file' => 'app-releases/a.apk', 'sha256' => hash('sha256', 'apk-bytes'), 'size' => 9, 'notes' => ['bn' => 'নতুন', 'en' => 'New']]);
        $make(['build' => 1]);
        $two = $make(['build' => 2, 'min_build' => 2]);
        $make(['build' => 3, 'status' => 'draft']);
        $make(['build' => 4, 'status' => 'withdrawn']);
        $make(['build' => 5, 'channel' => 'beta']);
        $make(['build' => 1, 'platform' => 'ios', 'file' => null, 'url' => 'https://apps.example/ios']);

        $this->ask('releases', [])->assertOk()->assertJsonPath('releases.android.build', 2)->assertJsonPath('releases.android.min_build', 2)->assertJsonPath('releases.android.notes.bn', 'নতুন')
            ->assertJsonPath('releases.android.url', url('/downloads/geckox-sitelog/android'))->assertJsonMissingPath('releases.windows');
        $this->ask('releases', [], 'wrong')->assertUnauthorized();

        $file = $this->get('/downloads/geckox-sitelog/android')->assertOk()->assertDownload('geckox-sitelog-1.0.2-2.apk');
        $this->assertSame($two->sha256, hash('sha256', $file->streamedContent()));
        $this->assertSame(1, $two->refresh()->downloads);
        $this->get('/downloads/geckox-sitelog/ios')->assertRedirect('https://apps.example/ios');
        $this->get('/downloads/geckox-sitelog/windows')->assertNotFound();
        $this->get('/downloads/geckox-sitelog/toaster')->assertNotFound();
        $two->update(['status' => 'withdrawn']);
        $this->get('/downloads/geckox-sitelog/android')->assertDownload('geckox-sitelog-1.0.1-1.apk');
    }
}
