<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderFulfillment;
use App\Services\ToolPrices;
use App\Support\Menu;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Factory production and wages: its product, the price table it keeps itself, and a change of package in the middle of a term. */
class KarkhanaToolTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const TOOL = 'geckox-karkhana';

    /** @var array<int, array<string, mixed>> */
    private array $rows;

    /** @var array<string, mixed>|int an answer of site/quote, or a status */
    private array|int $quote = 503;

    protected function setUp(): void
    {
        parent::setUp();
        config(['tools.'.self::TOOL.'.secret' => 'test-secret-of-karkhana-0123456789']);
        $settings = app(Settings::class);
        $settings->setGroup('payment', ['manual_enabled' => true, 'manual_methods' => [['name' => 'bKash', 'number' => '01700000000']]] + $settings->group('payment'));
        $this->rows = [$this->row('mobile', 1, 50000), $this->row('cloud', 1, 50000), $this->row('both', 1, 80000), $this->row('both', 12, 800000)];
        Http::preventStrayRequests();
        Http::fake(['*/site/plans' => fn () => Http::response(['rows' => $this->rows]),
            '*/site/quote' => fn () => is_int($this->quote) ? Http::response([], $this->quote) : Http::response($this->quote), '*/site/*' => Http::response(['ok' => true])]);
    }

    private function row(string $package, int $months, int $price): array
    {
        return ['package' => $package, 'workersUpTo' => 25, 'termMonths' => $months, 'price' => $price];
    }

    private function product(): Product
    {
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $product->forceFill(['is_active' => true])->saveQuietly();
        Menu::flush();
        app(ToolPrices::class)->sync(self::TOOL);

        return $product;
    }

    private function plan(string $code, int $months = 1): Plan
    {
        return Plan::where(['license_plan' => $code, 'license_months' => $months, 'is_trial' => false])->sole();
    }

    private function customer(string $plan): User
    {
        $user = User::factory()->create(['role' => 'customer', 'phone' => '01700000001']);
        License::create(['user_id' => $user->id, 'license_id' => 'LIC-KARK'.$user->id, 'product_code' => self::TOOL, 'product_name' => 'Production', 'type' => 'subscription', 'status' => 'active',
            'plan_code' => $plan, 'plan_name' => $plan, 'issued_at' => now()->subDays(15), 'activated_at' => now()->subDays(15), 'expires_at' => now()->addDays(15), 'synced_at' => now()]);
        $user->forceFill(['licenses_synced_at' => now()])->save();

        return $user;
    }

    private function buy(User $user, Plan $plan)
    {
        return $this->actingAs($user)->post("/checkout/{$plan->id}", ['customer_name' => 'Owner', 'phone' => '01700000001', 'payment_method' => 'manual', 'manual_method' => 'bKash',
            'manual_sender' => '01700000001', 'manual_trx' => 'TESTTRX1', 'agree' => 1]);
    }

    public function test_product_is_hidden_without_a_price_and_the_table_of_the_tool_fills_it(): void
    {
        $this->get('/factory-production-wages')->assertNotFound();
        $this->assertSame(0, Plan::where('is_trial', false)->whereHas('product', fn ($q) => $q->where('license_product_code', self::TOOL))->count());
        $this->product();
        $this->assertSame([500.0, 800.0, 8000.0], [(float) $this->plan('mobile-25')->price_bdt, (float) $this->plan('both-25')->price_bdt, (float) $this->plan('both-25', 12)->price_bdt]);
        $this->get('/factory-production-wages?lang=bn')->assertOk()->assertSee('উৎপাদন ও মজুরি')->assertSee('২৫ জন শ্রমিক পর্যন্ত');
    }

    public function test_before_the_first_prices_the_page_only_takes_enquiries_and_then_the_sale_and_the_trial_open(): void
    {
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $product->forceFill(['is_active' => true])->saveQuietly();
        Menu::flush();
        $trial = Plan::where(['product_id' => $product->id, 'is_trial' => true])->sole();
        $this->get('/factory-production-wages?lang=bn')->assertOk()->assertSee('চালু হলে আমাকে জানান')->assertSee('/get-a-quote?service=')
            ->assertSee('/images/tools/geckox-karkhana/wages.jpg')->assertDontSee('/checkout/')->assertDontSee('karkhana.geckox.net')->assertDontSee('#trial', false)
            // The packages with their sizes and the sample factory.
            ->assertSee('https://geckox.net/factory-demo/')->assertSee('এখনই ফ্রি চালিয়ে দেখুন')->assertSeeInOrder(['মোবাইল + ক্লাউড', '১৫ · ২৫ · ৫০ · ১০০ · ১৫০', 'এই প্যাকেজের দাম জানুন']);
        app()->setLocale('bn');
        $this->get(str_replace(url('/'), '', $product->fresh()->enquiryUrl()).'&lang=bn')->assertOk()->assertSee('কারখানার উৎপাদন ও মজুরি সিস্টেম কবে চালু হবে ও দাম কত');
        $this->get("/checkout/{$trial->id}")->assertNotFound();
        $this->get('/products')->assertOk()->assertSee('/factory-production-wages');

        // What the hourly catalogue sync makes from the License Panel: hidden and without a price.
        Plan::create(['product_id' => $product->id, 'name' => ['en' => 'both-25', 'bn' => 'both-25'], 'price_bdt' => 0, 'billing_period' => 'monthly', 'license_plan' => 'both-25', 'license_months' => 1, 'is_active' => false]);
        app(ToolPrices::class)->sync(self::TOOL);
        $this->assertTrue($trial->fresh()->is_active);
        $this->get('/factory-production-wages?lang=bn')->assertOk()->assertDontSee('চালু হলে আমাকে জানান')->assertSee("/checkout/{$trial->id}");

        $trial->fresh()->update(['is_active' => false]);
        app(ToolPrices::class)->sync(self::TOOL);
        $this->assertFalse($trial->fresh()->is_active, 'An administrator switched the trial off.');
    }

    public function test_the_page_leads_to_the_trial_and_shows_the_packages_of_one_size_at_a_time(): void
    {
        $this->rows = [];
        foreach ([15 => 399, 25 => 599, 50 => 999] as $workers => $price) {
            foreach (['mobile' => $price, 'cloud' => $price, 'both' => $price * 1.5] as $package => $amount) {
                foreach ([1, 12] as $months) {
                    $this->rows[] = ['workersUpTo' => $workers, 'price' => (int) round($amount * $months) * 100] + $this->row($package, $months, 0);
                }
            }
        }
        $product = $this->product();
        $this->assertSame(['problem_solution', 'cta'], [$product->landing[0]['type'], collect($product->landing)->last()['type']]);
        $trial = $product->activePlans()->where('is_trial', true)->sole();
        foreach (['bn', 'en'] as $locale) {
            $html = $this->get("/factory-production-wages?lang=$locale")->assertOk()->assertDontSee('#trial', false)->getContent();
            $this->assertSame(4, substr_count($html, 'href="'.route('checkout.show', $trial).'"'), $locale);
            preg_match_all('/data-plan-size="(\d+)"\s+(hidden)?/', $html, $cards, PREG_SET_ORDER);
            $this->assertCount(18, $cards);
            $shown = array_filter($cards, fn (array $c) => ! isset($c[2]));
            $this->assertSame(['25'], array_values(array_unique(array_column($shown, 1))));
            $this->assertCount(6, $shown, 'Three packages for a month and three for a year.');
            $this->assertSame(1, preg_match_all('/data-size="25" aria-pressed="true"/', $html));
            $this->assertStringContainsString('data-default="monthly"', $html);
        }
        $this->get('/factory-production-wages?lang=bn')->assertSee('মাসে ৳৩৯৯ থেকে');
    }

    public function test_a_new_price_is_taken_a_missing_row_is_hidden_and_a_bad_answer_changes_nothing(): void
    {
        $this->product();
        $this->plan('mobile-25')->update(['name' => ['en' => 'My name', 'bn' => 'আমার নাম']]);
        $this->rows = [$this->row('mobile', 1, 60000), $this->row('cloud', 1, 60000), $this->row('both', 1, 90000)];
        $this->assertSame(['new' => 0, 'changed' => 3, 'hidden' => 1], app(ToolPrices::class)->sync(self::TOOL));
        $this->assertSame([600.0, 'আমার নাম', false], [(float) $this->plan('mobile-25')->price_bdt, $this->plan('mobile-25')->tr('name', 'bn'), $this->plan('both-25', 12)->is_active]);
        foreach ([[], [$this->row('both', 1, 0)], [['package' => 'x']]] as $bad) {
            $this->rows = $bad;
            $this->assertNull(app(ToolPrices::class)->sync(self::TOOL));
        }
        $this->assertSame(900.0, (float) $this->plan('both-25')->price_bdt);
    }

    public function test_a_bigger_package_costs_the_difference_and_keeps_the_end_date(): void
    {
        $this->product();
        $this->quote = ['kind' => 'upgrade', 'pay' => 15000, 'daysLeft' => 15];
        $user = $this->customer('mobile-25');
        $this->actingAs($user)->get('/tools/'.self::TOOL.'/plans?plan=both-25&months=1')->assertRedirect(route('checkout.show', $this->plan('both-25')));
        $this->get('/checkout/'.$this->plan('both-25')->id.'?lang=bn')->assertOk()->assertSee('শুধু বাকি ১৫ দিনের পার্থক্য');
        $this->buy($user, $this->plan('both-25'))->assertSessionHasNoErrors();
        $order = Order::where('user_id', $user->id)->sole();
        $this->assertSame([150.0, 0, 'LIC-KARK'.$user->id], [(float) $order->amount, $order->extend_months, $order->renew_license_id]);
        $line = OrderFulfillment::storeItem($order);
        $this->assertSame(['LIC-KARK'.$user->id, 'both-25'], [$line['change_plan'], $line['plan']]);
        $this->assertArrayNotHasKey('months', $line);
    }

    public function test_nothing_is_sold_when_the_package_is_smaller_or_the_tool_is_silent(): void
    {
        $this->product();
        $user = $this->customer('both-25');
        foreach ([['kind' => 'later', 'pay' => 50000], 503, ['kind' => 'upgrade']] as $answer) {
            $this->quote = $answer;
            $this->buy($user, $this->plan('cloud-25'))->assertSessionHasErrors('payment_method');
        }
        // Nor as a "renewal" of the bigger package at the price of the smaller one.
        $this->actingAs($user)->post('/checkout/'.$this->plan('cloud-25')->id, ['renew_license' => 'LIC-KARK'.$user->id, 'customer_name' => 'Owner', 'phone' => '01700000001', 'payment_method' => 'manual',
            'manual_method' => 'bKash', 'manual_sender' => '01700000001', 'manual_trx' => 'TESTTRX2', 'agree' => 1])->assertSessionHasErrors('payment_method');
        $this->assertSame(0, Order::where('user_id', $user->id)->count());
    }

    public function test_the_same_package_is_an_ordinary_renewal(): void
    {
        $this->product();
        $user = $this->customer('both-25');
        $this->buy($user, $this->plan('both-25', 12))->assertSessionHasNoErrors();
        $order = Order::where('user_id', $user->id)->sole();
        $this->assertSame([8000.0, 12], [(float) $order->amount, $order->extend_months]);
        $this->assertSame(12, OrderFulfillment::storeItem($order)['months']);
        Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/site/quote'));
    }
}
