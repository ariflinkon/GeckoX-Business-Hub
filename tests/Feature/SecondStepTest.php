<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\OnlineTools;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/** Two-step sign-in for customers, and signing out other devices. Nothing changes for whoever has it off. */
class SecondStepTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /** The code that switched it on. Kept, because half a minute later the same sum gives another one. */
    private string $used;

    private function code(string $secret, int $steps = 0): string
    {
        $totp = new Google2FA;

        return $totp->oathTotp($secret, $totp->getTimestamp() + $steps);
    }

    private function customer(): User
    {
        return User::factory()->create(['role' => 'customer', 'password' => 'secret-pass-1']);
    }

    /** @return array{0: User, 1: string, 2: list<string>} */
    private function protected(): array
    {
        $user = $this->customer();
        $this->actingAs($user)->get('/account/security?setup=1')->assertOk()->assertSee('data:image/svg+xml', false);
        $secret = Session::get('second_step_secret');
        $this->post('/account/security/two-step', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->used = $this->code($secret, -1);
        $this->post('/account/security/two-step', ['code' => $this->used])->assertSessionHasNoErrors();
        $codes = Session::get('codes');
        $this->assertCount(10, $codes);
        $this->get('/account')->assertOk();                        // the device in hand goes on

        return [$user->refresh(), $secret, $codes];
    }

    private function out(): void
    {
        $this->post('/logout');
        $this->flushSession();
        $this->app['auth']->forgetGuards();
    }

    public function test_whoever_has_it_off_signs_in_as_before(): void
    {
        $this->post('/login', ['email' => $this->customer()->email, 'password' => 'secret-pass-1'])->assertRedirect('/account');
        $this->get('/account')->assertOk();
    }

    public function test_a_password_alone_opens_nothing(): void
    {
        [$user, $secret] = $this->protected();
        $this->assertStringNotContainsString($secret, (string) DB::table('users')->where('id', $user->id)->value('two_factor_secret'));
        $this->out();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass-1']);
        config(['tools.geckox-travel.secret' => str_repeat('s', 40)]);
        foreach (['/account', '/account/orders', '/checkout', '/', '/tools/geckox-travel/open?state='.str_repeat('a', 40)] as $page) {
            $this->get($page)->assertRedirect('/account/second-step');
        }
        $this->post('/account/profile', ['name' => 'x', 'phone' => '01700000000'])->assertRedirect('/account/second-step');
        $this->get('/account/second-step?lang=bn')->assertOk()->assertSee('আর একটি ধাপ');

        // The code used to switch it on does not work a second time.
        $this->post('/account/second-step', ['code' => $this->used])->assertSessionHasErrors('code');
        $this->post('/account/second-step', ['code' => strtr($this->code($secret), ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯'])])->assertRedirect();
        $this->get('/account')->assertOk();
    }

    public function test_a_link_from_an_e_mail_asks_too(): void
    {
        [$user] = $this->protected();
        $this->out();
        $this->get($user->magicLoginUrl('account.dashboard'))->assertRedirect('/account');
        $this->get('/account')->assertRedirect('/account/second-step');
    }

    public function test_a_code_for_a_lost_phone_works_once_and_guessing_is_stopped(): void
    {
        [$user, $secret, $codes] = $this->protected();
        foreach ([true, false] as $works) {
            $this->out();
            $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass-1']);
            $answer = $this->post('/account/second-step', ['code' => strtoupper($codes[0])]);
            $works ? $answer->assertSessionHasNoErrors() : $answer->assertSessionHasErrors('code');
        }
        foreach (range(1, 6) as $try) {
            $this->travel(15)->seconds();
            $this->post('/account/second-step', ['code' => '111111']);
        }
        $this->post('/account/second-step', ['code' => $this->code($secret)])->assertSessionHasErrors(['code' => __('portal.second.wait')]);
    }

    public function test_a_known_device_is_not_asked_until_others_are_signed_out(): void
    {
        [$user, $secret] = $this->protected();
        $this->out();
        $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass-1']);
        $cookie = $this->post('/account/second-step', ['code' => $this->code($secret), 'trust' => 1])->getCookie('gx_known_device');
        $this->out();
        $this->withCookie('gx_known_device', $cookie->getValue());
        $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass-1']);
        $this->get('/account')->assertOk();

        Http::fake(['*' => Http::response(['ok' => true])]);
        config(['tools.geckox-travel.secret' => str_repeat('s', 40), 'session.driver' => 'database']);
        DB::table('sessions')->insert(['id' => 'lost-phone', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $this->post('/account/security/devices')->assertRedirect('/account/security');
        $this->assertDatabaseMissing('sessions', ['id' => 'lost-phone']);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/travel/site/sign-out') && $request['user'] === $user->id);
        $this->get('/account')->assertOk();
        $this->out();
        $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass-1']);
        $this->get('/account')->assertRedirect('/account/second-step');
    }

    public function test_it_goes_off_only_with_a_code_and_staff_keep_their_own_sign_in(): void
    {
        [$user, $secret] = $this->protected();
        $this->post('/account/security/two-step/off', ['code' => '123123'])->assertSessionHasErrors('code');
        $this->assertNotNull($user->refresh()->two_factor_at);
        $this->post('/account/security/two-step/off', ['code' => $this->code($secret)])->assertSessionHasNoErrors();
        $this->assertNull($user->refresh()->two_factor_at);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/account/security?setup=1')->assertOk()->assertDontSee('data:image/svg+xml', false);
        $this->post('/account/security/two-step', ['code' => '123123'])->assertForbidden();
    }

    public function test_a_tool_hears_whether_it_is_on(): void
    {
        [$user] = $this->protected();
        $tools = app(OnlineTools::class);
        parse_str((string) parse_url($tools->returnUrl('geckox-travel', $user, str_repeat('a', 40), 'app'), PHP_URL_QUERY), $query);
        $this->assertTrue($tools->redeem('geckox-travel', $query['code'])['user']['two_factor']);
    }
}
