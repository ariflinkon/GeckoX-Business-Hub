<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Product;
use App\Support\Menu;
use App\Support\ProductMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Grocery & General Store POS: its product page and packages. */
class MudiToolTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const TOOL = 'geckox-mudi';

    public function test_product_is_hidden_until_it_is_switched_on_and_then_stands_under_products(): void
    {
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $this->assertSame([false, 'grocery-shop-software'], [$product->is_active, $product->slug]);
        $this->get('/grocery-shop-software')->assertNotFound();

        $product->forceFill(['is_active' => true])->saveQuietly();
        Menu::flush();
        $paid = $product->activePlans()->where('is_trial', false)->get();
        $this->assertSame([[1, 6, 12], 9], [$paid->pluck('license_months')->unique()->sort()->values()->all(), $paid->count()]);
        $this->assertSame(['business', 'enterprise', 'starter'], $paid->pluck('license_plan')->unique()->sort()->values()->all());
        $this->assertSame('business', $product->activePlans()->where('is_trial', true)->sole()->license_plan);
        $this->assertContains('/grocery-shop-software', array_column(ProductMenu::rows('products'), 'url'));

        $page = $this->get('/grocery-shop-software?lang=bn')->assertOk()->assertSee('মুদি ও জেনারেল স্টোর POS')->assertSee('/tools/'.self::TOOL.'/start', false)->assertSee('৫০ জন, ৫ শাখা');
        foreach (['counter', 'due', 'today', 'report'] as $picture) {
            $page->assertSee('/images/tools/'.self::TOOL."/$picture.jpg", false);
            $this->assertFileExists(public_path('images/tools/'.self::TOOL."/$picture.jpg"));
        }
        $this->assertFileExists(public_path('images/tools/'.self::TOOL.'.svg'));
        $this->get('/grocery-shop-software?lang=en')->assertOk()->assertSee('Several branches and stock transfer');
    }

    public function test_migration_runs_twice_and_keeps_what_an_administrator_changed(): void
    {
        $migration = require database_path('migrations/2026_12_24_320000_mudi_tool_product.php');
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $product->forceFill(['tagline' => ['en' => 'Mine', 'bn' => 'আমার']])->saveQuietly();
        Plan::where('product_id', $product->id)->where('license_plan', 'business')->update(['price_bdt' => 777]);
        $migration->up();
        $this->assertSame([10, 4], [Plan::where('product_id', $product->id)->count(), Plan::where('product_id', $product->id)->where('price_bdt', 777)->count()]);
        $this->assertSame('Mine', $product->fresh()->tagline['en']);
    }

    public function test_no_message_of_a_shop_may_leave_through_this_website(): void
    {
        $this->assertEmpty(config('tools.'.self::TOOL.'.messages'));
    }
}
