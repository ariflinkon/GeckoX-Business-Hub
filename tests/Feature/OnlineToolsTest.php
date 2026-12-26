<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use App\Services\OnlineTools;
use App\Services\OrderFulfillment;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class OnlineToolsTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const TOOL = 'geckox-tender';

    protected function setUp(): void
    {
        parent::setUp();
        config(['tools.'.self::TOOL => ['url' => 'https://geckox.test/tender', 'admin_page' => 'admin', 'secret' => 'tool-secret'],
            'services.gx_store' => ['url' => 'https://license.test', 'key_id' => 'k', 'secret' => 's', 'webhook_secret' => 'w']]);
        $s = app(Settings::class);
        $s->setGroup('license', ['enabled' => true, 'driver' => 'store'] + $s->group('license'));
        Http::preventStrayRequests();
    }

    /** @param array<string, mixed> $body */
    private function call_tool_api(string $path, array $body, string $secret = 'tool-secret', ?int $at = null, string $direction = 'tool-to-site'): TestResponse
    {
        $raw = json_encode($body);
        $at = (string) ($at ?? time());

        return $this->call('POST', $path, [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_GX_TIMESTAMP' => $at,
            'HTTP_X_GX_SIGNATURE' => OnlineTools::signature($secret, $direction, $path, $at, $raw)], $raw);
    }

    private function customer(array $extra = []): User
    {
        return User::factory()->create(['role' => 'customer', 'licenses_synced_at' => now()] + $extra);
    }

    private function licence(User $user, string $id, string $type, string $plan, $ends, string $status = 'active'): License
    {
        return License::create(['license_id' => $id, 'user_id' => $user->id, 'product_code' => self::TOOL, 'product_name' => 'Tender Match Engine', 'category' => 'cloud',
            'type' => $type, 'status' => $status, 'plan_code' => $plan, 'issued_at' => now()->subDays(3), 'activated_at' => now()->subDays(3), 'expires_at' => $ends, 'max_devices' => 1]);
    }

    public function test_product_page_shows_packages_trial_and_products_menu(): void
    {
        Http::fake(['geckox.test/tender/site/tenders' => Http::response(['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1, 'updated_at' => null, 'districts' => []])]);
        $product = Product::where('license_product_code', self::TOOL)->firstOrFail();
        $this->assertSame(9, $product->activePlans()->where('is_trial', false)->count());
        $trial = $product->activePlans()->where('is_trial', true)->sole();

        $this->get('/tenders?lang=bn')->assertOk()->assertSee('টেন্ডার ম্যাচ ও ট্র্যাকিং সিস্টেম')->assertSee('৭ দিন ফ্রি চালান')
            ->assertSee(route('checkout.show', $trial), false)->assertSee('৳৪,৭৯০')->assertSee('উদাহরণ')->assertSee('/tools/'.self::TOOL.'/start', false)
            ->assertSee('চূড়ান্ত যোগ্যতা নির্ধারণ করে ক্রয়কারী প্রতিষ্ঠান')->assertDontSee('data-period="one_time"', false);
        $this->get('/products?lang=en')->assertOk()->assertViewHas('products', fn ($products) => $products->contains('slug', 'tenders'));
        $this->get('/tools?lang=en')->assertOk()->assertViewHas('products', fn ($products) => $products->isEmpty());
        $this->get('/?lang=en')->assertSee(url('/tenders'), false);
    }

    public function test_preview_lists_open_facts_only_and_survives_a_silent_tool(): void
    {
        $row = ['id' => 7, 'external_id' => '1391637', 'title' => 'Road <b>repair</b>', 'nature' => 'Works', 'method' => 'LTM', 'district_bn' => 'ঢাকা', 'district_en' => 'Dhaka',
            'published_at' => now()->toIso8601String(), 'closes_at' => now()->addDays(5)->toIso8601String()];
        Http::fake([
            'geckox.test/tender/site/tenders/7' => Http::response(['tender' => $row]), 'geckox.test/tender/site/tenders/8' => Http::response([], 404),
            'geckox.test/tender/site/tenders' => Http::sequence()->push(['rows' => [$row], 'total' => 1, 'page' => 1, 'pages' => 1, 'updated_at' => now()->toIso8601String(), 'districts' => [['code' => 'dhaka', 'name_en' => 'Dhaka', 'name_bn' => 'ঢাকা']]])->pushStatus(500),
        ]);
        $this->get('/tenders/all?lang=en&district=dhaka')->assertOk()->assertSee('Road &lt;b&gt;repair', false)->assertSee('4 days left')->assertHeader('X-No-Page-Cache');
        Http::assertSent(fn ($r) => $r->hasHeader('X-GX-Signature') && $r['district'] === 'dhaka');
        $this->travel(10)->minutes();
        $this->get('/tenders/all?lang=en&district=dhaka')->assertOk()->assertSee('1391637');   // the last good answer

        $this->get('/tenders/notice/7?lang=en')->assertOk()->assertSee('Sign in for the full details')->assertSee('/tender/login?to=/tenders/7', false);
        $this->get('/tenders/notice/8')->assertNotFound();
        $this->get('/tenders/all?nature=Bad')->assertStatus(302);
    }

    public function test_sign_in_gives_the_tool_a_code_that_works_once(): void
    {
        $state = str_repeat('a', 40);
        $this->get('/tools/'.self::TOOL.'/open?state='.$state)->assertRedirect(route('login'));

        $user = $this->customer(['email_verified_at' => null]);
        $this->licence($user, 'LIC-TRIAL1', 'trial', 'pro', now()->addDays(4));
        $target = $this->actingAs($user)->get('/tools/'.self::TOOL.'/open?state='.$state)->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith('https://geckox.test/tender/sso?code=', $target);
        $this->assertStringNotContainsString(urlencode($user->email), $target);
        parse_str((string) parse_url($target, PHP_URL_QUERY), $query);
        $this->assertSame($state, $query['state']);

        $path = '/api/tools/'.self::TOOL.'/session';
        $this->call_tool_api($path, ['code' => $query['code']], 'wrong')->assertUnauthorized();
        $this->call_tool_api($path, ['code' => $query['code']], at: time() - 120)->assertUnauthorized();
        $this->call_tool_api($path, ['code' => $query['code']], direction: 'site-to-tool')->assertUnauthorized();
        $this->call_tool_api($path, ['code' => $query['code']])->assertOk()->assertJsonPath('user.id', $user->id)->assertJsonPath('user.email_verified', false)
            ->assertJsonPath('area', 'app')->assertJsonPath('access.plan', 'pro')->assertJsonPath('access.trial', true)->assertJsonPath('access.active', true);
        $this->call_tool_api($path, ['code' => $query['code']])->assertStatus(422);
    }

    /** @return array<string, mixed> */
    private function setupAnswer(array $extra = []): array
    {
        return $extra + ['ready' => false, 'member' => false, 'fields' => [
            ['name' => 'project', 'type' => 'text', 'label' => 'First project', 'max' => 200],
            ['name' => 'districts', 'type' => 'choices', 'label' => 'Which districts?', 'options' => [['value' => 'dhaka', 'label' => 'Dhaka'], ['value' => 'bogura', 'label' => '<b>Bogura</b>', 'find' => 'Bogra']]],
        ]];
    }

    public function test_every_tool_opens_through_the_same_setup_page(): void
    {
        // The array session of the tests loses error messages when they are kept as JSON. Real sessions keep them (tools/stack-test.sh of Site Log).
        config(['session.serialization' => 'php']);
        $start = '/tools/'.self::TOOL.'/start';
        $this->get($start)->assertRedirect(route('login'));
        $user = $this->customer(['company' => null]);
        $this->licence($user, 'LIC-T1', 'trial', 'pro', now()->addDays(4));
        Http::fake(['geckox.test/tender/site/setup' => Http::response($this->setupAnswer()), 'geckox.test/tender/site/setup/save' => Http::sequence()->push(['errors' => ['answers.districts' => ['Choose a district.']]], 422)->pushStatus(500)->push(['ok' => true])]);
        $this->actingAs($user)->get("$start?lang=en")->assertOk()->assertSee('Set up Tender Match & Tracking System')->assertSee('First project')->assertSee('&lt;b&gt;Bogura', false)->assertSee('name="answers[districts][]"', false)->assertDontSee('my team');
        Http::assertSent(fn ($r) => $r['user']['id'] === $user->id && $r['access']['plan'] === 'pro' && $r['locale'] === 'en'
            && $r->header('X-GX-Signature')[0] === OnlineTools::signature('tool-secret', 'site-to-tool', '/site/setup', $r->header('X-GX-Timestamp')[0], $r->body()));

        $this->post($start, ['answers' => ['project' => 'Tower']])->assertSessionHasErrors('answers.company');
        $answers = ['company' => 'Nirman Traders', 'project' => 'Tower', 'districts' => ['bogura']];
        $this->post($start, ['answers' => $answers])->assertRedirect($start)->assertSessionHasErrors('answers.districts');
        $this->get($start)->assertSee('Choose a district.')->assertSee('value="Nirman Traders"', false);
        $this->post($start, ['answers' => $answers])->assertRedirect($start)->assertSessionHasErrors('tool');
        $this->assertNull($user->fresh()->company);
        $this->post($start, ['answers' => $answers])->assertRedirect("https://geckox.test/tender/login?as={$user->id}");
        $this->assertSame('Nirman Traders', $user->fresh()->company);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/setup/save') && $r['answers'] === $answers);
    }

    public function test_a_tool_may_let_a_question_stay_empty(): void
    {
        $user = $this->customer();
        $this->licence($user, 'LIC-P1', 'subscription', 'pro', now()->addMonth());
        $fields = [['name' => 'phone', 'type' => 'text', 'label' => 'Phone'], ['name' => 'refer', 'type' => 'text', 'label' => 'Referral code', 'optional' => true]];
        Http::fake(['geckox.test/tender/site/setup' => Http::response($this->setupAnswer(['fields' => $fields, 'missing' => 'Please fill this in.']))]);
        $page = $this->actingAs($user)->get('/tools/'.self::TOOL.'/start?lang=en')->assertOk()->assertSee('data-missing="Please fill this in."', false)->getContent();
        $this->assertMatchesRegularExpression('/<input id="q-phone"[^>]* required /', $page);
        $this->assertDoesNotMatchRegularExpression('/<input id="q-refer"[^>]* required /', $page);
    }

    public function test_opening_goes_straight_in_when_there_is_nothing_to_set_up(): void
    {
        $user = $this->customer();
        Http::fake(['geckox.test/tender/site/setup' => Http::sequence()->push(['ready' => true])->pushStatus(404)->push($this->setupAnswer())->pushStatus(500)->push($this->setupAnswer(['member' => true]))]);
        $open = fn () => $this->actingAs($user)->get('/tools/'.self::TOOL.'/start?lang=en');
        $open()->assertRedirect("https://geckox.test/tender/login?as={$user->id}");
        $open()->assertRedirect("https://geckox.test/tender/login?as={$user->id}");   // a tool from before the shared setup
        $open()->assertOk()->assertSee('Choose a package first')->assertDontSee('First project');
        $open()->assertStatus(503)->assertSee('The app is not answering');
        $this->licence($user, 'LIC-P1', 'subscription', 'pro', now()->addMonth());
        $open()->assertOk()->assertSee('First project')->assertSee('my team');
        config(['tools.'.self::TOOL.'.secret' => null]);
        $open()->assertNotFound();
    }

    public function test_only_an_administrator_opens_the_tool_admin(): void
    {
        $url = '/tools/'.self::TOOL.'/open?area=admin&state='.str_repeat('b', 40);
        $this->actingAs($this->customer())->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'editor']))->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'licenses_synced_at' => now()]))->get($url)->assertRedirectContains('/tender/sso?code=');
        $project = Product::where('license_product_code', self::TOOL)->value('id');
        $this->get("/panel/software/$project/settings")->assertOk()->assertSee('https://geckox.test/tender/admin', false);
    }

    public function test_signing_out_of_the_tool_signs_out_here(): void
    {
        $user = $this->customer();
        $time = (string) time();
        $url = fn (int $id): string => '/tools/'.self::TOOL.'/close?'.http_build_query(['time' => $time, 'signature' => OnlineTools::signature('tool-secret', 'tool-to-site', "close/$id", $time, '')]);
        $this->actingAs($user)->get('/tools/'.self::TOOL.'/close')->assertRedirect(url('/tenders'));
        $this->get($url($user->id + 1));
        $this->assertAuthenticated();
        $this->get($url($user->id))->assertRedirect(url('/tenders'));
        $this->assertGuest();
    }

    public function test_access_prefers_a_running_paid_licence_and_the_bigger_plan(): void
    {
        $user = $this->customer();
        $path = '/api/tools/'.self::TOOL.'/access';
        $this->call_tool_api($path, ['user' => $user->id])->assertOk()->assertJsonPath('access', null)->assertJsonPath('admin', false);
        $this->licence($user, 'LIC-OLD', 'subscription', 'business', now()->subDays(9));
        $this->call_tool_api($path, ['user' => $user->id])->assertJsonPath('access.license', 'LIC-OLD')->assertJsonPath('access.active', false);
        $this->licence($user, 'LIC-TRIAL2', 'trial', 'pro', now()->addDays(5));
        $this->call_tool_api($path, ['user' => $user->id])->assertJsonPath('access.license', 'LIC-TRIAL2');
        $this->licence($user, 'LIC-START', 'subscription', 'starter', now()->addYear());
        $this->call_tool_api($path, ['user' => $user->id])->assertJsonPath('access.license', 'LIC-START')->assertJsonPath('access.trial', false);
        $pro = $this->licence($user, 'LIC-PRO', 'subscription', 'pro', now()->addMonth());
        $this->call_tool_api($path, ['user' => $user->id])->assertJsonPath('access.license', 'LIC-PRO');
        $pro->update(['status' => 'suspended']);   // refunded
        $this->call_tool_api($path, ['user' => $user->id])->assertJsonPath('access.license', 'LIC-START');
        $this->call_tool_api($path, ['user' => 999999])->assertJsonPath('exists', false);
    }

    public function test_trial_order_starts_now_and_the_customer_opens_the_tool_without_a_key(): void
    {
        $user = $this->customer();
        $plan = Plan::where('is_trial', true)->whereHas('product', fn ($q) => $q->where('license_product_code', self::TOOL))->sole();
        $order = Order::create(['number' => 'GX-TT1', 'user_id' => $user->id, 'product_id' => $plan->product_id, 'plan_id' => $plan->id, 'item_name' => 'Tender trial', 'customer_name' => $user->name,
            'email' => $user->email, 'phone' => '01700000000', 'currency' => 'BDT', 'subtotal' => 0, 'amount' => 0, 'payment_method' => 'free']);
        Http::fake(['license.test/api/store/v1/orders' => Http::response(['ok' => true, 'items' => [['line_id' => '1', 'status' => 'issued', 'action' => 'trial:pro', 'key' => 'GXT-GXTM-AAAA-72ER',
            'license' => ['license_id' => 'LIC-NEW1', 'product' => self::TOOL, 'product_name' => 'Tender Match Engine', 'category' => 'cloud', 'type' => 'trial', 'status' => 'active',
                'plan' => ['code' => 'pro', 'name' => 'Pro'], 'activated_at' => time(), 'expires_at' => time() + 7 * 86400, 'max_devices' => 1]]]])]);

        app(OrderFulfillment::class)->markPaid($order);

        Http::assertSent(fn ($r) => $r['items'][0]['product'] === self::TOOL && $r['items'][0]['plan'] === 'pro' && $r['items'][0]['trial'] === true && $r['items'][0]['start_now'] === true && $r['items'][0]['hosting'] === 'cloud');
        $this->assertSame('completed', $order->refresh()->status, (string) $order->license_error);
        $this->actingAs($user)->get(route('orders.show', 'GX-TT1'))->assertOk()->assertSee('/tools/'.self::TOOL.'/start', false)->assertDontSee('GXT-GXTM-AAAA-72ER');
        $this->get('/account')->assertOk()->assertSee('/tools/'.self::TOOL.'/start', false);
        $this->get('/account/licenses/LIC-NEW1')->assertOk()->assertDontSee('GXT-GXTM-AAAA-72ER')->assertSee('id="upgrade"', false);
        $this->get('/tools/'.self::TOOL.'/plans')->assertRedirect(route('portal.subscription', 'LIC-NEW1').'#upgrade');
    }

    public function test_registering_on_the_way_to_a_tool_returns_to_it(): void
    {
        $url = '/tools/'.self::TOOL.'/open?state='.str_repeat('c', 40);
        $this->get($url)->assertRedirect(route('login'));
        $this->post('/register', ['name' => 'New Person', 'email' => 'new@example.com', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1'])->assertRedirect(url($url));
    }
}
