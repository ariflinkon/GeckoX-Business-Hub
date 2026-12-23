<?php

namespace Tests\Feature;

use App\Mail\ToolMail;
use App\Models\BusinessProfile;
use App\Models\License;
use App\Models\Plan;
use App\Models\Product;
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
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** GeckoX Travel: its product, the letterhead it prints and the messages it sends through this website. */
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
        $this->get('/travel-umrah?lang=bn')->assertOk()->assertSee('GeckoX ট্রাভেল')->assertSee('/tools/'.self::TOOL.'/start', false);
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

    public function test_messages_go_out_once_through_the_own_channels(): void
    {
        app(Settings::class)->setGroup('sms', ['whatsapp_enabled' => true, 'enabled' => true]);
        $user = $this->customer();
        $message = ['user' => $user->id, 'id' => 'm-1', 'channel' => 'whatsapp', 'to' => '01700000009', 'text' => 'আপনার রসিদ তৈরি।'];
        $this->signed('messages', $message)->assertOk()->assertJson(['ok' => true, 'status' => 'handed', 'error' => null]);
        $this->signed('messages', $message)->assertOk()->assertJson(['status' => 'handed']);
        $sms = SmsMessage::where('to', '8801700000009')->sole();
        $this->assertSame(['whatsapp', 'transactional', $user->id], [$sms->channel, $sms->purpose, $sms->user_id]);

        $sms->update(['status' => 'delivered']);
        $this->signed('messages/status', ['user' => $user->id, 'ids' => ['m-1', 'unknown']])->assertOk()->assertExactJson(['ok' => true, 'messages' => ['m-1' => ['status' => 'sent', 'error' => null]]]);
        // Another customer cannot ask about it.
        $this->assertSame([], $this->signed('messages/status', ['user' => $this->customer()->id, 'ids' => ['m-1']])->json('messages'));
    }

    public function test_messages_respect_a_stop_the_switches_and_the_package(): void
    {
        $user = $this->customer();
        $send = fn (array $more, ?User $by = null) => $this->signed('messages', $more + ['user' => ($by ?? $user)->id, 'id' => uniqid('m'), 'channel' => 'sms', 'to' => '01700000009', 'text' => 'Hello']);
        $send([])->assertOk()->assertJson(['status' => 'failed', 'error' => 'channel_off']);
        app(Settings::class)->setGroup('sms', ['enabled' => true]);
        $send(['to' => '12'])->assertOk()->assertJson(['status' => 'failed', 'error' => 'bad_number']);
        SmsOptout::create(['phone' => '8801700000009', 'source' => 'reply']);
        $send([])->assertOk()->assertJson(['status' => 'failed', 'error' => 'opted_out']);
        $send(['code' => true])->assertOk()->assertJson(['status' => 'handed']);
        $this->assertTrue(SmsMessage::sole()->expires_at->lte(now()->addMinutes(10)));

        $send(['channel' => 'fax'])->assertStatus(422);
        $send([], $this->customer('active', -30))->assertStatus(422)->assertJson(['error' => 'no_plan']);
        $this->signed('messages', ['user' => 999999, 'id' => 'x', 'channel' => 'sms', 'to' => '01700000009', 'text' => 'x'])->assertStatus(422);
        $this->signed('messages', ['user' => $user->id], secret: 'wrong')->assertUnauthorized();
        // A tool without this switch gets nothing, even with a right signature.
        config(['tools.geckox-estimate.secret' => self::SECRET]);
        $this->signed('messages', ['user' => $user->id], 'geckox-estimate')->assertUnauthorized();
        $this->signed('branding', ['user' => $user->id], 'geckox-estimate')->assertUnauthorized();
    }

    public function test_an_e_mail_carries_the_name_of_the_business(): void
    {
        Mail::fake();
        $user = $this->customer();
        $this->signed('messages', ['user' => $user->id, 'id' => 'e-1', 'channel' => 'email', 'to' => 'traveller@example.com', 'text' => "Hello\n<b>line</b>", 'subject' => 'Receipt'])->assertOk()->assertJson(['status' => 'sent']);
        Mail::assertSent(ToolMail::class, fn (ToolMail $mail) => $mail->hasTo('traveller@example.com') && $mail->hasReplyTo($user->email) && $mail->hasSubject('Receipt') && str_contains($mail->render(), '&lt;b&gt;line'));
        $this->assertSame('sent', ToolMessage::sole()->state()['status']);
        $this->signed('messages', ['user' => $user->id, 'id' => 'e-2', 'channel' => 'email', 'to' => 'nobody', 'text' => 'x'])->assertStatus(422);
    }
}
