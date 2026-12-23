<?php

namespace Tests\Feature;

use App\Mail\TemplatedMail;
use App\Models\BusinessProfile;
use App\Models\License;
use App\Models\Plan;
use App\Models\Product;
use App\Models\SmsDevice;
use App\Models\SmsMessage;
use App\Models\SmsOptout;
use App\Models\ToolMessage;
use App\Models\User;
use App\Services\OnlineTools;
use App\Support\Menu;
use App\Support\ProductMenu;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Travel & Umrah: its product, the letterhead it prints and the messages it sends through this website. */
class TravelToolTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const TOOL = 'geckox-travel';

    private const SECRET = 'test-secret-of-travel-0123456789abcdef';

    protected function setUp(): void
    {
        parent::setUp();
        config(['tools.'.self::TOOL.'.secret' => self::SECRET]);
        Http::preventStrayRequests();
        Http::fake(['*/site/*' => Http::response(['ok' => true])]);
    }

    /** @param array<string, mixed> $data */
    private function signed(string $name, array $data, string $tool = self::TOOL, string $secret = self::SECRET): TestResponse
    {
        $path = "/api/tools/$tool/$name";
        $body = json_encode($data);
        $time = (string) time();

        return $this->call('POST', $path, server: [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_GX_TIMESTAMP' => $time,
            'HTTP_X_GX_SIGNATURE' => OnlineTools::signature($secret, 'tool-to-site', $path, $time, $body),
        ], content: $body);
    }

    private function customer(string $status = 'active', int $days = 30): User
    {
        $user = User::factory()->create(['role' => 'customer', 'company' => 'Test Travels', 'phone' => '01700000001']);
        License::create(['user_id' => $user->id, 'license_id' => 'LIC-T'.$user->id, 'product_code' => self::TOOL, 'product_name' => 'GeckoX Travel', 'type' => 'subscription', 'status' => $status,
            'plan_code' => 'pro', 'plan_name' => 'Pro', 'issued_at' => now(), 'activated_at' => now(), 'expires_at' => now()->addDays($days), 'synced_at' => now()]);
        $user->forceFill(['licenses_synced_at' => now()])->save();

        return $user;
    }

    public function test_product_is_hidden_until_it_is_switched_on_and_then_stands_under_products(): void
    {
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $this->assertSame([false, 'travel-umrah'], [$product->is_active, $product->slug]);
        $this->get('/travel-umrah')->assertNotFound();

        $product->forceFill(['is_active' => true])->saveQuietly();
        Menu::flush();
        $paid = $product->activePlans()->where('is_trial', false)->get();
        $this->assertSame([1, 6, 12], $paid->pluck('license_months')->unique()->sort()->values()->all());
        $this->assertSame(9, $paid->count());
        $this->assertSame('pro', $product->activePlans()->where('is_trial', true)->sole()->license_plan);
        $this->assertContains('/travel-umrah', array_column(ProductMenu::rows('products'), 'url'));
        $this->get('/travel-umrah?lang=bn')->assertOk()->assertSee('ট্রাভেল ও উমরাহ')->assertDontSee('GeckoX ট্রাভেল')->assertDontSee('মেসেজ')->assertSee('/tools/'.self::TOOL.'/start', false);
        $this->get('/travel-umrah?lang=en')->assertOk()->assertSee('10 users, 25 open batches');
    }

    public function test_migration_runs_twice_and_keeps_what_an_administrator_changed(): void
    {
        $migration = require database_path('migrations/2026_12_24_100100_travel_tool_product.php');
        $product = Product::where('license_product_code', self::TOOL)->sole();
        Plan::where('product_id', $product->id)->where('license_plan', 'pro')->update(['price_bdt' => 777]);
        $migration->up();
        $this->assertSame([10, 4], [Plan::where('product_id', $product->id)->count(), Plan::where('product_id', $product->id)->where('price_bdt', 777)->count()]);
    }

    public function test_letterhead_is_filled_in_once_and_read_by_the_tool(): void
    {
        Storage::fake('local');
        $user = $this->customer();
        $this->assertSame('Test Travels', $this->signed('branding', ['user' => $user->id])->assertOk()->json('branding.name'));

        $this->actingAs($user)->get('/account/business?lang=bn')->assertOk()->assertSee('ব্যবসার তথ্য')->assertSee('Test Travels');
        $this->post('/account/business', ['name' => 'নমুনা ট্রাভেলস', 'name_en' => 'Sample Travels', 'address' => 'ঢাকা', 'licence_no' => 'TEST-0001', 'email' => 'office@example.com',
            'logo' => UploadedFile::fake()->image('logo.png', 300, 120), 'signature' => UploadedFile::fake()->image('sign.jpg', 200, 80)])->assertSessionHasNoErrors();
        $brand = $this->signed('branding', ['user' => $user->id])->assertOk()->json('branding');
        $this->assertSame(['নমুনা ট্রাভেলস', 'Sample Travels', 'TEST-0001'], [$brand['name'], $brand['name_en'], $brand['licence_no']]);
        $this->assertStringStartsWith('data:image/png;base64,', $brand['logo']);
        $this->assertStringStartsWith('data:image/jpeg;base64,', $brand['signature']);
        $this->get('/account/business/logo')->assertOk()->assertHeader('content-type', 'image/png');
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/site/access-changed') && $request['user'] === $user->id);

        $this->post('/account/business', ['name' => 'নমুনা ট্রাভেলস', 'remove_logo' => 1])->assertSessionHasNoErrors();
        $this->assertNull($this->signed('branding', ['user' => $user->id])->json('branding.logo'));
        $this->assertCount(1, Storage::disk('local')->allFiles('business'));
        $this->post('/account/business', ['name' => 'x', 'logo' => UploadedFile::fake()->create('logo.png', 10, 'text/html')])->assertSessionHasErrors('logo');

        // Somebody else sees their own form and no picture of this one.
        $this->actingAs($this->customer())->get('/account/business')->assertOk()->assertDontSee('TEST-0001');
        $this->get('/account/business/signature')->assertNotFound();
        $this->assertSame(1, BusinessProfile::count());
    }

    /** @param array<string, mixed> $more */
    private function message(User $user, array $more = []): TestResponse
    {
        return $this->signed('messages', ['user' => $user->id, 'license' => 'LIC-T'.$user->id, 'messages' => [$more + ['id' => (string) Str::uuid(), 'channel' => 'sms', 'to' => '01700000009', 'body' => 'Hello']]]);
    }

    public function test_a_code_goes_first_soon_ends_and_reaches_somebody_who_said_stop(): void
    {
        // Travel itself may only send e-mail. The rule is the same for every tool that may send SMS.
        config(['tools.'.self::TOOL.'.messages' => true]);
        app(Settings::class)->setGroup('sms', ['enabled' => true]);
        SmsDevice::create(['name' => 'sms', 'channel' => 'sms', 'per_minute' => 10, 'per_day' => 100, 'is_active' => true, 'allow_marketing' => false]);
        SmsOptout::create(['phone' => '8801700000009', 'source' => 'reply']);
        $user = $this->customer();
        $this->message($user)->assertOk()->assertJsonPath('messages.0.reason', 'OPTED_OUT');
        $this->message($user, ['code' => true])->assertOk()->assertJsonPath('messages.0.state', 'queued');
        $code = SmsMessage::sole();
        $this->assertSame(1, $code->priority);
        $this->assertTrue($code->expires_at->lte(now()->addMinutes(10)));
        $this->message($user, ['code' => 'perhaps'])->assertStatus(422);
        // Anybody else's message is an ordinary one.
        $this->message($user, ['to' => '01700000008'])->assertOk()->assertJsonPath('messages.0.state', 'queued');
        $this->assertNotSame(1, SmsMessage::where('to', '8801700000008')->sole()->priority);
    }

    public function test_sms_and_whatsapp_never_leave_from_the_phones_of_this_website(): void
    {
        app(Settings::class)->setGroup('sms', ['enabled' => true, 'whatsapp_enabled' => true]);
        foreach (['sms', 'whatsapp'] as $channel) {
            SmsDevice::create(['name' => $channel, 'channel' => $channel, 'per_minute' => 10, 'per_day' => 100, 'is_active' => true, 'allow_marketing' => false]);
            $this->message($this->customer(), ['channel' => $channel, 'code' => true])->assertOk()->assertJsonPath('messages.0.reason', 'CHANNEL_OFF');
        }
        $this->assertSame(0, SmsMessage::count());
    }

    public function test_an_e_mail_carries_the_name_of_the_business(): void
    {
        Mail::fake();
        $user = $this->customer();
        $this->message($user, ['channel' => 'email', 'to' => 'traveller@example.com', 'body' => "Hello\n<b>line</b>", 'subject' => 'Receipt'])->assertOk()->assertJsonPath('messages.0.state', 'queued');
        $this->artisan('geckox:tool-mail')->assertSuccessful();
        Mail::assertSent(TemplatedMail::class, fn (TemplatedMail $mail) => $mail->hasTo('traveller@example.com') && $mail->from === [['name' => 'Test Travels', 'address' => config('mail.from.address')]]
            && $mail->replyTo[0]['address'] === $user->email && str_contains($mail->rendered['html'], '&lt;b&gt;line'));
        $this->assertSame('sent', ToolMessage::sole()->state);
    }

    public function test_the_letterhead_is_only_for_a_tool_that_prints_it(): void
    {
        config(['tools.geckox-estimate.secret' => self::SECRET]);
        $this->signed('branding', ['user' => $this->customer()->id], 'geckox-estimate')->assertUnauthorized();
        $this->signed('branding', ['user' => 999999])->assertStatus(422);
        $this->signed('branding', ['user' => 1], secret: 'wrong')->assertUnauthorized();
    }
}
