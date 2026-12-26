<?php

namespace Tests\Feature;

use App\Filament\Resources\Software\Pages\Branding;
use App\Filament\Resources\Software\Pages\Customers;
use App\Filament\Resources\Software\Pages\PriceTable;
use App\Filament\Resources\Software\Pages\Settings;
use App\Models\Coupon;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use App\Support\Menu;
use App\Support\ProductMenu;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** Dorji & Tailors: its product page and packages, its pages in the admin, and the coupons of a referral. */
class DorjiToolTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const TOOL = 'geckox-dorji';

    protected function setUp(): void
    {
        parent::setUp();
        config(['tools.'.self::TOOL.'.secret' => 'dorji-secret']);
    }

    private function product(): Product
    {
        return Product::where('license_product_code', self::TOOL)->sole();
    }

    public function test_it_is_hidden_at_first_and_has_the_prices_to_begin_with(): void
    {
        $product = $this->product();
        $this->assertSame([false, 'tailor-software', 'cloud', 'tailoring'], [$product->is_active, $product->slug, $product->category->slug, $product->niche->slug]);
        $this->get('/tailor-software')->assertNotFound();
        $prices = Plan::where('product_id', $product->id)->where('is_trial', false)->orderBy('license_months')->get()->groupBy('license_plan')->map(fn ($plans) => $plans->map(fn (Plan $p) => (int) $p->price_bdt)->all())->sortKeys()->all();
        $this->assertSame(['both' => [699, 3790, 6990], 'mobile' => [299, 1590, 2990], 'web' => [499, 2690, 4990]], $prices);
        $this->assertSame('both', $product->plans()->where('is_trial', true)->sole()->license_plan);
    }

    public function test_the_page_sells_in_both_languages_with_pictures_that_exist(): void
    {
        $product = $this->product();
        $product->forceFill(['is_active' => true])->saveQuietly();
        Menu::flush();
        $this->assertContains('/tailor-software', array_column(ProductMenu::rows('products'), 'url'));
        preg_match_all('#/images/tools/[\w/-]+\.(?:jpg|svg)#', stripslashes(json_encode([$product->landing, $product->cover, $product->logo])), $pictures);
        $this->assertCount(5, $pictures[0]);
        foreach ($pictures[0] as $picture) {
            $this->assertFileExists(public_path($picture));
        }
        $trial = route('checkout.show', $product->activePlans()->where('is_trial', true)->sole());
        $this->get('/tailor-software?lang=bn')->assertOk()->assertSee('দর্জি ও টেইলার্স')->assertSee('পুরো কারখানা এক বোর্ডে')->assertSee($trial, false)->assertDontSee('#trial', false);
        $this->get('/tailor-software?lang=en')->assertOk()->assertSee('Dorji &amp; Tailors', false)->assertSee('Mobile + Cloud');
    }

    public function test_its_pages_in_the_admin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $line = fn (int $used, ?int $limit) => ['used' => $used, 'limit' => $limit, 'warn' => false, 'full' => false];
        $one = ['id' => 5, 'name' => 'Rupali Tailors', 'owner' => ['name' => 'Owner', 'geckox_id' => 0], 'state' => 'active', 'suspended_reason' => null, 'delete_requested_at' => null, 'plan_name' => 'Both', 'license' => null, 'ends_at' => null,
            'usage' => ['orders' => $line(31, null), 'staff' => $line(4, 15), 'branches' => $line(1, 5), 'storage_mb' => $line(3, null)], 'last_active_at' => null, 'support_until' => null];
        $colours = ['main' => '#00585E', 'accent' => '#F5B700', 'deep' => '#003F44', 'ground' => '#F3F6F5', 'ink' => '#14262B'];
        $face = ['name' => 'দর্জি ও টেইলার্স', 'name_en' => 'Dorji & Tailors', 'title' => null, 'title_en' => null, 'main' => $colours['main'], 'accent' => $colours['accent'], 'themes' => [], 'font' => 'google-sans', 'fonts' => ['google-sans' => 'Google Sans'], 'font_en' => 'baloo-da-2',
            'fonts_en' => ['baloo-da-2' => 'Baloo Da 2', 'galada' => 'Galada'], 'font_files' => ['bn' => [], 'en' => []], 'mark' => 'https://geckox.net/dorji/mark/{main}.svg', 'before' => null, 'pictures' => ['light' => null, 'dark' => null, 'icon' => null, 'favicon' => null, 'app' => null], 'colours' => $colours];
        Http::fake(fn (Request $r) => Http::response(['ok' => true] + match (true) {
            str_ends_with($r->url(), 'customers') => ['items' => [$one], 'total' => 1],
            str_contains($r->url(), 'settings') => ['providers' => [], 'settings' => ['support_whatsapp' => null, 'referral_percent' => 10]],
            str_contains($r->url(), 'branding') => $face,
            default => [],
        }));
        $id = $this->product()->id;
        Livewire::test(Customers::class, ['record' => $id])->assertOk()->assertSee('Rupali Tailors')->assertSee('Orders this month')->assertSee('4 / 15');
        Livewire::test(Settings::class, ['record' => $id])->assertOk()->assertSee('Discount for a referral')->assertDontSee('Test the connection')
            ->set('data.referral_percent', 15)->callAction('save', ['reason' => 'More for friends'])->assertHasNoErrors();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'settings/save') && data_get($r->data(), 'settings') === ['support_whatsapp' => null, 'referral_percent' => 15]);
        Livewire::test(Branding::class, ['record' => $id])->assertOk()->assertSee('Letters for text')->assertSee('Letters for headings')->assertDontSee('English letters')
            ->set('data.font_en', 'galada')->callAction('save', ['reason' => 'Another heading'])->assertHasNoErrors();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'branding/save') && data_get($r->data(), 'font_en') === 'galada');
        // The package with both may not cost less than one of the two.
        $both = Plan::where('product_id', $id)->where(['license_plan' => 'both', 'license_months' => 1, 'is_trial' => false])->sole();
        Livewire::test(PriceTable::class, ['record' => $id])->assertOk()->set("data.p$both->id", 400)->callAction('save', ['reason' => 'Too cheap']);
        $this->assertSame(699, (int) $both->fresh()->price_bdt);
    }

    public function test_a_referral_gives_two_coupons_that_only_these_two_can_use(): void
    {
        [$from, $friend, $other] = User::factory()->count(3)->create()->all();
        $ask = function (array $data, ?string $secret = null) {
            $path = '/api/tools/'.self::TOOL.'/referral';
            $time = (string) time();
            $body = json_encode($data);

            return $this->call('POST', $path, [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_GX_TIMESTAMP' => $time,
                'HTTP_X_GX_SIGNATURE' => hash_hmac('sha256', implode("\n", ['tool-to-site', $path, $time, hash('sha256', $body)]), $secret ?? 'dorji-secret')], $body);
        };
        $ask(['from' => $from->id, 'friend' => $friend->id, 'percent' => 10], 'wrong')->assertUnauthorized();
        $ask(['from' => $from->id, 'friend' => $from->id, 'percent' => 10])->assertUnprocessable();
        $ask(['from' => $from->id, 'friend' => $friend->id, 'percent' => 90])->assertUnprocessable();
        $codes = $ask(['from' => $from->id, 'friend' => $friend->id, 'percent' => 10])->assertOk()->json('coupons');
        $this->assertSame($codes, $ask(['from' => $from->id, 'friend' => $friend->id, 'percent' => 10])->json('coupons'));
        $plan = $this->product()->plans()->where('license_plan', 'both')->where('license_months', 1)->sole();
        $coupon = Coupon::findCode($codes['from']);
        $this->assertNull($coupon->problemFor($plan, ['user' => $from]));
        $this->assertSame('not_for_you', $coupon->problemFor($plan, ['user' => $other]));
        $this->assertSame('not_for_plan', $coupon->problemFor(Plan::where('product_id', '!=', $plan->product_id)->first(), ['user' => $from]));
    }

    public function test_the_migration_runs_twice_and_keeps_what_an_administrator_changed(): void
    {
        $product = $this->product();
        $product->forceFill(['tagline' => ['en' => 'Mine', 'bn' => 'আমার']])->saveQuietly();
        Plan::where('product_id', $product->id)->where('license_plan', 'both')->where('license_months', 1)->update(['price_bdt' => 777]);
        (require database_path('migrations/2026_12_29_100000_dorji_tool_product.php'))->up();
        $this->assertSame([10, 1, 'Mine'], [$product->plans()->count(), $product->plans()->where('price_bdt', 777)->count(), $product->fresh()->tagline['en']]);
    }
}
