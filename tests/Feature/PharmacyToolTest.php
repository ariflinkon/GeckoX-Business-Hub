<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Product;
use App\Support\Menu;
use App\Support\ProductMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pharmacy Counter: its product page, packages and demo shop. */
class PharmacyToolTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const TOOL = 'geckox-pharmacy';

    public function test_product_is_hidden_until_it_is_switched_on_and_then_shows_real_screens_and_the_demo_shop(): void
    {
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $this->assertSame([false, 'pharmacy-software'], [$product->is_active, $product->slug]);
        $this->get('/pharmacy-software')->assertNotFound();

        $product->forceFill(['is_active' => true])->saveQuietly();
        Menu::flush();
        $paid = $product->activePlans()->where('is_trial', false)->get();
        $this->assertSame([[1, 6, 12], 9], [$paid->pluck('license_months')->unique()->sort()->values()->all(), $paid->count()]);
        $this->assertSame(['chain', 'pro', 'starter'], $paid->pluck('license_plan')->unique()->sort()->values()->all());
        $this->assertSame('pro', $product->activePlans()->where('is_trial', true)->sole()->license_plan);
        $this->assertContains('/pharmacy-software', array_column(ProductMenu::rows('products'), 'url'));

        $page = $this->get('/pharmacy-software?lang=bn')->assertOk()->assertSee('ফার্মেসি কাউন্টার')->assertSee('https://geckox.net/pharmacy/demo', false)->assertSee('/tools/'.self::TOOL.'/start', false)
            ->assertSee('১ শাখা, ৪ কাউন্টার, ১৫ কর্মী')->assertSee('ইন্টারনেট চলে গেলে কী হবে?');
        foreach (['strips', 'counter', 'expiry', 'inspection', 'today'] as $picture) {
            $page->assertSee('/images/tools/'.self::TOOL."/$picture.jpg", false);
            $this->assertFileExists(public_path('images/tools/'.self::TOOL."/$picture.jpg"));
        }
        $this->assertFileExists(public_path('images/tools/'.self::TOOL.'.svg'));
        $this->get('/pharmacy-software?lang=en')->assertOk()->assertSee('1 branch, 4 counters, 15 staff')->assertSee('Central buying and branches side by side');
    }

    public function test_law_and_safety_are_in_every_package(): void
    {
        $product = Product::where('license_product_code', self::TOOL)->sole();
        foreach (Plan::where('product_id', $product->id)->get() as $plan) {
            $rules = collect($plan->features)->first(fn ($line) => str_contains($line['text']['en'], 'registers'));
            $this->assertTrue($rules['included'] ?? false, $plan->license_plan);
        }
    }

    public function test_migration_runs_twice_and_keeps_what_an_administrator_changed(): void
    {
        $migration = require database_path('migrations/2026_12_24_300000_pharmacy_tool_product.php');
        $product = Product::where('license_product_code', self::TOOL)->sole();
        $product->forceFill(['tagline' => ['en' => 'Mine', 'bn' => 'আমার']])->saveQuietly();
        Plan::where('product_id', $product->id)->where('license_plan', 'pro')->update(['price_bdt' => 777]);
        $migration->up();
        $this->assertSame([10, 4], [Plan::where('product_id', $product->id)->count(), Plan::where('product_id', $product->id)->where('price_bdt', 777)->count()]);
        $this->assertSame('Mine', $product->fresh()->tagline['en']);
    }

    public function test_no_message_of_a_pharmacy_may_leave_through_this_website(): void
    {
        $this->assertEmpty(config('tools.'.self::TOOL.'.messages'));
    }
}
