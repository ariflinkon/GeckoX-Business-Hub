<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductNiche;
use App\Models\User;
use App\Support\Menu;
use App\Support\ProductMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** GeckoX Jewellery Shop Manager: its product, niche and packages, how it opens, and its pages in the admin. */
class JewelToolTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const TOOL = 'geckox-jewel';

    private const PAGE = '/jewellery-shop-software';

    protected function setUp(): void
    {
        parent::setUp();
        config(['tools.'.self::TOOL.'.url' => 'https://geckox.test/jewel', 'tools.'.self::TOOL.'.secret' => 'jewel-secret']);
        Http::preventStrayRequests();
    }

    public function test_product_is_hidden_until_it_is_switched_on_and_then_stands_under_products(): void
    {
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $this->assertSame([false, ltrim(self::PAGE, '/')], [$product->is_active, $product->slug]);
        $this->assertSame('cloud', ProductCategory::find($product->product_category_id)->slug);
        $niche = ProductNiche::find($product->product_niche_id);
        $this->assertSame(['jewellery', 'sparkles', 'জুয়েলারি ও স্বর্ণ', 'Jewellery & gold'], [$niche->slug, $niche->icon, $niche->tr('name', 'bn'), $niche->tr('name', 'en')]);
        $this->get(self::PAGE)->assertNotFound();

        $product->forceFill(['is_active' => true])->saveQuietly();
        Menu::flush();
        $prices = $product->activePlans()->where('is_trial', false)->orderBy('sort')->get()->groupBy('license_plan')->map(fn ($plans) => $plans->pluck('price_bdt', 'license_months')->map(fn ($p) => (int) $p)->all())->all();
        $this->assertSame(['starter' => [1 => 599, 6 => 3199, 12 => 5990], 'pro' => [1 => 1299, 6 => 6999, 12 => 12990], 'business' => [1 => 2999, 6 => 15999, 12 => 29990]], $prices);
        $this->assertSame('pro', $product->activePlans()->where('is_trial', true)->sole()->license_plan);
        $this->assertContains(self::PAGE, array_column(ProductMenu::rows('products'), 'url'));
        $this->assertNotContains(self::PAGE, array_column(ProductMenu::rows('tools'), 'url'));

        $bn = $this->get(self::PAGE.'?lang=bn')->assertOk()->assertSee('উদাহরণ')->assertSee('কারিগরের দুই হিসাব')->assertSee('৳৪৩,৩২৮.২৭')->assertSee('১৪ দিন');
        $en = $this->get(self::PAGE.'?lang=en')->assertOk()->assertSee('Two ledgers: taka and gold')->assertSee('14 days');
        foreach ([$bn, $en] as $page) {
            // Parts that wait for a paid key or a lawyer are promised nowhere, and the trial is never called 7 days.
            foreach (['Gemini', 'বন্ধক', 'pledge', 'saving scheme', 'সঞ্চয় স্কিম', '৭ দিন', '7 days'] as $word) {
                $page->assertDontSee($word);
            }
        }
    }

    public function test_migration_fills_a_shell_of_the_sync_and_keeps_what_an_administrator_typed(): void
    {
        $migration = require database_path('migrations/2026_12_23_500000_jewel_tool_product.php');
        $old = Product::where('license_product_code', self::TOOL)->sole();
        Plan::where('product_id', $old->id)->delete();
        $old->delete();
        $shell = Product::create(['division' => 'technology', 'type' => 'saas', 'source' => 'license', 'name' => ['en' => 'GeckoX Jewellery Shop Manager', 'bn' => 'GeckoX Jewellery Shop Manager'], 'slug' => 'geckox-jewellery-shop-manager',
            'license_product_code' => self::TOOL, 'product_category_id' => ProductCategory::where('slug', 'tools')->sole()->id, 'is_active' => false, 'sort' => 100, 'license_kind' => 'subscription', 'hosting' => 'cloud']);
        $niches = ProductNiche::count();
        $migration->up();
        $migration->up();
        $shell->refresh();
        $this->assertSame([ltrim(self::PAGE, '/'), 'জেকোএক্স স্বর্ণের দোকান ম্যানেজার', false], [$shell->slug, $shell->tr('name', 'bn'), $shell->is_active]);
        $this->assertSame('cloud', ProductCategory::find($shell->product_category_id)->slug);
        $this->assertSame([10, $niches], [Plan::where('product_id', $shell->id)->count(), ProductNiche::count()]);

        $shell->forceFill(['name' => ['en' => 'My name', 'bn' => 'আমার নাম']])->saveQuietly();
        Plan::where('product_id', $shell->id)->where('license_plan', 'pro')->update(['price_bdt' => 777]);
        $migration->up();
        $this->assertSame('My name', $shell->refresh()->tr('name', 'en'));
        $this->assertSame(4, Plan::where('product_id', $shell->id)->where('price_bdt', 777)->count());
    }

    public function test_open_button_asks_the_tool_and_shows_its_three_questions(): void
    {
        Http::fake(['https://geckox.test/jewel/site/setup' => Http::response(['ready' => false, 'member' => false, 'fields' => [
            ['name' => 'kind', 'type' => 'choice', 'label' => 'কী ব্যবসা করেন?', 'value' => 'retail', 'options' => [['value' => 'retail', 'label' => 'খুচরা'], ['value' => 'wholesale', 'label' => 'পাইকারি'], ['value' => 'both', 'label' => 'দুটোই']]],
            ['name' => 'weight', 'type' => 'choice', 'label' => 'ওজন আগে কীভাবে দেখবেন?', 'value' => 'bhori', 'options' => [['value' => 'bhori', 'label' => 'ভরি-আনা'], ['value' => 'gram', 'label' => 'গ্রাম']]],
        ]])]);
        $user = User::factory()->create(['role' => 'customer', 'licenses_synced_at' => now()]);
        $user->licenses()->create(['license_id' => 'LIC-J1', 'product_code' => self::TOOL, 'product_name' => 'GeckoX Jewellery Shop Manager', 'category' => 'cloud', 'type' => 'subscription', 'status' => 'active',
            'plan_code' => 'pro', 'plan_name' => 'Pro', 'issued_at' => now()->subDay(), 'activated_at' => now()->subDay(), 'expires_at' => now()->addMonth(), 'max_devices' => 1]);
        $this->actingAs($user)->get('/tools/'.self::TOOL.'/start')->assertOk()->assertSee('কী ব্যবসা করেন?')->assertSee('ভরি-আনা');
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('X-GX-Signature') && $request['user']['id'] === $user->id);
    }
}
