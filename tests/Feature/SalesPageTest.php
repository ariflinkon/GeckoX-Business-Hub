<?php

namespace Tests\Feature;

use App\Filament\Support\ProductBlocks;
use App\Models\Product;
use App\Support\IconSprite;
use App\Support\PageCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class SalesPageTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function packageWithPlans(): Product
    {
        return Product::where('type', 'package')->whereHas('activePlans')->with('activePlans')->firstOrFail();
    }

    public function test_product_without_sales_page_keeps_the_standard_layout(): void
    {
        $product = $this->packageWithPlans();
        $plan = $product->activePlans->first();

        $this->get($product->url())->assertOk()
            ->assertSee('id="pricing"', false)
            ->assertSee(route('checkout.show', $plan), false)
            ->assertDontSee('id="buy"', false);
    }

    public function test_sales_page_sells_on_the_page(): void
    {
        $product = $this->packageWithPlans();
        $landing = ProductBlocks::starter();
        $landing[0]['data']['problems'] = [['text' => ['en' => 'Orders lost in Messenger', 'bn' => 'মেসেঞ্জারে অর্ডার হারিয়ে যায়']]];
        $product->update(['landing' => $landing]);
        $plan = $product->activePlans->last();

        $this->get($product->url())->assertOk()
            ->assertSee('Orders lost in Messenger')
            ->assertSee('?plan='.$plan->id.'#buy', false)
            ->assertSee('id="buy"', false)
            ->assertSee(route('checkout.store', $product->activePlans->firstWhere('is_popular', true) ?? $product->activePlans->sortBy('price_bdt')->first()), false);

        $this->get($product->url().'?plan='.$plan->id)->assertOk()
            ->assertSee(route('checkout.store', $plan), false)
            ->assertSee('InitiateCheckout', false);
    }

    public function test_icons_are_drawn_once_per_page(): void
    {
        $sprite = new IconSprite;
        $a = $sprite->use('bolt', 'h-5 w-5');
        $sprite->use('bolt');
        $this->assertStringContainsString('<use href="#gi-bolt"/>', $a);
        $this->assertSame(1, substr_count($sprite->render(), '<symbol'));
        $this->assertStringContainsString('gi-sparkles', $sprite->use('no-such-icon'));
    }

    public function test_page_cache_ignores_ad_click_ids_and_skips_personal_pages(): void
    {
        $a = PageCache::key(Request::create('/pricing?utm_source=fb&fbclid=1'));
        $b = PageCache::key(Request::create('/pricing'));
        $this->assertSame($a, $b);
        $this->assertNotSame($b, PageCache::key(Request::create('/pricing?plan=3')));

        $this->assertFalse(PageCache::cacheable(Request::create('/checkout/1')));
        $this->assertFalse(PageCache::cacheable(Request::create('/account')));

        $before = PageCache::key(Request::create('/pricing'));
        PageCache::flush();
        $this->assertNotSame($before, PageCache::key(Request::create('/pricing')));
    }
}
