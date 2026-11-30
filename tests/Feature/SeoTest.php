<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Product;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function jsonLd(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

        return collect($m[1])->flatMap(fn ($j) => json_decode($j, true)['@graph'] ?? [json_decode($j, true)])->all();
    }

    public function test_footer_shows_public_business_details_from_settings(): void
    {
        app(Settings::class)->setGroup('general', array_merge(setting('general') ?? [], [
            'trade_license_no' => 'TL-999', 'phone' => '+880 1700-000000',
        ]));

        $this->get('/?lang=en')->assertOk()
            ->assertSee('TL-999')
            ->assertSee('tel:+8801700000000', false)
            ->assertSee('Mymensingh City Corporation')
            ->assertSee('images/payments/eps-footer-light.webp', false);

        app(Settings::class)->setGroup('payment', array_merge(setting('payment') ?? [], ['footer_badge' => false]));
        $this->get('/?lang=en')->assertDontSee('eps-footer-light.webp', false);
    }

    public function test_home_has_local_business_schema_and_social_tags(): void
    {
        $html = $this->get('/?lang=en')->assertOk()
            ->assertSee('name="twitter:card"', false)
            ->getContent();

        $org = collect($this->jsonLd($html))->first(fn ($n) => in_array('ProfessionalService', (array) ($n['@type'] ?? []), true));
        $this->assertNotNull($org);
        $this->assertSame('BD', $org['address']['addressCountry']);
        $this->assertSame('Mymensingh', $org['address']['addressLocality']);
        $this->assertSame(setting('general.trade_license_no'), $org['identifier']['value']);
        $this->assertSame('10:00', $org['openingHoursSpecification'][0]['opens']);
    }

    public function test_product_page_has_offers_and_breadcrumbs(): void
    {
        $product = Product::active()->first();
        Plan::create(['product_id' => $product->id, 'name' => ['en' => 'Yearly'], 'price_bdt' => 2500, 'billing_period' => 'yearly', 'is_active' => true]);

        $nodes = collect($this->jsonLd($this->get($product->url().'?lang=bn')->assertOk()->getContent()));
        $item = $nodes->firstWhere('@type', 'Product');
        $this->assertNotNull($item);
        $this->assertSame('BDT', $item['offers']['priceCurrency'] ?? $item['offers']['offers'][0]['priceCurrency']);
        $this->assertSame(3, count($nodes->firstWhere('@type', 'BreadcrumbList')['itemListElement']));
    }

    public function test_robots_and_cached_sitemap(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /api/')->assertSee('Disallow: /auth/')->assertSee('Sitemap:');
        $this->get('/sitemap.xml')->assertOk()->assertSee('<lastmod>', false);
        $this->assertTrue(cache()->has('geckox.sitemap'));
    }
}
