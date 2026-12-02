<?php

namespace Tests\Feature;

use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\LicenseProductPush;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class ProductCreateTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_product_can_be_created_and_opened(): void
    {
        $this->seed();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $desktop = ProductCategory::where('slug', 'desktop')->firstOrFail();

        $this->get('/panel/products/create')->assertOk();
        Livewire::test(CreateProduct::class)
            ->fillForm(['name' => ['en' => 'Test POS', 'bn' => ''], 'slug' => 'test-pos', 'division' => 'technology', 'product_category_id' => $desktop->id, 'hosting' => 'windows'])
            ->call('create')->assertHasNoFormErrors();
        $p = Product::where('slug', 'test-pos')->firstOrFail();
        $this->assertSame('windows', $p->hosting);
        $this->get('/panel/products/'.$p->id.'/edit')->assertOk();
        $this->get('/'.$p->slug)->assertOk()->assertSee('Windows PC');
    }

    public function test_where_it_runs_follows_the_category_and_reserved_slugs_are_refused(): void
    {
        $this->seed();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $cats = ProductCategory::pluck('id', 'slug');

        Livewire::test(CreateProduct::class)
            ->fillForm(['product_category_id' => $cats['mobile']])->assertFormFieldExists('hosting')
            ->fillForm(['name' => ['en' => 'App'], 'slug' => 'my-app', 'division' => 'technology', 'product_category_id' => $cats['mobile'], 'hosting' => 'cloud'])
            ->call('create')->assertHasFormErrors(['hosting']);
        Livewire::test(CreateProduct::class)
            ->fillForm(['name' => ['en' => 'Blog'], 'slug' => 'blog', 'division' => 'technology', 'product_category_id' => $cats['cloud'], 'hosting' => 'cloud'])
            ->call('create')->assertHasFormErrors(['slug']);
        $this->assertSame(Product::HOSTING, Product::hostingOptions('cloud'));
        $this->assertArrayHasKey('android', Product::hostingOptions('mobile'));

        Livewire::test(CreatePage::class)
            ->fillForm(['title' => ['en' => 'About us'], 'slug' => 'about-us-2', 'division' => 'technology'])
            ->call('create')->assertHasNoFormErrors(['slug']);
    }

    public function test_a_product_made_here_is_added_to_the_license_panel(): void
    {
        $this->seed();
        config(['services.gx_store.url' => 'https://license.test', 'services.gx_store.key_id' => 'gxk_test1234', 'services.gx_store.secret' => 'gxs_secret']);
        Http::fake([
            'license.test/api/store/v1/products/POSDESK' => Http::response(['ok' => false, 'error' => ['code' => 'CONFLICT', 'message' => 'taken']], 409),
            'license.test/api/store/v1/products/*' => fn ($request) => Http::response(['ok' => true, 'created' => true,
                'product' => ['code' => basename(parse_url($request->url(), PHP_URL_PATH)), 'kind' => 'device', 'categories' => ['desktop']]]),
        ]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(CreateProduct::class)
            ->fillForm(['name' => ['en' => 'POS Desk'], 'slug' => 'pos-desk', 'division' => 'technology',
                'product_category_id' => ProductCategory::where('slug', 'desktop')->value('id'), 'hosting' => 'windows'])
            ->call('create')->assertHasNoFormErrors()
            ->assertRedirect(ProductResource::getUrl('index'));
        $p = Product::where('slug', 'pos-desk')->first();
        $this->assertSame('POSDESK2', $p->license_product_code); // POSDESK was taken on the panel
        $this->assertSame('device', $p->license_kind);
        Http::assertSent(fn ($r) => $r->method() === 'PUT' && $r['category'] === 'desktop' && $r['name'] === 'POS Desk' && $r['create_only'] === true);

        // Later saves update the same panel product.
        $this->get('/panel/products/'.$p->id.'/edit')->assertOk();
        Http::fake(['*' => Http::response(['ok' => true, 'created' => false, 'product' => ['code' => 'POSDESK2', 'kind' => 'device']])]);
        $this->assertTrue(app(LicenseProductPush::class)->push($p->fresh())['ok']);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/products/POSDESK2') && ! isset($r['create_only']));
    }
}
