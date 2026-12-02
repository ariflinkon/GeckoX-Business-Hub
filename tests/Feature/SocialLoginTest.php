<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings\AuthSettings;
use App\Models\Setting;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as SocialiteUser;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class SocialLoginTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function enableGoogle(): void
    {
        $s = app(Settings::class);
        $s->setGroup('auth', ['google_enabled' => true, 'google_client_id' => 'cid', 'google_secret_enc' => Crypt::encryptString('csecret')] + $s->group('auth'));
    }

    protected ?SocialiteUser $profile = null;

    protected function fakeProfile(string $id, ?string $email, string $name = 'Karim Ahmed'): void
    {
        $this->profile = (new SocialiteUser)->map(['id' => $id, 'name' => $name, 'email' => $email, 'avatar' => 'https://example.test/a.png']);
        $driver = Mockery::mock(GoogleProvider::class);
        $driver->shouldReceive('user')->andReturnUsing(fn () => $this->profile);
        Socialite::swap(Mockery::mock()->shouldReceive('driver')->with('google')->andReturn($driver)->getMock());
    }

    public function test_buttons_show_only_when_switched_on(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('Continue with Google');
        $this->get('/auth/google')->assertNotFound();

        $this->enableGoogle();
        $this->get('/login?lang=en')->assertOk()->assertSee('Continue with Google')->assertDontSee('Continue with Facebook');
        $this->get('/auth/google')->assertRedirect();
    }

    public function test_google_creates_a_customer_and_signs_in(): void
    {
        $this->enableGoogle();
        $this->fakeProfile('g-123', 'Karim@Example.test');

        $this->get('/auth/google/callback?code=x&state=y')->assertRedirect(route('account.dashboard'));
        $user = User::where('email', 'karim@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('g-123', $user->google_id);
        $this->assertSame('customer', $user->role);
        $this->assertNull($user->phone_verified_at);          // no phone verification, ever
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_existing_account_is_linked_but_staff_must_use_password(): void
    {
        $this->enableGoogle();
        $customer = User::factory()->create(['email' => 'old@example.test', 'role' => 'customer']);
        $this->fakeProfile('g-1', 'old@example.test');
        $this->get('/auth/google/callback?code=x')->assertRedirect();
        $this->assertSame('g-1', $customer->refresh()->google_id);
        $this->assertAuthenticatedAs($customer);

        auth()->logout();
        User::factory()->create(['email' => 'staff@example.test', 'role' => 'admin']);
        $this->fakeProfile('g-2', 'staff@example.test');
        $this->get('/auth/google/callback?code=x')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_admin_can_save_keys_encrypted(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/panel/auth-settings')->assertOk();
        Livewire::test(AuthSettings::class)
            ->assertSet('data.google_callback', route('social.callback', 'google'))
            ->set('data.facebook_enabled', true)->set('data.facebook_client_id', 'fb-app')->set('data.facebook_secret', 'fb-secret')
            ->call('save')->assertHasNoErrors();
        $raw = json_decode(Setting::where('key', 'auth')->value('value'), true);
        $this->assertSame('fb-secret', Crypt::decryptString($raw['facebook_secret_enc']));
        $this->assertArrayNotHasKey('facebook_secret', $raw);
    }
}
