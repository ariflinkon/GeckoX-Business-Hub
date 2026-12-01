<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Plan;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingOfferTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_landing_page_sells_only_the_chosen_packages(): void
    {
        $product = Product::create(['type' => 'saas', 'slug' => 'zz-shop-book', 'name' => ['en' => 'Shop Book'], 'is_active' => true]);
        $mk = fn ($name, $price, $popular = false) => Plan::create(['product_id' => $product->id, 'name' => ['en' => $name], 'billing_period' => 'yearly', 'price_bdt' => $price, 'is_popular' => $popular, 'is_active' => true]);
        $small = $mk('Small shop', 3000);
        $big = $mk('Big shop', 6000, true);
        $hidden = $mk('Enterprise', 20000);
        Page::create(['slug' => 'eid-offer', 'title' => ['en' => 'Eid offer'], 'status' => 'published', 'blocks' => [
            ['type' => 'offer', 'data' => ['product_id' => $product->id, 'plan_ids' => [(string) $small->id, (string) $big->id], 'show_plans' => true]],
        ]]);

        $this->get('/eid-offer?lang=en')->assertOk()
            ->assertSee('Small shop')->assertSee('Big shop')->assertDontSee('Enterprise')
            ->assertSee(route('checkout.store', $big), false);

        // ?plan= picks a plan only when the page offers it.
        $this->get('/eid-offer?lang=en&plan='.$small->id)->assertSee(route('checkout.store', $small), false);
        $this->get('/eid-offer?lang=en&plan='.$hidden->id)->assertSee(route('checkout.store', $big), false);
    }

    public function test_focus_keywords_reach_the_meta_tag(): void
    {
        Page::create(['slug' => 'pharmacy-software', 'title' => ['en' => 'Pharmacy software'], 'status' => 'published',
            'seo' => ['keywords' => ['pharmacy software', 'medicine stock', '<b>bad</b>']], 'blocks' => []]);

        $this->get('/pharmacy-software?lang=en')->assertOk()->assertSee('<meta name="keywords" content="pharmacy software, medicine stock, bad">', false);
    }
}
