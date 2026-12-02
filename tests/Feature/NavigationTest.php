<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_header_mega_menu_groups_items_by_category_with_icons(): void
    {
        $item = MenuItem::where('url', '/services/meta-ads')->first();
        $this->assertSame('megaphone', $item->icon);
        $this->assertSame('Advertising', $item->tr('group', 'en'));

        $item->update(['badge' => ['en' => 'New', 'bn' => 'নতুন']]);
        $this->get('/?lang=en')->assertOk()
            ->assertSee('data-mega', false)
            ->assertSee('Advertising')
            ->assertSee('Websites')
            ->assertSee('New')
            ->assertDontSee('id="site-search"', false);

        // Search sits only on the product pages.
        $this->get('/products?lang=en')->assertOk()->assertSee('id="site-search"', false);
    }

    public function test_mobile_menu_has_drill_down_panels_and_pinned_actions(): void
    {
        $tech = MenuItem::whereNull('parent_id')->where('location', 'header')->whereHas('children')->first();
        $this->get('/?lang=bn')->assertOk()
            ->assertSee('data-mnav', false)
            ->assertSee('data-drill="#mnav-'.$tech->id.'"', false)
            ->assertSee('id="mnav-'.$tech->id.'"', false)
            ->assertSee('ফিরে যান')
            ->assertSee(url('/get-a-quote'), false);
    }

    public function test_search_finds_services_in_both_languages(): void
    {
        $this->get('/search?q=website&lang=en')->assertOk()->assertSee('Business Website')->assertSee('noindex', false);

        $json = $this->getJson('/search?q='.urlencode('ওয়েবসাইট').'&lang=bn')->assertOk()->json('results');
        $this->assertNotEmpty($json);
        $this->assertStringContainsString('<svg', $json[0]['icon_svg']);

        $this->getJson('/search?q=zzzqqq')->assertOk()->assertJsonCount(0, 'results');
        $this->get('/search?q=a')->assertOk(); // too short: shows the form only
    }

    public function test_admin_can_set_menu_icon_and_category(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $item = MenuItem::where('url', '/services/seo')->first();
        $this->get('/panel/menu-items/'.$item->id.'/edit')->assertOk()->assertSee('Mega menu');
    }

    public function test_products_menu_fills_itself_from_the_catalog_by_category(): void
    {
        $this->get('/?lang=en')->assertOk()
            ->assertSee('Cloud software')->assertSee('Excel-based software')
            ->assertSee('Grocery &amp; Super Shop Pro', false)->assertSee('Cloud or self-hosted');

        // All four categories always have a column; an empty one says its first product is on the way.
        $mobile = ProductCategory::where('slug', 'mobile')->firstOrFail();
        $mobile->update(['name' => ['en' => 'Phone apps', 'bn' => 'ফোন অ্যাপ']]); // renames reach the menu too
        $this->get('/?lang=en')->assertSee('Phone apps')->assertSee('First product on the way');
        Product::create(['division' => 'technology', 'type' => 'saas', 'name' => ['en' => 'Shop Khata App', 'bn' => 'শপ খাতা অ্যাপ'], 'slug' => 'shop-khata',
            'product_category_id' => $mobile->id, 'is_active' => true]);
        $this->get('/?lang=bn')->assertOk()->assertSee('ফোন অ্যাপ')->assertSee('শপ খাতা অ্যাপ')->assertSee(url('/products/shop-khata'), false);
        $this->get('/?lang=en')->assertSee('Phone apps');

        $this->get('/products?category=mobile&lang=en')->assertOk()->assertSee('Shop Khata App')
            ->assertViewHas('products', fn ($products) => $products->pluck('slug')->all() === ['shop-khata']);
    }

    public function test_admin_manages_product_categories(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/panel/product-categories')->assertOk()->assertSee('Cloud software');
        $this->get('/panel/product-categories/'.ProductCategory::first()->id.'/edit')->assertOk();
        $this->get('/panel/products/'.Product::first()->id.'/edit')->assertOk()->assertSee('Where it runs');
    }

    public function test_home_page_shows_hero_price_list_and_theme_switch(): void
    {
        $this->get('/?lang=en')->assertOk()
            ->assertSee('Ads that bring buyers.')->assertSee('Software that runs')->assertSee('data-hero-slider', false)
            ->assertSee('Marketing and software')->assertSee('Explore all services')
            ->assertSee('data-theme-toggle', false)
            ->assertSee('2026-03445')
            ->assertSee('An honest comparison.')->assertSee('Large agency')
            ->assertDontSee('Dhaka');
        $this->get('/?lang=bn')->assertOk()->assertSee('অ্যাডে আসে ক্রেতা।')->assertSee('সফটওয়্যারে চলে')->assertSee('ময়মনসিংহ');
    }
}
