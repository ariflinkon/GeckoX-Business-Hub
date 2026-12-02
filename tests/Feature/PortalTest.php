<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function configureStore(): void
    {
        config(['services.gx_store' => ['url' => 'https://license.test', 'key_id' => 'gxk_test', 'secret' => 'store-secret', 'webhook_secret' => 'hook-secret']]);
        $settings = app(Settings::class);
        $settings->setGroup('license', ['enabled' => true, 'driver' => 'store'] + $settings->group('license'));
    }

    protected function licenseJson(array $over = []): array
    {
        return array_replace([
            'license_id' => 'LIC-AB12CD34EF', 'product' => 'PSEM', 'product_name' => 'Payroll Excel', 'category' => 'excel',
            'type' => 'term', 'period' => '1 year', 'status' => 'active', 'key_hint' => '553M', 'max_devices' => 3, 'active_devices' => 1,
            'created_at' => now()->subMonths(11)->timestamp, 'activated_at' => now()->subMonths(11)->timestamp,
            'expires_at' => now()->addDays(10)->timestamp, 'term_months' => 12, 'download_url' => 'https://example.test/dl',
            'devices' => [['id' => 31, 'name' => 'DESKTOP-7QK', 'app_version' => '1.0.0', 'status' => 'active', 'registered_at' => now()->subMonth()->timestamp, 'last_seen_at' => now()->subHour()->timestamp]],
        ], $over);
    }

    public function test_portal_pages_need_login_and_render(): void
    {
        $this->get('/account')->assertRedirect('/login');

        $user = User::factory()->create(['role' => 'customer']);
        foreach (['/account', '/account/licenses', '/account/orders', '/account/profile'] as $path) {
            $this->actingAs($user)->get($path)->assertOk();
        }
    }

    public function test_licenses_are_pulled_from_the_store_api_with_signed_requests(): void
    {
        $this->configureStore();
        $user = User::factory()->create(['role' => 'customer']);
        Http::fake(['license.test/*' => Http::response(['ok' => true, 'customer' => ['external_id' => 'u'.$user->id], 'licenses' => [$this->licenseJson()]])]);

        $this->actingAs($user)->get('/account')->assertOk()->assertSee('Payroll Excel')->assertSee('LIC-AB12CD34EF');

        Http::assertSent(function ($request) use ($user) {
            $path = parse_url($request->url(), PHP_URL_PATH);
            $expected = hash_hmac('sha256', "GET\n".$path."\n".$request->header('X-GX-Timestamp')[0]."\n".$request->header('X-GX-Nonce')[0]."\n".hash('sha256', ''), 'store-secret');

            return $path === '/api/store/v1/customers/u'.$user->id
                && $request->header('X-GX-Key')[0] === 'gxk_test'
                && hash_equals($expected, $request->header('X-GX-Signature')[0]);
        });
        $license = License::where('license_id', 'LIC-AB12CD34EF')->firstOrFail();
        $this->assertSame($user->id, $license->user_id);
        $this->assertSame('expiring', $license->state());
        $this->assertTrue($license->renewable());
    }

    public function test_license_page_shows_devices_and_resets_the_key(): void
    {
        $this->configureStore();
        $user = User::factory()->create(['role' => 'customer']);
        $other = User::factory()->create(['role' => 'customer']);
        License::create(['user_id' => $user->id, 'license_id' => 'LIC-AB12CD34EF'] + License::attributesFrom($this->licenseJson()));

        Http::fake([
            'license.test/api/store/v1/licenses/LIC-AB12CD34EF/reset-key' => Http::response(['ok' => true, 'key' => 'GX-NEWKEY-0000-9ZZZ', 'license' => $this->licenseJson(['key_hint' => '9ZZZ'])]),
            'license.test/*' => Http::response(['ok' => true, 'license' => $this->licenseJson()]),
        ]);

        $this->actingAs($other)->get('/account/licenses/LIC-AB12CD34EF')->assertNotFound();
        $this->actingAs($user)->get('/account/licenses/LIC-AB12CD34EF')->assertOk()->assertSee('DESKTOP-7QK');

        $this->actingAs($user)->post('/account/licenses/LIC-AB12CD34EF/reset-key', ['confirm' => '1'])->assertRedirect()->assertSessionHas('reveal');
        $license = License::where('license_id', 'LIC-AB12CD34EF')->first();
        $this->assertSame('GX-NEWKEY-0000-9ZZZ', $license->key());
        $this->assertSame('9ZZZ', $license->key_hint);
    }

    public function test_webhook_is_verified_and_applied_once(): void
    {
        $this->configureStore();
        $user = User::factory()->create(['role' => 'customer']);
        Http::fake(['license.test/*' => Http::response(['ok' => true, 'licenses' => [$this->licenseJson(['status' => 'suspended'])]])]);

        $body = json_encode(['id' => 'evt_1', 'type' => 'license.status', 'created_at' => time(),
            'data' => ['customer' => ['external_id' => 'u'.$user->id], 'license' => array_diff_key($this->licenseJson(['status' => 'suspended']), ['devices' => 1])]]);
        $ts = (string) time();
        $headers = ['X-GX-Timestamp' => $ts, 'X-GX-Event' => 'license.status', 'X-GX-Delivery' => 'evt_1', 'CONTENT_TYPE' => 'application/json'];

        $this->call('POST', '/api/license/webhook', [], [], [], $this->server($headers + ['X-GX-Signature' => 'bad']), $body)->assertStatus(401);
        $sig = hash_hmac('sha256', $ts.'.'.$body, 'hook-secret');
        $this->call('POST', '/api/license/webhook', [], [], [], $this->server($headers + ['X-GX-Signature' => $sig]), $body)->assertNoContent();
        $this->call('POST', '/api/license/webhook', [], [], [], $this->server($headers + ['X-GX-Signature' => $sig]), $body)->assertNoContent();

        $this->assertSame('suspended', License::where('license_id', 'LIC-AB12CD34EF')->value('status'));
        $this->assertSame(1, \DB::table('license_webhook_events')->count());
    }

    private function server(array $headers): array
    {
        $out = [];
        foreach ($headers as $k => $v) {
            $out[$k === 'CONTENT_TYPE' ? $k : 'HTTP_'.strtoupper(str_replace('-', '_', $k))] = $v;
        }

        return $out;
    }
}
