<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductNiche;
use App\Models\User;
use App\Support\Menu;
use App\Support\ProductNicheDefaults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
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
        $this->get('/?lang=bn')->assertOk()->assertSee('ফোন অ্যাপ')->assertSee('শপ খাতা অ্যাপ')->assertSee(url('/shop-khata'), false);
        $this->get('/?lang=en')->assertSee('Phone apps');

        $this->get('/products?category=mobile&lang=en')->assertOk()->assertSee('Shop Khata App')
            ->assertViewHas('products', fn ($products) => $products->pluck('slug')->all() === ['shop-khata']);
    }

    public function test_products_menu_lists_the_niches_of_each_category(): void
    {
        // [category, niche, address] of every product link, in the order of the menu.
        $links = fn () => Menu::get('header')->firstWhere('url', '/products')->children->filter(fn ($c) => $c->section_count > 0)
            ->map(fn ($c) => [$c->tr('group', 'en'), $c->tr('niche', 'en'), $c->url])->values()->all();
        Product::where('slug', 'construction-management-software')->firstOrFail()->update(['is_active' => true]);
        $cloud = array_values(array_filter($links(), fn ($l) => $l[0] === 'Cloud software'));
        $this->assertSame([
            ['Cloud software', 'Engineering & construction', '/construction-management-software'],
            ['Cloud software', 'Tenders & procurement', '/tenders'],
            ['Cloud software', 'Shops & super shops', '/grocery-super-shop-pro'],
            ['Cloud software', 'Garments & manufacturing', '/jobwork-pro'],
        ], $cloud);
        $this->assertContains(['Excel-based software', 'Medical & pharmacy', '/pharmacy-stock-expiry-manager'], $links());
        $this->get('/?lang=bn')->assertOk()->assertSee('data-mega-tab', false)->assertSee('gx-mtab is-active', false)->assertSee('ইঞ্জিনিয়ারিং ও কনস্ট্রাকশন')->assertSee('মেডিকেল ও ফার্মেসি')->assertDontSee('অন্যান্য সফটওয়্যার');

        // Without a niche, or with a hidden one, a product comes last. A renamed niche reaches the menu at once.
        ProductNiche::where('slug', 'engineering')->firstOrFail()->update(['is_active' => false]);
        ProductNiche::where('slug', 'shops')->firstOrFail()->update(['name' => ['en' => 'Retail', 'bn' => 'খুচরা দোকান']]);
        $cloud = array_values(array_filter($links(), fn ($l) => $l[0] === 'Cloud software'));
        $this->assertSame(['Tenders & procurement', 'Retail', 'Garments & manufacturing', 'Other software'], array_column($cloud, 1));

        // A niche with many products ends in a link to all of them.
        $ids = ['product_category_id' => ProductCategory::where('slug', 'cloud')->value('id'), 'product_niche_id' => ProductNiche::where('slug', 'medical')->value('id')];
        foreach (range(1, 6) as $n) {
            Product::create(['division' => 'technology', 'type' => 'saas', 'name' => ['en' => "Clinic $n", 'bn' => "ক্লিনিক $n"], 'slug' => "clinic-$n", 'is_active' => true, 'sort' => $n] + $ids);
        }
        $medical = array_values(array_filter($links(), fn ($l) => $l[0] === 'Cloud software' && $l[1] === 'Medical & pharmacy'));
        $this->assertCount(6, $medical);
        $this->assertSame('/products?category=cloud&niche=medical', $medical[5][2]);
        $this->get('/products?category=cloud&niche=medical&lang=en')->assertOk()->assertViewHas('products', fn ($products) => $products->count() === 6 && $products->every(fn ($p) => str_starts_with($p->slug, 'clinic-')));
        $this->get('/products?niche=medical&lang=en')->assertOk()->assertViewHas('products', fn ($products) => $products->count() === 7);
        $this->get('/products?niche=nothing&lang=en')->assertOk()->assertViewHas('niche', null);
    }

    public function test_the_move_of_the_tender_tool_keeps_what_the_admin_chose(): void
    {
        $migration = require database_path('migrations/2026_12_23_100000_product_niches.php');
        $tender = Product::where('slug', 'tenders')->firstOrFail();
        $pharmacy = Product::where('slug', 'pharmacy-stock-expiry-manager')->firstOrFail();
        $business = ProductNiche::where('slug', 'business')->value('id');
        $tender->update(['product_category_id' => ProductCategory::where('slug', 'tools')->value('id'), 'product_niche_id' => null]);
        $pharmacy->update(['product_niche_id' => $business]);
        $migration->up();
        $this->assertSame(['cloud', 'tenders'], [$tender->refresh()->category->slug, $tender->niche->slug]);
        $this->assertSame($business, $pharmacy->refresh()->product_niche_id);

        $tender->update(['product_category_id' => ProductCategory::where('slug', 'excel')->value('id')]);
        $migration->up();
        $this->assertSame('excel', $tender->refresh()->category->slug);
        $this->assertSame(count(ProductNicheDefaults::NICHES), ProductNiche::count());
    }

    public function test_tools_is_a_mega_menu_before_and_after_the_first_tool(): void
    {
        $header = fn () => Menu::get('header');
        $this->assertSame(['/studio', '/technology', '/products', '/tools', '/pricing', '/work'], $header()->pluck('url')->all());
        $this->assertSame(['/tools', '/tools?category=tools'], $header()->firstWhere('url', '/tools')->children->pluck('url')->all());
        $this->get('/?lang=en')->assertOk()->assertSee('Online tools')->assertSee('First tool on the way');
        foreach (['/about', '/blog'] as $url) {
            $this->assertTrue(Menu::get('footer_company')->contains('url', $url));
        }
        $this->get('/tools?lang=en')->assertOk()->assertSee('The first tools are on the way');
        $this->get('/tools?lang=bn')->assertOk()->assertSee('প্রথম টুলগুলো আসছে');

        $tools = ProductCategory::where('slug', 'tools')->firstOrFail();
        $this->assertSame('tools', $tools->menu);
        Product::create(['division' => 'technology', 'type' => 'saas', 'name' => ['en' => 'Invoice Maker', 'bn' => 'ইনভয়েস মেকার'], 'slug' => 'invoice-maker',
            'product_category_id' => $tools->id, 'is_active' => true]);

        $this->assertSame(['/tools', '/invoice-maker'], $header()->firstWhere('url', '/tools')->children->pluck('url')->all());
        $this->assertFalse($header()->firstWhere('url', '/products')->children->contains('url', '/invoice-maker'));
        $this->get('/tools?lang=en')->assertOk()->assertSee('All tools')
            ->assertViewHas('products', fn ($products) => $products->pluck('slug')->all() === ['invoice-maker']);
        $this->get('/products?lang=en')->assertOk()
            ->assertViewHas('products', fn ($products) => $products->isNotEmpty() && ! $products->contains('slug', 'invoice-maker'));
    }

    public function test_migration_adds_tools_and_moves_about_and_blog_out_of_an_existing_header(): void
    {
        // The live site's header before this change.
        MenuItem::where('location', 'header')->where('source', 'tools')->delete();
        MenuItem::where('location', 'footer_company')->where('url', '/blog')->delete();
        foreach (['/about', '/blog'] as $i => $url) {
            MenuItem::create(['location' => 'header', 'label' => ['en' => $url], 'url' => $url, 'sort' => 20 + $i, 'is_active' => true]);
        }
        Schema::table('product_categories', fn ($t) => $t->dropColumn('menu'));

        (require database_path('migrations/2026_12_22_100000_tools_menu.php'))->up();

        $this->assertSame(['/studio', '/technology', '/products', '/tools', '/pricing', '/work'], Menu::get('header')->pluck('url')->all());
        $this->assertSame(1, Menu::get('footer_company')->where('url', '/about')->count());
        $this->assertSame(1, Menu::get('footer_company')->where('url', '/blog')->count());
        $this->assertSame(1, ProductCategory::where('menu', 'tools')->count());
        $this->assertSame(2, MenuItem::where('location', 'header')->whereIn('url', ['/about', '/blog'])->where('is_active', false)->count());
    }

    public function test_admin_manages_product_categories(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/panel/product-categories')->assertOk()->assertSee('Cloud software');
        $this->get('/panel/product-categories/'.ProductCategory::first()->id.'/edit')->assertOk();
        $this->get('/panel/product-niches')->assertOk()->assertSee('Medical');
        $this->get('/panel/product-niches/create')->assertOk();
        $this->get('/panel/product-niches/'.ProductNiche::first()->id.'/edit')->assertOk();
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
