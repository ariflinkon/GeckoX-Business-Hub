<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LicensePanelSignInTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gx_store' => ['url' => 'https://license.test', 'key_id' => 'gxk_test', 'secret' => 'store-secret', 'webhook_secret' => 'hook-secret']]);
        $s = app(Settings::class);
        $s->setGroup('license', ['enabled' => true, 'driver' => 'store'] + $s->group('license'));
    }

    /** The link the License Panel builds. */
    protected function link(string $email, string $to = '/panel/orders', ?int $ts = null, ?string $nonce = null, string $prefix = 'site-sso', string $secret = 'store-secret'): string
    {
        $ts = (string) ($ts ?? time());
        $nonce ??= bin2hex(random_bytes(12));
        $s = hash_hmac('sha256', $prefix."\n".$email."\n".$to."\n".$ts."\n".$nonce, $secret);

        return '/license-sso?'.http_build_query(['k' => 'gxk_test', 'e' => $email, 'to' => $to, 't' => $ts, 'n' => $nonce, 's' => $s]);
    }

    public function test_staff_member_is_signed_in_once_and_sent_to_the_admin_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'email' => 'Owner@GeckoX.net']);
        $url = $this->link('owner@geckox.net');

        $this->get($url)->assertRedirect('/panel/orders');
        $this->assertAuthenticatedAs($admin);

        auth()->logout();
        $this->get($url)->assertRedirect(route('login'));   // a link works only once
        $this->assertGuest();

        $this->get($this->link('owner@geckox.net', 'https://evil.test/x'))->assertRedirect('/panel');   // only pages inside the admin
    }

    public function test_bad_links_and_customers_are_refused(): void
    {
        User::factory()->create(['role' => 'admin', 'email' => 'owner@geckox.net']);
        User::factory()->create(['role' => 'customer', 'email' => 'buyer@example.com']);

        $this->get($this->link('buyer@example.com'))->assertRedirect(route('login'));
        $this->get($this->link('nobody@example.com'))->assertRedirect(route('login'));
        $this->get($this->link('owner@geckox.net', ts: time() - 120))->assertRedirect(route('login'));
        $this->get($this->link('owner@geckox.net', secret: 'wrong'))->assertRedirect(route('login'));
        $this->get($this->link('owner@geckox.net', prefix: 'sso'))->assertRedirect(route('login'));   // a panel-bound link can't be turned around
        $this->assertGuest();

        $s = app(Settings::class);
        $s->setGroup('license', ['sso_in_enabled' => false] + $s->group('license'));
        $this->get($this->link('owner@geckox.net'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
