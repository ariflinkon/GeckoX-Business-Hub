<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Support\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The sales pages of the online tools: names, pictures, the way to the free trial, and what an administrator wrote. */
class SalesPagesTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRATION = 'migrations/2026_12_27_100000_sales_pages.php';

    /** @return list<string> */
    private function codes(): array
    {
        return array_map(fn (string $file) => basename($file, '.php'), glob(database_path('content/sales_pages/*.php')));
    }

    public function test_every_page_sells_and_leads_to_the_free_trial(): void
    {
        $this->assertCount(11, $this->codes());
        foreach ($this->codes() as $code) {
            $product = Product::where('license_product_code', $code)->sole();
            $this->assertStringNotContainsStringIgnoringCase('geckox', $product->tr('name', 'en').$product->tr('name', 'bn'));
            $this->assertStringNotContainsString('জেকোএক্স', $product->tr('name', 'bn'));
            if ($code === 'geckox-karkhana') {
                continue;   // it has no prices of its own: KarkhanaToolTest
            }
            $types = array_column($product->landing, 'type');
            $this->assertSame(['problem_solution', 'cta'], [$types[0], end($types)], $code);
            foreach (['media_text', 'product_features', 'steps', 'product_pricing', 'guarantee', 'product_faq'] as $type) {
                $this->assertContains($type, $types, $code);
            }
            preg_match_all('#/images/tools/[\w/-]+\.(?:jpg|svg)#', stripslashes(json_encode([$product->landing, $product->cover, $product->logo])), $pictures);
            $this->assertGreaterThanOrEqual(3, count($pictures[0]), $code);
            foreach ($pictures[0] as $picture) {
                $this->assertFileExists(public_path($picture));
            }
            $product->forceFill(['is_active' => true])->saveQuietly();
            Menu::flush();
            $trial = $product->activePlans()->where('is_trial', true)->sole();
            foreach (['bn', 'en'] as $locale) {
                $page = $this->get("/$product->slug?lang=$locale")->assertOk()->assertSee($product->tr('name', $locale))->assertSee(__('site.product_facts.no_payment', [], $locale));
                // The top, the bar of the phone, the line above the packages and the end of the page.
                $this->assertSame(4, substr_count($page->getContent(), 'href="'.route('checkout.show', $trial).'"'), "$code $locale");
                $page->assertDontSee('#trial', false);
            }
        }
    }

    public function test_the_lowest_price_of_a_month_stands_at_the_top(): void
    {
        $product = Product::where('license_product_code', 'geckox-mudi')->sole();
        $product->forceFill(['is_active' => true])->saveQuietly();
        $product->plans()->where('is_trial', false)->where('billing_period', 'monthly')->orderBy('price_bdt')->first()->update(['price_bdt' => 277]);
        $this->get('/grocery-shop-software?lang=bn')->assertOk()->assertSee('মাসে ৳২৭৭ থেকে');
    }

    /** Salon and Site Log were saved once in the admin without a change; that only adds empty fields. */
    public function test_a_page_saved_without_a_change_still_gets_the_new_one(): void
    {
        $h = fn (string $en, string $bn) => ['en' => $en, 'bn' => $bn];
        $empty = ['eyebrow' => $h('', ''), 'subheading' => ['en' => null, 'bn' => null], 'background' => null, 'spacing' => null, 'anchor' => null];
        $old = [
            ['type' => 'sitelog_sample', 'data' => []],
            ['type' => 'product_features', 'data' => ['heading' => $h('From the site to the client, the same evening', 'সাইট থেকে ক্লায়েন্ট, একই সন্ধ্যায়')] + $empty],
            ['type' => 'product_pricing', 'data' => ['background' => 'surface', 'heading' => $h('Packages', 'প্যাকেজ'), 'buy_here' => false] + $empty],
            ['type' => 'product_faq', 'data' => ['heading' => ['en' => null, 'bn' => null]] + $empty],
        ];
        $types = function (array $landing): array {
            DB::table('products')->where('license_product_code', 'geckox-sitelog')->update(['landing' => json_encode($landing)]);
            (require database_path(self::MIGRATION))->up();

            return array_column(Product::where('license_product_code', 'geckox-sitelog')->sole()->landing, 'type');
        };
        $this->assertSame('problem_solution', $types($old)[0]);
        $old[1]['data']['heading']['en'] = 'My words';
        $this->assertSame('sitelog_sample', $types($old)[0]);
    }

    public function test_what_an_administrator_wrote_stays(): void
    {
        $was = ['name' => json_encode(['en' => 'My name', 'bn' => 'আমার নাম']), 'tagline' => json_encode(['en' => 'Mine']), 'landing' => json_encode([['type' => 'product_pricing', 'data' => []]]), 'faqs' => json_encode([]), 'cover' => 'mine.jpg'];
        DB::table('products')->where('license_product_code', 'geckox-rent')->update($was);
        DB::table('products')->where('license_product_code', 'geckox-sitelog')->update(['name' => json_encode(['en' => 'Construction Site Manage System', 'bn' => 'x'])]);
        (require database_path(self::MIGRATION))->up();
        $this->assertSame($was, (array) DB::table('products')->where('license_product_code', 'geckox-rent')->first(array_keys($was)));
        $this->assertSame('Construction Site Management System', Product::where('license_product_code', 'geckox-sitelog')->sole()->tr('name', 'en'));
    }
}
